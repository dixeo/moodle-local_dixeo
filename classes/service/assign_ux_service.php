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
 * Submit and map Dixeo_API assign UX jobs (review, grade, authorship).
 *
 * @package    local_dixeo
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_dixeo\service;

use local_dixeo\api\exception\api_exception;
use local_dixeo\dto\job_binding_metadata;
use local_dixeo\dto\job_quota;
use local_dixeo\dto\job_status;
use local_dixeo\dto\operation_result;
use local_dixeo\exception\consent_required_exception;

/**
 * Orchestrates assign UX AI jobs via job_service (initiator_scoped by default).
 *
 * Builds structured camelCase payloads only — no prompt text. Persistence is
 * injected when authorship records must be written.
 *
 * Every submit method stops before reading the submission unless the acting user has accepted
 * the current Dixeo Terms of Use and, when someone else's work is sent, the student has too.
 */
class assign_ux_service {
    /** Component for credit / job binding attribution. */
    public const COMPONENT = 'plagiarism_dixeo';

    /** @var string */
    public const ENDPOINT_REVIEW = '/v1/assign/review';

    /** @var string */
    public const ENDPOINT_GRADE = '/v1/assign/grade';

    /** @var string */
    public const ENDPOINT_AUTHORSHIP_CONFIDENCE = '/v1/assign/authorship/confidence';

    /** @var string */
    public const ENDPOINT_AUTHORSHIP_QUIZ = '/v1/assign/authorship/quiz';

    /** @var string */
    public const ENDPOINT_AUTHORSHIP_EVALUATION = '/v1/assign/authorship/evaluation';

    /** Authorship API mode: initial confidence. */
    public const MODE_CONFIDENCE = 'confidence';

    /** Authorship API mode: quiz generation. */
    public const MODE_QUIZ = 'quiz';

    /** Authorship API mode: final evaluation. */
    public const MODE_FINAL = 'final';

    /** Most verification questions kept from a generated quiz. */
    public const QUIZ_MAX_QUESTIONS = 15;

    /** Longest question id kept as generated; longer or unsafe ids are replaced. */
    public const QUIZ_MAX_ID_LENGTH = 64;

    /** Longest question or option text, in characters. */
    public const QUIZ_MAX_TEXT_CHARS = 2000;

    /** Most options kept on one question. */
    public const QUIZ_MAX_OPTIONS = 10;

    /** Question types the evaluation step accepts. */
    public const QUIZ_TYPES = ['true_false', 'multiple_choice', 'open'];

    /** API accepts at most this many submission files. */
    private const MAX_FILES = 5;

    /** Authorship mode => [endpoint, job type]. */
    private const AUTHORSHIP_STEPS = [
        self::MODE_CONFIDENCE => [self::ENDPOINT_AUTHORSHIP_CONFIDENCE, 'assign_authorship_confidence'],
        self::MODE_QUIZ => [self::ENDPOINT_AUTHORSHIP_QUIZ, 'assign_authorship_quiz'],
        self::MODE_FINAL => [self::ENDPOINT_AUTHORSHIP_EVALUATION, 'assign_authorship_evaluation'],
    ];

    /** @var job_service */
    private job_service $jobservice;

    /** @var assign_submission_reader */
    private assign_submission_reader $reader;

    /** @var assign_ux_persistence_interface|null */
    private ?assign_ux_persistence_interface $persistence;

    /** @var string|null */
    private ?string $namespace;

    /**
     * Build the service with optional collaborators for tests.
     *
     * @param job_service|null $jobservice Optional job service.
     * @param assign_submission_reader|null $reader Optional submission reader.
     * @param assign_ux_persistence_interface|null $persistence Optional authorship store.
     * @param string|null $namespace Optional namespace override.
     */
    public function __construct(
        ?job_service $jobservice = null,
        ?assign_submission_reader $reader = null,
        ?assign_ux_persistence_interface $persistence = null,
        ?string $namespace = null
    ) {
        $this->jobservice = $jobservice ?? new job_service();
        $this->reader = $reader ?? new assign_submission_reader();
        $this->persistence = $persistence;
        if ($namespace !== null) {
            $this->namespace = $namespace;
        } else {
            global $CFG;
            require_once($CFG->dirroot . '/local/dixeo/lib.php');
            $this->namespace = \local_dixeo_get_configured_namespace();
        }
    }

