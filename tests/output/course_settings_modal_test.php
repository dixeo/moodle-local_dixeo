<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_dixeo\output;

use local_dixeo\api\client;
use local_dixeo\external\service_factory;

#[\PHPUnit\Framework\Attributes\CoversClass(course_settings_modal::class)]
/**
 * Course settings modal: the Dixeo switch title states the course's Dixeo state.
 *
 * @package    local_dixeo
 * @category   test
 * @copyright  2026 Dixeo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_dixeo\output\course_settings_modal
 */
final class course_settings_modal_test extends \advanced_testcase {
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->getDataGenerator()->get_plugin_generator('local_dixeo')->enable_dixeo();
        $client = $this->createMock(client::class);
        $client->method('is_configured')->willReturn(true);
        service_factory::set_test_client($client);
    }

    protected function tearDown(): void {
        service_factory::reset();
        parent::tearDown();
    }

    /**
     * The switch reads "Dixeo is enabled" while the course is On and "Dixeo is Off" while it is Off.
     */
    public function test_switch_title_follows_the_course_state(): void {
        global $PAGE;

        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $config = service_factory::get_settings_config();
        $on = get_string('coursesettings_enabled', 'local_dixeo');
        $off = get_string('coursesettings_disabled', 'local_dixeo');
        $this->assertNotSame($on, $off);

        $config->set('local_dixeo', 'enabled', $context, '1', false);
        $master = (new course_settings_modal($context))->export_for_template($PAGE->get_renderer('core'))['master'];
        $this->assertTrue($master['checked']);
        $this->assertSame($on, $master['title']);
        $this->assertSame($on, $master['titleon']);
        $this->assertSame($off, $master['titleoff']);

        $config->set('local_dixeo', 'enabled', $context, '0', false);
        $master = (new course_settings_modal($context))->export_for_template($PAGE->get_renderer('core'))['master'];
        $this->assertFalse($master['checked']);
        $this->assertSame($off, $master['title']);
        $this->assertSame($on, $master['titleon']);
        $this->assertSame($off, $master['titleoff']);
    }
}
