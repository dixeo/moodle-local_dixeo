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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/dixeo/tests/service/course_rights_fixture_trait.php');

#[\PHPUnit\Framework\Attributes\CoversClass(course_actor::class)]
/**
 * What an actor may start or place in a course: site defaults, settings authorised by default, rights and Terms.
 *
 * @package    local_dixeo
 * @category   test
 * @copyright  2026 Dixeo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_dixeo\service\course_actor
 */
final class course_actor_test extends \advanced_testcase {
    use course_rights_fixture_trait;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->getDataGenerator()->get_plugin_generator('local_dixeo')->set_consent_enabled(false);
    }

    protected function tearDown(): void {
        service_factory::reset();
        parent::tearDown();
    }

    /**
     * The site defaults authorise every start and every block.
     */
    public function test_site_default_authorises_every_start_and_block(): void {
        $actor = course_actor::site_default(2);

        $this->assertTrue($actor->can('x/y:z'));
        $this->assertTrue($actor->may_start_sync());
        $this->assertTrue($actor->may_add_block(null, 'dixeo_modulegen'));
        $this->assertTrue($actor->may_add_block('block_dixeo_tutor/tutor_enabled', 'dixeo_tutor'));
    }

    /**
     * Settings authorised by default allow only what they name.
     */
    public function test_by_default_lists_authorise_only_the_named_settings(): void {
        $none = fn(string $capability): bool => false;

        $filesync = new course_actor(2, $none, false, [course_dixeo_service::FILESYNC], false);
        $this->assertTrue($filesync->may_start_sync());
        $this->assertFalse($filesync->may_add_block('block_dixeo_tutor/tutor_enabled', 'dixeo_tutor'));

        $tutor = new course_actor(2, $none, false, ['block_dixeo_tutor/tutor_enabled'], false);
        $this->assertTrue($tutor->may_add_block('block_dixeo_tutor/tutor_enabled', 'dixeo_tutor'));
        $this->assertFalse($tutor->may_start_sync());

        $this->assertTrue((new course_actor(2, $none, false, [], true))->may_add_block(null, 'dixeo_modulegen'));
        $this->assertFalse((new course_actor(2, $none, false, [], false))->may_add_block(null, 'dixeo_modulegen'));
    }

    /**
     * Starting File Sync needs local/dixeo:syncfiles and current Terms of Use together.
     */
    public function test_sync_start_needs_the_capability_and_current_terms(): void {
        $syncfiles = fn(string $capability): bool => $capability === 'local/dixeo:syncfiles';
        $none = fn(string $capability): bool => false;

        $this->assertFalse((new course_actor(2, $syncfiles, false, [], false))->may_start_sync());
        $this->assertFalse((new course_actor(2, $none, true, [], false))->may_start_sync());
        $this->assertTrue((new course_actor(2, $syncfiles, true, [], false))->may_start_sync());
    }

    /**
     * An editor's rights are read in the course; a creator's are guessed from the new-course role.
     */
    public function test_editor_reads_the_course_and_creator_guesses_the_new_role(): void {
        $category = $this->getDataGenerator()->create_category();
        $creator = $this->course_creator($category, ['moodle/course:update', 'local/dixeo:syncfiles']);
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $context = \context_course::instance($course->id);
        $this->assertFalse(has_capability('local/dixeo:syncfiles', $context, $creator));

        $this->assertFalse(course_actor::editor($context, (int) $creator->id)->can('local/dixeo:syncfiles'));
        $this->assertTrue(course_actor::creator($context, (int) $creator->id, [], false)->can('local/dixeo:syncfiles'));

        $user = $this->getDataGenerator()->create_user();
        $this->assertFalse(has_capability('moodle/course:create', $context, $user));
        $this->assertFalse(course_actor::creator($context, (int) $user->id, [], false)->can('local/dixeo:syncfiles'));
    }
}
