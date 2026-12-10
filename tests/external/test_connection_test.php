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

namespace local_dixeo;

use local_dixeo\external\service_factory;
use local_dixeo\external\test_connection;
use local_dixeo\repository\course_ai_repository;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/filelib.php');

#[\PHPUnit\Framework\Attributes\CoversClass(test_connection::class)]
/**
 * The connection save: who may save, where the saved key may be sent, the key log and the course file resend.
 *
 * Responses come from core's curl mock queue, so no request leaves the test. A queued mock that is
 * still there after the call proves that no request was made.
 *
 * @package    local_dixeo
 * @category   test
 * @copyright  2026 Dixeo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_dixeo\external\test_connection
 */
final class test_connection_test extends \advanced_testcase {
    /** @var string Saved API URL. */
    private const OLD_URL = 'https://dixeo-old.example.test';

    /** @var string Another API URL. */
    private const NEW_URL = 'https://dixeo-new.example.test';

    /** @var string Saved API key. */
    private const OLD_KEY = 'old-key-1234';

    /** @var string Another API key. */
    private const NEW_KEY = 'new-key-5678';

    /** @var string Resend task class. */
    private const RESEND_TASK = '\\local_dixeo\\task\\resync_after_connection_change';

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('api_url', self::OLD_URL, 'local_dixeo');
        set_config('api_key', self::OLD_KEY, 'local_dixeo');
        set_config('namespace', 'moodle-a', 'local_dixeo');
    }

    protected function tearDown(): void {
        (new \ReflectionProperty(\curl::class, 'mockresponses'))->setValue(null, []);
        service_factory::reset();
        parent::tearDown();
    }

    /**
     * A user without moodle/site:config is refused before any request.
     */
    public function test_non_admin_is_refused(): void {
        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->queue_success();
        $this->setUser($teacher);

        try {
            test_connection::execute(self::NEW_URL, self::NEW_KEY, 'moodle-a');
            $this->fail('A user without moodle/site:config saved the connection.');
        } catch (\required_capability_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }

        $this->assertSame(1, $this->pending_mocks());
        $this->assertSame(self::OLD_URL, get_config('local_dixeo', 'api_url'));
    }

    /**
     * An http URL is refused before any request.
     */
    public function test_http_url_is_refused_before_any_request(): void {
        $this->queue_success();

        $result = test_connection::execute('http://dixeo-new.example.test', self::NEW_KEY, 'moodle-a');

        $this->assertSame(test_connection::RESULT_HTTPS, $result['result']);
        $this->assertSame(1, $this->pending_mocks());
        $this->assertSame(self::OLD_URL, get_config('local_dixeo', 'api_url'));
    }

    /**
     * The saved key is never sent to a new URL: a new URL without a key sends nothing and saves nothing.
     */
    public function test_new_url_without_a_key_sends_nothing(): void {
        global $DB;

        $logs = $DB->count_records('config_log', ['plugin' => 'local_dixeo']);
        $this->queue_success();

        $result = test_connection::execute(self::NEW_URL, '', 'moodle-a');

        $this->assertSame(test_connection::RESULT_NOKEY, $result['result']);
        $this->assertSame(1, $this->pending_mocks());
        $this->assertSame(self::OLD_URL, get_config('local_dixeo', 'api_url'));
        $this->assertSame(self::OLD_KEY, get_config('local_dixeo', 'api_key'));
        $this->assertSame('moodle-a', get_config('local_dixeo', 'namespace'));
        $this->assertSame($logs, $DB->count_records('config_log', ['plugin' => 'local_dixeo']));
        $this->assertCount(0, \core\task\manager::get_adhoc_tasks(self::RESEND_TASK));
    }

    /**
     * A namespace change marks every synced course for a resend and queues one resend task.
     */
    public function test_namespace_change_marks_synced_courses_and_queues_one_resend(): void {
        $repository = new course_ai_repository();
        $synced = $this->synced_course($repository);
        $deleting = $this->getDataGenerator()->create_course();
        $repository->mark_pending_deletion((int) $deleting->id);
        $this->queue_success();

        $result = test_connection::execute(self::OLD_URL, '', 'moodle-b');
        $this->resetDebugging();

        $this->assertSame(test_connection::RESULT_SAVED, $result['result']);
        $this->assertSame(42, $result['credits']);
        $this->assertSame(0, $this->pending_mocks());
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks(self::RESEND_TASK));
        $row = $repository->get_by_courseid((int) $synced->id);
        $this->assertSame('outdated', $row->syncstatus);
        $this->assertNull($row->filehash);
        $this->assertSame('pending_deletion', $repository->get_by_courseid((int) $deleting->id)->syncstatus);

        $this->queue_success();
        $this->assertSame(test_connection::RESULT_SAVED, test_connection::execute(self::OLD_URL, '', 'moodle-c')['result']);
        $this->resetDebugging();
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks(self::RESEND_TASK));
    }

    /**
     * A URL change with its key is saved and queues one resend task.
     */
    public function test_url_change_with_a_key_queues_one_resend(): void {
        $this->synced_course(new course_ai_repository());
        $this->queue_success();

        $result = test_connection::execute(self::NEW_URL, self::NEW_KEY, 'moodle-a');
        $this->resetDebugging();

        $this->assertSame(test_connection::RESULT_SAVED, $result['result']);
        $this->assertSame(self::NEW_URL, get_config('local_dixeo', 'api_url'));
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks(self::RESEND_TASK));
    }

    /**
     * A key-only change is saved and resends nothing.
     */
    public function test_key_only_change_queues_no_resend(): void {
        $repository = new course_ai_repository();
        $synced = $this->synced_course($repository);
        $this->queue_success();

        $result = test_connection::execute(self::OLD_URL, self::NEW_KEY, 'moodle-a');
        $this->resetDebugging();

        $this->assertSame(test_connection::RESULT_SAVED, $result['result']);
        $this->assertCount(0, \core\task\manager::get_adhoc_tasks(self::RESEND_TASK));
        $row = $repository->get_by_courseid((int) $synced->id);
        $this->assertSame('synchronized', $row->syncstatus);
        $this->assertSame('abc', $row->filehash);
    }

    /**
     * The saved key never reaches the configuration log.
     */
    public function test_saved_key_is_masked_in_the_config_log(): void {
        global $DB;

        $this->queue_success();
        $this->assertSame(
            test_connection::RESULT_SAVED,
            test_connection::execute(self::OLD_URL, self::NEW_KEY, 'moodle-a')['result']
        );
        $this->resetDebugging();

        $logs = $DB->get_records('config_log', ['plugin' => 'local_dixeo', 'name' => 'api_key'], 'id DESC', '*', 0, 1);
        $log = reset($logs);
        $this->assertNotFalse($log);
        $this->assertSame('********', $log->value);
        $this->assertSame('********', $log->oldvalue);
        foreach ($DB->get_records('config_log') as $row) {
            foreach ([self::OLD_KEY, self::NEW_KEY] as $key) {
                $this->assertStringNotContainsString($key, (string) $row->value);
                $this->assertStringNotContainsString($key, (string) $row->oldvalue);
            }
        }
    }

    /**
     * Queue one successful credit balance response.
     */
    private function queue_success(): void {
        \curl::mock_response(json_encode(['credits' => 42, 'state' => 'active']));
    }

    /**
     * Number of queued curl responses not used yet.
     *
     * @return int
     */
    private function pending_mocks(): int {
        return count((array) (new \ReflectionProperty(\curl::class, 'mockresponses'))->getValue());
    }

    /**
     * A course with an enabled, synchronized File Sync row.
     *
     * @param course_ai_repository $repository Course AI repository.
     * @return \stdClass The course.
     */
    private function synced_course(course_ai_repository $repository): \stdClass {
        $course = $this->getDataGenerator()->create_course();
        $courseid = (int) $course->id;
        $repository->get_or_create($courseid, (int) get_admin()->id);
        $repository->set_enabled($courseid, true, (int) get_admin()->id);
        $repository->update_sync_status($courseid, 'synchronized');
        $repository->update_filehash($courseid, 'abc');
        return $course;
    }
}
