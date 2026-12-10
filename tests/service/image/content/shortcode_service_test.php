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

namespace local_dixeo\service\image\content;

use local_dixeo\task\poll_image_job;

/**
 * Tests for shortcode_service.
 *
 * @covers \local_dixeo\service\image\content\shortcode_service
 * @package local_dixeo
 * @copyright  2026 Dixeo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class shortcode_service_test extends \advanced_testcase {
    /**
     * Turn content image generation on; the administrator has accepted the current Dixeo Terms of Use.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->getDataGenerator()->get_plugin_generator('local_dixeo')->enable_dixeo();
        $this->getDataGenerator()->get_plugin_generator('local_dixeo')->set_consent_enabled(true);
        set_config('image_generation_content_mode', 'generate', 'local_dixeo');
        $this->getDataGenerator()->get_plugin_generator('local_dixeo')->create_terms_acceptance(['userid' => get_admin()->id]);
    }

    /**
     * Test process html creates stub and queues the job without calling the API.
     */
    public function test_process_html_creates_stub_and_job(): void {
        global $DB, $USER;

        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', [
            'course' => $course->id,
            'content' => '<p>Hello</p>',
            'contentformat' => FORMAT_HTML,
        ]);
        $context = \context_module::instance($page->cmid);

        $service = new shortcode_service();

        $target = new html_field_target(
            'page',
            'content',
            'mod_page',
            'content',
            0,
            'page',
            'content',
            (int) $page->id,
            $context->id,
            (int) $course->id,
            (int) $page->cmid,
            'contentformat'
        );

        $html = 'Intro [img-gen prompt="A diagram of cells"] end';
        $processed = $service->process_html($html, $target, (int) $USER->id);

        $this->assertStringNotContainsString('[img-gen', $processed);
        $this->assertStringContainsString('data-dixeo-img-gen=', $processed);
        $this->assertStringContainsString('dixeo-img-gen-pending', $processed);
        $job = $DB->get_record('local_dixeo_image_job', [], '*', MUST_EXIST);
        $this->assertSame('', $job->jobid);
        $this->assertSame('pending', $job->status);
        $tasks = \core\task\manager::get_adhoc_tasks(poll_image_job::class);
        $this->assertCount(1, $tasks);
        $request = reset($tasks)->get_custom_data()->request;
        $this->assertSame('A diagram of cells', $request->prompt);
        $this->assertSame('page', $request->binding->moduletype);
    }

    /**
     * Saved content keeps no image placeholder while Dixeo is off for the course.
     */
    public function test_process_html_strips_while_dixeo_is_off(): void {
        global $DB;

        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $context = \context_module::instance($page->cmid);
        \local_dixeo\external\service_factory::get_settings_config()->set(
            'local_dixeo',
            'enabled',
            \context_course::instance($course->id),
            '0',
            false
        );

        $target = new html_field_target(
            'page',
            'content',
            'mod_page',
            'content',
            0,
            'page',
            'content',
            (int) $page->id,
            $context->id,
            (int) $course->id,
            (int) $page->cmid,
            'contentformat'
        );

        $processed = (new shortcode_service())->process_html('<p>Kept</p>[img-gen prompt="Remove me"]', $target, 2);

        $this->assertStringContainsString('Kept', $processed);
        $this->assertStringNotContainsString('[img-gen', $processed);
        $this->assertStringNotContainsString('data-dixeo-img-gen=', $processed);
        $this->assertSame(0, $DB->count_records('local_dixeo_image_job'));
        $this->assertCount(0, \core\task\manager::get_adhoc_tasks(poll_image_job::class));
    }

    /**
     * Test process html strips when policy disabled.
     */
    public function test_process_html_strips_when_policy_disabled(): void {
        set_config('image_generation_content_mode', 'disabled', 'local_dixeo');
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $context = \context_module::instance($page->cmid);

        $service = new shortcode_service();
        $target = new html_field_target(
            'page',
            'content',
            'mod_page',
            'content',
            0,
            'page',
            'content',
            (int) $page->id,
            $context->id,
            (int) $course->id,
            (int) $page->cmid,
            'contentformat'
        );

        $processed = $service->process_html('[img-gen prompt="Remove me"]', $target, 2);
        $this->assertSame('', trim($processed));
    }

    /**
     * Test multiple shortcodes in one field.
     */
    public function test_multiple_shortcodes_in_one_field(): void {
        global $DB, $USER;

        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $context = \context_module::instance($page->cmid);

        $service = new shortcode_service();
        $target = new html_field_target(
            'page',
            'content',
            'mod_page',
            'content',
            0,
            'page',
            'content',
            (int) $page->id,
            $context->id,
            (int) $course->id,
            (int) $page->cmid,
            'contentformat'
        );

        $html = '[img-gen prompt="One"] [img-gen prompt="Two"] [img-gen prompt="Three"]';
        $processed = $service->process_html($html, $target, (int) $USER->id);

        $this->assertSame(3, substr_count($processed, 'data-dixeo-img-gen='));
        $this->assertSame(3, $DB->count_records('local_dixeo_image_job'));
        $this->assertCount(3, \core\task\manager::get_adhoc_tasks(poll_image_job::class));
    }

    /**
     * A user without the current Terms of Use gets the shortcodes removed and nothing queued.
     */
    public function test_process_html_strips_without_accepted_terms(): void {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $context = \context_module::instance($page->cmid);
        $user = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->setUser($user);
        $filesbefore = $DB->count_records('files', ['contextid' => $context->id]);

        $service = new shortcode_service();
        $target = new html_field_target(
            'page',
            'content',
            'mod_page',
            'content',
            0,
            'page',
            'content',
            (int) $page->id,
            $context->id,
            (int) $course->id,
            (int) $page->cmid,
            'contentformat'
        );

        $processed = $service->process_html('Intro [img-gen prompt="Remove me"] end', $target, (int) $user->id);

        $this->assertStringNotContainsString('[img-gen', $processed);
        $this->assertStringNotContainsString('data-dixeo-img-gen=', $processed);
        $this->assertStringContainsString('Intro', $processed);
        $this->assertSame($filesbefore, $DB->count_records('files', ['contextid' => $context->id]));
        $this->assertSame(0, $DB->count_records('local_dixeo_image_job'));
        $this->assertCount(0, \core\task\manager::get_adhoc_tasks(poll_image_job::class));

        $this->assertSame('', trim($service->process_html('[img-gen prompt="Remove me"]', $target, 0)));
        $this->assertSame(0, $DB->count_records('local_dixeo_image_job'));
    }

    /**
     * A teacher with the content image capability prohibited gets the shortcodes removed, even while $USER may generate.
     */
    public function test_process_html_strips_without_generate_capability(): void {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->getDataGenerator()->get_plugin_generator('local_dixeo')->create_terms_acceptance(['userid' => $teacher->id]);
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        assign_capability(
            'local/dixeo:contentimagegenerate',
            CAP_PROHIBIT,
            $roleid,
            \context_course::instance($course->id)->id,
            true
        );
        $this->setAdminUser();

        $processed = (new shortcode_service())->process_html(
            'Intro [img-gen prompt="One"] [img-gen prompt="Two"] end',
            $this->page_content_target($page),
            (int) $teacher->id
        );

        $this->assertStringNotContainsString('[img-gen', $processed);
        $this->assertStringNotContainsString('data-dixeo-img-gen=', $processed);
        $this->assertStringContainsString('Intro', $processed);
        $this->assertSame(0, $DB->count_records('local_dixeo_image_job'));
        $this->assertCount(0, \core\task\manager::get_adhoc_tasks(poll_image_job::class));
    }

    /**
     * A teacher holding the content image capability gets one job per shortcode.
     */
    public function test_process_html_queues_for_teacher_with_generate_capability(): void {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->getDataGenerator()->get_plugin_generator('local_dixeo')->create_terms_acceptance(['userid' => $teacher->id]);
        $this->setUser($teacher);

        $processed = (new shortcode_service())->process_html(
            '[img-gen prompt="One"] [img-gen prompt="Two"]',
            $this->page_content_target($page),
            (int) $teacher->id
        );

        $this->assertSame(2, substr_count($processed, 'data-dixeo-img-gen='));
        $this->assertSame(2, $DB->count_records('local_dixeo_image_job'));
    }

    /**
     * Content field target of a page module.
     *
     * @param \stdClass $page Page module record from the data generator.
     * @return html_field_target
     */
    private function page_content_target(\stdClass $page): html_field_target {
        return new html_field_target(
            'page',
            'content',
            'mod_page',
            'content',
            0,
            'page',
            'content',
            (int) $page->id,
            \context_module::instance($page->cmid)->id,
            (int) $page->course,
            (int) $page->cmid,
            'contentformat'
        );
    }
}
