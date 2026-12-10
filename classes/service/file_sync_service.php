<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Service for managing AI file synchronization with Dixeo.
 *
 * Orchestrates file collection from course modules, uploading to the API,
 * and tracking sync status. Supports debounced sync via adhoc tasks.
 * Local SCORM packages contribute a generated plain-text extract per activity (SCO-only).
 *
 * @package    local_dixeo
 * @copyright  2025 Edunao SAS (contact@edunao.com)
 * @author     Pierre FACQ <pierre.facq@edunao.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_dixeo\service;

use local_dixeo\api\client;
use local_dixeo\api\error_message;
use local_dixeo\api\exception\api_exception;
use local_dixeo\dto\file_upload_part;
use local_dixeo\event\file_sync_disabled;
use local_dixeo\event\file_sync_enabled;
use local_dixeo\event\file_sync_triggered;
use local_dixeo\repository\course_ai_repository;
use local_dixeo\settings\config;

/**
 * Service for file synchronization with Dixeo.
 */
class file_sync_service {
    /** @var int Debounce delay in seconds for queued syncs. */
    private const DEBOUNCE_DELAY = 30;

    /** @var array Supported file extensions for sync. */
    private const SUPPORTED_EXTENSIONS = ['pdf', 'docx', 'txt', 'pptx'];

    /**
     * File extensions indexed for tutor and AI content generation (RAG).
     *
     * @return string[] Lowercase extensions without leading dot.
     */
    public static function get_rag_indexed_extensions(): array {
        return self::SUPPORTED_EXTENSIONS;
    }

    /**
     * Whether a filename uses a RAG-indexed extension.
     *
     * @param string $filename Original upload filename.
     * @return bool
     */
    public static function is_rag_indexed_filename(string $filename): bool {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if ($extension === '') {
            return false;
        }
        return in_array($extension, self::get_rag_indexed_extensions(), true);
    }

    /**
     * Human-readable RAG extension list for UI and error messages.
     *
     * @return string e.g. "PDF, DOCX, TXT, and PPTX"
     */
    public static function format_rag_indexed_extensions_label(): string {
        $labels = array_map('strtoupper', self::get_rag_indexed_extensions());
        if (count($labels) <= 1) {
            return implode('', $labels);
        }
        $last = array_pop($labels);
        return implode(', ', $labels) . ', and ' . $last;
    }

    /** @var array Module types that contain syncable files. */
    private const FILE_MODULE_TYPES = ['resource', 'folder'];

    /** @var int Max files per outbound HTTP chunk. */
    private const CHUNK_MAX_FILES = 10;

    /** @var int Max total bytes per outbound HTTP chunk (8 MB). */
    private const CHUNK_MAX_BYTES = 8388608;

    /** @var int Maximum file size accepted by the Dixeo API (20 MB). */
    private const MAX_FILE_SIZE = 20971520;

    /**
     * Validation codes that do not fail the course sync.
     *
     * An entry with no code is treated the same way, so a production API
     * that omits the machine-readable code still does not fail the course.
     *
     * @var string[]
     */
    private const IGNORABLE_REJECTION_CODES = [
        'FILE_EMPTY',
        'FILE_TOO_LARGE',
        'FILE_UNREADABLE',
        'FILENAME_MISSING_EXTENSION',
        'EXTENSION_NOT_ALLOWED',
        'MIME_TYPE_MISMATCH',
        'MIME_TYPE_UNDETECTABLE',
    ];

    /** @var string[] API rejection codes of a file that a later sync sends again. */
    private const RETRYABLE_REJECTION_CODES = ['UPLOAD_FAILED'];

    /** @var course_ai_repository Repository for course AI records. */
    private course_ai_repository $repository;

    /** @var client API client for Dixeo communication. */
    private client $client;

    /** @var scorm_vector_extract_service SCORM package text extraction for sync. */
    private scorm_vector_extract_service $scormextract;

    /** @var bool True while a status or new-course write records its own pause event. */
    private static bool $deferfilesyncevent = false;

    /**
     * Constructor.
     *
     * @param course_ai_repository|null $repository Optional repository instance.
     * @param client|null $client Optional API client instance.
     * @param scorm_vector_extract_service|null $scormextract Optional SCORM extract service.
     */
    public function __construct(
        ?course_ai_repository $repository = null,
        ?client $client = null,
        ?scorm_vector_extract_service $scormextract = null
    ) {
        $this->repository = $repository ?? new course_ai_repository();
        $this->client = $client ?? new client();
        $this->scormextract = $scormextract ?? new scorm_vector_extract_service();
    }

    /**
     * Enable file sync for a course.
     *
     * Creates the course AI record if it doesn't exist and marks it as enabled.
     * Requires local/dixeo:syncfiles for the acting user in the course context.
     * Does nothing when Dixeo is off for the course.
     *
     * @param int $courseid The course ID.
     * @param int $userid The user enabling sync.
     * @return void
     */
    public function enable_sync(int $courseid, int $userid): void {
        if (!$this->dixeo_enabled($courseid)) {
            return;
        }

        if (!$this->user_can_sync_files_in_course($courseid, $userid)) {
            return;
        }

        $this->write_filesync_setting($courseid, '1');
        $this->apply_course_filesync($courseid, $userid, true);
    }

    /**
     * Turn file sync on or leave it paused for a course that has just been created.
     *
     * Always stores the course setting from the Dixeo default for new courses, including Off.
     * The operational row is created only when that value is On. The site setting authorises
     * the change, so the course creator does not need local/dixeo:syncfiles or moodle/course:update.
     * Where Dixeo is off for the course, only the setting is stored.
     *
     * @param int $courseid The new course ID.
     * @param int $userid The user who created the course.
     * @return void
     */
    public function enable_new_course(int $courseid, int $userid): void {
        $default = (new config())->new_course_default_value('local_dixeo', 'filesync_enabled');
        $enabled = $default === '1';
        // The course keeps its File Sync value while Dixeo is off there; nothing is sent until it is on.
        $this->write_filesync_setting($courseid, $enabled ? '1' : '0');
        if (!$this->dixeo_enabled($courseid)) {
            return;
        }
        $this->apply_course_filesync($courseid, $userid, $enabled);
    }

    /**
     * Apply the new-course file sync default after generation has indexed the source files.
     *
     * The Course Designer turns sync on while it generates. On leaves that sync running.
     * Off pauses it and keeps the files already indexed.
     *
     * @param int $courseid The generated course ID.
     * @param int $userid The user recorded on the pause.
     * @return void
     */
    public function apply_new_course_default(int $courseid, int $userid): void {
        $default = (new config())->new_course_default_value('local_dixeo', 'filesync_enabled');
        if ($default === '1') {
            return;
        }

        $this->disable_sync($courseid, $userid, false);
    }

    /**
     * Wait until course files are indexed when file sync is already on.
     *
     * Does not turn sync on. When sync is off, the caller continues without an index.
     * When sync is on, refreshes and waits for a synchronized (or empty) status.
     *
     * Used before RAG-backed API jobs (tutor messages, module generation).
     * Does nothing when Dixeo is off for the course. A synchronized course with
     * files waiting for a retry is not re-synced here: queued retries send them.
     *
     * @param int $courseid The course ID.
     * @param int $userid Unused. Sync is not turned on for this user.
     * @param int $timeoutseconds Maximum seconds to wait for synchronization.
     * @return void
     * @throws \moodle_exception When sync fails or times out.
     */
    public function ensure_enabled_and_synchronized(int $courseid, int $userid, int $timeoutseconds = 120): void {
        if (!$this->dixeo_enabled($courseid)) {
            return;
        }

        if ($this->is_pending_deletion($courseid)) {
            throw new \moodle_exception('filesync_pending_deletion', 'local_dixeo');
        }

        if (!$this->is_enabled($courseid)) {
            return;
        }

        // A confirmed-clean course stays clean until content changes, and content changes
        // queue their own sync. Re-confirming on every message cost two hub round trips.
        if (self::recently_verified($courseid)) {
            return;
        }

        $record = $this->repository->get_by_courseid($courseid);
        if (
            $record !== null
            && $record->syncstatus === 'synchronized'
            && course_ai_repository::has_retry_files($this->repository->get_skipped_files($courseid))
        ) {
            return;
        }

        $this->trigger_sync($courseid);

        $deadline = time() + $timeoutseconds;
        while (time() < $deadline) {
            $status = $this->poll_status($courseid);
            if ($status->status === 'synchronized' || $status->status === 'none') {
                // Files waiting for a retry keep the course out of date.
                if (!course_ai_repository::has_retry_files($this->repository->get_skipped_files($courseid))) {
                    self::mark_verified($courseid);
                }
                return;
            }
            if ($status->status === 'error') {
                throw new \moodle_exception('filesync_failed', 'local_dixeo', '', $status->errormessage ?? '');
            }
            sleep(2);
        }

        throw new \moodle_exception('filesync_timeout', 'local_dixeo');
    }

