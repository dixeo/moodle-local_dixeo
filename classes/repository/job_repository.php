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
 * Repository for local Dixeo job ownership records.
 *
 * @package    local_dixeo
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_dixeo\repository;

use local_dixeo\dto\job_binding_metadata;
use local_dixeo\job_access_mode;

/**
 * CRUD helpers for {@see local_dixeo_jobs}.
 */
class job_repository {
    /** @var string Database table name. */
    public const TABLE = 'local_dixeo_jobs';

    /**
     * Persist a newly created remote job binding.
     *
     * Idempotent for the same jobid (updates course/user metadata if re-inserted).
     * Access mode defaults to initiator_scoped; pass course_shared for collaborative jobs.
     *
     * @param string $jobid Remote job UUID.
     * @param int $courseid Course ID (0 when not yet known, e.g. pre-course structure).
     * @param int $userid User who initiated the job.
     * @param string $namespace API namespace.
     * @param string $operation Logical operation name (e.g. module_generate).
     * @param string|null $component Originating frankenstyle component.
     * @param job_binding_metadata|null $metadata Optional activity/context metadata.
     * @param job_access_mode $accessmode Access policy persisted for later enforcement.
     * @return \stdClass The stored record.
     */
    public function register(
        string $jobid,
        int $courseid,
        int $userid,
        string $namespace,
        string $operation,
        ?string $component = null,
        ?job_binding_metadata $metadata = null,
        job_access_mode $accessmode = job_access_mode::INITIATOR_SCOPED
    ): \stdClass {
        global $DB;

        $jobid = trim($jobid);
        if ($jobid === '') {
            throw new \invalid_parameter_exception('Job ID is required');
        }

        $fields = $this->metadata_to_fields($metadata);
        $accessmodevalue = $accessmode->value;

        $existing = $DB->get_record(self::TABLE, ['jobid' => $jobid]);
        if ($existing) {
            $update = (object) [
                'id' => $existing->id,
                'courseid' => $courseid,
                'userid' => $userid,
                'namespace' => $namespace,
                'operation' => $operation,
                'accessmode' => $accessmodevalue,
                'component' => $component,
            ];
            foreach ($fields as $key => $value) {
                if ($value !== null && $value !== '' && $value !== 0) {
                    $update->{$key} = $value;
                }
            }
            $DB->update_record(self::TABLE, $update);
            return $DB->get_record(self::TABLE, ['id' => $existing->id], '*', MUST_EXIST);
        }

        $record = (object) [
            'jobid' => $jobid,
            'courseid' => $courseid,
            'userid' => $userid,
            'namespace' => $namespace,
            'operation' => $operation,
            'accessmode' => $accessmodevalue,
            'component' => $component,
            'moduletype' => $fields['moduletype'],
            'contextid' => $fields['contextid'],
            'cmid' => $fields['cmid'],
            'timecreated' => time(),
        ];
        $record->id = $DB->insert_record(self::TABLE, $record);

        return $record;
    }

    /**
     * Resolve the persisted access mode for a job.
     *
     * @param string $jobid Remote job UUID.
     * @return job_access_mode|null Null when the job is not registered.
     */
    public function get_access_mode(string $jobid): ?job_access_mode {
        $record = $this->get_by_jobid($jobid);
        if ($record === null) {
            return null;
        }

        return job_access_mode::from_storage($record->accessmode ?? null);
    }

    /**
     * Update activity/context metadata on an existing job binding.
     *
     * @param string $jobid Remote job UUID.
     * @param job_binding_metadata $metadata Metadata to merge.
     * @return \stdClass|null Updated record or null when missing.
     */
    public function update_metadata(string $jobid, job_binding_metadata $metadata): ?\stdClass {
        global $DB;

        $jobid = trim($jobid);
        if ($jobid === '') {
            return null;
        }

        $existing = $DB->get_record(self::TABLE, ['jobid' => $jobid]);
        if (!$existing) {
            return null;
        }

        $fields = $this->metadata_to_fields($metadata);
        $update = (object) ['id' => $existing->id];
        $changed = false;

        foreach ($fields as $key => $value) {
            if ($value === null || $value === '' || $value === 0) {
                continue;
            }
            if (($existing->{$key} ?? null) != $value) {
                $update->{$key} = $value;
                $changed = true;
            }
        }

        if ($changed) {
            $DB->update_record(self::TABLE, $update);
        }

        return $DB->get_record(self::TABLE, ['id' => $existing->id], '*', MUST_EXIST);
    }

    /**
     * Fetch a job binding by remote job UUID.
     *
     * @param string $jobid Remote job UUID.
     * @return \stdClass|null
     */
    public function get_by_jobid(string $jobid): ?\stdClass {
        global $DB;

        $record = $DB->get_record(self::TABLE, ['jobid' => trim($jobid)]);
        return $record ?: null;
    }

    /**
     * Local job bindings of several remote jobs.
     *
     * @param string[] $jobids Remote job UUIDs.
     * @return array<string, \stdClass> Job id to record; unknown ids are absent.
     */
    public function get_by_jobids(array $jobids): array {
        global $DB;

        $jobids = array_values(array_unique(array_filter(array_map('trim', $jobids), static fn($id) => $id !== '')));
        if ($jobids === []) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($jobids, SQL_PARAMS_NAMED, 'jobid');
        $jobs = [];
        foreach ($DB->get_records_select(self::TABLE, "jobid {$insql}", $params) as $record) {
            $jobs[(string) $record->jobid] = $record;
        }
        return $jobs;
    }