    /**
     * Submit a student pre-submission review job.
     *
     * @param int $courseid Course id.
     * @param int $cmid Assign course module id.
     * @param int $studentuserid Student whose submission is reviewed.
     * @param job_quota|null $quota Limit on the student's recent jobs for this assignment.
     * @return operation_result Pending result with jobid.
     * @throws \moodle_exception When submission cannot be analyzed.
     * @throws api_exception When the API request fails.
     * @throws consent_required_exception When the acting user or the student has not accepted the current terms.
     * @throws \local_dixeo\exception\job_quota_exceeded_exception When the quota is used up.
     */
    public function submit_review(int $courseid, int $cmid, int $studentuserid, ?job_quota $quota = null): operation_result {
        $this->assert_may_send($courseid, $studentuserid);
        $request = $this->build_assignment_request($courseid, $cmid, $studentuserid);

        return $this->submit(self::ENDPOINT_REVIEW, $request, null, $cmid, $quota);
    }

    /**
     * Submit a review job and block until it completes or times out.
     *
     * @param int $courseid Course id.
     * @param int $cmid Assign course module id.
     * @param int $studentuserid Student whose submission is reviewed.
     * @param job_quota|null $quota Limit on the student's recent jobs for this assignment.
     * @return operation_result
     * @throws \moodle_exception
     * @throws api_exception
     * @throws consent_required_exception When the acting user or the student has not accepted the current terms.
     * @throws \local_dixeo\exception\job_quota_exceeded_exception When the quota is used up.
     */
    public function submit_review_and_wait(
        int $courseid,
        int $cmid,
        int $studentuserid,
        ?job_quota $quota = null
    ): operation_result {
        $this->assert_may_send($courseid, $studentuserid);
        $request = $this->build_assignment_request($courseid, $cmid, $studentuserid);

        return $this->submit(self::ENDPOINT_REVIEW, $request, 'assign_review', $cmid, $quota);
    }

    /**
     * Submit a teacher Assist grading job.
     *
     * Authorship results are never sent: they must not affect the grade.
     *
     * @param int $courseid Course id.
     * @param int $cmid Assign course module id.
     * @param int $studentuserid Student being graded.
     * @param job_quota|null $quota Limit on the student's recent jobs for this assignment.
     * @return operation_result Pending result with jobid.
     * @throws \moodle_exception When submission cannot be analyzed.
     * @throws api_exception When the API request fails.
     * @throws consent_required_exception When the acting user or the student has not accepted the current terms.
     * @throws \local_dixeo\exception\job_quota_exceeded_exception When the quota is used up.
     */
    public function submit_grade(int $courseid, int $cmid, int $studentuserid, ?job_quota $quota = null): operation_result {
        $this->assert_may_send($courseid, $studentuserid);
        $request = $this->build_assignment_request($courseid, $cmid, $studentuserid);

        return $this->submit(self::ENDPOINT_GRADE, $request, null, $cmid, $quota);
    }

    /**
     * Submit a grade job and block until it completes or times out.
     *
     * @param int $courseid Course id.
     * @param int $cmid Assign course module id.
     * @param int $studentuserid Student being graded.
     * @param job_quota|null $quota Limit on the student's recent jobs for this assignment.
     * @return operation_result
     * @throws \moodle_exception
     * @throws api_exception
     * @throws consent_required_exception When the acting user or the student has not accepted the current terms.
     * @throws \local_dixeo\exception\job_quota_exceeded_exception When the quota is used up.
     */
    public function submit_grade_and_wait(
        int $courseid,
        int $cmid,
        int $studentuserid,
        ?job_quota $quota = null
    ): operation_result {
        $this->assert_may_send($courseid, $studentuserid);
        $request = $this->build_assignment_request($courseid, $cmid, $studentuserid);

        return $this->submit(self::ENDPOINT_GRADE, $request, 'assign_grade', $cmid, $quota);
    }

