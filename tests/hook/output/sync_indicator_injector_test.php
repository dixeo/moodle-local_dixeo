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

namespace local_dixeo\hook\output;

use core\hook\output\before_footer_html_generation;
use core\hook\output\before_standard_top_of_body_html_generation;
use local_dixeo\api\client;
use local_dixeo\external\service_factory;

/**
 * The file sync pill shows on every course where Dixeo is on and opens the course settings modal on Status.
 *
 * @package    local_dixeo
 * @copyright  2026 Dixeo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_dixeo\hook\output\sync_indicator_injector
 */
final class sync_indicator_injector_test extends \advanced_testcase {
    /**
     * @var int Database reads of a repeated title-placement callback on a course where sync is on: the
     * course pill placement setting and the course file sync status row. No block table is read.
     */
    private const PILL_READ_BUDGET = 2;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->getDataGenerator()->get_plugin_generator('local_dixeo')->enable_dixeo();
        $this->setAdminUser();
    }

    protected function tearDown(): void {
        service_factory::reset();
        parent::tearDown();
    }

    /**
     * A course with sync on and no Dixeo block gets a pill that opens the Status tab, and no dropdown.
     */
    public function test_pill_opens_the_status_tab(): void {
        global $PAGE;

        $client = $this->createMock(client::class);
        $client->method('is_configured')->willReturn(true);
        service_factory::set_test_client($client);
        [$course, $context] = $this->course_with_sync_on();
        $this->open_course_page($course, $context);

        $html = $this->render_title();

        $this->assertStringContainsString('data-action="local-dixeo-settings-open"', $html);
        $this->assertStringContainsString('data-initial="status"', $html);
        $this->assertStringContainsString('data-contextid="' . $context->id . '"', $html);
        $this->assertStringContainsString('data-courseid="' . $course->id . '"', $html);
        $this->assertStringContainsString('data-canmanagesync="1"', $html);
        $this->assertStringContainsString('data-course-name="' . s($course->fullname) . '"', $html);
        $this->assertStringNotContainsString('dixeo-sync-dropdown', $html);

        $end = $PAGE->requires->get_end_code();
        $this->assertStringContainsString('local_dixeo/settings_modal', $end);
        $this->assertStringContainsString('local_dixeo/sync_indicator', $end);
        $this->assertStringContainsString('"coursetitle"', $end);

        $this->assertSame('', $this->render_footer());
    }

    /**
     * A footer placement is injected once, in the footer, and is not moved to the title.
     */
    public function test_footer_placement_injects_the_pill_in_the_footer(): void {
        global $PAGE;

        [$course, $context] = $this->course_with_sync_on();
        service_factory::get_settings_config()->set('local_dixeo', 'filesync_pill', \context_system::instance(), 'footer');
        $this->open_course_page($course, $context);

        $this->assertSame('', $this->render_title());

        $html = $this->render_footer();
        $this->assertStringContainsString('dixeo-sync-indicator--footer', $html);
        $this->assertStringContainsString('data-initial="status"', $html);
        $this->assertStringContainsString('"footer"', $PAGE->requires->get_end_code());
    }

    /**
     * Hidden removes the pill. The course edit form still opens the Status tab on its own.
     */
    public function test_hidden_placement_omits_the_pill(): void {
        global $PAGE;

        [$course, $context] = $this->course_with_sync_on();
        service_factory::get_settings_config()->set('local_dixeo', 'filesync_pill', \context_system::instance(), 'hidden');
        $this->open_course_page($course, $context);

        $this->assertSame('', $this->render_title());
        $this->assertSame('', $this->render_footer());
        $this->assertStringNotContainsString('local_dixeo/sync_indicator', $PAGE->requires->get_end_code());
    }

    /**
     * The pill shows while sync is off, never turned on or paused, and reports the sync as disabled.
     */
    public function test_pill_shows_while_sync_is_off(): void {
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $this->assertFalse(service_factory::get_file_sync_service()->get_status((int) $course->id)->enabled);
        $this->open_course_page($course, $context);

        $html = $this->render_title();
        $this->assertStringContainsString('data-enabled="0"', $html);
        $this->assertStringContainsString('dixeo-sync-btn--disabled', $html);

        service_factory::get_file_sync_service()->enable_sync((int) $course->id, (int) get_admin()->id);
        $this->assertStringContainsString('data-enabled="1"', $this->render_title());

        service_factory::get_file_sync_service()->disable_sync((int) $course->id, (int) get_admin()->id);
        $this->assertFalse(service_factory::get_file_sync_service()->get_status((int) $course->id)->enabled);
        $this->assertStringContainsString('data-enabled="0"', $this->render_title());
    }

    /**
     * Removing a Dixeo block does not remove the pill while sync stays on.
     */
    public function test_pill_ignores_block_removal(): void {
        global $DB;

        [$course, $context] = $this->course_with_sync_on();
        $blockid = $this->add_block($context, 'dixeo_tutor');
        $DB->delete_records('block_instances', ['id' => $blockid]);
        $this->open_course_page($course, $context);

        $this->assertStringContainsString('data-initial="status"', $this->render_title());
    }

    /**
     * A user who can neither generate nor manage file sync gets no pill.
     */
    public function test_no_pill_without_generate_or_syncfiles(): void {
        [$course, $context] = $this->course_with_sync_on();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($student);
        $this->assertFalse(has_capability('local/dixeo:generate', $context));
        $this->assertFalse(has_capability('local/dixeo:syncfiles', $context));
        $this->open_course_page($course, $context);

        $this->assertSame('', $this->render_title());
        $this->assertSame('', $this->render_footer());
    }

    /**
     * A course with Dixeo off gets no pill, even with sync on.
     */
    public function test_no_pill_when_dixeo_is_off_for_the_course(): void {
        [$course, $context] = $this->course_with_sync_on();
        service_factory::get_settings_config()->set('local_dixeo', 'enabled', $context, '0');
        $this->assertFalse(service_factory::get_settings_config()->enabled_for($context));
        $this->open_course_page($course, $context);

        $this->assertSame('', $this->render_title());
        $this->assertSame('', $this->render_footer());
    }

    /**
     * Rendering the pill reads no block table and stays within a fixed read budget.
     */
    public function test_pill_read_budget(): void {
        global $DB;

        [$course, $context] = $this->course_with_sync_on();
        $this->open_course_page($course, $context);
        $this->render_title();

        $reads = $DB->perf_get_reads();
        $html = $this->render_title();
        $used = $DB->perf_get_reads() - $reads;

        $this->assertStringContainsString('data-initial="status"', $html);
        $this->assertLessThanOrEqual(self::PILL_READ_BUDGET, $used);
    }

    /**
     * Course with Dixeo on and file sync turned on by the administrator.
     *
     * @return array{0: \stdClass, 1: \context_course}
     */
    private function course_with_sync_on(): array {
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        service_factory::get_file_sync_service()->enable_sync((int) $course->id, (int) get_admin()->id);
        $this->assertTrue(service_factory::get_file_sync_service()->get_status((int) $course->id)->enabled);
        return [$course, $context];
    }

    /**
     * Add one block instance to a course.
     *
     * @param \context_course $context Course context.
     * @param string $blockname Block name.
     * @return int Block instance id.
     */
    private function add_block(\context_course $context, string $blockname): int {
        global $DB;

        return (int) $DB->insert_record('block_instances', (object) [
            'blockname' => $blockname,
            'parentcontextid' => $context->id,
            'showinsubcontexts' => 0,
            'pagetypepattern' => '*',
            'defaultregion' => 'side-pre',
            'defaultweight' => 0,
            'configdata' => '',
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
    }

    /**
     * Point the global page at this course.
     *
     * @param \stdClass $course
     * @param \context_course $context
     */
    private function open_course_page(\stdClass $course, \context_course $context): void {
        global $COURSE, $PAGE;

        $PAGE = new \moodle_page();
        $COURSE = $course;
        $PAGE->set_course($course);
        $PAGE->set_context($context);
        $PAGE->set_pagelayout('course');
    }

    /**
     * Output of the title placement callback.
     *
     * @return string
     */
    private function render_title(): string {
        global $PAGE;

        $hook = new before_standard_top_of_body_html_generation($PAGE->get_renderer('core'));
        sync_indicator_injector::callback($hook);
        return $hook->get_output();
    }

    /**
     * Output of the footer placement callback.
     *
     * @return string
     */
    private function render_footer(): string {
        global $PAGE;

        $hook = new before_footer_html_generation($PAGE->get_renderer('core'));
        sync_indicator_injector::footer($hook);
        return $hook->get_output();
    }
}
