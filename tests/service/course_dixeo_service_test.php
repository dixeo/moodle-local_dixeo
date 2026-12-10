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

use local_dixeo\external\service_factory;
use local_dixeo\settings\config;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/dixeo/tests/service/course_rights_fixture_trait.php');

#[\PHPUnit\Framework\Attributes\CoversClass(course_dixeo_service::class)]
/**
 * Who may start File Sync and place the Dixeo blocks when a course is created or its settings are saved.
 *
 * @package    local_dixeo
 * @category   test
 * @copyright  2026 Dixeo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_dixeo\service\course_dixeo_service
 */
final class course_dixeo_service_test extends \advanced_testcase {
    use course_rights_fixture_trait;

    /** @var string The Tutor switch of a course, as 'component/key'. */
    private const TUTOR = 'block_dixeo_tutor/tutor_enabled';

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('local_dixeo');
        $generator->set_consent_enabled(false);
        $generator->enable_dixeo();
        $this->use_mock_dixeo_client();
    }

    protected function tearDown(): void {
        service_factory::reset();
        parent::tearDown();
    }

    /**
     * A creator who turns Dixeo On against the site default gets only what their own rights allow.
     */
    public function test_creator_turning_dixeo_on_against_the_default_is_checked_as_the_creator(): void {
        $this->skip_without_tutor();
        $this->set_new_course_defaults('0', '1', '1');
        $category = $this->getDataGenerator()->create_category();
        $creator = $this->course_creator($category, ['moodle/course:update']);
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $context = \context_course::instance($course->id);
        $this->assertFalse(has_capability('local/dixeo:syncfiles', $context, $creator));
        $this->assertFalse(has_capability('block/dixeo_tutor:addinstance', $context, $creator));

        $result = (new course_dixeo_service())->apply_new_course($context, (int) $creator->id, [
            course_dixeo_service::ENABLED => '1',
        ]);

        $this->assertSame('1', $this->setting_value($context, course_dixeo_service::ENABLED));
        $this->assertSame('0', $this->setting_value($context, course_dixeo_service::FILESYNC));
        $this->assertFalse($this->sync_running((int) $course->id));
        $this->assertSame(course_dixeo_service::FILESYNC_DECLINED, $result['filesync']);
        $this->assertSame('0', $this->setting_value($context, self::TUTOR));
        $this->assertFalse($this->has_block((int) $course->id, 'dixeo_tutor'));
        $this->assertEqualsCanonicalizing([course_dixeo_service::FILESYNC, self::TUTOR], $result['declined']);
        foreach (\core\task\manager::get_adhoc_tasks('\\local_dixeo\\task\\process_file_sync') as $task) {
            $this->assertNotEquals((int) $course->id, (int) ($task->get_custom_data()->courseid ?? 0));
        }
    }

    /**
     * The creator's rights are those of the role new course creators get.
     */
    public function test_creator_rights_are_guessed_from_the_new_course_role(): void {
        global $DB;

        $this->skip_without_tutor();
        $this->set_new_course_defaults('0', '1', '1');
        $category = $this->getDataGenerator()->create_category();
        $creator = $this->course_creator(
            $category,
            ['moodle/course:update', 'local/dixeo:syncfiles', 'block/dixeo_tutor:addinstance']
        );
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $context = \context_course::instance($course->id);
        $this->assertFalse(has_capability('local/dixeo:syncfiles', $context, $creator));
        $this->assertFalse(has_capability('block/dixeo_tutor:addinstance', $context, $creator));

        $result = (new course_dixeo_service())->apply_new_course($context, (int) $creator->id, [
            course_dixeo_service::ENABLED => '1',
        ]);

        $this->assertSame(course_dixeo_service::FILESYNC_STARTED, $result['filesync']);
        $this->assertTrue($this->sync_running((int) $course->id));
        $this->assertSame(
            (int) $creator->id,
            (int) $DB->get_field('local_dixeo_course_ai', 'enabledby', ['courseid' => $course->id])
        );
        $this->assertTrue($this->has_block((int) $course->id, 'dixeo_tutor'));
        $this->assertSame('1', $this->setting_value($context, self::TUTOR));
        $this->assertSame([], $result['declined']);
    }

    /**
     * A course created without the form gets the site defaults, whatever the creator's rights.
     */
    public function test_course_created_without_the_form_gets_the_site_defaults(): void {
        global $DB;

        $this->skip_without_tutor();
        $this->set_new_course_defaults('1', '1', '1');
        $category = $this->getDataGenerator()->create_category();
        $creator = $this->course_creator($category, []);
        $this->setUser($creator);
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $context = \context_course::instance($course->id);

        $this->assertSame('1', $this->setting_value($context, course_dixeo_service::ENABLED));
        $this->assertTrue($this->sync_running((int) $course->id));
        $this->assertSame(
            (int) $creator->id,
            (int) $DB->get_field('local_dixeo_course_ai', 'enabledby', ['courseid' => $course->id])
        );
        $this->assertTrue($this->has_block((int) $course->id, 'dixeo_tutor'));

        // A value equal to the copied default is not a choice.
        $result = (new course_dixeo_service())->apply_new_course($context, (int) $creator->id, [
            course_dixeo_service::ENABLED => '1',
            course_dixeo_service::FILESYNC => '1',
        ]);
        $this->assertSame([], $result['declined']);
        $this->assertSame(course_dixeo_service::FILESYNC_UNCHANGED, $result['filesync']);
    }

    /**
     * A changed value whose setting has an edit capability the creator will not hold is not written.
     */
    public function test_changed_value_needing_an_edit_capability_is_dropped(): void {
        $this->set_course_defaults_with_tutor_off('1', '0');
        $category = $this->getDataGenerator()->create_category();
        $creator = $this->course_creator($category, ['moodle/course:update']);
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $context = \context_course::instance($course->id);
        $this->assertFalse(has_capability('local/dixeo:syncfiles', $context, $creator));

        $result = (new course_dixeo_service())->apply_new_course($context, (int) $creator->id, [
            course_dixeo_service::FILESYNC => '1',
        ]);

        $this->assertSame('0', $this->setting_value($context, course_dixeo_service::FILESYNC));
        $this->assertContains(course_dixeo_service::FILESYNC, $result['declined']);
        $this->assertSame(course_dixeo_service::FILESYNC_UNCHANGED, $result['filesync']);
        $this->assertFalse($this->sync_running((int) $course->id));
    }

    /**
     * A changed value is kept when the creator will hold the setting's edit capability.
     */
    public function test_changed_value_is_kept_when_the_creator_will_hold_its_capability(): void {
        $this->set_course_defaults_with_tutor_off('1', '0');
        $category = $this->getDataGenerator()->create_category();
        $creator = $this->course_creator($category, ['moodle/course:update', 'local/dixeo:syncfiles']);
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $context = \context_course::instance($course->id);
        $this->assertFalse(has_capability('local/dixeo:syncfiles', $context, $creator));

        $result = (new course_dixeo_service())->apply_new_course($context, (int) $creator->id, [
            course_dixeo_service::FILESYNC => '1',
        ]);

        $this->assertSame('1', $this->setting_value($context, course_dixeo_service::FILESYNC));
        $this->assertSame(course_dixeo_service::FILESYNC_STARTED, $result['filesync']);
        $this->assertSame([], $result['declined']);
    }

    /**
     * Turning a setting Off needs no capability, and pauses what it ran.
     */
    public function test_turning_a_setting_off_needs_no_capability(): void {
        $this->set_course_defaults_with_tutor_off('1', '1');
        $category = $this->getDataGenerator()->create_category();
        $creator = $this->course_creator($category, ['moodle/course:update']);
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $context = \context_course::instance($course->id);
        $this->assertTrue($this->sync_running((int) $course->id));

        $result = (new course_dixeo_service())->apply_new_course($context, (int) $creator->id, [
            course_dixeo_service::FILESYNC => '0',
        ]);

        $this->assertSame('0', $this->setting_value($context, course_dixeo_service::FILESYNC));
        $this->assertSame([], $result['declined']);
        $this->assertFalse($this->sync_running((int) $course->id));
    }

    /**
     * An editor without local/dixeo:syncfiles who turns Dixeo On gets File Sync Off.
     */
    public function test_editor_without_syncfiles_turning_dixeo_on_declines_file_sync(): void {
        $this->set_course_defaults_with_tutor_off('0', '1');
        [$course, $context, $teacher] = $this->course_with_teacher();
        $this->prohibit_syncfiles($context);
        $this->assertFalse(has_capability('local/dixeo:syncfiles', $context, $teacher));
        $this->setUser($teacher);

        $result = (new course_dixeo_service())->save($context, [course_dixeo_service::ENABLED => '1'], (int) $teacher->id);

        $this->assertSame('1', $this->setting_value($context, course_dixeo_service::ENABLED));
        $this->assertSame('0', $this->setting_value($context, course_dixeo_service::FILESYNC));
        $this->assertSame(course_dixeo_service::FILESYNC_DECLINED, $result['filesync']);
        $this->assertSame([course_dixeo_service::FILESYNC], $result['declined']);
        $this->assertFalse($this->sync_running((int) $course->id));
    }

    /**
     * An editor whose Terms of Use are not current gets File Sync Off when they turn Dixeo On.
     */
    public function test_editor_whose_terms_are_not_current_declines_file_sync(): void {
        $this->getDataGenerator()->get_plugin_generator('local_dixeo')->set_consent_enabled(true);
        $this->set_course_defaults_with_tutor_off('0', '1');
        [$course, $context, $teacher] = $this->course_with_teacher();
        $this->assertTrue(has_capability('local/dixeo:syncfiles', $context, $teacher));
        $this->assertFalse((new consent_service())->terms_current((int) $teacher->id));
        $this->setUser($teacher);

        $result = (new course_dixeo_service())->save($context, [course_dixeo_service::ENABLED => '1'], (int) $teacher->id);

        $this->assertSame('1', $this->setting_value($context, course_dixeo_service::ENABLED));
        $this->assertSame('0', $this->setting_value($context, course_dixeo_service::FILESYNC));
        $this->assertSame(course_dixeo_service::FILESYNC_DECLINED, $result['filesync']);
        $this->assertSame([course_dixeo_service::FILESYNC], $result['declined']);
        $this->assertFalse($this->sync_running((int) $course->id));
    }

    /**
     * An editor with local/dixeo:syncfiles and current Terms of Use starts File Sync.
     */
    public function test_editor_with_syncfiles_and_current_terms_starts_file_sync(): void {
        $generator = $this->getDataGenerator()->get_plugin_generator('local_dixeo');
        $generator->set_consent_enabled(true);
        $this->set_course_defaults_with_tutor_off('0', '1');
        [$course, $context, $teacher] = $this->course_with_teacher();
        $generator->create_terms_acceptance(['userid' => $teacher->id]);
        $this->assertTrue((new consent_service())->terms_current((int) $teacher->id));
        $this->setUser($teacher);

        $result = (new course_dixeo_service())->save($context, [course_dixeo_service::ENABLED => '1'], (int) $teacher->id);

        $this->assertSame(course_dixeo_service::FILESYNC_STARTED, $result['filesync']);
        $this->assertTrue($this->sync_running((int) $course->id));
        $this->assertSame([], $result['declined']);
    }

    /**
     * File Sync is turned Off only by the change that turns Dixeo On.
     */
    public function test_editor_leaves_file_sync_alone_when_dixeo_was_already_on(): void {
        $this->set_course_defaults_with_tutor_off('1', '0');
        [$course, $context, $teacher] = $this->course_with_teacher();
        service_factory::get_settings_config()->set('local_dixeo', 'filesync_enabled', $context, '1', false);
        $this->assertSame('1', $this->setting_value($context, course_dixeo_service::ENABLED));
        $this->assertFalse($this->sync_running((int) $course->id));
        $this->prohibit_syncfiles($context);
        $this->setUser($teacher);

        $result = (new course_dixeo_service())->save($context, [course_dixeo_service::ENABLED => '1'], (int) $teacher->id);

        $this->assertSame('1', $this->setting_value($context, course_dixeo_service::FILESYNC));
        $this->assertSame(course_dixeo_service::FILESYNC_UNCHANGED, $result['filesync']);
        $this->assertSame([], $result['declined']);
    }

    /**
     * Turning Dixeo Off pauses File Sync and keeps its setting.
     */
    public function test_turning_dixeo_off_pauses_file_sync_and_keeps_its_value(): void {
        $this->set_course_defaults_with_tutor_off('1', '1');
        [$course, $context, $teacher] = $this->course_with_teacher();
        $this->assertTrue($this->sync_running((int) $course->id));
        $this->setUser($teacher);

        (new course_dixeo_service())->save($context, [course_dixeo_service::ENABLED => '0'], (int) $teacher->id);

        $this->assertFalse($this->sync_running((int) $course->id));
        $this->assertSame('1', $this->setting_value($context, course_dixeo_service::FILESYNC));
    }

    /**
     * A key that is not a course setting of the modal is refused before anything is stored.
     */
    public function test_save_refuses_a_key_outside_the_modal(): void {
        global $DB;

        [$course, $context, $teacher] = $this->course_with_teacher();
        $service = new course_dixeo_service();
        $basis = $service->basis($context);
        $rows = $DB->count_records(config::TABLE, ['contextid' => $context->id]);
        $this->setUser($teacher);

        try {
            $service->save($context, ['local_dixeo/enabled_default' => '1'], (int) $teacher->id);
            $this->fail('A key outside the modal was saved.');
        } catch (\invalid_parameter_exception $e) {
            $this->assertStringContainsString('local_dixeo/enabled_default', $e->getMessage());
        }

        $this->assertSame($basis, $service->basis($context));
        $this->assertSame($rows, $DB->count_records(config::TABLE, ['contextid' => $context->id]));
        $this->assertSame((int) $course->id, (int) $context->instanceid);
    }

    /**
     * Store the Dixeo and File Sync new-course defaults, with the Tutor Off when it is installed.
     *
     * @param string $enabled Dixeo in new courses.
     * @param string $filesync File Sync in new courses.
     */
    private function set_course_defaults_with_tutor_off(string $enabled, string $filesync): void {
        $tutor = plugin_installation_service::is_component_installed('block_dixeo_tutor') ? '0' : null;
        $this->set_new_course_defaults($enabled, $filesync, $tutor);
    }

    /**
     * A course created with the stored defaults, and an editing teacher enrolled in it.
     *
     * @return array{0: \stdClass, 1: \context_course, 2: \stdClass}
     */
    private function course_with_teacher(): array {
        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        return [$course, \context_course::instance($course->id), $teacher];
    }

    /**
     * Prohibit local/dixeo:syncfiles for editing teachers in the course.
     *
     * @param \context_course $context The course.
     */
    private function prohibit_syncfiles(\context_course $context): void {
        global $DB;

        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        assign_capability('local/dixeo:syncfiles', CAP_PROHIBIT, $roleid, $context->id, true);
        accesslib_clear_all_caches_for_unit_testing();
    }
}