    /**
     * Submit an authorship step (confidence, quiz, or final).
     *
     * @param int $courseid Course id.
     * @param int $cmid Assign course module id.
     * @param int $studentuserid Student userid.
     * @param string $mode One of confidence|quiz|final.
     * @param array $options Mode-specific fields (trueFalseCount, questions, answers, …).
     * @return operation_result Pending result with jobid.
     * @throws \moodle_exception When mode/submission is invalid.
     * @throws api_exception When the API request fails.
     * @throws consent_required_exception When the acting user or the student has not accepted the current terms.
     */
    public function submit_authorship(
        int $courseid,
        int $cmid,
        int $studentuserid,
        string $mode,
        array $options = []
    ): operation_result {
        $this->assert_may_send($courseid, $studentuserid);
        $mode = strtolower(trim($mode));
        if (!isset(self::AUTHORSHIP_STEPS[$mode])) {
            throw new \moodle_exception('assign_ux_authorship_mode_invalid', 'local_dixeo');
        }

        $request = $this->build_authorship_request($courseid, $cmid, $studentuserid, $mode, $options);

        return $this->submit(self::AUTHORSHIP_STEPS[$mode][0], $request, null, $cmid);
    }

    /**
     * Submit an authorship job and block until it completes or times out.
     *
     * @param int $courseid Course id.
     * @param int $cmid Assign course module id.
     * @param int $studentuserid Student userid.
     * @param string $mode One of confidence|quiz|final.
     * @param array $options Mode-specific fields.
     * @param job_quota|null $quota Limit on the student's recent jobs for this assignment.
     * @return operation_result
     * @throws \moodle_exception
     * @throws api_exception
     * @throws consent_required_exception When the acting user or the student has not accepted the current terms.
     * @throws \local_dixeo\exception\job_quota_exceeded_exception When the quota is used up.
     */
    public function submit_authorship_and_wait(
        int $courseid,
        int $cmid,
        int $studentuserid,
        string $mode,
        array $options = [],
        ?job_quota $quota = null
    ): operation_result {
        $this->assert_may_send($courseid, $studentuserid);
        $mode = strtolower(trim($mode));
        if (!isset(self::AUTHORSHIP_STEPS[$mode])) {
            throw new \moodle_exception('assign_ux_authorship_mode_invalid', 'local_dixeo');
        }

        $request = $this->build_authorship_request($courseid, $cmid, $studentuserid, $mode, $options);

        [$endpoint, $jobtype] = self::AUTHORSHIP_STEPS[$mode];

        return $this->submit($endpoint, $request, $jobtype, $cmid, $quota);
    }

    /**
     * Poll job status with initiator/course access checks.
     *
     * @param string $jobid Remote job id.
     * @param int $courseid Course id.
     * @param int $userid Acting user id (initiator for initiator_scoped jobs).
     * @return job_status
     */
    public function get_status(string $jobid, int $courseid, int $userid): job_status {
        return $this->jobservice->get_job_status($jobid, $courseid, $userid);
    }

    /**
     * Poll a job only when this user started it from this assignment through this component.
     *
     * @param string $jobid Remote job id.
     * @param int $courseid Course id.
     * @param int $cmid Assign course module id the caller expects the job to belong to.
     * @param int $userid Acting user id, who must be the job's initiator.
     * @return job_status
     * @throws \moodle_exception error:job_not_found when the job is bound to another module, user or component.
     */
    public function get_status_for_module(string $jobid, int $courseid, int $cmid, int $userid): job_status {
        if (!$this->jobservice->get_job_repository()->belongs_to_module($jobid, $courseid, $cmid, $userid, self::COMPONENT)) {
            throw new \moodle_exception('error:job_not_found', 'local_dixeo');
        }
        return $this->jobservice->get_job_status($jobid, $courseid, $userid);
    }

    /**
     * Number of assignment jobs a user started for a course module since a time.
     *
     * Jobs that background tasks run as the user count too.
     *
     * @param int $userid Initiating user id.
     * @param int $cmid Assign course module id.
     * @param int $since Unix timestamp; jobs registered at or after it count.
     * @return int
     */
    public function count_recent_jobs(int $userid, int $cmid, int $since): int {
        return $this->jobservice->get_job_repository()->count_for_module_since($userid, $cmid, self::COMPONENT, $since);
    }

