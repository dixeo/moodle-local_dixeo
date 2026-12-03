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
 * Service for AI tutor operations.
 *
 * Handles message submission and conversation retrieval for the tutor block.
 * All API communication goes through job_service and client from local_dixeo.
 *
 * @package    local_dixeo
 * @copyright  2025 Edunao SAS (contact@edunao.com)
 * @author     Pierre FACQ <pierre.facq@edunao.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_dixeo\service;

use local_dixeo\api\client;
use local_dixeo\api\exception\api_exception;
use local_dixeo\context\context_builder_factory;
use local_dixeo\dto\job_binding_metadata;
use local_dixeo\dto\operation_result;
use local_dixeo\dto\tutor_message;
use local_dixeo\exception\job_quota_exceeded_exception;
use local_dixeo\external\service_factory;
use local_dixeo\service\tutor_usage_recorder;

/**
 * Service for tutor message operations.
 */
class tutor_service {
    /** @var int Page size requested when walking the conversation and message endpoints. */
    private const PAGE_SIZE = 100;

    /** @var job_service The job service for submitting messages. */
    private job_service $jobservice;

    /** @var client The API client for direct GET requests. */
    private client $client;

    /** @var string|null The namespace for API requests. */
    private ?string $namespace;

    /**
     * Constructor.
     *
     * @param job_service|null $jobservice Optional job service instance.
     * @param client|null $client Optional API client instance.
     */
    public function __construct(?job_service $jobservice = null, ?client $client = null) {
        $this->jobservice = $jobservice ?? new job_service();
        $this->client = $client ?? $this->jobservice->get_client();
        global $CFG;
        require_once($CFG->dirroot . '/local/dixeo/lib.php');
        $this->namespace = \local_dixeo_get_configured_namespace();
    }

