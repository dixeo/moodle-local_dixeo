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
 * Privacy provider tests for local_dixeo.
 *
 * @package    local_dixeo
 * @category   test
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_dixeo;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_dixeo\api\client;
use local_dixeo\api\exception\api_exception;
use local_dixeo\event\privacy_request_failed;
use local_dixeo\external\service_factory;
use local_dixeo\privacy\provider;
use local_dixeo\privacy\remote_state;
use local_dixeo\repository\job_repository;
use local_dixeo\repository\tutor_usage_rollup_repository;
use local_dixeo\service\tutor_service;
use local_dixeo\task\erase_tutor_conversations;

/**
 * Privacy provider tests.
 *
 * @covers \local_dixeo\privacy\provider
 */
final class privacy_provider_test extends \core_privacy\tests\provider_testcase {
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        service_factory::reset();
    }

    public function tearDown(): void {
        service_factory::reset();
        parent::tearDown();
    }

    /**
     * Insert a course AI sync row linked to a user.
     *
     * @param int $courseid Course ID.
     * @param int $userid User ID for enabledby.
     * @param int|null $disabledby Optional disabledby user ID.
     * @return int Inserted record ID.
     */
    private function insert_course_ai_record(int $courseid, int $userid, ?int $disabledby = null): int {
        global $DB;

        $now = time();
        return (int) $DB->insert_record('local_dixeo_course_ai', (object) [
            'courseid' => $courseid,
            'enabled' => 1,
            'syncstatus' => 'synchronized',
            'errorcount' => 0,
            'errormessage' => null,
            'enabledby' => $userid,
            'enabledat' => $now,
            'disabledby' => $disabledby,
            'disabledat' => $disabledby ? $now : null,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
    }

    /**
     * Register a local job binding for privacy tests.
     *
     * @param string $jobid Remote job id.
     * @param int $courseid Course id (0 for pre-course jobs).
     * @param int $userid Initiating user id.
     * @return void
     */
    private function insert_job_record(string $jobid, int $courseid, int $userid): void {
        (new job_repository())->register($jobid, $courseid, $userid, 'default', 'course_structure');
    }

    public function test_get_metadata(): void {
        $collection = new collection('local_dixeo');
        $items = provider::get_metadata($collection)->get_collection();

        $names = array_map(static fn($item) => $item->get_name(), $items);
        $this->assertContains('local_dixeo_course_ai', $names);
        $this->assertContains('local_dixeo_jobs', $names);
        $this->assertContains('local_dixeo_image_job', $names);
        $this->assertContains('local_dixeo_tutor_synthesis', $names);
        $this->assertContains('dixeo_api', $names);

        $external = null;
        foreach ($items as $item) {
            if ($item->get_name() === 'dixeo_api') {
                $external = $item;
                break;
            }
        }
        $this->assertNotNull($external);
        $fields = array_keys($external->get_privacy_fields());
        $expectedfields = [
            'courseId',
            'userId',
            'message',
            'instructions',
            'context',
            'pageContext',
            'moduleType',
            'templateId',
            'name',
            'description',
            'templateDefinition',
            'title',
            'summary',
            'images',
            'files',
            'namespace',
        ];
        foreach ($expectedfields as $field) {
            $this->assertContains($field, $fields, "External metadata must declare {$field}");
        }
    }

    public function test_get_contexts_for_userid_empty_without_data(): void {
        $user = $this->getDataGenerator()->create_user();
        $contextlist = provider::get_contexts_for_userid((int) $user->id);
        $this->assertCount(0, $contextlist);
    }

    public function test_get_contexts_for_userid_with_enabledby(): void {
        $user = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $this->insert_course_ai_record((int) $course->id, (int) $user->id);

        $contextlist = provider::get_contexts_for_userid((int) $user->id);
        $coursecontext = \context_course::instance((int) $course->id);
        $this->assertEquals([$coursecontext->id], $contextlist->get_contextids());
    }

    public function test_export_and_delete_user_data(): void {
        global $DB;

        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $othercourse = $this->getDataGenerator()->create_course();

        $this->insert_course_ai_record((int) $course->id, (int) $user->id);
        $this->insert_course_ai_record((int) $othercourse->id, (int) $other->id);

        $coursecontext = \context_course::instance((int) $course->id);
        writer::reset();

        $approved = new approved_contextlist($user, 'local_dixeo', [$coursecontext->id]);
        provider::export_user_data($approved);

        $writer = writer::with_context($coursecontext);
        $this->assertTrue($writer->has_any_data());

        provider::delete_data_for_user($approved);

        $record = $DB->get_record('local_dixeo_course_ai', ['courseid' => $course->id], '*', MUST_EXIST);
        $this->assertNull($record->enabledby);
        $this->assertNull($record->enabledat);
        $this->assertEquals(1, (int) $record->enabled);

        $this->assertTrue($DB->record_exists('local_dixeo_course_ai', [
            'courseid' => $othercourse->id,
            'enabledby' => $other->id,
        ]));
    }

    public function test_get_users_in_context_and_delete_users(): void {
        global $DB;

        $user1 = $this->getDataGenerator()->create_user();
        $user2 = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $this->insert_course_ai_record((int) $course->id, (int) $user1->id, (int) $user2->id);

        $coursecontext = \context_course::instance((int) $course->id);
        $userlist = new userlist($coursecontext, 'local_dixeo');
        provider::get_users_in_context($userlist);
        $userids = $userlist->get_userids();

        $this->assertContains((int) $user1->id, $userids);
        $this->assertContains((int) $user2->id, $userids);

        $approved = new approved_userlist($coursecontext, 'local_dixeo', [$user1->id]);
        provider::delete_data_for_users($approved);

        $record = $DB->get_record('local_dixeo_course_ai', ['courseid' => $course->id], '*', MUST_EXIST);
        $this->assertNull($record->enabledby);
        $this->assertEquals((int) $user2->id, (int) $record->disabledby);
    }

    public function test_delete_data_for_all_users_in_context(): void {
        global $DB;

        $user = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $this->insert_course_ai_record((int) $course->id, (int) $user->id);

        $client = $this->createMock(client::class);
        $client->expects($this->once())
            ->method('delete_files')
            ->with((string) $course->id)
            ->willReturn([]);
        service_factory::set_test_client($client);

        $coursecontext = \context_course::instance((int) $course->id);
        provider::delete_data_for_all_users_in_context($coursecontext);

        $this->assertFalse($DB->record_exists('local_dixeo_course_ai', ['courseid' => $course->id]));
    }

    public function test_get_contexts_for_userid_includes_system_for_pre_course_jobs(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->insert_job_record('pre-course-job', 0, (int) $user->id);

        $contextlist = provider::get_contexts_for_userid((int) $user->id);
        $systemcontext = \context_system::instance();

        $this->assertEquals([$systemcontext->id], $contextlist->get_contextids());
    }

    public function test_export_and_delete_pre_course_job_under_system_context(): void {
        global $DB;

        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $this->insert_job_record('pre-course-job', 0, (int) $user->id);
        $this->insert_job_record('other-pre-course-job', 0, (int) $other->id);

        $systemcontext = \context_system::instance();
        writer::reset();

        $approved = new approved_contextlist($user, 'local_dixeo', [$systemcontext->id]);
        provider::export_user_data($approved);

        $writer = writer::with_context($systemcontext);
        $this->assertTrue($writer->has_any_data());

        provider::delete_data_for_user($approved);

        $this->assertFalse($DB->record_exists('local_dixeo_jobs', [
            'jobid' => 'pre-course-job',
            'userid' => $user->id,
            'courseid' => 0,
        ]));
        $this->assertTrue($DB->record_exists('local_dixeo_jobs', [
            'jobid' => 'other-pre-course-job',
            'userid' => $other->id,
            'courseid' => 0,
        ]));
    }

    public function test_get_users_in_context_and_delete_users_for_pre_course_jobs(): void {
        global $DB;

        $user1 = $this->getDataGenerator()->create_user();
        $user2 = $this->getDataGenerator()->create_user();
        $this->insert_job_record('pre-course-1', 0, (int) $user1->id);
        $this->insert_job_record('pre-course-2', 0, (int) $user2->id);

        $systemcontext = \context_system::instance();
        $userlist = new userlist($systemcontext, 'local_dixeo');
        provider::get_users_in_context($userlist);
        $userids = $userlist->get_userids();

        $this->assertContains((int) $user1->id, $userids);
        $this->assertContains((int) $user2->id, $userids);

        $approved = new approved_userlist($systemcontext, 'local_dixeo', [$user1->id]);
        provider::delete_data_for_users($approved);

        $this->assertFalse($DB->record_exists('local_dixeo_jobs', [
            'jobid' => 'pre-course-1',
            'userid' => $user1->id,
        ]));
        $this->assertTrue($DB->record_exists('local_dixeo_jobs', [
            'jobid' => 'pre-course-2',
            'userid' => $user2->id,
        ]));
    }

    public function test_delete_data_for_all_users_in_system_context_removes_pre_course_jobs(): void {
        global $DB;

        $user = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $this->insert_job_record('pre-course-job', 0, (int) $user->id);
        $this->insert_job_record('course-job', (int) $course->id, (int) $user->id);

        provider::delete_data_for_all_users_in_context(\context_system::instance());

        $this->assertFalse($DB->record_exists('local_dixeo_jobs', ['jobid' => 'pre-course-job']));
        $this->assertTrue($DB->record_exists('local_dixeo_jobs', ['jobid' => 'course-job']));
    }

    /**
     * Configured API client so conversation export and erasure run.
     *
     * @return void
     */
    private function configure_api_client(): void {
        $client = $this->createMock(client::class);
        $client->method('is_configured')->willReturn(true);
        service_factory::set_test_client($client);
    }

    /**
     * Export writes the tutor conversation, and erasure asks the API to delete it.
     */
    public function test_export_and_delete_include_tutor_conversation(): void {
        $user = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $this->insert_course_ai_record((int) $course->id, (int) $user->id);
        $this->configure_api_client();

        $tutor = $this->createMock(tutor_service::class);
        $tutor->expects($this->once())
            ->method('export_conversation')
            ->with((int) $course->id, (int) $user->id)
            ->willReturn([
                ['id' => 'msg-1', 'role' => 'user', 'content' => 'How do I revise?', 'time' => 1750000000],
            ]);
        $tutor->expects($this->once())
            ->method('delete_conversations')
            ->with((int) $course->id, (int) $user->id)
            ->willReturn(1);
        service_factory::set_test_tutor_service($tutor);

        $context = \context_course::instance((int) $course->id);
        writer::reset();
        $approved = new approved_contextlist($user, 'local_dixeo', [$context->id]);
        provider::export_user_data($approved);

        $exported = writer::with_context($context)->get_data([
            get_string('privacy:path:conversation', 'local_dixeo'),
        ]);
        $this->assertSame('How do I revise?', $exported->messages[0]->content);

        provider::delete_data_for_user($approved);
    }

    /**
     * A failed conversation erasure is queued and is not reported as success.
     */
    public function test_delete_user_queues_conversation_erasure_when_api_fails(): void {
        $user = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $this->insert_course_ai_record((int) $course->id, (int) $user->id);
        $this->configure_api_client();

        $tutor = $this->createMock(tutor_service::class);
        $tutor->expects($this->once())
            ->method('delete_conversations')
            ->willThrowException(new api_exception('server_error', 'upstream 503', 503));
        service_factory::set_test_tutor_service($tutor);

        $context = \context_course::instance((int) $course->id);
        $approved = new approved_contextlist($user, 'local_dixeo', [$context->id]);

        $this->expectException(api_exception::class);
        try {
            provider::delete_data_for_user($approved);
        } finally {
            $this->assertSame([[(int) $course->id, (int) $user->id]], $this->queued_erasure_scopes());
        }
    }

    /**
     * Scopes of every queued tutor conversation erasure.
     *
     * @return array<int, array{0: int|null, 1: int|null}> Course and user of each task.
     */
    private function queued_erasure_scopes(): array {
        $scopes = [];
        foreach (\core\task\manager::get_adhoc_tasks(erase_tutor_conversations::class) as $task) {
            $data = $task->get_custom_data();
            $scopes[] = [
                isset($data->courseid) ? (int) $data->courseid : null,
                isset($data->userid) ? (int) $data->userid : null,
            ];
        }
        return $scopes;
    }

    /**
     * Privacy failure notifications sent by local_dixeo.
     *
     * @param \phpunit_message_sink $sink Redirected messages.
     * @return array
     */
    private function failure_notifications(\phpunit_message_sink $sink): array {
        return array_values(array_filter(
            $sink->get_messages(),
            static fn($message): bool => $message->component === 'local_dixeo' && $message->eventtype === 'privacyfailure'
        ));
    }

    /**
     * Privacy failure events.
     *
     * @param \phpunit_event_sink $sink Redirected events.
     * @return array
     */
    private function failure_events(\phpunit_event_sink $sink): array {
        return array_values(array_filter(
            $sink->get_events(),
            static fn($event): bool => $event instanceof privacy_request_failed
        ));
    }

    /**
     * Put the site in the state where data was sent to Dixeo but the key is gone.
     */
    private function make_api_unreachable(): void {
        remote_state::record_transfer();
        service_factory::set_test_client(new client('https://api.dixeo.test', ''));
    }

    /**
     * On a configured site, conversations listed by the API add course contexts and users.
     */
    public function test_remote_conversations_are_discovered(): void {
        $user = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $other = $this->getDataGenerator()->create_user();
        $this->configure_api_client();

        $tutor = $this->createMock(tutor_service::class);
        $tutor->method('list_conversations')->willReturnCallback(
            function (?int $courseid, ?int $userid) use ($course, $user, $other): array {
                if ($userid !== null) {
                    return [['courseid' => (int) $course->id, 'userid' => $userid]];
                }
                return [
                    ['courseid' => (int) $course->id, 'userid' => (int) $user->id],
                    ['courseid' => (int) $course->id, 'userid' => (int) $other->id],
                ];
            }
        );
        service_factory::set_test_tutor_service($tutor);

        $context = \context_course::instance((int) $course->id);
        $this->assertContainsEquals($context->id, provider::get_contexts_for_userid((int) $user->id)->get_contextids());

        $userlist = new userlist($context, 'local_dixeo');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing([(int) $user->id, (int) $other->id], $userlist->get_userids());
    }

    /**
     * A site that never sent data makes no remote call and queues nothing.
     */
    public function test_never_makes_no_remote_call(): void {
        $user = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $this->insert_course_ai_record((int) $course->id, (int) $user->id);
        unset_config(remote_state::CONFIG_TRANSFERRED, 'local_dixeo');
        service_factory::set_test_client(new client('https://api.dixeo.test', ''));

        $tutor = $this->createMock(tutor_service::class);
        $tutor->expects($this->never())->method('list_conversations');
        $tutor->expects($this->never())->method('export_conversation');
        $tutor->expects($this->never())->method('delete_conversations');
        service_factory::set_test_tutor_service($tutor);

        $context = \context_course::instance((int) $course->id);
        provider::get_contexts_for_userid((int) $user->id);
        provider::get_users_in_context(new userlist($context, 'local_dixeo'));
        $approved = new approved_contextlist($user, 'local_dixeo', [$context->id]);
        provider::export_user_data($approved);
        provider::delete_data_for_user($approved);

        $this->assertSame([], $this->queued_erasure_scopes());
    }

    /**
     * A missing key after a transfer is reported once on export, and erasure queues and fails.
     */
    public function test_unreachable_reports_and_queues(): void {
        $user = $this->getDataGenerator()->create_user();
        $course1 = $this->getDataGenerator()->create_course();
        $course2 = $this->getDataGenerator()->create_course();
        $this->make_api_unreachable();

        $tutor = $this->createMock(tutor_service::class);
        $tutor->expects($this->never())->method('export_conversation');
        $tutor->expects($this->never())->method('delete_conversations');
        service_factory::set_test_tutor_service($tutor);

        $contextids = [
            \context_course::instance((int) $course1->id)->id,
            \context_course::instance((int) $course2->id)->id,
        ];
        $approved = new approved_contextlist($user, 'local_dixeo', $contextids);

        $messages = $this->redirectMessages();
        $events = $this->redirectEvents();
        provider::export_user_data($approved);
        $this->assertCount(count(get_admins()), $this->failure_notifications($messages));
        $failures = $this->failure_events($events);
        $this->assertCount(1, $failures);
        $this->assertSame(remote_state::ERROR_NOT_CONFIGURED, $failures[0]->other['errorcode']);

        $erasure = new approved_contextlist($user, 'local_dixeo', [$contextids[0]]);
        try {
            provider::delete_data_for_user($erasure);
            $this->fail('An unreachable erasure must not complete as a success.');
        } catch (api_exception $e) {
            $this->assertSame(remote_state::ERROR_NOT_CONFIGURED, $e->get_error_code());
        }
        $this->assertSame([[(int) $course1->id, (int) $user->id]], $this->queued_erasure_scopes());
    }

    /**
     * Discovery reports an API failure and adds nothing.
     */
    public function test_discovery_reports_api_failure(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->configure_api_client();
        $tutor = $this->createMock(tutor_service::class);
        $tutor->method('list_conversations')->willThrowException(new api_exception('connection_error', 'down', 0));
        service_factory::set_test_tutor_service($tutor);

        $events = $this->redirectEvents();
        $this->redirectMessages();
        $this->assertSame([], provider::get_contexts_for_userid((int) $user->id)->get_contextids());
        $failures = $this->failure_events($events);
        $this->assertCount(1, $failures);
        $this->assertSame('connection_error', $failures[0]->other['errorcode']);
        $this->assertSame([], $this->queued_erasure_scopes());
    }

    /**
     * Repeated API failures for the same scope queue one task.
     */
    public function test_api_failure_queues_one_deduplicated_task(): void {
        $course = $this->getDataGenerator()->create_course();
        $this->configure_api_client();
        $tutor = $this->createMock(tutor_service::class);
        $tutor->method('delete_conversations')->willThrowException(new api_exception('server_error', 'down', 503));
        service_factory::set_test_tutor_service($tutor);

        $context = \context_course::instance((int) $course->id);
        foreach ([1, 2] as $attempt) {
            try {
                provider::delete_data_for_all_users_in_context($context);
                $this->fail('A failed erasure must throw on attempt ' . $attempt);
            } catch (api_exception $e) {
                $this->assertSame('server_error', $e->get_error_code());
            }
        }

        $this->assertSame([[(int) $course->id, null]], $this->queued_erasure_scopes());
    }

    /**
     * Deleting a course or a user queues exactly one erasure of their conversations.
     */
    public function test_course_and_user_deletion_queue_erasure(): void {
        $this->configure_api_client();
        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_user();

        delete_course($course, false);
        $this->assertSame([[(int) $course->id, null]], $this->queued_erasure_scopes());

        delete_user($user);
        $this->assertContains([null, (int) $user->id], $this->queued_erasure_scopes());
        $this->assertCount(2, $this->queued_erasure_scopes());
    }

    /**
     * Deleting a course or a user on a site that never sent data queues nothing.
     */
    public function test_deletion_queues_nothing_when_never_transferred(): void {
        unset_config(remote_state::CONFIG_TRANSFERRED, 'local_dixeo');
        service_factory::set_test_client(new client('https://api.dixeo.test', ''));
        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_user();

        delete_course($course, false);
        delete_user($user);

        $this->assertSame([], $this->queued_erasure_scopes());
    }

    /**
     * Insert a daily tutor usage row.
     *
     * @param int $userid User id.
     * @param int $courseid Course id (0 for site-wide rows).
     * @param int $daystart Day start.
     */
    private function insert_daily_row(int $userid, int $courseid, int $daystart): void {
        global $DB;

        $record = (object) [
            'daystart' => $daystart,
            'courseid' => $courseid,
            'userid' => $userid,
            'messages' => 3,
            'msgnormal' => 2,
            'msgguide' => 1,
            'msgquiz' => 0,
            'msgteach' => 0,
            'quizcreated' => 1,
            'lessoncreated' => 0,
            'lastactive' => $daystart + HOURSECS,
        ];
        for ($k = 0; $k < 8; $k++) {
            $record->{'slot' . $k} = $k === 0 ? 3 : 0;
        }
        $DB->insert_record(tutor_usage_rollup_repository::TABLE_DAILY, $record);
    }

    /**
     * Daily tutor usage totals are exported and deleted with the user's course data.
     */
    public function test_export_and_delete_tutor_usage_daily(): void {
        global $DB;

        $user = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $daystart = usergetmidnight(time() - DAYSECS);
        $this->insert_daily_row((int) $user->id, (int) $course->id, $daystart);

        $coursecontext = \context_course::instance((int) $course->id);
        writer::reset();
        $approved = new approved_contextlist($user, 'local_dixeo', [$coursecontext->id]);
        provider::export_user_data($approved);

        $data = writer::with_context($coursecontext)->get_data([get_string('privacy:path:tutor_usage', 'local_dixeo')]);
        $this->assertCount(1, $data->daily);
        $daily = $data->daily[0];
        $this->assertSame((int) $course->id, $daily->courseid);
        $this->assertSame(3, $daily->messages);
        $this->assertSame(2, $daily->msgnormal);
        $this->assertSame(1, $daily->quizcreated);
        $this->assertSame([3, 0, 0, 0, 0, 0, 0, 0], $daily->slots);
        $this->assertSame(\core_privacy\local\request\transform::datetime($daystart), $daily->daystart);

        provider::delete_data_for_user($approved);
        $this->assertFalse($DB->record_exists(tutor_usage_rollup_repository::TABLE_DAILY, ['userid' => $user->id]));
    }

    /**
     * Deleting a course context removes its daily tutor usage totals.
     */
    public function test_course_context_deletion_removes_tutor_usage_daily(): void {
        global $DB;

        $user = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $othercourse = $this->getDataGenerator()->create_course();
        $daystart = usergetmidnight(time() - DAYSECS);
        $this->insert_daily_row((int) $user->id, (int) $course->id, $daystart);
        $this->insert_daily_row((int) $user->id, (int) $othercourse->id, $daystart);

        $client = $this->createMock(client::class);
        $client->method('delete_files')->willReturn([]);
        service_factory::set_test_client($client);

        provider::delete_data_for_all_users_in_context(\context_course::instance((int) $course->id));

        $this->assertFalse($DB->record_exists(tutor_usage_rollup_repository::TABLE_DAILY, ['courseid' => $course->id]));
        $this->assertTrue($DB->record_exists(tutor_usage_rollup_repository::TABLE_DAILY, ['courseid' => $othercourse->id]));
    }

    /**
     * A daily row with no matching event is discovered and erased.
     */
    public function test_daily_rows_without_events_are_discovered_and_deleted(): void {
        global $DB;

        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $daystart = usergetmidnight(time() - DAYSECS);
        $this->insert_daily_row((int) $user->id, (int) $course->id, $daystart);
        $this->insert_daily_row((int) $user->id, 0, $daystart);
        $this->insert_daily_row((int) $other->id, (int) $course->id, $daystart);

        $coursecontext = \context_course::instance((int) $course->id);
        $systemcontext = \context_system::instance();
        $contextids = provider::get_contexts_for_userid((int) $user->id)->get_contextids();
        $this->assertContains((int) $coursecontext->id, array_map('intval', $contextids));
        $this->assertContains((int) $systemcontext->id, array_map('intval', $contextids));

        $userlist = new userlist($coursecontext, 'local_dixeo');
        provider::get_users_in_context($userlist);
        $this->assertContains((int) $user->id, $userlist->get_userids());
        $this->assertContains((int) $other->id, $userlist->get_userids());

        $userlist = new userlist($systemcontext, 'local_dixeo');
        provider::get_users_in_context($userlist);
        $this->assertContains((int) $user->id, $userlist->get_userids());

        provider::delete_data_for_user(new approved_contextlist($user, 'local_dixeo', [$systemcontext->id]));
        $this->assertFalse($DB->record_exists(tutor_usage_rollup_repository::TABLE_DAILY, ['userid' => $user->id]));
        $this->assertTrue($DB->record_exists(tutor_usage_rollup_repository::TABLE_DAILY, ['userid' => $other->id]));

        provider::delete_data_for_users(new approved_userlist($coursecontext, 'local_dixeo', [(int) $other->id]));
        $this->assertFalse($DB->record_exists(tutor_usage_rollup_repository::TABLE_DAILY, ['userid' => $other->id]));
    }

    /**
     * Decisions recorded while the consent switch was on are exported and deleted after it is turned off.
     */
    public function test_consent_rows_are_exported_and_deleted_with_the_switch_off(): void {
        global $DB;

        $generator = $this->getDataGenerator()->get_plugin_generator('local_dixeo');
        $generator->set_consent_enabled(true);
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $generator->create_terms_acceptance(['userid' => $user->id]);
        $generator->create_terms_acceptance(['userid' => $other->id]);
        $this->assertTrue($DB->record_exists(provider::TABLE_CONSENT, ['userid' => $user->id]));

        $generator->set_consent_enabled(false);
        $systemcontext = \context_system::instance();
        $contextids = array_map('intval', provider::get_contexts_for_userid((int) $user->id)->get_contextids());
        $this->assertContains((int) $systemcontext->id, $contextids);

        writer::reset();
        $approved = new approved_contextlist($user, 'local_dixeo', [$systemcontext->id]);
        provider::export_user_data($approved);
        $exported = writer::with_context($systemcontext)->get_data([get_string('privacy:path:consent', 'local_dixeo')]);
        $this->assertCount(1, $exported->records);
        $this->assertSame('granted', $exported->records[0]->action);

        provider::delete_data_for_user($approved);
        $this->assertFalse($DB->record_exists(provider::TABLE_CONSENT, ['userid' => $user->id]));
        $this->assertTrue($DB->record_exists(provider::TABLE_CONSENT, ['userid' => $other->id]));
    }
}
