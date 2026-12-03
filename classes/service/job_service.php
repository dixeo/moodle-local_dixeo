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
 * Service for managing AI job operations.
 *
 * Handles job submission, status polling, and cancellation for
 * async AI operations via the Dixeo API. Newly created jobs are bound
 * locally to course/user for subsequent access checks.
 *
 * @package    local_dixeo
 * @copyright  2025 Edunao SAS (contact@edunao.com)
 * @author     Pierre FACQ <pierre.facq@edunao.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_dixeo\service;

use local_dixeo\api\client;
use local_dixeo\api\job_poller;
use local_dixeo\api\polling_config;
use local_dixeo\api\exception\api_exception;
use local_dixeo\dto\operation_result;
use local_dixeo\dto\job_status;
use local_dixeo\dto\job_binding_metadata;
use local_dixeo\dto\job_quota;
use local_dixeo\event\job_cancelled;
use local_dixeo\exception\job_quota_exceeded_exception;
use local_dixeo\external\service_factory;
use local_dixeo\job_access_mode;
use local_dixeo\repository\job_repository;

/**
 * Service for job management operations.
 */
class job_service {
    /** @var client The API client. */
    private client $client;

    /** @var job_poller The job poller. */
    private job_poller $poller;

    /** @var job_repository Local job ownership store. */
    private job_repository $jobrepository;

    /** @var array<string, bool> Jobs already synced to credit usage in this request. */
    private array $syncedjobs = [];

    /**
     * Constructor.
     *
     * @param client|null $client Optional API client.
     * @param job_poller|null $poller Optional job poller.
     * @param job_repository|null $jobrepository Optional job repository.
     */
    public function __construct(
        ?client $client = null,
        ?job_poller $poller = null,
        ?job_repository $jobrepository = null
    ) {
        $this->client = $client ?? new client();
        $this->poller = $poller ?? new job_poller($this->client);
        $this->jobrepository = $jobrepository ?? new job_repository();
    }

    /**
     * Submit a job to the API without waiting for completion.
     *
     * Returns immediately with jobid. Use get_job_status() to poll.
     * Registers a local course/user binding for the returned job.
     * Access mode defaults to initiator_scoped; pass course_shared for collaborative jobs.
     *
     * @param string $endpoint The API endpoint to submit to.
     * @param array $payload The request payload.
     * @param string|null $component Originating frankenstyle component.
     * @param job_binding_metadata|null $metadata Optional activity/context metadata.
     * @param job_access_mode $accessmode Persisted access policy for later enforcement.
     * @param \stored_file[] $files Files sent with the payload as multipart.
     * @param string|null $idempotencykey Key reused on resubmission so the API creates and bills one job.
     * @param job_quota|null $quota Limit on the user's recent jobs for the bound course module, or the course and operation.
     * @return operation_result Pending operation result with jobid.
     * @throws api_exception If the API request fails.
     * @throws \moodle_exception error:dixeo_disabled when Dixeo is off for the job's context, course or site.
     * @throws job_quota_exceeded_exception When the quota is used up or a concurrent send holds it.
     */
    public function submit_job(
        string $endpoint,
        array $payload,
        ?string $component = null,
        ?job_binding_metadata $metadata = null,
        job_access_mode $accessmode = job_access_mode::INITIATOR_SCOPED,
        array $files = [],
        ?string $idempotencykey = null,
        ?job_quota $quota = null
    ): operation_result {
        $resolved = $this->require_enabled_for_submit($payload, $metadata);
        $jobid = $this->post_and_register(
            $endpoint,
            $payload,
            $files,
            $idempotencykey,
            $component,
            $resolved,
            $accessmode,
            $quota
        );

        return operation_result::pending($jobid, 'pending', 0);
    }