    /**
     * Map a completed review job result for UX.
     *
     * @param array|null $result Job result array.
     * @return array{feedback_html: string}|array{error: string}
     */
    public function map_review_result(?array $result): array {
        if ($result === null) {
            return ['error' => get_string('assign_ux_result_missing', 'local_dixeo')];
        }
        $html = trim((string) ($result['feedback_html'] ?? ''));
        if ($html === '') {
            return ['error' => get_string('assign_ux_result_missing', 'local_dixeo')];
        }
        return ['feedback_html' => $html];
    }

    /**
     * Map a completed grade job result, refusing any proposal that does not fit the assignment.
     *
     * Simple grading needs a point grade within [0, maxgrade]; a scale or no grade refuses.
     * Guide and rubric need exactly one entry per criterion of the definition: a guide score
     * within [0, maxscore], a rubric level belonging to that criterion. The output keeps only
     * known keys, criteria in definition order: guide {id, score, remark}, rubric
     * {id, levelid, remark}.
     *
     * @param array $assignmentcontext From {@see assign_submission_reader::get_assignment_context()}.
     * @param array|null $result Job result array.
     * @return array Mapped grade fields, or an error key.
     */
    public function map_grade_result(array $assignmentcontext, ?array $result): array {
        if ($result === null) {
            return ['error' => get_string('assign_ux_result_missing', 'local_dixeo')];
        }

        $gradingmethod = (string) ($assignmentcontext['grading_method'] ?? 'simple');
        $mapped = [
            'gradingmethod' => $gradingmethod,
            'analysis' => trim((string) ($result['analysis'] ?? '')),
            'feedback' => trim((string) ($result['feedback'] ?? '')),
        ];

        if ($gradingmethod === 'simple') {
            if (!isset($result['grade'])) {
                return ['error' => get_string('assign_ux_result_missing', 'local_dixeo')];
            }
            $max = (float) ($assignmentcontext['maxgrade'] ?? 0);
            $grade = self::bounded_number($result['grade'], $max);
            if ($max <= 0 || $grade === null) {
                return self::invalid_grade();
            }
            $mapped['grade'] = $grade;
            return $mapped;
        }

        if ($gradingmethod !== 'guide' && $gradingmethod !== 'rubric') {
            return self::invalid_grade();
        }
        if (!is_array($result['criteria'] ?? null)) {
            return ['error' => get_string('assign_ux_result_missing', 'local_dixeo')];
        }
        $criteria = self::map_criteria($gradingmethod, $assignmentcontext['criteria'] ?? [], $result['criteria']);
        if ($criteria === null) {
            return self::invalid_grade();
        }
        $mapped['criteria'] = $criteria;
        return $mapped;
    }

    /**
     * Map a completed authorship job result by mode.
     *
     * A generated quiz is normalised to the shape the evaluation step accepts: at most
     * {@see self::QUIZ_MAX_QUESTIONS} questions of a known type with text, each with a safe,
     * unique id (letters, digits, underscore and hyphen, at most {@see self::QUIZ_MAX_ID_LENGTH}
     * characters, or q plus its position), capped text, at most {@see self::QUIZ_MAX_OPTIONS}
     * options, and the correct answer when it is an int or a string.
     *
     * @param string $mode confidence|quiz|final.
     * @param array|null $result Job result.
     * @return array Mapped fields or error key.
     */
    public function map_authorship_result(string $mode, ?array $result): array {
        if ($result === null) {
            return ['error' => get_string('assign_ux_result_missing', 'local_dixeo')];
        }
        $mode = strtolower(trim($mode));
        if ($mode === self::MODE_CONFIDENCE) {
            if (!isset($result['confidence'])) {
                return ['error' => get_string('assign_ux_result_missing', 'local_dixeo')];
            }
            return [
                'confidence' => max(0.0, min(100.0, (float) $result['confidence'])),
                'explanation' => trim((string) ($result['explanation'] ?? '')),
            ];
        }
        if ($mode === self::MODE_QUIZ) {
            $questions = self::normalise_quiz_questions($result['questions'] ?? null);
            if ($questions === []) {
                return ['error' => get_string('assign_ux_result_missing', 'local_dixeo')];
            }
            return ['questions' => $questions];
        }
        if ($mode === self::MODE_FINAL) {
            if (!isset($result['final_confidence'])) {
                return ['error' => get_string('assign_ux_result_missing', 'local_dixeo')];
            }
            $grade = $result['grade'] ?? null;
            $feedbacks = $result['question_feedbacks'] ?? $result['quiz_question_feedbacks'] ?? [];
            return [
                'final_confidence' => max(0.0, min(100.0, (float) $result['final_confidence'])),
                'grade' => $grade === null ? null : max(0.0, min(100.0, (float) $grade)),
                'explanation' => trim((string) ($result['explanation'] ?? $result['final_explanation'] ?? '')),
                'quiz_explanation' => trim((string) ($result['quiz_explanation'] ?? '')),
                'question_feedbacks' => self::string_list($feedbacks),
            ];
        }
        return ['error' => get_string('assign_ux_authorship_mode_invalid', 'local_dixeo')];
    }

