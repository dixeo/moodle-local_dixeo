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
 * Tests for {@see \local_dixeo\admin_setting_enabled}.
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

/**
 * Admin checkbox tests for the Dixeo master switch.
 *
 * @covers \local_dixeo\admin_setting_enabled
 */
final class admin_setting_enabled_test extends \advanced_testcase {
    use \local_dixeo\settings\catalogue_fixture_trait;

    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);
        $this->setAdminUser();
    }

    /**
     * The installed value reads as Off. Saving On or Off stores the value.
     */
    public function test_checkbox_reads_and_writes_through_the_config_helper(): void {
        $setting = new admin_setting_enabled();

        $this->assertSame('0', $setting->get_setting());
        $this->assertSame('0', get_config('local_dixeo', 'enabled'));

        $this->assertSame('', $setting->write_setting('1'));
        $this->assertSame('1', get_config('local_dixeo', 'enabled'));
        $this->assertSame('1', $setting->get_setting());

        $this->assertSame('', $setting->write_setting('0'));
        $this->assertSame('0', get_config('local_dixeo', 'enabled'));
        $this->assertSame('0', $setting->get_setting());
    }

    /**
     * File synchronization and image generation are edited in the Dixeo settings modal.
     */
    public function test_file_sync_and_image_generation_are_absent_from_the_admin_page(): void {
        $config = \local_dixeo\external\service_factory::get_settings_config();
        $system = \context_system::instance();

        foreach (['0', '1'] as $enabled) {
            $config->set('local_dixeo', 'enabled', $system, $enabled);
            $page = $this->settings_page();
            $this->assertTrue(isset($page->settings->local_dixeoenabled));
            $this->assertTrue(isset($page->settings->local_dixeoapi_url));
            $this->assertFalse(isset($page->settings->local_dixeofile_synchronization));
            $this->assertFalse(isset($page->settings->local_dixeofilesync_enabled_default));
            $this->assertFalse(isset($page->settings->local_dixeoimage_generation));
            $this->assertFalse(isset($page->settings->local_dixeoimage_generation_enabled));
            $this->assertFalse(isset($page->settings->local_dixeoimage_generation_course_mode));
            $this->assertFalse(isset($page->settings->local_dixeoimage_generation_section_mode));
            $this->assertFalse(isset($page->settings->local_dixeoimage_generation_content_mode));
        }
    }

    /**
     * Reload the hidden Dixeo admin settings page from the current switch value.
     *
     * The visible local_dixeo entry is the Dixeo site page, an external page.
     *
     * @return \admin_settingpage
     */
    private function settings_page(): \admin_settingpage {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        $this->assertInstanceOf(\admin_externalpage::class, \admin_get_root(true, true)->locate('local_dixeo'));
        $page = \admin_get_root(true, true)->locate('local_dixeo_legacy');
        $this->assertInstanceOf(\admin_settingpage::class, $page);
        return $page;
    }

    /**
     * The admin page button opens the Dixeo-layer modal, not a course.
     */
    public function test_admin_page_button_opens_the_dixeo_layer_modal(): void {
        $page = $this->settings_page();
        $this->assertTrue(isset($page->settings->local_dixeosettings_modal_open));

        $html = $page->settings->local_dixeosettings_modal_open->output_html('');
        $this->assertStringContainsString('data-action="local-dixeo-settings-open"', $html);
        $this->assertStringContainsString(
            'data-contextid="' . \context_system::instance()->id . '"',
            $html
        );
        $this->assertStringContainsString(get_string('settings_button', 'local_dixeo'), $html);
        $this->assertStringContainsString('type="button"', $html);
        $this->assertStringNotContainsString('data-courseid', $html);
    }

    /**
     * The assistant admin page opens the Dixeo-layer modal. Tutor and Course Designer do not have one.
     */
    public function test_other_plugin_pages_open_the_dixeo_layer_modal(): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        $root = \admin_get_root(true, true);

        if (\local_dixeo\service\plugin_installation_service::is_component_installed('local_dixeo_assistant')) {
            $page = $root->locate('local_dixeo_assistant');
            $this->assertInstanceOf(\admin_settingpage::class, $page);
            $this->assertTrue(isset($page->settings->local_dixeo_assistantsettings_modal_open));
            $html = $page->settings->local_dixeo_assistantsettings_modal_open->output_html('');
            $this->assertStringContainsString('data-action="local-dixeo-settings-open"', $html);
            $this->assertStringContainsString(
                'data-contextid="' . \context_system::instance()->id . '"',
                $html
            );
        }

        $this->assertNull($root->locate('blocksettingdixeo_tutor'));
        $this->assertNull($root->locate('blocksettingdixeo_designer'));
    }

    /**
     * A new site stores every Dixeo-layer default, and an existing value is kept.
     */
    public function test_install_writes_missing_dixeo_setting_defaults(): void {
        global $CFG;
        $this->resetAfterTest();
        require_once($CFG->dirroot . '/local/dixeo/db/upgrade.php');
        $this->prime_catalogue_fixtures();

        $definitions = \local_dixeo\settings\catalogue::load();
        $dixeo = [];
        foreach ($definitions as $definition) {
            if (!in_array('dixeo', $definition->get_levels(), true)) {
                continue;
            }
            $dixeo[] = $definition;
            unset_config($definition->get_key(), $definition->get_component());
        }
        $this->assertNotEmpty($dixeo);
        unset_config('filesync_enabled', 'local_dixeo');
        unset_config('test_course_text', 'local_dixeo');

        \local_dixeo_install_dixeo_setting_defaults();

        foreach ($dixeo as $definition) {
            $this->assertSame(
                $definition->get_default(),
                get_config($definition->get_component(), $definition->get_key()),
                $definition->get_component() . '/' . $definition->get_key()
            );
        }
        $this->assertFalse(get_config('local_dixeo', 'filesync_enabled'));
        $this->assertFalse(get_config('local_dixeo', 'test_course_text'));

        set_config('image_generation_section_mode', 'generate', 'local_dixeo');
        \local_dixeo_install_dixeo_setting_defaults();
        $this->assertSame('generate', get_config('local_dixeo', 'image_generation_section_mode'));
    }

    /**
     * A null write, used when no value was posted, does not turn Dixeo off.
     */
    public function test_null_write_leaves_the_stored_value_unchanged(): void {
        $setting = new admin_setting_enabled();
        $setting->write_setting('0');

        $this->assertSame('', $setting->write_setting(null));
        $this->assertSame('0', get_config('local_dixeo', 'enabled'));
    }
}