    /**
     * Submit a tutor message (user, assistant, or system).
     *
     * A file sync problem never stops the message: it is logged and the tutor
     * answers from the files already indexed.
     *
     * @param int $courseid The course ID.
     * @param int $userid The user ID.
     * @param tutor_message $message Unified message DTO.
     * @param string $mode Tutor interaction mode.
     * @param int $cmid Optional course module id for usage analytics.
     * @return operation_result Pending operation result with jobid.
     * @throws api_exception If the API request fails.
     * @throws job_quota_exceeded_exception When the learner used up the tutor turns for the course.
     */
    public function submit(
        int $courseid,
        int $userid,
        tutor_message $message,
        string $mode = tutor_message::MODE_NORMAL,
        int $cmid = 0
    ): operation_result {
        try {
            service_factory::get_file_sync_service()->ensure_enabled_and_synchronized($courseid, $userid);
        } catch (\Throwable $e) {
            // The tutor answers from what is already indexed. The course status keeps the sync error.
            debugging('local_dixeo: file sync before a tutor message failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
        $message->validate();

        $payload = $this->build_submit_payload($courseid, $userid, $message, $mode);
        $cmid = tutor_usage_recorder::sanitize_cmid($courseid, $cmid);

        $result = $this->jobservice->submit_job(
            '/v1/tutor/messages',
            $payload,
            'block_dixeo_tutor',
            job_binding_metadata::for_course($courseid),
            quota: tutor_limits::turns()
        );

        (new tutor_usage_recorder())->record_message($userid, $courseid, $mode, $cmid);

        return $result;
    }

    /**
     * Store a message in the conversation without asking the tutor to reply: a system event for
     * its next turn, or a notice the learner already saw from it.
     *
     * There is no AI call and no job, so no file sync, job binding or usage record either.
     *
     * @param int $courseid The course ID.
     * @param int $userid The user ID.
     * @param tutor_message $message A message that requires no response.
     * @param string|null $idempotencykey Key reused on retries so the message is stored once.
     * @throws api_exception If the API request fails.
     */
    public function add_message(int $courseid, int $userid, tutor_message $message, ?string $idempotencykey = null): void {
        if ($message->requireresponse) {
            throw new \coding_exception('add_message() stores messages that require no response; use submit().');
        }
        $message->validate();

        $this->client->post(
            '/v1/tutor/messages',
            $this->build_submit_payload($courseid, $userid, $message, tutor_message::MODE_NORMAL),
            $idempotencykey
        );
    }

    /**
     * Get conversation history from the API.
     *
     * @param int $courseid The course ID.
     * @param int $userid The user ID.
     * @param string $sinceid Optional message ID cursor for newer messages (delta).
     * @param int $limit Maximum number of messages to return per request.
     * @param int $offset Skip that many messages, counted from the newest when no cursor is supplied.
     * @return array Array of message objects with id, role, content, time keys, and sources when cited.
     * @throws api_exception If the API request fails.
     */
    public function get_conversation(
        int $courseid,
        int $userid,
        string $sinceid = '',
        int $limit = 50,
        int $offset = 0
    ): array {
        $limit = max(1, $limit);
        $offset = max(0, $offset);

        return $this->map_raw_messages(
            $this->request_messages($courseid, $userid, $sinceid, $limit, $offset),
            $courseid
        );
    }

    /**
     * List the conversations the API holds, restricted to the configured namespace.
     *
     * Backs the Moodle privacy API: enumerating conversations tells a privacy provider
     * which courses hold data for a user, and which users hold data in a course.
     * At least one filter must be supplied.
     *
     * @param int|null $courseid Restrict to one course, or null for every course.
     * @param int|null $userid Restrict to one user, or null for every user.
     * @return array List of ['courseid' => int, 'userid' => int].
     * @throws api_exception If the API request fails.
     * @throws \coding_exception If no filter is supplied.
     */
    public function list_conversations(?int $courseid = null, ?int $userid = null): array {
        $filters = $this->conversation_filters($courseid, $userid);
        $conversations = [];
        $seen = [];
        $offset = 0;

        // The API is free to serve fewer rows than asked, so advance by what it actually
        // returned. Conversations are unique per course and user within a namespace, so a
        // page holding none we have not seen means the walk stopped progressing (a server
        // ignoring offset, say) and no later page would progress either.
        do {
            $page = $this->client->get('/v1/tutor/conversations', $filters + [
                'limit' => self::PAGE_SIZE,
                'offset' => $offset,
            ]);

            $before = count($conversations);
            foreach ($page as $conversation) {
                $entry = [
                    'courseid' => (int) ($conversation['courseId'] ?? 0),
                    'userid' => (int) ($conversation['userId'] ?? 0),
                ];

                $key = $entry['courseid'] . '|' . $entry['userid'];
                if (isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;
                $conversations[] = $entry;
            }

            $offset += count($page);
        } while (count($conversations) > $before);

        return $conversations;
    }

    /**
     * Fetch every message of a conversation, following the API pagination.
     *
     * {@see self::get_conversation()} returns a single page; privacy exports must be
     * complete, so this walks the whole history.
     *
     * Without a cursor the API returns the newest page first, so the walk climbs back
     * through the history by offset and prepends each page: a growing offset reaches
     * older messages, and every page is already chronological internally.
     *
     * @param int $courseid The course ID.
     * @param int $userid The user ID.
     * @return array Messages with id, role, content and time keys, oldest first.
     * @throws api_exception If the API request fails.
     */
    public function export_conversation(int $courseid, int $userid): array {
        $messages = [];
        $seen = [];
        $offset = 0;

        do {
            $page = $this->get_conversation($courseid, $userid, '', self::PAGE_SIZE, $offset);
            $offset += count($page);

            // Writes landing mid-export shift the offsets and can repeat a message across
            // two pages; drop the repeats rather than risk dropping a message.
            $older = [];
            foreach ($page as $message) {
                $id = (string) $message['id'];
                if (isset($seen[$id])) {
                    continue;
                }

                $seen[$id] = true;
                $older[] = $message;
            }

            $messages = array_merge($older, $messages);

            // A page holding nothing new means the walk stopped progressing (a server
            // ignoring offset, say); no later page would progress either.
        } while ($older !== []);

        return $messages;
    }

    /**
     * Erase conversations, both the local API records and the remote AI provider copy.
     *
     * Backs the Moodle privacy API erasure path. At least one filter must be supplied.
     *
     * @param int|null $courseid Restrict to one course, or null for every course.
     * @param int|null $userid Restrict to one user, or null for every user.
     * @return int Number of conversations deleted.
     * @throws api_exception If the API request fails.
     * @throws \coding_exception If no filter is supplied.
     */
    public function delete_conversations(?int $courseid = null, ?int $userid = null): int {
        $response = $this->client->delete(
            '/v1/tutor/conversations',
            $this->conversation_filters($courseid, $userid)
        );

        return (int) ($response['deleted'] ?? 0);
    }

    /**
     * Request messages.
     * @param int $courseid
     * @param int $userid
     * @param string $sinceid
     * @param int $limit
     * @param int $offset
     * @return array
     * @throws api_exception
     */
    private function request_messages(
        int $courseid,
        int $userid,
        string $sinceid,
        int $limit,
        int $offset = 0
    ): array {
        $params = [
            'courseId' => (string) $courseid,
            'userId' => (string) $userid,
            'namespace' => $this->namespace,
            'limit' => $limit,
        ];

        if ($sinceid !== '') {
            $params['sinceId'] = $sinceid;
        }

        if ($offset > 0) {
            $params['offset'] = $offset;
        }

        $response = $this->client->get('/v1/tutor/messages', $params);
        $rawmessages = $response['messages'] ?? $response;

        return is_array($rawmessages) ? $rawmessages : [];
    }

    /**
     * Map raw messages.
     * @param array $rawmessages
     * @param int $courseid Course the conversation belongs to, for source resolution.
     * @return array
     */
    private function map_raw_messages(array $rawmessages, int $courseid): array {
        $messages = [];

        foreach ($rawmessages as $msg) {
            if (!is_array($msg)) {
                continue;
            }

            $role = tutor_message::normalize_role((string) ($msg['role'] ?? 'user'));
            $content = (string) ($msg['content'] ?? '');
            $instructions = isset($msg['instructions']) ? (string) $msg['instructions'] : null;

            $normalized = [
                'id' => $msg['id'] ?? '',
                'role' => $role,
                'content' => $content,
                'time' => isset($msg['createdAt']) ? self::parse_iso_timestamp($msg['createdAt']) : 0,
            ];

            $context = self::passthrough_context($msg['context'] ?? null, $role);
            if ($context !== null) {
                $normalized['context'] = $context;
            }
            if ($instructions !== null && $instructions !== '') {
                $normalized['instructions'] = $instructions;
            }
            if (!empty($msg['sources']) && is_array($msg['sources'])) {
                $normalized['sources'] = self::resolve_sources($msg['sources'], $courseid);
            }

            $messages[] = $normalized;
        }

        return $messages;
    }

    /**
     * Resolve the API source references to activities the current user can see.
     *
     * Resolved at read time so renames show; hidden or restricted activities resolve
     * to null so their names never leak. Keys follow the API list, which the
     * {{cite:N}} placeholders of the content index from 1.
     *
     * @param array $rawsources API rows with sourceId (cmid), file (null when cited from the course context) and pages.
     * @param int $courseid The course ID.
     * @return array List of null or ['cmid', 'name', 'url', 'iconurl', 'file' => ?string, 'pages' => int[]].
     */
    private static function resolve_sources(array $rawsources, int $courseid): array {
        $cms = get_fast_modinfo($courseid)->get_cms();
        $sources = [];

        foreach (array_values($rawsources) as $i => $raw) {
            $cmid = is_array($raw) ? (int) ($raw['sourceId'] ?? 0) : 0;
            $cm = $cms[$cmid] ?? null;
            if ($cm === null || !$cm->uservisible || $cm->url === null) {
                $sources[$i] = null;
                continue;
            }

            $file = (string) ($raw['file'] ?? '');
            $pages = is_array($raw['pages'] ?? null) ? array_map('intval', $raw['pages']) : [];
            $pages = array_filter(array_unique($pages), fn(int $page): bool => $page > 0);
            sort($pages);

            $sources[$i] = [
                'cmid' => $cmid,
                'name' => $cm->get_formatted_name(['escape' => false]),
                'url' => $cm->url->out(false),
                'iconurl' => $cm->get_icon_url()->out(false),
                'file' => $file !== '' ? $file : null,
                'pages' => $file !== '' ? $pages : [],
            ];
        }

        return $sources;
    }

    /**
     * Build the query filters shared by the conversation list and delete endpoints.
     *
     * The namespace is always sent and always cast to a string: http_build_query drops
     * null values, and an absent namespace makes the API match every namespace, so a
     * deletion issued by one site would reach conversations belonging to another site
     * sharing the same tenant.
     *
     * @param int|null $courseid Restrict to one course, or null for every course.
     * @param int|null $userid Restrict to one user, or null for every user.
     * @return array Query parameters for the API request.
     * @throws \coding_exception If no filter is supplied.
     */
    private function conversation_filters(?int $courseid, ?int $userid): array {
        if ($courseid === null && $userid === null) {
            throw new \coding_exception('At least one of courseid or userid must be supplied.');
        }

        $filters = ['namespace' => (string) $this->namespace];

        if ($courseid !== null) {
            $filters['courseId'] = (string) $courseid;
        }
        if ($userid !== null) {
            $filters['userId'] = (string) $userid;
        }

        return $filters;
    }

    /**
     * Build submit payload.
     * @param int $courseid
     * @param int $userid
     * @param tutor_message $message
     * @param string $mode
     * @return array
     */
    private function build_submit_payload(
        int $courseid,
        int $userid,
        tutor_message $message,
        string $mode
    ): array {
        $payload = [
            'courseId' => (string) $courseid,
            'userId' => (string) $userid,
            'namespace' => $this->namespace,
            'mode' => tutor_message::normalize_mode($mode),
            'role' => $message->role,
            'context' => $message->context,
            'message' => $this->resolve_wire_message($message),
        ];

        $instructions = $this->resolve_instructions($courseid, $message);
        if (
            ($instructions === null || trim($instructions) === '')
            && $message->role === tutor_message::ROLE_SYSTEM
            && trim($message->message) !== ''
        ) {
            $instructions = $message->message;
        }
        $payload['instructions'] = $instructions ?? '';

        if ($message->role !== tutor_message::ROLE_USER) {
            $payload['requireResponse'] = $message->requireresponse;
        }

        return $payload;
    }

    /**
     * Resolve course-structure markdown (and any leftover client brief) for the wire.
     * @param int $courseid
     * @param tutor_message $message
     * @return string|null
     */
    private function resolve_instructions(int $courseid, tutor_message $message): ?string {
        $brief = ($message->instructions !== null && trim($message->instructions) !== '')
            ? trim($message->instructions)
            : '';

        if (!$message->requireresponse) {
            return $brief !== '' ? $brief : null;
        }

        if ($this->needs_course_structure_in_instructions($message)) {
            $coursecontext = trim($this->build_instructions($courseid));
            if ($coursecontext === '') {
                return $brief !== '' ? $brief : null;
            }
            if ($brief === '') {
                return $coursecontext;
            }
            return $coursecontext . "\n\n" . $brief;
        }

        if ($brief !== '') {
            return $brief;
        }

        if (
            $message->role === tutor_message::ROLE_USER
            || $message->role === tutor_message::ROLE_ASSISTANT
        ) {
            return $this->build_instructions($courseid);
        }

        return null;
    }

    /**
     * Whether system instructions must be paired with course structure markdown.
     *
     * @param tutor_message $message
     * @return bool
     */
    private function needs_course_structure_in_instructions(tutor_message $message): bool {
        return $message->role === tutor_message::ROLE_SYSTEM && $message->requireresponse;
    }

    /**
     * Message text sent on the wire. Proactive system rows stay empty in the DTO but the
     * remote API requires a non-empty string; those rows are hidden in the tutor UI anyway.
     *
     * @param tutor_message $message
     * @return string
     */
    private function resolve_wire_message(tutor_message $message): string {
        $text = $message->message;
        if ($message->role === tutor_message::ROLE_SYSTEM && trim($text) === '') {
            $instructions = $message->instructions ?? '';
        }

        return $text;
    }

    /**
     * Normalize API context to an object (JSON string or legacy plain string).
     *
     * @param mixed $context
     * @param string $role Message role for legacy plain-string wrapping.
     * @return array|null
     */
    private static function passthrough_context(mixed $context, string $role): ?array {
        if (is_array($context) && $context !== []) {
            return tutor_context_cleaner::clean($context);
        }

        if (!is_string($context) || trim($context) === '') {
            return null;
        }

        $decoded = json_decode($context, true);
        if (is_array($decoded)) {
            return tutor_context_cleaner::clean($decoded);
        }

        $trimmed = trim($context);
        $role = tutor_message::normalize_role($role);
        if ($role === tutor_message::ROLE_SYSTEM) {
            return ['body' => $trimmed];
        }

        return ['url' => $trimmed];
    }

    /**
     * Build course context markdown for tutor instructions.
     *
     * @param int $courseid The course ID.
     * @return string The complete instruction string.
     */
    private function build_instructions(int $courseid): string {
        return context_builder_factory::course($courseid, null, 'assessment')->with_activity_refs()->build();
    }

    /**
     * Parse an ISO-8601 timestamp to a Unix timestamp.
     *
     * @param string|int $timestamp The timestamp value.
     * @return int Unix timestamp.
     */
    private static function parse_iso_timestamp(string|int $timestamp): int {
        if (is_int($timestamp)) {
            // Values above ~year 2286 in seconds are likely milliseconds.
            if ($timestamp > 9999999999) {
                return (int) floor($timestamp / 1000);
            }
            return $timestamp;
        }

        $parsed = strtotime($timestamp);
        return $parsed !== false ? $parsed : 0;
    }
}
