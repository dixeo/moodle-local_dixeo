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

namespace local_dixeo\service;

use local_dixeo\api\client;
use local_dixeo\external\service_factory;
use local_dixeo\output\site_settings_page;
use local_dixeo\repository\course_ai_repository;
use local_dixeo\task\resync_after_connection_change;

#[\PHPUnit\Framework\Attributes\CoversClass(file_sync_service::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(resync_after_connection_change::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(site_settings_page::class)]
/**
 * The courses a connection change sends again: the warning count and the resend task use the same list.
 *
 * @package    local_dixeo
 * @category   test
 * @copyright  2026 Dixeo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_dixeo\service\file_sync_service
 * @covers     \local_dixeo\task\resync_after_connection_change
 * @covers     \local_dixeo\output\site_settings_page
 */
final class file_sync_service_resend_test extends \advanced_testcase {
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->getDataGenerator()->get_plugin_generator('local_dixeo')->enable_dixeo();
        $client = $this->createMock(client::class);
        $client->method('is_configured')->willReturn(true);
        foreach (['get', 'post', 'put', 'delete', 'post_multipart', 'upload_files'] as $method) {
            $client->expects($this->never())->method($method);
        }
        service_factory::set_test_client($client);
        service_factory::set_test_file_sync_service(new file_sync_service(null, $client));
    }

    protected function tearDown(): void {
        service_factory::reset();
        parent::tearDown();
    }

    /**
     * Only existing courses with the sync row on, Dixeo on and File Sync on are sent again, counted and queued.
     */
    public function test_only_courses_that_sync_their_files_are_sent_again(): void {
        global $DB;

        $synced = $this->course_with_sync_row(true, '1');
        $dixeooff = $this->course_with_sync_row(true, '1');
        service_factory::get_settings_config()->set(
            'local_dixeo',
            'enabled',
            \context_course::instance($dixeooff->id),
            '0',
            false
        );
        $filesyncoff = $this->course_with_sync_row(true, '0');
        $paused = $this->course_with_sync_row(false, '1');
        $deleted = $this->course_with_sync_row(true, '1');
        $DB->delete_records('course', ['id' => $deleted->id]);
        $this->assertTrue($DB->record_exists('local_dixeo_course_ai', ['courseid' => $deleted->id, 'enabled' => 1]));
        $this->assertTrue($DB->record_exists('local_dixeo_course_ai', ['courseid' => $dixeooff->id, 'enabled' => 1]));
        $this->assertTrue($DB->record_exists('local_dixeo_course_ai', ['courseid' => $filesyncoff->id, 'enabled' => 1]));
        $this->assertFalse($DB->record_exists('local_dixeo_course_ai', ['courseid' => $paused->id, 'enabled' => 1]));

        $this->assertSame([(int) $synced->id], service_factory::get_file_sync_service()->resend_courseids());

        $modal = (new site_settings_page(new \moodle_url('/local/dixeo/site_settings.php')))->modal_data(false, null);
        $this->assertSame(1, $modal['synccourses']);
        $this->assertTrue($modal['onesynccourse']);

        $DB->delete_records('task_adhoc', ['classname' => '\\local_dixeo\\task\\process_file_sync']);
        $task = new resync_after_connection_change();
        $this->expectOutputRegex('/queued a file sync for 1 course/');
        $task->execute();
        $queued = [];
        foreach (\core\task\manager::get_adhoc_tasks('\\local_dixeo\\task\\process_file_sync') as $adhoc) {
            $queued[] = (int) $adhoc->get_custom_data()->courseid;
        }
        $this->assertSame([(int) $synced->id], $queued);
    }

    /**
     * A course with Dixeo on, its File Sync setting and, when asked, an enabled sync row.
     *
     * @param bool $rowenabled Whether the course's File Sync row is on.
     * @param string $filesync The course's File Sync setting.
     * @return \stdClass The course.
     */
    private function course_with_sync_row(bool $rowenabled, string $filesync): \stdClass {
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        service_factory::get_settings_config()->set('local_dixeo', 'filesync_enabled', $context, $filesync, false);
        $repository = new course_ai_repository();
        $repository->get_or_create((int) $course->id, (int) get_admin()->id);
        $repository->set_enabled((int) $course->id, $rowenabled, (int) get_admin()->id);
        return $course;
    }
}