    /**
     * Submit a job and poll for completion.
     *
     * Blocks until the job completes, fails, or times out.
     * Registers a local course/user binding for the returned job.
     *
     * @param string $endpoint The API endpoint to submit to.
     * @param array $payload The request payload.
     * @param string $jobtype The job type for polling configuration.
     * @param string|null $component Originating frankenstyle component.
     * @param job_binding_metadata|null $metadata Optional activity/context metadata.
     * @param job_access_mode $accessmode Persisted access policy for later enforcement.
     * @param \stored_file[] $files Files sent with the payload as multipart.
     * @param job_quota|null $quota Limit on the user's recent jobs for the bound course module, or the course and operation.
     *                              Its lock is released before polling starts.
     * @return operation_result The completed operation result.
     * @throws api_exception If an API error occurs.
     * @throws \moodle_exception error:dixeo_disabled when Dixeo is off for the job's context, course or site.
     * @throws job_quota_exceeded_exception When the quota is used up or a concurrent send holds it.
     */
    public function submit_and_wait(
        string $endpoint,
        array $payload,
        string $jobtype,
        ?string $component = null,
        ?job_binding_metadata $metadata = null,
        job_access_mode $accessmode = job_access_mode::INITIATOR_SCOPED,
        array $files = [],
        ?job_quota $quota = null
    ): operation_result {
        $resolved = $this->require_enabled_for_submit($payload, $metadata);
        $jobid = $this->post_and_register($endpoint, $payload, $files, null, $component, $resolved, $accessmode, $quota);
        $config = polling_config::for_job_type($jobtype);

        return $this->poller->poll($jobid, $config);
    }

    /**
     * Get the status of a job.
     *
     * When $courseid is set, access is enforced from the mode persisted at registration
     * (default initiator_scoped; course_shared when opt-in at submit). Pass $userid for
     * initiator-scoped checks (typically $USER->id). When $courseid is null, no local
     * binding check runs.
     *
     * @param string $jobid The job UUID.
     * @param int|null $courseid Course ID when a local binding check is required.
     * @param int|null $userid Acting user for initiator-scoped jobs.
     * @return job_status The current job status.
     * @throws api_exception If an API error occurs.
     * @throws \moodle_exception If the job is not bound to the given course and/or user.
     */
    public function get_job_status(
        string $jobid,
        ?int $courseid = null,
        ?int $userid = null
    ): job_status {
        $this->require_job_access($jobid, $courseid, $userid);

        $status = $this->poller->get_job_status($jobid);
        $this->maybe_sync_credit_usage($status);

        return $status;
    }

    /**
     * Cancel a running job.
     *
     * Access rules match {@see get_job_status()}.
     *
     * @param string $jobid The job UUID to cancel.
     * @param int|null $courseid Course ID when a local binding check is required.
     * @param int|null $userid Acting user for initiator-scoped jobs.
     * @return array The cancellation response from the API.
     * @throws api_exception If an API error occurs.
     * @throws \moodle_exception If the job is not bound to the given course and/or user.
     */
    public function cancel_job(
        string $jobid,
        ?int $courseid = null,
        ?int $userid = null
    ): array {
        global $USER;

        $this->require_job_access($jobid, $courseid, $userid);

        $result = $this->client->post('/v1/jobs/' . $jobid . '/cancel', []);

        $boundcourseid = $courseid;
        if ($boundcourseid === null) {
            $record = $this->jobrepository->get_by_jobid($jobid);
            $boundcourseid = $record !== null ? (int) $record->courseid : 0;
        }
        job_cancelled::create_for_job(
            $jobid,
            (int) $boundcourseid,
            (int) ($USER->id ?? 0)
        )->trigger();

        return $result;
    }

    /**
     * Wait for a pending job to complete.
     *
     * Use this to resume polling for a job that timed out earlier.
     *
     * @param string $jobid The job UUID.
     * @param string $jobtype The job type for polling configuration.
     * @param int|null $courseid Optional course ownership check.
     * @param int|null $userid Acting user for initiator-scoped jobs.
     * @return operation_result The operation result.
     * @throws api_exception If an API error occurs.
     * @throws \moodle_exception If the job is not bound to the given course and/or user.
     */
    public function wait_for_job(
        string $jobid,
        string $jobtype,
        ?int $courseid = null,
        ?int $userid = null
    ): operation_result {
        $this->require_job_access($jobid, $courseid, $userid);

        return $this->poller->poll_for_type($jobid, $jobtype);
    }

    /**
     * Enforce access using the mode persisted on the job binding.
     *
     * @param string $jobid Remote job UUID.
     * @param int|null $courseid Course ID when binding is required.
     * @param int|null $userid Acting user when mode is initiator_scoped.
     * @throws \moodle_exception When the binding is missing or mismatched.
     */
    private function require_job_access(
        string $jobid,
        ?int $courseid,
        ?int $userid
    ): void {
        if ($courseid === null) {
            return;
        }

        $mode = $this->jobrepository->get_access_mode($jobid);
        if ($mode === null) {
            throw new \moodle_exception('error:job_not_found', 'local_dixeo');
        }

        if ($mode === job_access_mode::COURSE_SHARED) {
            $this->require_job_for_course($jobid, $courseid);
            return;
        }

        if ($userid === null || $userid < 1) {
            throw new \moodle_exception('error:job_not_found', 'local_dixeo');
        }
        $this->require_job_for_user_and_course($jobid, $courseid, $userid);
    }