    /**
     * Whether remote file deletion for this course is still outstanding.
     *
     * @param int $courseid The course ID.
     * @return bool
     */
    private function is_pending_deletion(int $courseid): bool {
        $record = $this->repository->get_by_courseid($courseid);
        return $record !== null && $record->syncstatus === 'pending_deletion';
    }

    /**
     * Whether this course was confirmed in sync recently enough to skip the blocking check.
     *
     * @param int $courseid The course ID.
     * @return bool
     */
    private static function recently_verified(int $courseid): bool {
        return \cache::make('local_dixeo', 'filesyncverified')->get((string) $courseid) !== false;
    }

    /**
     * Record that this course was confirmed in sync.
     *
     * @param int $courseid The course ID.
     * @return void
     */
    private static function mark_verified(int $courseid): void {
        \cache::make('local_dixeo', 'filesyncverified')->set((string) $courseid, time());
    }

    /**
     * Drop the verified marker so the next RAG-backed job re-checks synchronization.
     *
     * Called when course content changes (new or updated activities and files).
     *
     * @param int $courseid The course ID.
     * @return void
     */
    public static function invalidate_verified(int $courseid): void {
        \cache::make('local_dixeo', 'filesyncverified')->delete((string) $courseid);
    }

    /**
     * Queue a debounced sync after module creation when file sync is already on.
     *
     * Does not turn sync on. Used after AI-generated and manual-upload activities so
     * new resources are picked up for the tutor and content generation. Failures are logged only.
     *
     * @param int $courseid The course ID.
     * @param int|null $userid Unused. The stored course setting authorises the refresh.
     * @return void
     */
    public function enable_and_queue_sync_after_module_creation(int $courseid, ?int $userid = null): void {
        if (!$this->dixeo_enabled($courseid)) {
            return;
        }

        try {
            self::invalidate_verified($courseid);
            if (!$this->is_enabled($courseid)) {
                return;
            }

            $this->queue_sync($courseid);
        } catch (\Throwable $e) {
            debugging(
                'Failed to queue file sync after module creation: ' . $e->getMessage(),
                DEBUG_DEVELOPER
            );
        }
    }

    /**
     * Run sync immediately after module creation when file sync is already on.
     *
     * Does not turn sync on. Used after manual uploads so new resources/SCORM are
     * indexed without debounce delay. Failures are logged only.
     *
     * @param int $courseid The course ID.
     * @param int|null $userid Unused. The stored course setting authorises the refresh.
     * @return void
     */
    public function enable_and_trigger_sync_after_module_creation(int $courseid, ?int $userid = null): void {
        if (!$this->dixeo_enabled($courseid)) {
            return;
        }

        try {
            self::invalidate_verified($courseid);
            if (!$this->is_enabled($courseid)) {
                return;
            }

            $this->trigger_sync($courseid);
        } catch (\Throwable $e) {
            debugging(
                'Failed to trigger file sync after module creation: ' . $e->getMessage(),
                DEBUG_DEVELOPER
            );
        }
    }

    /**
     * Disable file sync for a course.
     *
     * When $removefiles is true, marks pending_deletion and calls DELETE /v1/files.
     * Local sync evidence is cleared only after a successful remote delete. Failures
     * keep pending_deletion and queue an idempotent retry task.
     *
     * @param int $courseid The course ID.
     * @param int $userid The user disabling sync.
     * @param bool $removefiles Whether to delete files from Dixeo.
     * @return void
     */
    public function disable_sync(int $courseid, int $userid, bool $removefiles = false): void {
        $wasenabled = $this->is_enabled($courseid);
        $record = $this->repository->get_by_courseid($courseid);
        $objectid = $record !== null ? (int) $record->id : 0;

        $this->write_filesync_setting($courseid, '0');

        if (!$removefiles) {
            $record = $this->repository->get_by_courseid($courseid);
            if ($record !== null && (bool) $record->enabled) {
                $this->repository->set_enabled($courseid, false, $userid);
            }
            if ($wasenabled && $objectid > 0) {
                file_sync_disabled::create_for_course(
                    $courseid,
                    $userid,
                    $objectid,
                    false,
                    'not_requested'
                )->trigger();
            }
            return;
        }

        $this->repository->set_enabled($courseid, false, $userid);
        $this->repository->mark_pending_deletion($courseid);

        $remotedeletestatus = 'pending';
        try {
            $this->delete_course_store($courseid);
            $remotedeletestatus = 'completed';
        } catch (api_exception $e) {
            $this->repository->record_pending_deletion_error($courseid, $e->get_error_code());
            $this->queue_remote_deletion_retry($courseid);
        }

        $record = $this->repository->get_by_courseid($courseid);
        $objectid = $record !== null ? (int) $record->id : $objectid;
        if ($wasenabled && $objectid > 0) {
            file_sync_disabled::create_for_course(
                $courseid,
                $userid,
                $objectid,
                true,
                $remotedeletestatus
            )->trigger();
        }
    }

    /**
     * Stop file sync for a course and delete every file Dixeo holds under its id.
     *
     * For remote erasure: never gated by the Dixeo switch, works for a deleted course,
     * queues no retry of its own, and throws so the calling remote_erasure_task retries.
     * An existing course_ai row is disabled and kept pending_deletion until the remote
     * delete succeeds; a missing row is never created.
     *
     * @param int $courseid The course ID, whether or not the course still exists.
     * @param int $actorid The user recorded as disabling sync.
     * @return void
     * @throws \Throwable When the remote delete fails; the row stays pending_deletion.
     */
    public function purge_course_files(int $courseid, int $actorid): void {
        global $DB;

        $exists = $DB->record_exists('course', ['id' => $courseid]);
        $record = $this->repository->get_by_courseid($courseid);
        $wasenabled = $record !== null && (bool) $record->enabled;

        if ($exists) {
            $this->write_filesync_setting($courseid, '0');
        }

        if ($record !== null) {
            $this->repository->set_enabled($courseid, false, $actorid);
            $this->repository->mark_pending_deletion($courseid);
        }

        try {
            $this->delete_course_store($courseid);
        } catch (\Throwable $e) {
            if ($record !== null) {
                $code = $e instanceof api_exception ? $e->get_error_code() : 'remote_delete_failed';
                $this->repository->record_pending_deletion_error($courseid, $code);
            }
            throw $e;
        }

        if ($exists && $wasenabled) {
            file_sync_disabled::create_for_course(
                $courseid,
                $actorid,
                (int) $record->id,
                true,
                'completed'
            )->trigger();
        }
    }

    /**
     * Delete the course's remote file store, then clear the local sync evidence.
     *
     * The local state is reset only after the remote delete succeeds.
     *
     * @param int $courseid The course ID.
     * @return void
     * @throws \Throwable When the remote delete fails.
     */
    private function delete_course_store(int $courseid): void {
        $this->client->delete_files((string) $courseid);
        $this->repository->reset_sync_state($courseid);
    }