    /**
     * Persist initial confidence / quiz data when a persistence adapter is set.
     *
     * @param int $userid Student id.
     * @param int $submissionid Assign submission id.
     * @param float $initialconfidence Confidence 0–100.
     * @param array|null $quizdata Quiz structure or null.
     * @param string $initialexplanation Reasons for the initial score.
     * @return \stdClass|null Created record, or null if no persistence / failure.
     */
    public function apply_authorship_confidence(
        int $userid,
        int $submissionid,
        float $initialconfidence,
        ?array $quizdata = null,
        string $initialexplanation = ''
    ): ?\stdClass {
        if ($this->persistence === null) {
            return null;
        }
        return $this->persistence->create_authorship_record(
            $userid,
            'mod_assign',
            'submission',
            $submissionid,
            $initialconfidence,
            $quizdata,
            $initialexplanation
        );
    }

    /**
     * Persist final quiz evaluation when a persistence adapter is set.
     *
     * @param int $recordid Authorship record id.
     * @param array $responses Question id => answer.
     * @param float $finalconfidence Final confidence.
     * @param float|null $quizgrade Objective grade or null.
     * @param string $finalexplanation Reasons for the final score.
     * @param string $quizexplanation How the verification test was judged overall.
     * @param array $questionfeedbacks Per-question notes, in question order.
     * @return \stdClass|null Updated record, or null if no persistence / failure.
     */
    public function apply_authorship_final(
        int $recordid,
        array $responses,
        float $finalconfidence,
        ?float $quizgrade,
        string $finalexplanation = '',
        string $quizexplanation = '',
        array $questionfeedbacks = []
    ): ?\stdClass {
        if ($this->persistence === null) {
            return null;
        }
        return $this->persistence->save_quiz_result(
            $recordid,
            $responses,
            $finalconfidence,
            $quizgrade,
            $finalexplanation,
            $quizexplanation,
            $questionfeedbacks
        );
    }

    /**
     * Stop a send of a student's work unless the people concerned have accepted the current terms.
     *
     * The acting user is always checked. When the acting user sends another user's work, that
     * student, whose data is sent, is checked too. While Dixeo is off for the course this is a
     * no-op, so the job service still reports the switch.
     *
     * @param int $courseid Course id.
     * @param int $studentuserid Student whose submission or answers are sent.
     * @return void
     * @throws consent_required_exception When either acceptance is missing.
     */
    private function assert_may_send(int $courseid, int $studentuserid): void {
        global $USER;

        $consent = new consent_service();
        $consent->require_accepted_for_course((int) $USER->id, $courseid);
        if ($studentuserid !== (int) $USER->id) {
            $consent->require_accepted_for_course($studentuserid, $courseid, 'error:consent_subject_not_current');
        }
    }

