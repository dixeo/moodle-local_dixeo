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
 * Unit tests for Dixeo user preferences.
 *
 * @package    local_dixeo
 * @category   test
 * @copyright  2026 Dixeo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_dixeo;

use core_external\external_api;
use local_dixeo\external\get_preferences;
use local_dixeo\external\set_preferences;
use local_dixeo\service\consent_service;
use local_dixeo\service\generation_language_helper;
use local_dixeo\service\user_preference_service;
use local_dixeo\settings\config;

/**
 * The settings modal reads and stores named user preferences.
 *
 * @covers \local_dixeo\service\user_preference_service
 * @covers \local_dixeo\external\set_preferences
 * @covers \local_dixeo\external\get_preferences
 */
final class user_preference_service_test extends \advanced_testcase {
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->getDataGenerator()->get_plugin_generator('local_dixeo')->enable_dixeo();
    }

    /**
     * Generation language is one catalogue preference and defaults to the interface language.
     */
    public function test_generation_language_is_listed(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user(['lang' => 'en']);
        $userid = (int) $user->id;

        $listed = user_preference_service::get_for_user($userid);
        $this->assertCount(1, $listed);
        $this->assertSame(user_preference_service::GENERATION_LANGUAGE, $listed[0]['name']);
        $this->assertSame('en', $listed[0]['value']);
        $this->assertNotEmpty($listed[0]['options']);
    }

    /**
     * A known preference is stored. An unknown name is rejected.
     */
    public function test_store_writes_known_preferences_only(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user(['lang' => 'en']);
        $userid = (int) $user->id;

        user_preference_service::store_for_user($userid, [
            ['name' => user_preference_service::GENERATION_LANGUAGE, 'value' => 'en'],
        ]);
        $this->assertSame('en', get_user_preferences(generation_language_helper::PREFERENCE, null, $userid));

        $this->expectException(\invalid_parameter_exception::class);
        user_preference_service::store_for_user($userid, [
            ['name' => 'not_a_preference', 'value' => 'en'],
        ]);
    }

    /**
     * Saving from a course context stores the preference for the current user.
     */
    public function test_set_preferences_uses_the_course_context(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);

        set_preferences::execute(0, (int) $course->id, [
            ['name' => user_preference_service::GENERATION_LANGUAGE, 'value' => 'en'],
        ]);
        $this->assertSame('en', get_user_preferences(generation_language_helper::PREFERENCE));

        set_preferences::execute($context->id, 0, [
            ['name' => user_preference_service::GENERATION_LANGUAGE, 'value' => 'en'],
        ]);
        $this->assertSame('en', get_user_preferences(generation_language_helper::PREFERENCE));

        set_preferences::execute($context->id, 0, []);
        $this->assertSame('en', get_user_preferences(generation_language_helper::PREFERENCE));
    }

    /**
     * Only a system or course context is accepted.
     */
    public function test_set_preferences_rejects_a_module_context(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);

        $this->expectException(\invalid_parameter_exception::class);
        set_preferences::execute(\context_module::instance($page->cmid)->id, 0, [
            ['name' => user_preference_service::GENERATION_LANGUAGE, 'value' => 'en'],
        ]);
    }

    /**
     * Without a shown preference and without the Terms of Use row, nothing is offered.
     */
    public function test_offers_rows_without_any_row(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        (new config())->set('local_dixeo', 'enabled', \context_system::instance(), '0');
        $user = $this->getDataGenerator()->create_user(['lang' => 'en']);

        $this->assertFalse(user_preference_service::offers_rows((int) $user->id));
    }

    /**
     * The Terms of Use row is offered while Dixeo is on, or while the user has a consent record.
     */
    public function test_offers_rows_for_terms_row(): void {
        $this->resetAfterTest();
        $this->getDataGenerator()->get_plugin_generator('local_dixeo')->set_consent_enabled(true);
        $user = $this->getDataGenerator()->create_user(['lang' => 'en']);
        $userid = (int) $user->id;

        $this->assertTrue(user_preference_service::offers_rows($userid));

        $this->setAdminUser();
        (new config())->set('local_dixeo', 'enabled', \context_system::instance(), '0');
        $this->assertFalse(user_preference_service::offers_rows($userid));
        $this->setUser($user);
        (new consent_service())->accept($userid);
        $this->assertTrue(user_preference_service::offers_rows($userid));

        $this->assertFalse(user_preference_service::offers_rows((int) guest_user()->id));
    }

    /**
     * With the consent switch off, no Terms of Use row is offered; a shown preference still is.
     */
    public function test_offers_rows_when_the_consent_switch_is_off(): void {
        global $CFG;

        $this->resetAfterTest();
        $this->getDataGenerator()->get_plugin_generator('local_dixeo')->set_consent_enabled(false);
        $user = $this->getDataGenerator()->create_user(['lang' => 'en']);
        $userid = (int) $user->id;
        $this->assertCount(1, get_string_manager()->get_list_of_translations());

        $this->assertFalse(user_preference_service::offers_rows($userid));

        $langfolder = $CFG->dataroot . '/lang/xx';
        check_dir_exists($langfolder);
        file_put_contents($langfolder . '/langconfig.php', "<?php\n\$string['thislanguage'] = 'Test language';\n");
        get_string_manager()->reset_caches(true);
        $this->assertCount(2, get_string_manager()->get_list_of_translations());

        $this->assertTrue(user_preference_service::offers_rows($userid));
    }

    /**
     * A save without a course stores the preference in the system context and rebuilds no course cache.
     */
    public function test_set_preferences_without_context_uses_system(): void {
        global $DB;
        $this->resetAfterTest();
        $first = $this->getDataGenerator()->create_course();
        $second = $this->getDataGenerator()->create_course();
        $firstrev = $DB->get_field('course', 'cacherev', ['id' => $first->id]);
        $secondrev = $DB->get_field('course', 'cacherev', ['id' => $second->id]);
        $this->setUser($this->getDataGenerator()->create_user(['lang' => 'en']));

        set_preferences::execute(0, 0, [
            ['name' => user_preference_service::GENERATION_LANGUAGE, 'value' => 'en'],
        ]);

        $returned = external_api::clean_returnvalue(get_preferences::execute_returns(), get_preferences::execute());
        $values = array_column($returned['preferences'], 'value', 'name');
        $this->assertSame('en', $values[user_preference_service::GENERATION_LANGUAGE]);
        $this->assertEquals($firstrev, $DB->get_field('course', 'cacherev', ['id' => $first->id]));
        $this->assertEquals($secondrev, $DB->get_field('course', 'cacherev', ['id' => $second->id]));
    }

    /**
     * A save from a course validates the course and leaves its cache untouched.
     */
    public function test_set_preferences_from_a_course_clears_no_cache(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student', ['lang' => 'en']);
        $rev = $DB->get_field('course', 'cacherev', ['id' => $course->id]);
        $this->setUser($student);

        set_preferences::execute(0, (int) $course->id, [
            ['name' => user_preference_service::GENERATION_LANGUAGE, 'value' => 'en'],
        ]);

        $this->assertSame('en', get_user_preferences(generation_language_helper::PREFERENCE, null, (int) $student->id));
        $this->assertEquals($rev, $DB->get_field('course', 'cacherev', ['id' => $course->id]));
    }

    /**
     * The generation language help says the value defaults to the preferred language in every pack.
     */
    public function test_generation_language_help_text_in_every_pack(): void {
        $expected = [
            'en' => 'Language used for quizzes and lessons the tutor generates. Defaults to your preferred language.',
            'fr' => 'Langue des tests et des leçons générés par le tuteur. Par défaut, votre langue préférée.',
            'de' => 'Sprache für Quiz und Lektionen, die der Tutor erzeugt. Standardmäßig Ihre bevorzugte Sprache.',
            'es' => 'Idioma de los cuestionarios y las lecciones que genera el tutor. '
                . 'De forma predeterminada, su idioma preferido.',
            'it' => 'Lingua dei quiz e delle lezioni generati dal tutor. Per impostazione predefinita, la lingua preferita.',
            'pt' => 'Idioma dos testes e das lições gerados pelo tutor. Por predefinição, o seu idioma preferido.',
        ];
        foreach ($expected as $lang => $text) {
            $this->assertSame($text, $this->plugin_strings($lang)['generation_language_desc'], $lang);
        }
        $this->assertStringNotContainsString('It starts as', $this->plugin_strings('en')['generation_language_desc']);
    }

    /**
     * Read one local_dixeo language pack directly from disk.
     *
     * @param string $lang Language code.
     * @return array String key to text.
     */
    private function plugin_strings(string $lang): array {
        $string = [];
        include(__DIR__ . "/../../lang/{$lang}/local_dixeo.php");
        return $string;
    }
}