    /**
     * Replace every file Dixeo holds under a key with the given files.
     *
     * The key is a job id or a course id. A failed pre-delete is logged, not thrown, so the
     * upload still runs; an upload failure is thrown.
     *
     * @param string $key Remote file key.
     * @param array $files stored_file or file_upload_part items to upload.
     * @return void
     * @throws api_exception When the upload fails.
     */
    public function replace_remote_files(string $key, array $files): void {
        try {
            $this->client->delete_files($key);
        } catch (\Throwable $e) {
            debugging('Dixeo files under ' . $key . ' were not deleted before the upload: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }

        if (!empty($files)) {
            $this->client->upload_files($key, $files);
        }
    }

    /**
     * Delete every file Dixeo holds under a key.
     *
     * @param string $key Remote file key (a job id or a course id).
     * @return void
     * @throws api_exception When the call fails, so a remote erasure task retries.
     */
    public function delete_remote_files(string $key): void {
        $this->client->delete_files($key);
    }

    /**
     * Sync status for a polling UI.
     *
     * The local row is refreshed from the API only while a sync is in progress and no outbound
     * upload is still running: the status is not synchronized or none, and every byte of the
     * current upload has been sent. The local-only states outdated and pending_deletion are
     * never overwritten by a poll.
     *
     * @param int $courseid The course ID.
     * @return \stdClass Status as returned by {@see self::get_status()}.
     */
    public function get_live_status(int $courseid): \stdClass {
        $status = $this->get_status($courseid);
        $current = (string) ($status->status ?? 'none');
        if (in_array($current, ['synchronized', 'none', 'outdated', 'pending_deletion'], true)) {
            return $status;
        }

        $record = $this->repository->get_by_courseid($courseid);
        $uploadbytes = (int) ($record->uploadbytes ?? 0);
        $uploadtotal = (int) ($record->uploadbytestotal ?? 0);
        if ($uploadbytes < $uploadtotal) {
            return $status;
        }

        return $this->poll_status($courseid);
    }

    /**
     * Retry a pending remote file deletion for a course.
     *
     * Idempotent: no-ops unless syncstatus is pending_deletion.
     *
     * @param int $courseid The course ID.
     * @return bool True when remote deletion completed (or nothing pending).
     */
    public function retry_pending_deletion(int $courseid): bool {
        $record = $this->repository->get_by_courseid($courseid);
        if ($record === null || $record->syncstatus !== 'pending_deletion') {
            return true;
        }

        try {
            $this->client->delete_files((string) $courseid);
            $this->repository->reset_sync_state($courseid);
            return true;
        } catch (api_exception $e) {
            $this->repository->record_pending_deletion_error($courseid, $e->get_error_code());
            if ($this->repository->should_retry_pending_deletion($courseid)) {
                $this->queue_remote_deletion_retry($courseid);
            }
            return false;
        }
    }

    /**
     * Queue an adhoc task to retry remote file deletion.
     *
     * @param int $courseid The course ID.
     * @return void
     */
    public function queue_remote_deletion_retry(int $courseid): void {
        $delay = $this->repository->get_retry_delay($courseid);
        if ($delay < 1) {
            // First failure may not yet have an errorcount mapped delay in edge cases.
            $delay = 60;
        }

        $classname = '\\local_dixeo\\task\\process_remote_file_deletion';
        foreach (\core\task\manager::get_adhoc_tasks($classname) as $existing) {
            $data = $existing->get_custom_data();
            if (isset($data->courseid) && (int) $data->courseid === $courseid) {
                return;
            }
        }

        $task = new \local_dixeo\task\process_remote_file_deletion();
        $task->set_custom_data((object) ['courseid' => $courseid]);
        $task->set_next_run_time(time() + $delay);
        \core\task\manager::queue_adhoc_task($task, true);
    }

    /**
     * Check if file sync is enabled for a course.
     *
     * Missing rows are treated as disabled until explicit opt-in.
     *
     * @param int $courseid The course ID.
     * @return bool True if sync is enabled.
     */
    public function is_enabled(int $courseid): bool {
        $record = $this->repository->get_by_courseid($courseid);

        if ($record === null) {
            return false;
        }

        return (bool) $record->enabled;
    }

    /**
     * Get the current sync status for a course.
     *
     * Returns a status object with all relevant fields for UI display. The errormessage
     * is a client-safe localised string mapped from the stored error code, or null.
     *
     * @param int $courseid The course ID.
     * @return \stdClass Status object with: enabled, status, filestotal, filescompleted,
     *                   progresspercent, errormessage, lastsyncstarted, lastsynccompleted,
     *                   filesskipped.
     */
    public function get_status(int $courseid): \stdClass {
        $record = $this->repository->get_by_courseid($courseid);

        $status = new \stdClass();

        if ($record === null) {
            $status->enabled = false;
            $status->status = 'none';
            $status->filestotal = null;
            $status->filescompleted = null;
            $status->progresspercent = null;
            $status->errormessage = null;
            $status->lastsyncstarted = null;
            $status->lastsynccompleted = null;
            $status->filesskipped = 0;
            return $status;
        }

        $status->enabled = (bool) $record->enabled;
        $status->status = $record->syncstatus;
        $status->filestotal = $record->filestotal;
        $status->filescompleted = $record->filescompleted;
        $status->progresspercent = $record->progresspercent;
        $status->errormessage = self::client_error_message($record->errormessage);
        $status->lastsyncstarted = $record->lastsyncstarted;
        $status->lastsynccompleted = $record->lastsynccompleted;
        $status->filesskipped = count(course_ai_repository::parse_skipped_files($record->skippedfiles ?? null));

        return $status;
    }

    /**
     * Client-safe message for a stored sync error.
     *
     * The stored value is an API error code. Rows written as "code: provider text" are read
     * by their code prefix, so provider text never reaches a client.
     *
     * @param string|null $stored Stored errormessage value.
     * @return string|null Localised message, or null when no error is stored.
     */
    private static function client_error_message(?string $stored): ?string {
        if ($stored === null || $stored === '') {
            return null;
        }

        $code = trim(explode(':', $stored, 2)[0]);
        if (!preg_match('/^[a-z0-9_]+$/', $code)) {
            $code = null;
        }

        return error_message::message($code);
    }

    /**
     * Per-file rows for the status tab.
     *
     * Resource and folder files are classified locally. A remote file list is
     * applied when the API returns one. The remote error text is never copied
     * onto the row: a failed remote file uses the generic reason "error".
     *
     * A file the remote list has already accepted or rejected keeps that result.
     * A file with no result yet stays syncing until a sync that started after
     * the file was added or changed has finished, and then shows that result.
     * Files that are too large, empty, or an unsupported type stay visible as
     * problems. A visible SCORM package is listed under its package name; its
     * remote row is the text extract.
     *
     * @param int $courseid The course ID.
     * @param string|null $syncstatus Course sync status. Read from the local row when omitted.
     * @return array[] Each row has filename, state (synced, syncing, or problem), and reason.
     */
    public function list_status_files(int $courseid, ?string $syncstatus = null): array {
        $timing = $this->get_status($courseid);
        if ($syncstatus === null) {
            $syncstatus = (string) $timing->status;
        }

        return $this->classify_sync_files(
            $this->collect_status_file_descriptors($courseid),
            $this->fetch_remote_file_list($courseid),
            $syncstatus,
            (int) ($timing->lastsyncstarted ?? 0),
            (int) ($timing->lastsynccompleted ?? 0),
            $this->repository->get_skipped_files($courseid)
        );
    }

    /**
     * Classify local files, then overlay a remote file list when its shape is recognised.
     *
     * $remotefiles may be a list, a hydra:member collection, or a member collection.
     * Filename is read from fileName or filename. An unusable payload is ignored.
     *
     * @param array $localfiles Rows with filename, size, and optional modified time.
     * @param array|null $remotefiles Decoded GET /v1/files body, or null when the API was not called.
     * @param string $syncstatus Course sync status.
     * @param int $lastsyncstarted Start of the latest sync, or 0 when none has started.
     * @param int $lastsynccompleted End of the latest completed sync, or 0 when none has finished.
     * @param array[] $skippedfiles Files the last sync left out, with their reason.
     * @return array[]
     */
    public function classify_sync_files(
        array $localfiles,
        ?array $remotefiles,
        string $syncstatus,
        int $lastsyncstarted = 0,
        int $lastsynccompleted = 0,
        array $skippedfiles = []
    ): array {
        $remote = $this->index_remote_files($remotefiles);
        $skipped = [];
        foreach ($skippedfiles as $entry) {
            if (!is_array($entry) || !isset($entry['filename'])) {
                continue;
            }
            // Map API rejections from their code, so entries saved before a reason changed show the current one.
            $code = (string) ($entry['code'] ?? '');
            $skipped[(string) $entry['filename']] = $code !== ''
                ? self::rejection_reason($code)
                : (string) ($entry['reason'] ?? '');
        }
        $rows = [];
        foreach ($localfiles as $index => $file) {
            if (!is_array($file)) {
                continue;
            }
            $filename = (string) ($file['filename'] ?? '');
            if ($filename === '') {
                continue;
            }
            $row = $this->classify_one_status_file(
                $file,
                $remote,
                $syncstatus,
                $lastsyncstarted,
                $lastsynccompleted,
                $skipped
            );
            $row['sort'] = $index;
            $rows[] = $row;
        }

        $rank = ['synced' => 0, 'syncing' => 1, 'problem' => 2];
        usort($rows, static function (array $a, array $b) use ($rank): int {
            $bystate = ($rank[$a['state']] ?? 3) <=> ($rank[$b['state']] ?? 3);
            if ($bystate !== 0) {
                return $bystate;
            }
            $byname = strcasecmp($a['filename'], $b['filename']);
            if ($byname !== 0) {
                return $byname;
            }
            return $a['sort'] <=> $b['sort'];
        });

        $sorted = [];
        foreach ($rows as $row) {
            unset($row['sort']);
            $sorted[] = $row;
        }
        return $sorted;
    }

    /**
     * Trigger an immediate file sync for a course.
     *
     * Collects all syncable files from the course and uploads them to the API,
     * largest first, in chunks of at most {@see self::CHUNK_MAX_FILES} files or
     * {@see self::CHUNK_MAX_BYTES} bytes (first limit reached closes the chunk).
     * The last chunk, which makes the API start indexing, then holds the smallest files.
     *
     * All chunks but the last are sent as append-only (finalChunk=false).
     * The last chunk carries the full manifest of expected file hashes and
     * filenames so the remote store knows which older files to drop.
     *
     * Files over 20 MB and empty files are omitted and do not fail the sync.
     * A validation rejection from the API does not fail the course either, and
     * the file is not sent again until it changes. UPLOAD_FAILED, and a transport
     * or HTTP failure of a one-file chunk, skip that file only: the course stays
     * out of date and the file is retried later. Any other failure fails the sync.
     *
     * An unchanged course only sends the files waiting for a retry, with the full
     * manifest: the API keeps the files it already holds.
     *
     * @param int $courseid The course ID.
     * @return bool Whether a sync ran; false when off or already up to date.
     * @throws api_exception If the API request fails.
     */
    public function trigger_sync(int $courseid): bool {
        global $USER;

        if (!$this->dixeo_enabled($courseid)) {
            return false;
        }

        $userid = $USER->id ?? 0;

        // Ensure record exists.
        $record = $this->repository->get_or_create($courseid, $userid);

        if (!$record->enabled) {
            return false;
        }

        // Hash from stored packages only (no SCORM temp extraction until we know sync is needed).
        $filehash = $this->compute_sync_manifest_hash($courseid);
        $previous = $this->repository->get_skipped_files($courseid);

        $unchanged = $filehash === ($record->filehash ?? null)
            && ($record->syncstatus ?? null) === 'synchronized';
        if ($unchanged && !course_ai_repository::has_retry_files($previous)) {
            return false;
        }

        [$uploaditems, $sourceids] = $this->collect_upload_payload($courseid);
        $manageditems = $this->select_managed_files($uploaditems);
        $skipped = [];
        foreach (array_diff_key($uploaditems, $manageditems) as $item) {
            $skipped[] = [
                'filename' => $this->item_filename($item),
                'reason' => $this->item_size($item) <= 0 ? 'empty' : 'toolarge',
            ];
        }
        $uploaditems = $this->order_largest_first($manageditems);

        // Release the session lock for this request so other requests (e.g. file-sync status polls)
        // can run while the outbound upload is in flight.
        \core\session\manager::write_close();

        // Flip the local sync status; per-chunk progress counters are not
        // tracked locally — poll_status() refreshes them from the server.
        $this->repository->update_sync_status($courseid, 'syncing');
        file_sync_triggered::create_for_course($courseid, (int) $userid, (int) $record->id)->trigger();

        try {
            // Pre-compute the full manifest. It is only needed on the final
            // chunk (so the API knows what to keep) but we build it up front
            // so any hashing error fails the whole sync before we start
            // sending partial data over the wire.
            $expectedfiles = $uploaditems === []
                ? []
                : array_combine(array_keys($uploaditems), $this->compute_expected_files($uploaditems, $sourceids));

            // A file the API rejected for good is not sent again until it changes;
            // an unchanged course only sends the files waiting for a retry.
            $tosend = [];
            foreach ($uploaditems as $key => $item) {
                $entry = self::find_skipped($previous, $expectedfiles[$key]);
                $retry = !empty($entry['retry']);
                if ($entry !== null && !$retry) {
                    $skipped[] = $entry;
                    continue;
                }
                if ($unchanged && !$retry) {
                    continue;
                }
                $tosend[$key] = $item;
            }

            if ($tosend === []) {
                // Nothing left to index (no files, or only files the API does not manage).
                // Clear the remote store as well; POST /v1/files rejects an empty payload.
                // An unchanged course keeps its store: its retry entries matched no file.
                if (!$unchanged) {
                    $this->client->delete_files((string) $courseid);
                }
                $this->repository->set_skipped_files($courseid, $skipped);
                $this->repository->update_sync_status($courseid, 'synchronized', [
                    'filestotal' => 0,
                    'filescompleted' => 0,
                    'progresspercent' => 100,
                ]);
                $this->repository->update_filehash($courseid, $filehash);
                return true;
            }

            $manifest = array_values($expectedfiles);
            $failures = $this->upload_chunks($courseid, $tosend, $manifest);

            $fatalfiles = $this->fatal_api_rejections($failures['rejections']);
            if ($fatalfiles !== []) {
                $message = count($fatalfiles) . ' file(s) were rejected by the Dixeo API';
                throw new api_exception('file_sync_rejections', $message, 422, ['failedFiles' => $fatalfiles]);
            }

            $skipped = array_merge(
                $skipped,
                $this->skipped_after_upload($tosend, $expectedfiles, $failures)
            );
            $this->repository->set_skipped_files($courseid, $skipped);

            if ($failures['error'] !== null && !$unchanged) {
                // No chunk reached the API, so the manifest could not be sent.
                // An unchanged course's store already holds it.
                throw $failures['error'];
            }

            $this->poll_status($courseid);

            if (course_ai_repository::has_retry_files($skipped)) {
                // Files to send again count as a failed attempt for the course retry backoff.
                $this->repository->record_retry_pending($courseid);
                $this->queue_sync_retry($courseid);
            } else {
                $this->repository->clear_error($courseid);
            }
            $this->repository->update_filehash($courseid, $filehash);
            return true;
        } catch (api_exception $e) {
            // Only the error code is stored; the provider text goes to the developer log.
            debugging(
                'Dixeo file sync ' . $courseid . ': ' . $e->get_error_code() . ': ' . $e->getMessage(),
                DEBUG_DEVELOPER
            );
            $this->repository->record_error($courseid, $e->get_error_code());
            throw $e;
        }
    }

    /**
     * Send the upload items in chunks, the last one with the manifest.
     *
     * A one-file chunk that fails in transport or with a retryable HTTP status
     * skips that file. When the final chunk is skipped, a file the API already
     * accepted in this sync carries the manifest instead: the API keeps it without
     * a new upload, and POST /v1/files rejects a request without files.
     *
     * @param int $courseid The course ID.
     * @param array $items Items to send, largest first, keyed like the manifest.
     * @param array[] $manifest Full manifest of expected files.
     * @return array rejections (API failedFiles entries), skipped (item key to exception),
     *               and error (the last skip when no chunk could carry the manifest, else null).
     * @throws api_exception When a chunk fails for any other reason.
     */
    private function upload_chunks(int $courseid, array $items, array $manifest): array {
        $chunks = $this->chunk_keys($items);
        $lastindex = count($chunks) - 1;
        $rejections = [];
        $skipped = [];
        $carrierkey = null;
        $finalsent = false;

        foreach ($chunks as $index => $keys) {
            $isfinal = $index === $lastindex;
            $chunk = [];
            foreach ($keys as $key) {
                $chunk[] = $items[$key];
            }

            try {
                $result = $this->client->upload_files(
                    (string) $courseid,
                    $chunk,
                    null,
                    null,
                    $isfinal,
                    $isfinal ? $manifest : null,
                    count($manifest)
                );
            } catch (api_exception $e) {
                if (count($keys) !== 1 || !self::is_retryable_failure($e)) {
                    throw $e;
                }
                debugging(sprintf(
                    'local_dixeo: skipping "%s" after a failed upload [%s]: %s',
                    $this->item_filename($items[$keys[0]]),
                    $e->get_error_code(),
                    $e->getMessage()
                ), DEBUG_DEVELOPER);
                $skipped[$keys[0]] = $e;
                continue;
            }

            $this->log_api_rejections($result);
            $chunkrejections = $this->extract_api_rejections($result);
            $rejections = array_merge($rejections, $chunkrejections);
            $finalsent = $finalsent || $isfinal;

            $rejectednames = array_column($chunkrejections, 'filename');
            foreach ($keys as $key) {
                if (!in_array($this->item_filename($items[$key]), $rejectednames, true)) {
                    $carrierkey = $key;
                }
            }
        }

        $error = null;
        if (!$finalsent) {
            if ($carrierkey === null) {
                $error = end($skipped);
            } else {
                $result = $this->client->upload_files(
                    (string) $courseid,
                    [$items[$carrierkey]],
                    null,
                    null,
                    true,
                    $manifest,
                    count($manifest)
                );
                $this->log_api_rejections($result);
                $rejections = array_merge($rejections, $this->extract_api_rejections($result));
            }
        }

        return ['rejections' => $rejections, 'skipped' => $skipped, 'error' => $error];
    }

    /**
     * Skipped-file entries for the files this sync sent but the API did not take.
     *
     * A transport failure, UPLOAD_FAILED, or a rejection without a code is retried.
     *
     * @param array $items Items sent, keyed like $expectedfiles.
     * @param array[] $expectedfiles Manifest entry of each item.
     * @param array $failures Result of {@see self::upload_chunks()}.
     * @return array[]
     */
    private function skipped_after_upload(array $items, array $expectedfiles, array $failures): array {
        $failed = [];
        foreach (array_keys($failures['skipped']) as $key) {
            $failed[$key] = 'UPLOAD_FAILED';
        }
        foreach ($failures['rejections'] as $rejection) {
            $filename = (string) ($rejection['filename'] ?? '');
            foreach ($items as $key => $item) {
                if (!isset($failed[$key]) && $this->item_filename($item) === $filename) {
                    $failed[$key] = (string) ($rejection['code'] ?? '');
                    break;
                }
            }
        }

        $entries = [];
        foreach ($failed as $key => $code) {
            $manifestentry = $expectedfiles[$key];
            $entry = [
                'filename' => $manifestentry['filename'],
                'hash' => $manifestentry['hash'],
                'code' => $code,
                'reason' => self::rejection_reason($code),
            ];
            if ($code === '' || in_array($code, self::RETRYABLE_REJECTION_CODES, true)) {
                $entry['retry'] = true;
            }
            $entries[] = $entry;
        }
        return $entries;
    }

    /**
     * Status-row reason for an API rejection code.
     *
     * FILE_EMPTY means no text: zero-byte files are never sent, so the API only
     * reports it for a file it could read no text from, such as a scanned PDF.
     *
     * @param string $code Machine-readable code, or '' when the API sent none.
     * @return string
     */
    private static function rejection_reason(string $code): string {
        return match ($code) {
            'FILE_EMPTY' => 'notext',
            'FILE_TOO_LARGE' => 'toolarge',
            'FILENAME_MISSING_EXTENSION', 'EXTENSION_NOT_ALLOWED',
            'MIME_TYPE_MISMATCH', 'MIME_TYPE_UNDETECTABLE' => 'unsupported',
            'FILE_UNREADABLE' => 'error',
            default => 'retry',
        };
    }

    /**
     * Whether a chunk failure may come from that chunk's file and pass on a later sync.
     *
     * Covers transport errors, timeouts, payloads refused by a gateway, and
     * server errors. Authentication, credit, rate-limit, and validation errors
     * concern the whole course and still fail the sync.
     *
     * @param api_exception $e
     * @return bool
     */
    private static function is_retryable_failure(api_exception $e): bool {
        if ($e->get_error_code() === 'connection_error') {
            return true;
        }
        $status = $e->get_http_status();
        return $status === 408 || $status === 413 || $status >= 500;
    }

    /**
     * Stored entry for a manifest file, matched on hash and filename.
     *
     * @param array[] $entries Skipped-file entries.
     * @param array $manifestentry Entry with hash and filename.
     * @return array|null
     */
    private static function find_skipped(array $entries, array $manifestentry): ?array {
        foreach ($entries as $entry) {
            if (
                ($entry['hash'] ?? null) === $manifestentry['hash']
                && ($entry['filename'] ?? null) === $manifestentry['filename']
            ) {
                return $entry;
            }
        }
        return null;
    }

    /**
     * Queue a delayed course sync after a failed attempt, using the course backoff.
     *
     * The delay follows the course error count ({@see course_ai_repository::get_retry_delay()}),
     * and nothing is queued once it runs out. A sync already waiting for the course is kept.
     * A running task is not counted, so a task can queue its own retry.
     *
     * @param int $courseid The course ID.
     * @return bool True when a retry was queued.
     */
    public function queue_sync_retry(int $courseid): bool {
        $delay = $this->repository->get_retry_delay($courseid);
        if ($delay <= 0) {
            return false;
        }

        $classname = '\\local_dixeo\\task\\process_file_sync';
        foreach (\core\task\manager::get_adhoc_tasks($classname, false, true) as $existing) {
            $data = $existing->get_custom_data();
            if (isset($data->courseid) && (int) $data->courseid === $courseid) {
                return false;
            }
        }

        $task = new \local_dixeo\task\process_file_sync();
        $task->set_custom_data((object) ['courseid' => $courseid]);
        $task->set_next_run_time(time() + $delay);
        \core\task\manager::queue_adhoc_task($task);
        return true;
    }

    /**
     * Order upload items by size, largest first, keeping their keys.
     *
     * Equal sizes keep their order. The final chunk then holds the smallest files.
     *
     * @param array $items Upload items (\stored_file|file_upload_part).
     * @return array
     */
    public function order_largest_first(array $items): array {
        $sizes = array_map(fn($item): int => $this->item_size($item), $items);
        uksort($items, static fn($a, $b): int => $sizes[$b] <=> $sizes[$a]);
        return $items;
    }

    /**
     * Drop files the API does not index.
     *
     * Files larger than {@see self::MAX_FILE_SIZE} and empty files are omitted.
     * Unsupported extensions are already excluded by {@see self::get_module_files()}.
     * SCORM extract parts go through this same size check.
     *
     * @param array $items Upload items (\stored_file|file_upload_part).
     * @return array Items to upload, in the original order and with their original keys.
     */
    public function select_managed_files(array $items): array {
        $managed = [];
        foreach ($items as $key => $item) {
            $reason = $this->ignored_file_reason($item);
            if ($reason === null) {
                $managed[$key] = $item;
                continue;
            }
            debugging(sprintf(
                'local_dixeo: ignoring "%s" (%s)',
                $this->item_filename($item),
                $reason
            ), DEBUG_DEVELOPER);
        }
        return $managed;
    }

    /**
     * Per-file API rejections that fail the course sync.
     *
     * Size, type, empty, and unreadable files are ignored, as is an entry
     * with no machine-readable code. UPLOAD_FAILED is retried on a later sync.
     * Only a code this plugin does not know fails the sync.
     *
     * @param array $failedfiles Entries from a chunk upload failedFiles list.
     * @return array[]
     */
    public function fatal_api_rejections(array $failedfiles): array {
        $fatal = [];
        foreach ($failedfiles as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $code = (string) ($entry['code'] ?? '');
            if (
                $code === ''
                || in_array($code, self::IGNORABLE_REJECTION_CODES, true)
                || in_array($code, self::RETRYABLE_REJECTION_CODES, true)
            ) {
                continue;
            }
            $fatal[] = $entry;
        }
        return $fatal;
    }

    /**
     * Why an upload item is left out of the sync, or null when it should be sent.
     *
     * @param \stored_file|file_upload_part $item
     * @return string|null
     */
    private function ignored_file_reason($item): ?string {
        $size = $this->item_size($item);
        if ($size <= 0) {
            return 'empty';
        }
        if ($size > self::MAX_FILE_SIZE) {
            return 'too large';
        }
        return null;
    }

    /**
     * Split the upload payload into HTTP-friendly batches.
     *
     * A batch is closed as soon as adding the next item would exceed either
     * {@see self::CHUNK_MAX_FILES} files or {@see self::CHUNK_MAX_BYTES}
     * bytes. A single oversized file always gets its own batch — the byte
     * budget is an upper bound per item, not a hard rejection.
     *
     * @param array $items Upload items (\stored_file|file_upload_part).
     * @return array[] Array of batches, each a subset of $items preserving order.
     */
    public function build_chunks(array $items): array {
        $chunks = [];
        foreach ($this->chunk_keys($items) as $keys) {
            $chunk = [];
            foreach ($keys as $key) {
                $chunk[] = $items[$key];
            }
            $chunks[] = $chunk;
        }
        return $chunks;
    }

    /**
     * Keys of each batch built by {@see self::build_chunks()}.
     *
     * @param array $items Upload items (\stored_file|file_upload_part).
     * @return array[] Lists of item keys, in order.
     */
    private function chunk_keys(array $items): array {
        $chunks = [];
        $current = [];
        $currentbytes = 0;

        foreach ($items as $key => $item) {
            $size = $this->item_size($item);
            $currentcount = count($current);
            $wouldexceedcount = $currentcount >= self::CHUNK_MAX_FILES;
            $wouldexceedbytes = $currentcount > 0
                && ($currentbytes + $size) > self::CHUNK_MAX_BYTES;

            if ($wouldexceedcount || $wouldexceedbytes) {
                $chunks[] = $current;
                $current = [];
                $currentbytes = 0;
            }

            $current[] = $key;
            $currentbytes += $size;
        }

        if ($current !== []) {
            $chunks[] = $current;
        }

        return $chunks;
    }

    /**
     * Compute the SHA-256 content hash of every upload item.
     *
     * Stored files are hashed via a streaming handle to keep memory bounded;
     * local upload parts are hashed directly from their on-disk path.
     * The source id lets the API cite the activity a file comes from.
     *
     * @param array $items Upload items.
     * @param int[] $sourceids Course module id of each item, same keys as $items.
     * @return array[] File manifest entries in the same order as $items.
     */
    public function compute_expected_files(array $items, array $sourceids): array {
        $files = [];
        foreach ($items as $i => $item) {
            $files[] = [
                'hash' => $this->hash_item($item),
                'filename' => $this->item_filename($item),
                'sourceId' => (string) $sourceids[$i],
            ];
        }
        return $files;
    }

    /**
     * Byte size of a single upload item.
     *
     * @param \stored_file|file_upload_part $item
     * @return int
     */
    private function item_size($item): int {
        if ($item instanceof \stored_file) {
            return (int) $item->get_filesize();
        }
        if ($item instanceof file_upload_part) {
            $size = @filesize($item->path);
            return $size !== false ? (int) $size : 0;
        }
        return 0;
    }

    /**
     * Logical filename sent to the API for a single upload item.
     *
     * @param \stored_file|file_upload_part $item
     * @return string
     */
    private function item_filename($item): string {
        if ($item instanceof \stored_file) {
            return $item->get_filename();
        }
        if ($item instanceof file_upload_part) {
            return $item->filename;
        }
        throw new \RuntimeException('Unsupported upload item type: ' . get_debug_type($item));
    }

    /**
     * Streaming SHA-256 of a single upload item.
     *
     * @param \stored_file|file_upload_part $item
     * @return string
     */
    private function hash_item($item): string {
        if ($item instanceof \stored_file) {
            $fh = $item->get_content_file_handle();
            if ($fh === false) {
                throw new \RuntimeException('Failed to open stored_file for hashing');
            }
            $ctx = hash_init('sha256');
            hash_update_stream($ctx, $fh);
            fclose($fh);
            return hash_final($ctx);
        }
        if ($item instanceof file_upload_part) {
            $hash = hash_file('sha256', $item->path);
            if ($hash === false) {
                throw new \RuntimeException('Failed to hash file_upload_part: ' . $item->path);
            }
            return $hash;
        }
        throw new \RuntimeException('Unsupported upload item type: ' . get_debug_type($item));
    }

    /**
     * Log one debug line per file the API rejected in the given response.
     *
     * @param array $response Decoded API response for a chunk upload.
     * @return void
     */
    private function log_api_rejections(array $response): void {
        $failed = $this->extract_api_rejections($response);
        if ($failed === []) {
            return;
        }

        foreach ($failed as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            debugging(sprintf(
                'local_dixeo: API rejected "%s" [%s]: %s',
                (string) ($entry['filename'] ?? '(unknown)'),
                (string) ($entry['code'] ?? 'UNKNOWN'),
                (string) ($entry['reason'] ?? '')
            ), DEBUG_DEVELOPER);
        }
    }

    /**
     * Extract failed file entries from a chunk upload API response.
     *
     * @param array $response Decoded API response for a chunk upload.
     * @return array[]
     */
    private function extract_api_rejections(array $response): array {
        $failed = $response['failedFiles'] ?? null;
        if (!is_array($failed) || $failed === []) {
            return [];
        }

        return array_values(array_filter($failed, 'is_array'));
    }

    /**
     * Mark a course as outdated (content changed, sync needed).
     *
     * Sets the sync status to 'outdated' to signal that course content
     * has changed since the last synchronization. Does not override
     * an active sync in progress.
     *
     * @param int $courseid The course ID.
     * @return void
     */
    public function mark_outdated(int $courseid): void {
        if (!$this->dixeo_enabled($courseid)) {
            return;
        }

        $record = $this->repository->get_by_courseid($courseid);

        if ($record === null || !$record->enabled) {
            return;
        }

        // Don't override an active sync.
        if ($record->syncstatus === 'syncing') {
            return;
        }

        $this->repository->update_sync_status($courseid, 'outdated');
    }

    /**
     * Resend the files of every synced course, after the API URL or namespace changed.
     *
     * The new location holds none of the course files, so every enabled course is marked
     * outdated with no file hash, and one adhoc task queues their syncs. No remote call is
     * made here.
     *
     * @return int Number of courses reset.
     */
    public function resend_after_connection_change(): int {
        $count = $this->repository->reset_remote_state();
        if ($count > 0) {
            \core\task\manager::queue_adhoc_task(new \local_dixeo\task\resync_after_connection_change(), true);
        }

        return $count;
    }

    /**
     * Courses whose files a connection change sends again.
     *
     * A course qualifies while it exists, its File Sync row is on, Dixeo is on for it and its File
     * Sync setting is on. The connection warning counts these courses, and the resend task queues
     * a sync for each.
     *
     * @return int[] Course ids, in ascending order.
     */
    public function resend_courseids(): array {
        global $DB;

        $sql = 'SELECT ca.courseid
                  FROM {local_dixeo_course_ai} ca
                  JOIN {course} c ON c.id = ca.courseid
                 WHERE ca.enabled = 1
              ORDER BY ca.courseid';
        $config = new config();
        $courseids = [];
        foreach ($DB->get_fieldset_sql($sql) as $courseid) {
            $context = \context_course::instance((int) $courseid, IGNORE_MISSING);
            if (!$context || !$config->enabled_for($context)) {
                continue;
            }
            if ($config->get('local_dixeo', 'filesync_enabled', $context)->get_value() !== '1') {
                continue;
            }
            $courseids[] = (int) $courseid;
        }
        return $courseids;
    }

    /**
     * Queue a debounced sync for a course.
     *
     * Creates an adhoc task that will execute after a delay, allowing
     * multiple rapid changes to be batched into a single sync.
     *
     * Uses database status check to prevent race conditions between
     * concurrent requests checking for existing tasks.
     *
     * @param int $courseid The course ID.
     * @return void
     */
    public function queue_sync(int $courseid): void {
        if (!$this->dixeo_enabled($courseid) || !$this->is_enabled($courseid)) {
            return;
        }

        // Check current status - if already syncing, skip to avoid duplicate work.
        $record = $this->repository->get_by_courseid($courseid);
        if ($record !== null && $record->syncstatus === 'syncing') {
            return;
        }

        // Check for existing pending task.
        // Note: This check has a small race window, but the status check above
        // prevents the more common duplicate sync scenario.
        $existingtasks = \core\task\manager::get_adhoc_tasks('\\local_dixeo\\task\\process_file_sync');
        foreach ($existingtasks as $task) {
            $data = $task->get_custom_data();
            if (isset($data->courseid) && (int) $data->courseid === $courseid) {
                // Task already queued for this course - skip.
                return;
            }
        }

        // Create new adhoc task with delay.
        // The 'true' parameter ensures only one task per course is queued.
        $task = new \local_dixeo\task\process_file_sync();
        $task->set_custom_data((object) ['courseid' => $courseid]);
        $task->set_next_run_time(time() + self::DEBOUNCE_DELAY);

        \core\task\manager::queue_adhoc_task($task, true);
    }

    /**
     * Collect all syncable files from a course.
     *
     * Iterates through resource and folder modules, extracting files
     * with supported extensions. SCORM extracts are not included here
     * (they are built during {@see trigger_sync()} when the manifest hash changes).
     *
     * @param int $courseid The course ID.
     * @return array Array of stored_file objects.
     */
    public function collect_course_files(int $courseid): array {
        $modinfo = get_fast_modinfo($courseid);
        $files = [];
        $fs = get_file_storage();

        foreach ($modinfo->get_cms() as $cm) {
            if (!in_array($cm->modname, self::FILE_MODULE_TYPES, true)) {
                continue;
            }

            if (!$cm->visible) {
                continue;
            }

            $context = \context_module::instance($cm->id);
            $modulefiles = $this->get_module_files($cm->modname, $context, $fs);
            $files = array_merge($files, $modulefiles);
        }

        return $files;
    }

    /**
     * Compute manifest hash from resource/folder files and SCORM package content hashes (no extraction).
     *
     * @param int $courseid The course ID.
     * @return string SHA-256 hex digest.
     */
    private function compute_sync_manifest_hash(int $courseid): string {
        $lines = $this->collect_sync_manifest_lines($courseid);
        sort($lines, SORT_STRING);

        return hash('sha256', implode("\n", $lines));
    }

    /**
     * Sorted manifest lines for hashing.
     *
     * @param int $courseid The course ID.
     * @return string[]
     */
    private function collect_sync_manifest_lines(int $courseid): array {
        $modinfo = get_fast_modinfo($courseid);
        $fs = get_file_storage();
        $lines = [];

        foreach ($modinfo->get_cms() as $cm) {
            if (in_array($cm->modname, self::FILE_MODULE_TYPES, true)) {
                if (!$cm->visible) {
                    continue;
                }
                $context = \context_module::instance($cm->id);
                $modulefiles = $this->get_module_files($cm->modname, $context, $fs);
                foreach ($modulefiles as $file) {
                    $lines[] = 'cm' . $cm->id . '|' . $file->get_contenthash() . '|' . $file->get_filename();
                }
            } else if ($cm->modname === 'scorm') {
                if (!$cm->visible) {
                    continue;
                }
                $package = $this->scormextract->get_package_file($cm);
                if ($package) {
                    $lines[] = 'cm' . $cm->id . '|scorm|' . $package->get_contenthash();
                }
            }
        }

        return $lines;
    }

    /**
     * Build upload payload: resource/folder stored_files plus SCORM text extracts.
     *
     * Empty SCORM extracts are omitted; debugging() records the skip (see scorm_vector_extract_service).
     *
     * @param int $courseid The course ID.
     * @return array [\stored_file|file_upload_part[], int[]] Items and the cmid of each item.
     */
    private function collect_upload_payload(int $courseid): array {
        $modinfo = get_fast_modinfo($courseid);
        $fs = get_file_storage();
        $payload = [];
        $sourceids = [];

        foreach ($modinfo->get_cms() as $cm) {
            if (in_array($cm->modname, self::FILE_MODULE_TYPES, true)) {
                if (!$cm->visible) {
                    continue;
                }
                $context = \context_module::instance($cm->id);
                $modulefiles = $this->get_module_files($cm->modname, $context, $fs);
                foreach ($modulefiles as $file) {
                    $payload[] = $file;
                    $sourceids[] = (int) $cm->id;
                }
            } else if ($cm->modname === 'scorm') {
                if (!$cm->visible) {
                    continue;
                }
                $part = $this->scormextract->try_build_upload_part($cm);
                if ($part !== null) {
                    $payload[] = $part;
                    $sourceids[] = (int) $cm->id;
                }
            }
        }

        return [$payload, $sourceids];
    }

    /**
     * Poll the API for current sync status and update local record.
     *
     * @param int $courseid The course ID.
     * @return \stdClass Updated status object.
     */
    public function poll_status(int $courseid): \stdClass {
        if (!$this->client->is_configured()) {
            return $this->get_status($courseid);
        }

        $apistatus = $this->fetch_remote_sync_status($courseid);
        if ($apistatus !== null) {
            $apiprogress = $apistatus['progress'] ?? null;

            $progress = [
                'filestotal' => is_array($apiprogress) && isset($apiprogress['filesTotal'])
                    ? (int) $apiprogress['filesTotal']
                    : (int) ($apistatus['fileCount'] ?? 0),
                'filescompleted' => is_array($apiprogress) && isset($apiprogress['filesCompleted'])
                    ? (int) $apiprogress['filesCompleted']
                    : (int) ($apistatus['syncedCount'] ?? 0),
                'progresspercent' => is_array($apiprogress) && isset($apiprogress['percent'])
                    ? (int) $apiprogress['percent']
                    : 0,
            ];

            $status = $apistatus['status'] ?? 'none';
            $this->repository->update_sync_status($courseid, $status, $progress);
        }

        return $this->get_status($courseid);
    }

    /**
     * Fetch remote sync status, or null when the API is unavailable.
     *
     * @param int $courseid The course ID.
     * @return array|null Decoded API status payload.
     */
    private function fetch_remote_sync_status(int $courseid): ?array {
        try {
            return $this->client->get_files_status((string) $courseid);
        } catch (api_exception $e) {
            return null;
        }
    }

    /**
     * Remote file list, or null when the list must show local state only.
     *
     * The API is called only when Dixeo is on for the course, the client is configured
     * and the course has a file sync row. The call has short timeouts so that the course
     * modal stays responsive when the API is slow, and any failure yields null.
     *
     * @param int $courseid The course ID.
     * @return array|null
     */
    private function fetch_remote_file_list(int $courseid): ?array {
        if (!$this->dixeo_enabled($courseid) || !$this->client->is_configured()) {
            return null;
        }
        if ($this->repository->get_by_courseid($courseid) === null) {
            return null;
        }

        try {
            $response = $this->client->with_timeouts(10, 5)->list_files((string) $courseid);
        } catch (\Throwable $e) {
            return null;
        }

        return is_array($response) ? $response : null;
    }

    /**
     * Index remote files by filename.
     *
     * Null means the payload was missing or not a file list. An empty array
     * means the API returned no files.
     *
     * @param array|null $response Decoded file-list payload.
     * @return array|null Filename to remote entry.
     */
    private function index_remote_files(?array $response): ?array {
        $entries = $this->remote_file_entries($response);
        if ($entries === null) {
            return null;
        }

        $indexed = [];
        foreach ($entries as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $filename = '';
            if (isset($entry['fileName']) && is_string($entry['fileName'])) {
                $filename = $entry['fileName'];
            } else if (isset($entry['filename']) && is_string($entry['filename'])) {
                $filename = $entry['filename'];
            }
            if ($filename === '') {
                continue;
            }
            if (!isset($indexed[$filename]) || $this->remote_entry_failed($entry)) {
                $indexed[$filename] = $entry;
            }
        }
        return $indexed;
    }

    /**
     * File entries from a bare list or a member collection.
     *
     * @param array|null $response Decoded file-list payload.
     * @return array|null Null when the shape is not a file list.
     */
    private function remote_file_entries(?array $response): ?array {
        if ($response === null) {
            return null;
        }
        if (array_is_list($response)) {
            return $response;
        }
        foreach (['hydra:member', 'member'] as $key) {
            if (isset($response[$key]) && is_array($response[$key]) && array_is_list($response[$key])) {
                return $response[$key];
            }
        }
        return null;
    }

    /**
     * Whether a remote file entry reports a failure.
     *
     * The message text is not used. Production may omit it, and the new API
     * may replace it with a generic sentence.
     *
     * @param array $entry One remote file.
     * @return bool
     */
    private function remote_entry_failed(array $entry): bool {
        $status = strtolower((string) ($entry['status'] ?? ''));
        if ($status === 'error' || $status === 'failed') {
            return true;
        }
        return isset($entry['errorMessage']) && is_string($entry['errorMessage']) && $entry['errorMessage'] !== '';
    }

    /**
     * Whether a remote file entry is known to be indexed.
     *
     * @param array $entry One remote file.
     * @return bool
     */
    private function remote_entry_synced(array $entry): bool {
        if ($this->remote_entry_failed($entry)) {
            return false;
        }
        $status = strtolower((string) ($entry['status'] ?? ''));
        return in_array($status, ['uploaded', 'completed', 'synchronized'], true);
    }

    /**
     * Whether a file with no remote result should show the spinner.
     *
     * A course that is outdated or syncing spins every unconfirmed file.
     * Otherwise a file spins until a sync that started after it changed has finished.
     * A file with no modification time has no age, so only the course status applies.
     *
     * @param int $modified File modification time, or 0 when unknown.
     * @param string $syncstatus Course sync status.
     * @param int $lastsyncstarted Start of the latest sync, or 0 when none has started.
     * @param int $lastsynccompleted End of the latest completed sync, or 0 when none has finished.
     * @return bool
     */
    private function unconfirmed_file_is_syncing(
        int $modified,
        string $syncstatus,
        int $lastsyncstarted,
        int $lastsynccompleted
    ): bool {
        if ($syncstatus === 'outdated' || $syncstatus === 'syncing') {
            return true;
        }
        if ($modified <= 0) {
            return false;
        }
        $covered = $lastsyncstarted > $modified && $lastsynccompleted >= $lastsyncstarted;
        return !$covered;
    }

    /**
     * One status-tab row.
     *
     * A managed row skips the extension and size checks. SCORM packages use that
     * so the zip is listed, while remotefilename selects the uploaded extract.
     * A confirmed remote row keeps its check or cross. A file with no result yet
     * stays syncing until a sync that started after the file changed has finished.
     *
     * @param array $file Local descriptor with filename, size, optional modified, remotefilename, and managed.
     * @param array|null $remote Remote files indexed by filename, or null when unavailable.
     * @param string $syncstatus Course sync status.
     * @param int $lastsyncstarted Start of the latest sync, or 0 when none has started.
     * @param int $lastsynccompleted End of the latest completed sync, or 0 when none has finished.
     * @param string[] $skipped Reason of each file the last sync left out, by upload filename.
     * @return array
     */
    private function classify_one_status_file(
        array $file,
        ?array $remote,
        string $syncstatus,
        int $lastsyncstarted = 0,
        int $lastsynccompleted = 0,
        array $skipped = []
    ): array {
        $filename = (string) $file['filename'];
        $size = (int) ($file['size'] ?? 0);
        $remotename = (string) ($file['remotefilename'] ?? '');
        if ($remotename === '') {
            $remotename = $filename;
        }
        if (empty($file['managed'])) {
            $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $supported = in_array($extension, self::SUPPORTED_EXTENSIONS, true);
            if ($size <= 0) {
                return [
                    'filename' => $filename,
                    'state' => 'problem',
                    'reason' => 'empty',
                ];
            }
            if (!$supported) {
                return [
                    'filename' => $filename,
                    'state' => 'problem',
                    'reason' => 'unsupported',
                ];
            }
            if ($size > self::MAX_FILE_SIZE) {
                return [
                    'filename' => $filename,
                    'state' => 'problem',
                    'reason' => 'toolarge',
                ];
            }
        }

        if (isset($skipped[$remotename])) {
            return [
                'filename' => $filename,
                'state' => 'problem',
                'reason' => (string) $skipped[$remotename],
            ];
        }

        $entry = is_array($remote) ? ($remote[$remotename] ?? null) : null;
        if (is_array($entry) && $this->remote_entry_failed($entry)) {
            return [
                'filename' => $filename,
                'state' => 'problem',
                'reason' => 'error',
            ];
        }
        if (is_array($entry) && $this->remote_entry_synced($entry)) {
            return [
                'filename' => $filename,
                'state' => 'synced',
                'reason' => '',
            ];
        }
        $modified = (int) ($file['modified'] ?? 0);
        if ($this->unconfirmed_file_is_syncing($modified, $syncstatus, $lastsyncstarted, $lastsynccompleted)) {
            return [
                'filename' => $filename,
                'state' => 'syncing',
                'reason' => '',
            ];
        }
        return [
            'filename' => $filename,
            'state' => 'synced',
            'reason' => '',
        ];
    }

    /**
     * Filename and size of every visible resource, folder, and SCORM package.
     *
     * @param int $courseid The course ID.
     * @return array[]
     */
    private function collect_status_file_descriptors(int $courseid): array {
        $modinfo = get_fast_modinfo($courseid);
        $fs = get_file_storage();
        $files = [];

        foreach ($modinfo->get_cms() as $cm) {
            if (!$cm->visible) {
                continue;
            }
            if (in_array($cm->modname, self::FILE_MODULE_TYPES, true)) {
                $context = \context_module::instance($cm->id);
                foreach ($this->list_module_files($cm->modname, $context, $fs) as $file) {
                    $files[] = [
                        'filename' => $file->get_filename(),
                        'size' => (int) $file->get_filesize(),
                        'modified' => (int) $file->get_timemodified(),
                    ];
                }
                continue;
            }
            if ($cm->modname !== 'scorm') {
                continue;
            }
            $package = $this->scormextract->get_package_file($cm);
            if ($package === null) {
                continue;
            }
            $extension = strtolower(pathinfo($package->get_filename(), PATHINFO_EXTENSION));
            if ($extension !== 'zip' && $extension !== 'pif') {
                continue;
            }
            $files[] = [
                'filename' => $package->get_filename(),
                'size' => (int) $package->get_filesize(),
                'modified' => (int) $package->get_timemodified(),
                'remotefilename' => scorm_vector_extract_service::UPLOAD_FILENAME_PREFIX . $cm->id . '.txt',
                'managed' => true,
            ];
        }

        return $files;
    }

    /**
     * Match the operational enabled flag to the stored course setting.
     *
     * On creates the operational row. Off updates an existing row and does not create one,
     * and does not delete files. A plain pause event is recorded when this call is not
     * inside {@see self::write_filesync_setting()}, which records its own event.
     *
     * @param int $courseid The course ID.
     * @param int $userid The user recorded on the operational row.
     * @param bool $enabled Whether file sync is on.
     * @return void
     */
    public function apply_course_filesync(int $courseid, int $userid, bool $enabled): void {
        if ($courseid <= SITEID) {
            return;
        }
        if ($enabled) {
            if ($userid <= 0) {
                $admin = get_admin();
                $userid = $admin ? (int) $admin->id : 0;
            }
            if ($userid <= 0) {
                return;
            }
            $this->store_enabled($courseid, $userid);
            return;
        }

        $record = $this->repository->get_by_courseid($courseid);
        if ($record === null) {
            return;
        }
        $wasenabled = (bool) $record->enabled;
        $this->repository->set_enabled($courseid, false, $userid > 0 ? $userid : 0);
        if ($wasenabled && !self::$deferfilesyncevent) {
            file_sync_disabled::create_for_course(
                $courseid,
                $userid,
                (int) $record->id,
                false,
                'not_requested'
            )->trigger();
        }
    }

    /**
     * Store the course file sync setting without the course-update capability check.
     *
     * The setting observer applies the operational flag. While this write is in progress
     * that observer does not also record a pause event.
     *
     * @param int $courseid The course ID.
     * @param string $value Stored bool, "1" or "0".
     * @return void
     */
    private function write_filesync_setting(int $courseid, string $value): void {
        if ($courseid <= SITEID) {
            return;
        }
        self::$deferfilesyncevent = true;
        try {
            (new config())->set(
                'local_dixeo',
                'filesync_enabled',
                \context_course::instance($courseid),
                $value === '1' ? '1' : '0',
                false
            );
        } finally {
            self::$deferfilesyncevent = false;
        }
    }

    /**
     * Write the enabled row and emit the enabled event when it newly turns on.
     *
     * The pending-deletion check here is a cheap pre-check; the repository write is the guarantee,
     * and no event is emitted when a concurrent deletion keeps the row off.
     *
     * @param int $courseid The course ID.
     * @param int $userid The user recorded as enabling sync.
     * @return void
     */
    private function store_enabled(int $courseid, int $userid): void {
        if ($this->is_pending_deletion($courseid)) {
            return;
        }

        $wasenabled = $this->is_enabled($courseid);

        if ($this->repository->get_by_courseid($courseid) === null) {
            $this->repository->create($courseid, $userid);
        }

        $nowenabled = $this->repository->set_enabled($courseid, true, $userid);

        if (!$wasenabled && $nowenabled) {
            $record = $this->repository->get_by_courseid($courseid);
            if ($record !== null) {
                file_sync_enabled::create_for_course($courseid, $userid, (int) $record->id)->trigger();
            }
        }
    }

    /**
     * Whether the Dixeo master switch allows file sync in this course.
     *
     * Off at the Dixeo layer, or off on this course, stops every sync entry point.
     *
     * @param int $courseid The course ID.
     * @return bool
     */
    private function dixeo_enabled(int $courseid): bool {
        if ($courseid <= SITEID) {
            return false;
        }

        try {
            $context = \context_course::instance($courseid);
        } catch (\Throwable $e) {
            return false;
        }

        return (new config())->enabled_for($context);
    }

    /**
     * Whether the user may enable or trigger outbound file sync in a course.
     *
     * @param int $courseid Course id.
     * @param int $userid User id.
     * @return bool
     */
    private function user_can_sync_files_in_course(int $courseid, int $userid): bool {
        if ($courseid <= SITEID || $userid <= 0) {
            return false;
        }

        try {
            $context = \context_course::instance($courseid);
            return has_capability('local/dixeo:syncfiles', $context, $userid);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Get files from a specific module.
     *
     * @param string $modname The module type (resource, folder).
     * @param \context_module $context The module context.
     * @param \file_storage $fs The file storage instance.
     * @return array Array of stored_file objects.
     */
    private function get_module_files(string $modname, \context_module $context, \file_storage $fs): array {
        $files = [];
        foreach ($this->list_module_files($modname, $context, $fs) as $file) {
            $extension = strtolower(pathinfo($file->get_filename(), PATHINFO_EXTENSION));
            if (in_array($extension, self::SUPPORTED_EXTENSIONS, true)) {
                $files[] = $file;
            }
        }
        return $files;
    }

    /**
     * Every non-directory file in a resource or folder.
     *
     * Includes types and sizes the sync does not upload. Callers that build
     * an upload payload still filter through {@see self::get_module_files()}.
     *
     * @param string $modname The module type (resource, folder).
     * @param \context_module $context The module context.
     * @param \file_storage $fs The file storage instance.
     * @return \stored_file[]
     */
    private function list_module_files(string $modname, \context_module $context, \file_storage $fs): array {
        if ($modname !== 'resource' && $modname !== 'folder') {
            return [];
        }

        $areafiles = $fs->get_area_files($context->id, 'mod_' . $modname, 'content', 0, 'sortorder', false);
        $files = [];
        foreach ($areafiles as $file) {
            if ($file->is_directory()) {
                continue;
            }
            $files[] = $file;
        }
        return $files;
    }
}
