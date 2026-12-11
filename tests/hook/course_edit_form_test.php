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
 * Tests for the Dixeo section on the course edit form.
 *
 * @package    local_dixeo
 * @category   test
 * @copyright  2026 Dixeo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_dixeo\hook;

use local_dixeo\api\client;
use local_dixeo\external\service_factory;
use local_dixeo\output\course_settings_modal;
use local_dixeo\service\course_rights_fixture_trait;
use local_dixeo\service\file_sync_service;
use local_dixeo\service\plugin_installation_service;
use local_dixeo\service\settings_access;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/tests/fixtures/testable_course_edit_form.php');
require_once($CFG->dirroot . '/local/dixeo/tests/service/course_rights_fixture_trait.php');

#[\PHPUnit\Framework\Attributes\CoversClass(course_edit_form::class)]
/**
 * Course form tests for the Dixeo section.
 *
 * @covers \local_dixeo\hook\course_edit_form
 */
final class course_edit_form_test extends \advanced_testcase {
    use course_rights_fixture_trait;

    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);
        $this->setAdminUser();
        $this->getDataGenerator()->get_plugin_generator('local_dixeo')->enable_dixeo();
        // The section shows only on a site whose Dixeo connection is configured.
        $client = $this->createMock(client::class);
        $client->method('is_configured')->willReturn(true);
        service_factory::set_test_client($client);
    }

    protected function tearDown(): void {
        service_factory::reset();
        parent::tearDown();
    }

    /**
     * An existing course shows the Dixeo header, the summary line and the settings button, and no setting control.
     */
    public function test_form_shows_the_summary_and_the_settings_button(): void {
        $course = $this->getDataGenerator()->create_course();

        $form = $this->edit_form($course);
        $form->definition_after_data();
        $mform = $form->get_quick_form();

        $this->assertTrue($mform->elementExists(course_edit_form::HEADER));
        $this->assertSame(
            get_string('settings_category', 'local_dixeo'),
            $mform->getElement(course_edit_form::HEADER)->toHtml()
        );
        $this->assertSame(
            [course_edit_form::HEADER, course_edit_form::SUMMARY, course_edit_form::OPEN_BUTTON],
            $this->dixeo_elements($mform)
        );
        $summary = $mform->getElement(course_edit_form::SUMMARY)->toHtml();
        $this->assertStringContainsString(get_string('coursesettings_title', 'local_dixeo'), $summary);
        $this->assertStringContainsString(
            s(course_settings_modal::summary_line(\context_course::instance($course->id))),
            $summary
        );
        $this->assertSame('Saved', get_string('coursesettings_saved', 'local_dixeo'));
        $this->assertStringContainsString('data-text="Saved"', $this->saved_slot($summary));
        $this->assertFalse($mform->elementExists('local_dixeo_enabled'));
        $this->assertFalse($mform->elementExists('local_dixeo_filesync_enabled'));
        $this->assertFalse($mform->elementExists('local_dixeo_learning_intent'));

        $button = $mform->getElement(course_edit_form::OPEN_BUTTON);
        $this->assertSame('button', $button->getAttribute('type'));
        $this->assertStringContainsString(get_string('coursesettings_open', 'local_dixeo'), $button->getValue());
        $this->assertStringContainsString('local-dixeo-settings-logo', $button->getValue());
        $this->assertStringContainsString('width="16"', $button->getValue());
        $this->assertSame('local-dixeo-settings-open', $button->getAttribute('data-action'));
        $this->assertSame('local-dixeo-settings-open', $button->getAttribute('parentclass'));
        $this->assertSame($course->fullname, $button->getAttribute('data-course-name'));
        $this->assertSame(
            (string) \context_course::instance($course->id)->id,
            $button->getAttribute('data-contextid')
        );
        $this->assertSame((string) $course->id, $button->getAttribute('data-courseid'));
        $this->assertSame('status', $button->getAttribute('data-initial'));
        $this->assertSame('1', $button->getAttribute('data-canmanagesync'));
        $override = new \ReflectionProperty($button, 'customclassoverride');
        $this->assertSame('btn-primary', $override->getValue($button));

        $index = (new \ReflectionProperty($mform, '_elementIndex'))->getValue($mform);
        $this->assertLessThan($index[course_edit_form::OPEN_BUTTON], $index[course_edit_form::HEADER]);
    }

    /**
     * A customised "Saved" string reaches the page only as an escaped attribute of the mark slot.
     */
    public function test_saved_text_is_escaped_in_the_slot_attribute(): void {
        global $CFG;

        $course = $this->getDataGenerator()->create_course();
        $payload = '<img src=x onerror=alert(1)>Saved';
        $dir = $CFG->langlocalroot . '/en_local';
        make_writable_directory($dir);
        $file = $dir . '/local_dixeo.php';
        file_put_contents($file, "<?php\n\$string['coursesettings_saved'] = " . var_export($payload, true) . ";\n");
        get_string_manager()->reset_caches(true);

        try {
            $this->assertSame($payload, get_string('coursesettings_saved', 'local_dixeo'));

            $form = $this->edit_form($course);
            $form->definition_after_data();
            $summary = $form->get_quick_form()->getElement(course_edit_form::SUMMARY)->toHtml();

            $this->assertStringContainsString(
                'data-text="&lt;img src=x onerror=alert(1)&gt;Saved"',
                $this->saved_slot($summary)
            );
            $this->assertStringNotContainsString('<img', $summary);
        } finally {
            unlink($file);
            get_string_manager()->reset_caches(true);
        }
    }

    /**
     * The new-course form keeps the Dixeo switch's new-course default in a hidden field, shows the summary, and
     * has the settings button that opens the modal with the switch.
     */
    public function test_new_course_form_has_the_dixeo_switch(): void {
        global $DB;

        $category = $this->getDataGenerator()->create_category();
        $categorycontext = \context_coursecat::instance($category->id);
        $form = new \testable_course_edit_form(null, [
            'course' => (object) ['category' => $category->id, 'fullname' => 'New course', 'shortname' => ''],
            'category' => $DB->get_record('course_categories', ['id' => $category->id]),
            'editoroptions' => [
                'context' => $categorycontext,
                'subdirs' => 0,
            ],
            'returnto' => new \moodle_url('/'),
            'returnurl' => new \moodle_url('/'),
        ]);
        $form->definition_after_data();
        $mform = $form->get_quick_form();

        $this->assertTrue($mform->elementExists('fullname'));
        $this->assertSame(
            [
                course_edit_form::HEADER,
                course_edit_form::ENABLED,
                course_edit_form::VALUES,
                course_edit_form::SUMMARY,
                course_edit_form::OPEN_BUTTON,
            ],
            $this->dixeo_elements($mform)
        );
        $this->assertSame('hidden', $mform->getElement(course_edit_form::ENABLED)->getType());
        $this->assertSame('1', (string) $mform->getElement(course_edit_form::ENABLED)->getValue());
        $summary = $mform->getElement(course_edit_form::SUMMARY)->toHtml();
        $this->assertStringContainsString(get_string('coursesettings_title', 'local_dixeo'), $summary);
        $items = course_settings_modal::new_course_items();
        $this->assertStringContainsString(s(course_settings_modal::new_course_summary($items)), $summary);
        $button = $mform->getElement(course_edit_form::OPEN_BUTTON);
        $this->assertSame('1', $button->getAttribute('data-newcourse'));
        $this->assertSame((string) $categorycontext->id, $button->getAttribute('data-contextid'));
    }

    /**
     * A course with Dixeo off still shows the settings button, so Dixeo can be turned back on.
     */
    public function test_course_off_still_shows_the_settings_button(): void {
        $course = $this->getDataGenerator()->create_course();
        service_factory::get_settings_config()->set(
            'local_dixeo',
            'enabled',
            \context_course::instance($course->id),
            '0'
        );

        $form = $this->edit_form($course);
        $form->definition_after_data();
        $mform = $form->get_quick_form();

        $this->assertSame(
            [course_edit_form::HEADER, course_edit_form::SUMMARY, course_edit_form::OPEN_BUTTON],
            $this->dixeo_elements($mform)
        );
        $this->assertSame('status', $mform->getElement(course_edit_form::OPEN_BUTTON)->getAttribute('data-initial'));
    }

    /**
     * Dixeo off at the site removes the whole Dixeo section from the course form.
     */
    public function test_dixeo_off_omits_the_course_section(): void {
        $course = $this->getDataGenerator()->create_course();
        service_factory::get_settings_config()->set(
            'local_dixeo',
            'enabled',
            \context_system::instance(),
            '0'
        );

        $form = $this->edit_form($course);
        $form->definition_after_data();
        $mform = $form->get_quick_form();

        $this->assertTrue($mform->elementExists('fullname'));
        $this->assertSame([], $this->dixeo_elements($mform));
    }

    /**
     * Saving the course with stale Dixeo fields changes no stored Dixeo value.
     */
    public function test_course_save_ignores_dixeo_fields(): void {
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $config = service_factory::get_settings_config();
        $config->set('local_dixeo', 'filesync_enabled', $context, '1');
        $config->set('local_dixeo', 'enabled', $context, '0');
        $tutor = plugin_installation_service::is_component_installed('block_dixeo_tutor');
        if ($tutor) {
            $config->set('block_dixeo_tutor', 'tutor_enabled', $context, '0');
        }
        $syncon = (new file_sync_service())->is_enabled((int) $course->id);
        $this->assertSame('0', $config->get('local_dixeo', 'enabled', $context)->get_value());
        $this->assertSame('1', $config->get('local_dixeo', 'filesync_enabled', $context)->get_value());

        update_course((object) [
            'id' => $course->id,
            'fullname' => 'x',
            'local_dixeo_enabled' => 1,
            'local_dixeo_filesync_enabled' => 0,
            'local_dixeo_cf_block_dixeo_tutor_tutor_enabled' => 1,
        ]);

        $this->assertSame('x', get_course($course->id)->fullname);
        $this->assertSame('0', $config->get('local_dixeo', 'enabled', $context)->get_value());
        $this->assertSame('1', $config->get('local_dixeo', 'filesync_enabled', $context)->get_value());
        $this->assertSame($syncon, (new file_sync_service())->is_enabled((int) $course->id));
        if ($tutor) {
            $this->assertSame('0', $config->get('block_dixeo_tutor', 'tutor_enabled', $context)->get_value());
        }
    }

    /**
     * A creator who may configure the new course gets their switch and the modal values the catalogue accepts.
     */
    public function test_new_course_applies_the_creators_switch_and_allowed_values(): void {
        global $DB;

        $tutor = $this->prepare_new_course_rules('0', '0');
        $category = $this->getDataGenerator()->create_category();
        $categorycontext = \context_coursecat::instance($category->id);
        $creator = $this->course_creator($category, ['moodle/course:update', 'local/dixeo:syncfiles']);
        $this->assertTrue(settings_access::can_configure_new_course($categorycontext, (int) $creator->id));
        $values = [
            'local_dixeo/enabled' => '0',
            'local_dixeo/filesync_enabled' => '1',
            'local_dixeo/enabled_default' => '1',
            'local_dixeo/nosuchkey' => '1',
        ];
        if ($tutor) {
            $values['block_dixeo_tutor/tutor_enabled'] = 'yes';
        }
        $this->setUser($creator);

        $course = $this->create_course_with_form($category, 1, json_encode($values));

        $context = \context_course::instance($course->id);
        $this->assertSame('1', $this->setting_value($context, 'local_dixeo/enabled'));
        $this->assertSame('1', $this->setting_value($context, 'local_dixeo/filesync_enabled'));
        $this->assertTrue($this->sync_running((int) $course->id));
        $this->assertSame(
            (int) $creator->id,
            (int) $DB->get_field('local_dixeo_course_ai', 'enabledby', ['courseid' => $course->id])
        );
        $this->assertSame(
            '0',
            service_factory::get_settings_config()->get('local_dixeo', 'enabled_default', \context_system::instance())->get_value()
        );
        foreach (['enabled_default', 'nosuchkey'] as $name) {
            $this->assertFalse($DB->record_exists('local_dixeo_setting', ['contextid' => $context->id, 'name' => $name]));
        }
        if ($tutor) {
            $this->assertSame('0', $this->setting_value($context, 'block_dixeo_tutor/tutor_enabled'));
        }
    }

    /**
     * The form values of a creator who may not configure the new course are ignored.
     */
    public function test_new_course_ignores_form_values_from_a_creator_who_may_not_configure_it(): void {
        $this->prepare_new_course_rules('0', '0');
        $category = $this->getDataGenerator()->create_category();
        $creator = $this->course_creator($category, []);
        $this->assertFalse(settings_access::can_configure_new_course(
            \context_coursecat::instance($category->id),
            (int) $creator->id
        ));
        $this->setUser($creator);

        $course = $this->create_course_with_form($category, 1, json_encode(['local_dixeo/filesync_enabled' => '1']));

        $context = \context_course::instance($course->id);
        $this->assertSame('0', $this->setting_value($context, 'local_dixeo/enabled'));
        $this->assertSame('0', $this->setting_value($context, 'local_dixeo/filesync_enabled'));
        $this->assertFalse($this->sync_running((int) $course->id));
    }

    /**
     * A creator without local/dixeo:syncfiles who turns Dixeo On gets File Sync Off, whatever the default.
     */
    public function test_new_course_turned_on_by_a_creator_without_rights_declines_file_sync(): void {
        $this->prepare_new_course_rules('0', '1');
        $category = $this->getDataGenerator()->create_category();
        $creator = $this->course_creator($category, ['moodle/course:update']);
        $this->setUser($creator);

        $course = $this->create_course_with_form($category, 1, '');

        $context = \context_course::instance($course->id);
        $this->assertSame('1', $this->setting_value($context, 'local_dixeo/enabled'));
        $this->assertSame('0', $this->setting_value($context, 'local_dixeo/filesync_enabled'));
        $this->assertFalse($this->sync_running((int) $course->id));
    }

    /**
     * A creator without block/dixeo_tutor:addinstance who turns Dixeo On gets the Tutor Off, though new courses start with it On.
     */
    public function test_new_course_turned_on_by_a_creator_without_addinstance_declines_the_tutor(): void {
        $this->skip_without_tutor();
        $this->getDataGenerator()->get_plugin_generator('local_dixeo')->set_consent_enabled(false);
        $this->use_mock_dixeo_client();
        $this->set_new_course_defaults('0', '0', '1');
        $category = $this->getDataGenerator()->create_category();
        $categorycontext = \context_coursecat::instance($category->id);
        $creator = $this->course_creator($category, ['moodle/course:update', 'local/dixeo:syncfiles']);
        $this->assertTrue(settings_access::can_configure_new_course($categorycontext, (int) $creator->id));
        $this->assertFalse(guess_if_creator_will_have_course_capability(
            'block/dixeo_tutor:addinstance',
            $categorycontext,
            (int) $creator->id
        ));
        $this->assertSame(
            '1',
            service_factory::get_settings_config()->new_course_default_value('block_dixeo_tutor', 'tutor_enabled')
        );
        $this->setUser($creator);

        $course = $this->create_course_with_form($category, 1, '');

        $context = \context_course::instance($course->id);
        $this->assertSame('1', $this->setting_value($context, 'local_dixeo/enabled'));
        $this->assertSame('0', $this->setting_value($context, 'block_dixeo_tutor/tutor_enabled'));
        $this->assertFalse($this->has_block((int) $course->id, 'dixeo_tutor'));
    }

    /**
     * Use the mock client and store the new-course defaults, with the Tutor Off when it is installed.
     *
     * @param string $enabled Dixeo in new courses.
     * @param string $filesync File Sync in new courses.
     * @return bool Whether block_dixeo_tutor is installed.
     */
    private function prepare_new_course_rules(string $enabled, string $filesync): bool {
        $this->getDataGenerator()->get_plugin_generator('local_dixeo')->set_consent_enabled(false);
        $this->use_mock_dixeo_client();
        $tutor = plugin_installation_service::is_component_installed('block_dixeo_tutor');
        $this->set_new_course_defaults($enabled, $filesync, $tutor ? '0' : null);
        return $tutor;
    }

    /**
     * Create a course through core create_course() with the Dixeo fields of the new-course form.
     *
     * @param \core_course_category $category Category of the course.
     * @param int $enabled The "Enable Dixeo" switch.
     * @param string $values The modal values, as JSON.
     * @return \stdClass The course.
     */
    private function create_course_with_form(\core_course_category $category, int $enabled, string $values): \stdClass {
        return create_course((object) [
            'category' => $category->id,
            'fullname' => 'Dixeo form course',
            'shortname' => 'DIXEOFORM',
            course_edit_form::ENABLED => $enabled,
            course_edit_form::VALUES => $values,
        ]);
    }

    /**
     * Opening tag of the "Saved" mark slot in the summary markup.
     *
     * @param string $html Markup of the summary element.
     * @return string
     */
    private function saved_slot(string $html): string {
        $this->assertSame(1, preg_match('/<span[^>]*data-region="local_dixeo-course-saved"[^>]*>/', $html, $matches));
        return $matches[0];
    }

    /**
     * Names of the Dixeo elements on a form, in form order.
     *
     * @param \MoodleQuickForm $mform Course edit form.
     * @return string[]
     */
    private function dixeo_elements(\MoodleQuickForm $mform): array {
        $index = (new \ReflectionProperty($mform, '_elementIndex'))->getValue($mform);
        asort($index);
        return array_values(array_filter(
            array_map('strval', array_keys($index)),
            static fn(string $name): bool => str_starts_with($name, 'local_dixeo_')
        ));
    }

    /**
     * Course edit form for the given course.
     *
     * @param \stdClass $course Course record.
     * @return \testable_course_edit_form
     */
    private function edit_form(\stdClass $course): \testable_course_edit_form {
        global $DB;

        $category = $DB->get_record('course_categories', ['id' => $course->category]);
        return new \testable_course_edit_form(null, [
            'course' => $course,
            'category' => $category,
            'editoroptions' => [
                'context' => \context_course::instance($course->id),
                'subdirs' => 0,
            ],
            'returnto' => new \moodle_url('/'),
            'returnurl' => new \moodle_url('/'),
        ]);
    }
}