    /**
     * Submit a request, waiting for the result when a job type is given.
     *
     * @param string $endpoint API endpoint.
     * @param array $request Built request with payload and files keys.
     * @param string|null $jobtype Job type to poll for, or null to return at once.
     * @param int $cmid Assign course module id.
     * @param job_quota|null $quota Optional job quota, enforced by job_service.
     * @return operation_result
     * @throws api_exception
     */
    private function submit(
        string $endpoint,
        array $request,
        ?string $jobtype,
        int $cmid,
        ?job_quota $quota = null
    ): operation_result {
        $metadata = job_binding_metadata::for_module('assign', $cmid);

        if ($jobtype === null) {
            return $this->jobservice->submit_job(
                $endpoint,
                $request['payload'],
                self::COMPONENT,
                $metadata,
                files: $request['files'],
                quota: $quota
            );
        }

        return $this->jobservice->submit_and_wait(
            $endpoint,
            $request['payload'],
            $jobtype,
            self::COMPONENT,
            $metadata,
            files: $request['files'],
            quota: $quota
        );
    }

    /**
     * Build a review/grade request from the assignment and the submission.
     *
     * @param int $courseid Course id.
     * @param int $cmid Cm id.
     * @param int $studentuserid Student id.
     * @return array{payload: array, files: list<\stored_file>}
     * @throws \moodle_exception
     */
    private function build_assignment_request(int $courseid, int $cmid, int $studentuserid): array {
        $ctx = $this->reader->get_assignment_context($cmid, $courseid);
        $request = $this->build_submission_request($courseid, $cmid, $studentuserid, (int) $ctx['assignmentid']);

        $request['payload'] += [
            'name' => (string) $ctx['name'],
            'intro' => (string) ($ctx['intro'] ?? ''),
            'activity' => (string) ($ctx['activity'] ?? ''),
            'gradingMethod' => (string) ($ctx['grading_method'] ?? 'simple'),
            'criteria' => $ctx['criteria'] ?? [],
        ];
        return $request;
    }

    /**
     * Build an authorship request for one step.
     *
     * @param int $courseid Course id.
     * @param int $cmid Cm id.
     * @param int $studentuserid Student id.
     * @param string $mode Mode.
     * @param array $options Options.
     * @return array{payload: array, files: list<\stored_file>}
     * @throws \moodle_exception
     */
    private function build_authorship_request(
        int $courseid,
        int $cmid,
        int $studentuserid,
        string $mode,
        array $options
    ): array {
        if ($mode === self::MODE_FINAL) {
            $initialconfidence = $options['initialConfidence'] ?? $options['initial_confidence'] ?? null;
            $questions = $options['questions'] ?? [];
            $answers = $options['answers'] ?? [];
            if ($initialconfidence === null || !is_array($questions) || $questions === [] || !is_array($answers)) {
                throw new \moodle_exception('assign_ux_authorship_final_incomplete', 'local_dixeo');
            }
            return [
                'payload' => $this->with_scope($courseid, [
                    'initialConfidence' => (float) $initialconfidence,
                    'questions' => $questions,
                    'answers' => (object) array_map('strval', $answers),
                ]),
                'files' => [],
            ];
        }

        $ctx = $this->reader->get_assignment_context($cmid, $courseid);
        $request = $this->build_submission_request($courseid, $cmid, $studentuserid, (int) $ctx['assignmentid']);

        if ($mode === self::MODE_QUIZ) {
            $request['payload'] += [
                'trueFalseCount' => (int) ($options['trueFalseCount'] ?? $options['true_false_count'] ?? 1),
                'multipleChoiceCount' => (int) ($options['multipleChoiceCount'] ?? $options['multiple_choice_count'] ?? 1),
                'openCount' => (int) ($options['openCount'] ?? $options['open_count'] ?? 1),
            ];
        }
        return $request;
    }