    /**
     * Ensure the job is registered to the given course.
     *
     * Uses a single error string for missing and mismatched jobs to avoid leaking existence.
     *
     * @param string $jobid Remote job UUID.
     * @param int $courseid Expected course ID.
     * @throws \moodle_exception When the binding is missing or mismatched.
     */
    public function require_job_for_course(string $jobid, int $courseid): void {
        if (!$this->jobrepository->belongs_to_course($jobid, $courseid)) {
            throw new \moodle_exception('error:job_not_found', 'local_dixeo');
        }
    }

    /**
     * Ensure the job is registered to the given course and initiating user.
     *
     * Uses a single error string for missing and mismatched jobs to avoid leaking existence.
     *
     * @param string $jobid Remote job UUID.
     * @param int $courseid Expected course ID.
     * @param int $userid Expected initiating user ID.
     * @throws \moodle_exception When the binding is missing or mismatched.
     */
    public function require_job_for_user_and_course(string $jobid, int $courseid, int $userid): void {
        if (!$this->jobrepository->belongs_to_user_and_course($jobid, $courseid, $userid)) {
            throw new \moodle_exception('error:job_not_found', 'local_dixeo');
        }
    }

    /**
     * Get the underlying API client.
     *
     * @return client The API client.
     */
    public function get_client(): client {
        return $this->client;
    }

    /**
     * Get the job poller.
     *
     * @return job_poller The job poller.
     */
    public function get_poller(): job_poller {
        return $this->poller;
    }

    /**
     * Get the job repository.
     *
     * @return job_repository
     */
    public function get_job_repository(): job_repository {
        return $this->jobrepository;
    }

    /**
     * Update job binding metadata after module creation or context resolution.
     *
     * Re-syncs credit usage rows when they already exist for the job.
     *
     * @param string $jobid Remote job UUID.
     * @param job_binding_metadata $metadata Metadata to merge.
     */
    public function enrich_job_metadata(string $jobid, job_binding_metadata $metadata): void {
        $jobid = trim($jobid);
        if ($jobid === '' || !$metadata->has_data()) {
            return;
        }

        $this->jobrepository->update_metadata($jobid, $metadata);
        (new credit_usage_sync_service())->resync_for_job($jobid);
    }

    /**
     * Bind a job the caller already created.
     *
     * Used when the endpoint can answer without a job. submit_job() always
     * posts; this only records a job id the caller already received.
     *
     * @param string $jobid Remote job UUID.
     * @param string $endpoint API endpoint that created the job.
     * @param array $payload Request payload. courseId selects the course binding.
     * @param string|null $component Originating frankenstyle component.
     * @param job_access_mode $accessmode Persisted access policy.
     */
    public function bind_submitted_job(
        string $jobid,
        string $endpoint,
        array $payload,
        ?string $component = null,
        job_access_mode $accessmode = job_access_mode::INITIATOR_SCOPED
    ): void {
        $metadata = job_binding_metadata::resolve_for_submit($payload);
        $this->register_job($jobid, $endpoint, $payload, $component, $metadata, $accessmode);
    }

    /**
     * Stop a submission while Dixeo is off where the job would run.
     *
     * The switch is read on the binding context when it resolves to an existing context,
     * otherwise on the payload course, which falls back to the site. Cancel, status, wait and
     * direct client calls never pass through here, so stopping work and erasure do not
     * depend on the switch.
     *
     * @param array $payload Request payload.
     * @param job_binding_metadata|null $metadata Caller metadata merged over the payload.
     * @return job_binding_metadata|null Binding metadata resolved for registration.
     * @throws \moodle_exception error:dixeo_disabled when Dixeo is off.
     */
    private function require_enabled_for_submit(array $payload, ?job_binding_metadata $metadata): ?job_binding_metadata {
        $resolved = job_binding_metadata::resolve_for_submit($payload, null, $metadata);
        $config = service_factory::get_settings_config();

        $context = null;
        if ($resolved !== null && $resolved->contextid > 0) {
            $context = \context::instance_by_id($resolved->contextid, IGNORE_MISSING);
        }
        if ($context instanceof \context) {
            $config->require_enabled($context);
        } else {
            $config->require_enabled_for_course((int) ($payload['courseId'] ?? $payload['courseid'] ?? 0));
        }

        return $resolved;
    }

