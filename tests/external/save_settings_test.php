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

/**
 * Tests for the Dixeo settings save service.
 *
 * @package    local_dixeo
 * @category   test
 * @copyright  2026 Dixeo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_dixeo;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/dixeo/tests/settings/catalogue_fixture_trait.php');

use local_dixeo\external\get_settings;
use local_dixeo\external\save_settings;
use local_dixeo\external\service_factory;
use local_dixeo\repository\course_ai_repository;
use local_dixeo\service\file_sync_service;
use local_dixeo\settings\catalogue_fixture_trait;
use local_dixeo\settings\config;

/**
 * Save writes only the submitted keys through the settings helper.
 *
 * @covers \local_dixeo\external\save_settings
 */
final class save_settings_test extends \advanced_testcase {
    use catalogue_fixture_trait;

    /**
     * A course intent is stored, cleared when emptied, and does not touch an omitted switch.
     */
    public function test_save_writes_only_the_submitted_course_keys(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $config = service_factory::get_settings_config();
        $config->set('local_dixeo', 'enabled', $context, '0');

        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->setUser($teacher);
        $this->prime_catalogue_fixtures();
        save_settings::execute($context->id, [[
            'component' => 'local_dixeo',
            'name' => 'test_course_text',
            'value' => 'Course intent',
        ]]);

        $this->assertSame('Course intent', $DB->get_field(config::TABLE, 'value', [
            'contextid' => $context->id,
            'component' => 'local_dixeo',
            'name' => 'test_course_text',
        ]));
        $this->assertSame('0', $DB->get_field(config::TABLE, 'value', [
            'contextid' => $context->id,
            'component' => 'local_dixeo',
            'name' => 'enabled',
        ]));

        $this->prime_catalogue_fixtures();
        save_settings::execute($context->id, [[
            'component' => 'local_dixeo',
            'name' => 'test_course_text',
            'value' => '',
        ]]);

        $this->assertFalse($DB->record_exists(config::TABLE, [
            'contextid' => $context->id,
            'component' => 'local_dixeo',
            'name' => 'test_course_text',
        ]));
        $this->assertSame('0', $DB->get_field(config::TABLE, 'value', [
            'contextid' => $context->id,
            'component' => 'local_dixeo',
            'name' => 'enabled',
        ]));
    }

    /**
     * Saving a course setting clears that course cache so the next page load shows it.
     */
    public function test_save_clears_the_course_cache(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $before = (int) $DB->get_field('course', 'cacherev', ['id' => $course->id]);
        $this->prime_catalogue_fixtures();

        save_settings::execute(\context_course::instance($course->id)->id, [[
            'component' => 'local_dixeo',
            'name' => 'test_course_text',
            'value' => 'Course intent',
        ]]);

        $this->assertGreaterThan($before, (int) $DB->get_field('course', 'cacherev', ['id' => $course->id]));
    }

    /**
     * A student cannot save course settings.
     */
    public function test_student_cannot_save(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($student);
        $this->prime_catalogue_fixtures();

        $this->expectException(\required_capability_exception::class);
        save_settings::execute($context->id, [[
            'component' => 'local_dixeo',
            'name' => 'test_course_text',
            'value' => 'Course intent',
        ]]);
    }

    /**
     * A teacher cannot write the Dixeo layer.
     */
    public function test_teacher_cannot_save_the_system_context(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->setUser($teacher);

        $this->expectException(\required_capability_exception::class);
        save_settings::execute(\context_system::instance()->id, [[
            'component' => 'local_dixeo',
            'name' => 'enabled',
            'value' => '0',
        ]]);
    }

    /**
     * File sync is a course-tab key: the generic save refuses it at course context, without the capability.
     */
    public function test_teacher_without_syncfiles_cannot_turn_file_sync_on(): void {
        global $DB;

        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $teacher = $this->teacher_without_syncfiles($course);
        $conditions = ['contextid' => $context->id, 'component' => 'local_dixeo', 'name' => 'filesync_enabled'];
        $storedbefore = $DB->get_field(config::TABLE, 'value', $conditions);
        $syncrowbefore = (new course_ai_repository())->get_by_courseid($course->id);
        $this->setUser($teacher);

        try {
            save_settings::execute($context->id, [[
                'component' => 'local_dixeo',
                'name' => 'filesync_enabled',
                'value' => '1',
            ]]);
            $this->fail('Turning file sync on was not refused.');
        } catch (\invalid_parameter_exception $e) {
            $this->assertStringContainsString('filesync_enabled', $e->getMessage());
        }

        $this->assertFalse((new file_sync_service())->is_enabled($course->id));
        $this->assertSame($storedbefore, $DB->get_field(config::TABLE, 'value', $conditions));
        $this->assertEquals($syncrowbefore, (new course_ai_repository())->get_by_courseid($course->id));
        $rows = array_column(get_settings::execute($context->id)['settings'], null, 'name');
        $this->assertTrue($rows['filesync_enabled']['readonly']);
    }

    /**
     * File sync and the course Dixeo switch are refused by the generic save even with the capability.
     */
    public function test_teacher_with_syncfiles_cannot_save_course_tab_keys(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->setUser($teacher);
        $this->assertTrue(has_capability('local/dixeo:syncfiles', $context));

        foreach (['filesync_enabled', 'enabled'] as $name) {
            try {
                save_settings::execute($context->id, [[
                    'component' => 'local_dixeo',
                    'name' => $name,
                    'value' => '1',
                ]]);
                $this->fail("Saving {$name} was not refused.");
            } catch (\invalid_parameter_exception $e) {
                $this->assertStringContainsString($name, $e->getMessage());
            }
        }

        $this->assertFalse((new file_sync_service())->is_enabled($course->id));
    }

    /**
     * An unknown key is rejected before anything is stored.
     */
    public function test_unknown_key_is_rejected(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();

        $this->expectException(\invalid_parameter_exception::class);
        save_settings::execute(\context_course::instance($course->id)->id, [[
            'component' => 'local_dixeo',
            'name' => 'not_a_setting',
            'value' => 'x',
        ]]);
    }

    /**
     * Enrol an editing teacher whose role is prohibited from syncing course files in this course.
     *
     * @param \stdClass $course Course.
     * @return \stdClass
     */
    private function teacher_without_syncfiles(\stdClass $course): \stdClass {
        global $DB;

        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $context = \context_course::instance($course->id);
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        assign_capability('local/dixeo:syncfiles', CAP_PROHIBIT, $roleid, $context->id, true);
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertTrue(has_capability('moodle/course:update', $context, $teacher));
        $this->assertFalse(has_capability('local/dixeo:syncfiles', $context, $teacher));
        return $teacher;
    }
}