    /**
     * Read the submission: its text in the payload, its readable files alongside.
     *
     * @param int $courseid Course id.
     * @param int $cmid Cm id.
     * @param int $studentuserid Student id.
     * @param int $assignmentid Assign instance id.
     * @return array{payload: array, files: list<\stored_file>}
     * @throws \moodle_exception
     */
    private function build_submission_request(int $courseid, int $cmid, int $studentuserid, int $assignmentid): array {
        $submission = $this->reader->get_submission_data($cmid, $studentuserid, $courseid);
        $block = $this->reader->build_submission_block_for_ai($assignmentid, $submission);
        if (isset($block['error'])) {
            throw new \moodle_exception('assign_ux_submission_invalid', 'local_dixeo', '', $block['error']);
        }

        $text = (string) ($block['content'] ?? '');
        if (!empty($block['warning'])) {
            $text = $block['warning'] . "\n\n" . $text;
        }

        return [
            'payload' => $this->with_scope($courseid, ['submissionText' => $text]),
            'files' => array_slice($block['files'], 0, self::MAX_FILES),
        ];
    }

    /**
     * Add the course and namespace every request carries.
     *
     * @param int $courseid Course id.
     * @param array $payload Payload.
     * @return array
     */
    private function with_scope(int $courseid, array $payload): array {
        $payload['courseId'] = (string) $courseid;
        if ($this->namespace !== null && $this->namespace !== '') {
            $payload['namespace'] = $this->namespace;
        }
        return $payload;
    }

    /**
     * Normalise generated quiz questions; see {@see self::map_authorship_result()}.
     *
     * @param mixed $questions Raw questions from the API.
     * @return list<array<string, mixed>>
     */
    private static function normalise_quiz_questions($questions): array {
        if (!is_array($questions)) {
            return [];
        }

        $out = [];
        $used = [];
        foreach ($questions as $question) {
            if (count($out) >= self::QUIZ_MAX_QUESTIONS) {
                break;
            }
            if (!is_array($question) || !in_array($question['type'] ?? null, self::QUIZ_TYPES, true)) {
                continue;
            }
            $text = self::capped_text($question['text'] ?? null, self::QUIZ_MAX_TEXT_CHARS);
            if ($text === '') {
                continue;
            }

            $id = self::quiz_question_id($question['id'] ?? null, count($out), $used);
            $used[$id] = true;
            $normalised = ['id' => $id, 'type' => $question['type'], 'text' => $text];

            if (is_array($question['options'] ?? null)) {
                $normalised['options'] = self::normalise_quiz_options($question['options']);
            }
            $correct = $question['correct'] ?? null;
            if (is_int($correct)) {
                $normalised['correct'] = $correct;
            } else if (is_string($correct)) {
                $normalised['correct'] = self::capped_text($correct, self::QUIZ_MAX_ID_LENGTH);
            }
            $out[] = $normalised;
        }

        return $out;
    }

    /**
     * The generated id when it is safe, short and unused; otherwise q plus the position, made unique.
     *
     * @param mixed $raw Generated id.
     * @param int $index Position of the question in the normalised quiz.
     * @param array $used Ids already taken, as keys.
     * @return string
     */
    private static function quiz_question_id($raw, int $index, array $used): string {
        if (is_string($raw) || is_int($raw)) {
            $raw = (string) $raw;
            $clean = clean_param($raw, PARAM_ALPHANUMEXT);
            if ($clean !== '' && $clean === $raw && strlen($clean) <= self::QUIZ_MAX_ID_LENGTH && !isset($used[$clean])) {
                return $clean;
            }
        }

        $id = 'q' . $index;
        $suffix = 1;
        while (isset($used[$id])) {
            $id = 'q' . $index . '_' . $suffix++;
        }
        return $id;
    }

    /**
     * Keep at most {@see self::QUIZ_MAX_OPTIONS} options as {value, text} strings.
     *
     * @param array $options Raw options: strings, or arrays with value and text.
     * @return list<array{value: string, text: string}>
     */
    private static function normalise_quiz_options(array $options): array {
        $out = [];
        foreach ($options as $option) {
            if (count($out) >= self::QUIZ_MAX_OPTIONS) {
                break;
            }
            if (is_array($option)) {
                $value = $option['value'] ?? $option['text'] ?? null;
                $text = $option['text'] ?? $option['value'] ?? null;
            } else {
                $value = $option;
                $text = $option;
            }
            $value = self::capped_text($value, self::QUIZ_MAX_ID_LENGTH);
            $text = self::capped_text($text, self::QUIZ_MAX_TEXT_CHARS);
            if ($value === '' && $text === '') {
                continue;
            }
            $out[] = ['value' => $value, 'text' => $text];
        }
        return $out;
    }