    /**
     * Post a job and register its local binding, within the quota when one is given.
     *
     * With a quota, a lock covers the count, the POST and the registration, so concurrent sends
     * from several sessions cannot all pass the same count. A module quota locks and counts per
     * component, user and bound course module; a course quota per component, user, the job's
     * course and its API operation. Nothing is posted when the lock cannot be taken within the
     * quota's lock timeout, or when the jobs already registered in the window plus the jobs
     * needed exceed the limit.
     *
     * @param string $endpoint API endpoint.
     * @param array $payload Request payload.
     * @param \stored_file[] $files Files to attach.
     * @param string|null $idempotencykey Optional idempotency key.
     * @param string|null $component Originating frankenstyle component.
     * @param job_binding_metadata|null $resolved Binding metadata resolved for the submission.
     * @param job_access_mode $accessmode Persisted access policy.
     * @param job_quota|null $quota Optional job quota.
     * @return string Remote job id.
     * @throws api_exception If the API request fails.
     * @throws job_quota_exceeded_exception When the quota is used up or a concurrent send holds it.
     * @throws \coding_exception When a module quota has no component or bound course module, or a
     *                           course quota has no component, course or known operation.
     */
    private function post_and_register(
        string $endpoint,
        array $payload,
        array $files,
        ?string $idempotencykey,
        ?string $component,
        ?job_binding_metadata $resolved,
        job_access_mode $accessmode,
        ?job_quota $quota
    ): string {
        $send = function () use ($endpoint, $payload, $files, $idempotencykey, $component, $resolved, $accessmode): string {
            $response = $this->post($endpoint, $payload, $files, $idempotencykey);
            $jobid = (string) ($response['id'] ?? '');
            $this->register_job($jobid, $endpoint, $payload, $component, $resolved, $accessmode);
            return $jobid;
        };

        if ($quota === null) {
            return $send();
        }

        $userid = $this->resolve_job_userid($payload);
        if ($quota->scope === job_quota::SCOPE_COURSE) {
            $courseid = $this->resolve_job_courseid($payload);
            $operation = $this->operation_from_endpoint($endpoint);
            if ($component === null || $component === '' || $courseid <= 0 || $operation === 'unknown') {
                throw new \coding_exception('A course job quota needs a component, a course and a known operation.');
            }
            $lockkey = job_quota::course_lock_key($component, $userid, $courseid, $operation);
            $count = fn(int $since): int => $this->jobrepository->count_for_course_operation_since(
                $userid,
                $courseid,
                $component,
                $operation,
                $since
            );
        } else {
            if ($component === null || $component === '' || $resolved === null || $resolved->cmid <= 0) {
                throw new \coding_exception('A job quota needs a component and a bound course module.');
            }
            $cmid = $resolved->cmid;
            $lockkey = job_quota::lock_key($component, $userid, $cmid);
            $count = fn(int $since): int => $this->jobrepository->count_for_module_since($userid, $cmid, $component, $since);
        }

        return $this->send_within_quota($quota, $lockkey, $count, $send);
    }

    /**
     * Run a send under the quota lock when the jobs counted in the window leave room for it.
     *
     * @param job_quota $quota Quota to apply.
     * @param string $lockkey Lock key of the quota scope.
     * @param \Closure $count Counts the scope's jobs registered at or after the given timestamp.
     * @param \Closure $send Posts and registers the job, returning the remote job id.
     * @return string Remote job id.
     * @throws job_quota_exceeded_exception When the quota is used up or a concurrent send holds it.
     */
    private function send_within_quota(job_quota $quota, string $lockkey, \Closure $count, \Closure $send): string {
        $lock = \core\lock\lock_config::get_lock_factory(job_quota::LOCK_TYPE)->get_lock($lockkey, $quota->locktimeout);
        if (!$lock) {
            throw new job_quota_exceeded_exception();
        }
        try {
            $now = \core\di::get(\core\clock::class)->time();
            if ($count($now - $quota->windowseconds) + $quota->jobsneeded > $quota->limit) {
                throw new job_quota_exceeded_exception();
            }
            return $send();
        } finally {
            $lock->release();
        }
    }

