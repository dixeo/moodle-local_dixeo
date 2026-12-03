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

/**
 * Tests for the owner edit capability map of content file areas.
 *
 * @covers \local_dixeo\service\content_edit_capability
 * @package    local_dixeo
 * @copyright  2026 Dixeo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class content_edit_capability_test extends \advanced_testcase {
    /**
     * Mapped areas and the expected owner capability.
     *
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function mapped_area_provider(): array {
        return [
            'course section' => ['course', 'section', 'moodle/course:update'],
            'course summary' => ['course', 'summary', 'moodle/course:update'],
            'tiles photo' => ['format_tiles', 'tilephoto', 'moodle/course:update'],
            'html block' => ['block_html', 'content', 'moodle/block:edit'],
            'page content' => ['mod_page', 'content', content_edit_capability::MANAGE_ACTIVITIES],
            'page intro' => ['mod_page', 'intro', content_edit_capability::MANAGE_ACTIVITIES],
            'forum intro' => ['mod_forum', 'intro', content_edit_capability::MANAGE_ACTIVITIES],
            'label intro' => ['mod_label', 'intro', content_edit_capability::MANAGE_ACTIVITIES],
            'book chapter' => ['mod_book', 'chapter', 'mod/book:edit'],
            'lesson page' => ['mod_lesson', 'page_contents', 'mod/lesson:edit'],
            'slideshow content' => ['mod_slideshow', 'content', 'mod/slideshow:manageslides'],
            'slideshow image' => ['mod_slideshow', 'image', 'mod/slideshow:manageslides'],
        ];
    }

    /**
     * Every mapped area returns its owner capability.
     *
     * @dataProvider mapped_area_provider
     * @param string $component
     * @param string $filearea
     * @param string $expected
     */
    public function test_for_area_returns_owner_capability(string $component, string $filearea, string $expected): void {
        $this->assertSame($expected, content_edit_capability::for_area($component, $filearea));
    }

    /**
     * Unmapped areas return null.
     */
    public function test_for_area_returns_null_for_unmapped_areas(): void {
        $this->assertNull(content_edit_capability::for_area('mod_glossary', 'entry'));
        $this->assertNull(content_edit_capability::for_area('user', 'private'));
        $this->assertNull(content_edit_capability::for_area('mod_page', 'unknown'));
        $this->assertNull(content_edit_capability::for_area('block_html', 'intro'));
    }

    /**
     * A module-level prohibit of moodle/course:manageactivities refuses a page, the default teacher may edit.
     */
    public function test_can_edit_area_follows_module_context(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $locked = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $open = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $lockedcontext = \context_module::instance($locked->cmid);
        $opencontext = \context_module::instance($open->cmid);
        $this->prohibit('moodle/course:manageactivities', $lockedcontext);

        $this->setUser($teacher);
        $this->assertFalse(content_edit_capability::can_edit_area('mod_page', 'content', $lockedcontext));
        $this->assertFalse(content_edit_capability::can_edit_area('mod_page', 'intro', $lockedcontext));
        $this->assertTrue(content_edit_capability::can_edit_area('mod_page', 'content', $opencontext));
        $this->assertTrue(content_edit_capability::can_edit_area('mod_page', 'content', $opencontext, (int) $teacher->id));

        $this->setAdminUser();
        $this->assertFalse(content_edit_capability::can_edit_area('mod_page', 'content', $lockedcontext, (int) $teacher->id));
    }

    /**
     * A block-level prohibit of moodle/block:edit refuses that HTML block only.
     */
    public function test_can_edit_area_follows_block_context(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $coursecontext = \context_course::instance($course->id);
        $locked = $this->getDataGenerator()->create_block('html', ['parentcontextid' => $coursecontext->id]);
        $open = $this->getDataGenerator()->create_block('html', ['parentcontextid' => $coursecontext->id]);
        $lockedcontext = \context_block::instance($locked->id);
        $opencontext = \context_block::instance($open->id);
        $this->prohibit('moodle/block:edit', $lockedcontext);

        $this->setUser($teacher);
        $this->assertFalse(content_edit_capability::can_edit_area('block_html', 'content', $lockedcontext));
        $this->assertTrue(content_edit_capability::can_edit_area('block_html', 'content', $opencontext));
    }

    /**
     * Course sections and the tiles photo follow moodle/course:update in the course context.
     */
    public function test_can_edit_area_follows_course_context(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $coursecontext = \context_course::instance($course->id);

        $this->setUser($teacher);
        $this->assertTrue(content_edit_capability::can_edit_area('course', 'section', $coursecontext));
        $this->assertTrue(content_edit_capability::can_edit_area('format_tiles', 'tilephoto', $coursecontext));

        $this->prohibit('moodle/course:update', $coursecontext);
        $this->assertFalse(content_edit_capability::can_edit_area('course', 'section', $coursecontext));
        $this->assertFalse(content_edit_capability::can_edit_area('course', 'summary', $coursecontext));
        $this->assertFalse(content_edit_capability::can_edit_area('format_tiles', 'tilephoto', $coursecontext));
    }

    /**
     * Unmapped areas are never editable, whatever the user holds.
     */
    public function test_can_edit_area_refuses_unmapped_area(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $this->setAdminUser();

        $this->assertFalse(content_edit_capability::can_edit_area('mod_glossary', 'entry', \context_course::instance($course->id)));
    }

    /**
     * A slideshow-level prohibit of mod/slideshow:manageslides refuses its slide images.
     */
    public function test_can_edit_area_follows_slideshow_capability(): void {
        if (!\core_component::get_component_directory('mod_slideshow')) {
            $this->markTestSkipped('mod_slideshow is not installed.');
        }
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $slideshow = $this->getDataGenerator()->create_module('slideshow', ['course' => $course->id]);
        $context = \context_module::instance($slideshow->cmid);

        $this->setUser($teacher);
        $this->assertTrue(content_edit_capability::can_edit_area('mod_slideshow', 'image', $context));

        $this->prohibit('mod/slideshow:manageslides', $context);
        $this->assertFalse(content_edit_capability::can_edit_area('mod_slideshow', 'image', $context));
        $this->assertFalse(content_edit_capability::can_edit_area('mod_slideshow', 'content', $context));
    }

    /**
     * A missing owner capability throws required_capability_exception.
     */
    public function test_require_edit_area_throws_for_missing_capability(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $context = \context_module::instance($page->cmid);
        $this->prohibit('moodle/course:manageactivities', $context);
        $this->setUser($teacher);

        $this->expectException(\required_capability_exception::class);
        content_edit_capability::require_edit_area('mod_page', 'content', $context);
    }

    /**
     * The default teacher passes the check on a mapped area.
     */
    public function test_require_edit_area_allows_default_teacher(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $this->setUser($teacher);

        content_edit_capability::require_edit_area('mod_page', 'content', \context_module::instance($page->cmid));
        $this->assertTrue(true);
    }

    /**
     * An unmapped area throws nopermissions, even for an administrator.
     */
    public function test_require_edit_area_throws_for_unmapped_area(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $this->setAdminUser();

        try {
            content_edit_capability::require_edit_area('mod_glossary', 'entry', \context_course::instance($course->id));
            $this->fail('An unmapped area must be refused.');
        } catch (\moodle_exception $e) {
            $this->assertNotInstanceOf(\required_capability_exception::class, $e);
            $this->assertSame('nopermissions', $e->errorcode);
        }
    }

    /**
     * Prohibit a capability for the editing teacher role in a context.
     *
     * @param string $capability
     * @param \context $context
     */
    private function prohibit(string $capability, \context $context): void {
        global $DB;
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        assign_capability($capability, CAP_PROHIBIT, $roleid, $context->id, true);
    }
}