    /**
     * Whether the job is registered to the given course.
     *
     * @param string $jobid Remote job UUID.
     * @param int $courseid Expected course ID.
     * @return bool
     */
    public function belongs_to_course(string $jobid, int $courseid): bool {
        $record = $this->get_by_jobid($jobid);
        if ($record === null) {
            return false;
        }

        return (int) $record->courseid === $courseid;
    }

    /**
     * Whether the job is registered to the given course and initiating user.
     *
     * @param string $jobid Remote job UUID.
     * @param int $courseid Expected course ID.
     * @param int $userid Expected initiating user ID.
     * @return bool
     */
    public function belongs_to_user_and_course(string $jobid, int $courseid, int $userid): bool {
        $record = $this->get_by_jobid($jobid);
        if ($record === null) {
            return false;
        }

        return (int) $record->courseid === $courseid
            && (int) $record->userid === $userid;
    }

    /**
     * Whether the job was started by the user from the given component for the given course module.
     *
     * @param string $jobid Remote job UUID.
     * @param int $courseid Expected course ID.
     * @param int $cmid Expected course module ID.
     * @param int $userid Expected initiating user ID.
     * @param string $component Expected originating frankenstyle component; an empty name never matches.
     * @return bool
     */
    public function belongs_to_module(string $jobid, int $courseid, int $cmid, int $userid, string $component): bool {
        $record = $this->get_by_jobid($jobid);
        if ($record === null || $component === '') {
            return false;
        }

        return (int) $record->courseid === $courseid
            && (int) $record->cmid === $cmid
            && (int) $record->userid === $userid
            && (string) ($record->component ?? '') === $component;
    }

    /**
     * Number of jobs a user started from a component for a course module since a time.
     *
     * @param int $userid Initiating user ID.
     * @param int $cmid Course module ID.
     * @param string $component Originating frankenstyle component.
     * @param int $since Unix timestamp; jobs registered at or after it count.
     * @return int
     */
    public function count_for_module_since(int $userid, int $cmid, string $component, int $since): int {
        global $DB;

        return $DB->count_records_select(
            self::TABLE,
            'userid = :userid AND cmid = :cmid AND component = :component AND timecreated >= :since',
            ['userid' => $userid, 'cmid' => $cmid, 'component' => $component, 'since' => $since]
        );
    }

    /**
     * Number of jobs a user started from a component for a course and API operation since a time.
     *
     * @param int $userid Initiating user ID.
     * @param int $courseid Course ID.
     * @param string $component Originating frankenstyle component.
     * @param string $operation API operation label.
     * @param int $since Unix timestamp; jobs registered at or after it count.
     * @return int
     */
    public function count_for_course_operation_since(
        int $userid,
        int $courseid,
        string $component,
        string $operation,
        int $since
    ): int {
        global $DB;

        return $DB->count_records_select(
            self::TABLE,
            'userid = :userid AND courseid = :courseid AND component = :component AND operation = :operation'
                . ' AND timecreated >= :since',
            [
                'userid' => $userid,
                'courseid' => $courseid,
                'component' => $component,
                'operation' => $operation,
                'since' => $since,
            ]
        );
    }

    /**
     * Delete job rows for a user (optionally limited to courses).
     *
     * @param int $userid User ID.
     * @param int[] $courseids Optional course ID filter.
     */
    public function delete_for_user(int $userid, array $courseids = []): void {
        global $DB;

        if ($courseids === []) {
            $DB->delete_records(self::TABLE, ['userid' => $userid]);
            return;
        }

        [$insql, $params] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED);
        $params['userid'] = $userid;
        $DB->delete_records_select(
            self::TABLE,
            "userid = :userid AND courseid {$insql}",
            $params
        );
    }

    /**
     * Delete all job rows for a course.
     *
     * @param int $courseid Course ID.
     */
    public function delete_for_course(int $courseid): void {
        global $DB;

        $DB->delete_records(self::TABLE, ['courseid' => $courseid]);
    }

    /**
     * Delete job rows older than the given timestamp.
     *
     * @param int $beforeunix Unix timestamp cutoff.
     * @return int Number of deleted rows.
     */
    public function delete_older_than(int $beforeunix): int {
        global $DB;

        return $DB->delete_records_select(
            self::TABLE,
            'timecreated < :beforeunix',
            ['beforeunix' => $beforeunix]
        );
    }

    /**
     * Convert metadata DTO to database fields.
     *
     * @param job_binding_metadata|null $metadata Metadata.
     * @return array{moduletype: ?string, contextid: int, cmid: int}
     */
    private function metadata_to_fields(?job_binding_metadata $metadata): array {
        if ($metadata === null) {
            return [
                'moduletype' => null,
                'contextid' => 0,
                'cmid' => 0,
            ];
        }

        return [
            'moduletype' => $metadata->moduletype,
            'contextid' => $metadata->contextid,
            'cmid' => $metadata->cmid,
        ];
    }
}