    /**
     * Course a job is registered for, read from the payload.
     *
     * @param array $payload Request payload.
     * @return int Course id, or 0 when the payload names none.
     */
    private function resolve_job_courseid(array $payload): int {
        return (int) ($payload['courseId'] ?? $payload['courseid'] ?? 0);
    }

    /**
     * User a job is registered for: the payload user, else the current user.
     *
     * @param array $payload Request payload.
     * @return int User id, or 0 when there is neither.
     */
    private function resolve_job_userid(array $payload): int {
        global $USER;

        $userid = (int) ($payload['userId'] ?? $payload['userid'] ?? 0);
        if ($userid < 1 && !empty($USER->id)) {
            $userid = (int) $USER->id;
        }
        return $userid;
    }

    /**
     * Register a local binding for a remote job using the request payload.
     *
     * @param string $jobid Remote job UUID.
     * @param string $endpoint API endpoint used to create the job.
     * @param array $payload Request payload.
     * @param string|null $component Originating frankenstyle component.
     * @param job_binding_metadata|null $metadata Binding metadata already resolved for the submission.
     * @param job_access_mode $accessmode Persisted access policy.
     */
    private function register_job(
        string $jobid,
        string $endpoint,
        array $payload,
        ?string $component = null,
        ?job_binding_metadata $metadata = null,
        job_access_mode $accessmode = job_access_mode::INITIATOR_SCOPED
    ): void {
        global $CFG;

        if (trim($jobid) === '') {
            return;
        }

        require_once($CFG->dirroot . '/local/dixeo/lib.php');

        $courseid = $this->resolve_job_courseid($payload);
        $userid = $this->resolve_job_userid($payload);

        $namespace = (string) ($payload['namespace'] ?? \local_dixeo_get_configured_namespace());
        $operation = $this->operation_from_endpoint($endpoint);

        $this->jobrepository->register(
            $jobid,
            $courseid,
            $userid,
            $namespace,
            $operation,
            $component,
            $metadata,
            $accessmode
        );
    }

    /**
     * Sync credit usage when a job reaches a terminal state.
     *
     * @param job_status $status Job status from API.
     */
    private function maybe_sync_credit_usage(job_status $status): void {
        if (!$status->is_terminal() || isset($this->syncedjobs[$status->jobid])) {
            return;
        }

        $this->syncedjobs[$status->jobid] = true;
        (new credit_usage_sync_service())->sync_for_job($status->jobid);
    }

    /**
     * Post a job request, as multipart when it carries files.
     *
     * @param string $endpoint API endpoint.
     * @param array $payload Request payload.
     * @param \stored_file[] $files Files to attach.
     * @param string|null $idempotencykey Optional idempotency key.
     * @return array Decoded response.
     * @throws api_exception
     */
    private function post(string $endpoint, array $payload, array $files, ?string $idempotencykey = null): array {
        if ($files === []) {
            return $this->client->post($endpoint, $payload, $idempotencykey);
        }
        return $this->client->post_multipart($endpoint, $payload, $files, $idempotencykey);
    }

    /**
     * Map an API endpoint to a short operation label.
     *
     * @param string $endpoint API path.
     * @return string
     */
    private function operation_from_endpoint(string $endpoint): string {
        $map = [
            '/v1/modules/generate' => 'module_generate',
            '/v1/modules/fill' => 'module_fill',
            '/v1/modules/edit' => 'module_edit',
            '/v1/tutor/messages' => 'tutor_message',
            '/v1/tutor/synthesis' => 'tutor_synthesis',
            '/v1/images/generate' => 'image_generate',
            '/v1/images/edit' => 'image_edit',
            '/v1/courses/structure' => 'course_structure',
            '/v1/assign/review' => 'assign_review',
            '/v1/assign/grade' => 'assign_grade',
            '/v1/assign/authorship/confidence' => 'assign_authorship_confidence',
            '/v1/assign/authorship/quiz' => 'assign_authorship_quiz',
            '/v1/assign/authorship/evaluation' => 'assign_authorship_evaluation',
        ];

        $normalized = rtrim($endpoint, '/');
        return $map[$normalized] ?? 'unknown';
    }
}