    /**
     * Trimmed scalar text capped at $max characters, or an empty string.
     *
     * @param mixed $value Raw value.
     * @param int $max Most characters kept.
     * @return string
     */
    private static function capped_text($value, int $max): string {
        if (!is_scalar($value) || is_bool($value)) {
            return '';
        }
        return trim(\core_text::substr(trim((string) $value), 0, $max));
    }

    /**
     * Error returned for a grade proposal that does not fit the assignment.
     *
     * @return array{error: string}
     */
    private static function invalid_grade(): array {
        return ['error' => get_string('assign_ux_result_invalid', 'local_dixeo')];
    }

    /**
     * A finite number within [0, $max], or null.
     *
     * @param mixed $value Raw value from the API.
     * @param float $max Upper bound.
     * @return float|null
     */
    private static function bounded_number($value, float $max): ?float {
        if (is_bool($value) || !is_numeric($value)) {
            return null;
        }
        $number = (float) $value;
        if (!is_finite($number) || $number < 0 || $number > $max) {
            return null;
        }
        return $number;
    }

    /**
     * A positive whole-number id from an int or a digit string, or null.
     *
     * @param mixed $value Raw value from the API.
     * @return int|null
     */
    private static function whole_id($value): ?int {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }
        if (is_string($value) && preg_match('/^[1-9]\d{0,9}$/', $value)) {
            return (int) $value;
        }
        return null;
    }

    /**
     * Check proposed guide or rubric criteria against the definition and normalise them.
     *
     * @param string $method guide or rubric.
     * @param mixed $definition Criteria from the assignment context.
     * @param array $proposed Criteria from the API.
     * @return list<array<string, mixed>>|null Normalised criteria in definition order, or null when invalid.
     */
    private static function map_criteria(string $method, $definition, array $proposed): ?array {
        if (!is_array($definition) || $definition === []) {
            return null;
        }
        $byid = [];
        foreach ($definition as $criterion) {
            $byid[(int) ($criterion['id'] ?? 0)] = $criterion;
        }
        unset($byid[0]);
        if ($byid === []) {
            return null;
        }

        $accepted = [];
        foreach ($proposed as $entry) {
            $id = is_array($entry) ? self::whole_id($entry['id'] ?? null) : null;
            if ($id === null || !isset($byid[$id]) || isset($accepted[$id])) {
                return null;
            }
            $remark = is_scalar($entry['remark'] ?? null) ? trim((string) $entry['remark']) : '';

            if ($method === 'guide') {
                $score = self::bounded_number($entry['score'] ?? null, (float) ($byid[$id]['maxscore'] ?? 0));
                if ($score === null) {
                    return null;
                }
                $accepted[$id] = ['id' => $id, 'score' => $score, 'remark' => $remark];
                continue;
            }

            $levelid = self::whole_id($entry['levelid'] ?? null);
            $levelids = array_map(
                static fn($level): int => (int) ($level['id'] ?? 0),
                is_array($byid[$id]['levels'] ?? null) ? $byid[$id]['levels'] : []
            );
            if ($levelid === null || !in_array($levelid, $levelids, true)) {
                return null;
            }
            $accepted[$id] = ['id' => $id, 'levelid' => $levelid, 'remark' => $remark];
        }

        if (count($accepted) !== count($byid)) {
            return null;
        }

        $ordered = [];
        foreach (array_keys($byid) as $id) {
            $ordered[] = $accepted[$id];
        }
        return $ordered;
    }

    /**
     * Keep only non-empty scalar strings from a list.
     *
     * @param mixed $value Raw list from the API.
     * @return list<string>
     */
    private static function string_list($value): array {
        if (!is_array($value)) {
            return [];
        }

        $out = [];
        foreach ($value as $item) {
            if (!is_scalar($item)) {
                continue;
            }
            $line = trim((string) $item);
            if ($line !== '') {
                $out[] = $line;
            }
        }

        return $out;
    }
}
