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

use local_dixeo\settings\config;

/**
 * The consent switch turns the Terms of Use mechanism off without lifting the other access rules.
 *
 * @package    local_dixeo
 * @category   test
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \local_dixeo\service\consent_switch
 * @covers \local_dixeo\service\consent_service
 * @covers \local_dixeo\service\tutor_usage_recorder
 */
final class consent_switch_test extends \advanced_testcase {
    /** @var \stdClass Course with Dixeo on. */
    private \stdClass $course;

    /** @var \stdClass Student who never accepted the terms. */
    private \stdClass $student;

    protected function setUp(): void {
        global $DB;

        parent::setUp();
        $this->resetAfterTest();
        $this->getDataGenerator()->get_plugin_generator('local_dixeo')->enable_dixeo();
        tutor_usage_recorder::allow_without_consent_for_fixtures(false);
        $this->course = $this->getDataGenerator()->create_course();
        $this->student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->assertFalse($DB->record_exists(consent_service::TABLE, ['userid' => $this->student->id]));
        $this->assertTrue((new config())->enabled_for(\context_course::instance($this->course->id)));
    }

    /**
     * Set the switch for this test.
     *
     * @param bool $enabled Switch state.
     */
    private function set_switch(bool $enabled): void {
        $this->getDataGenerator()->get_plugin_generator('local_dixeo')->set_consent_enabled($enabled);
    }

    /**
     * With the switch off, a student who never accepted is not gated; with it on, they are.
     */
    public function test_gate_follows_the_switch(): void {
        $service = new consent_service();
        $userid = (int) $this->student->id;
        $context = \context_course::instance($this->course->id);

        $this->set_switch(false);
        $this->assertFalse(consent_service::enabled());
        $this->assertFalse($service->gate_required($userid, $context));
        $this->assertFalse($service->gate_required_for_course($userid, (int) $this->course->id));
        $service->require_accepted($userid, $context);
        $service->require_accepted_for_course($userid, (int) $this->course->id);

        $this->set_switch(true);
        $this->assertTrue(consent_service::enabled());
        $this->assertTrue($service->gate_required($userid, $context));
        $this->assertTrue($service->gate_required_for_course($userid, (int) $this->course->id));
        $this->expectException(\local_dixeo\exception\consent_required_exception::class);
        $service->require_accepted_for_course($userid, (int) $this->course->id);
    }

    /**
     * With the switch off, background processing drops only the acceptance rule.
     */
    public function test_may_process_for_keeps_the_other_rules(): void {
        $this->set_switch(false);
        $service = new consent_service();
        $userid = (int) $this->student->id;

        $this->assertTrue($service->may_process_for($userid, (int) $this->course->id));
        $this->assertFalse($service->may_process_for((int) guest_user()->id, (int) $this->course->id));
        $this->assertFalse($service->may_process_for($userid, (int) SITEID));
        $this->assertFalse($service->may_process_for($userid, (int) $this->course->id + 1000));

        $this->setAdminUser();
        (new config())->set('local_dixeo', 'enabled', \context_course::instance($this->course->id), '0');
        $this->assertFalse((new config())->enabled_for(\context_course::instance($this->course->id)));
        $this->assertFalse($service->may_process_for($userid, (int) $this->course->id));
    }

    /**
     * With the switch off, real users count as accepted with no consent table read; others do not.
     */
    public function test_terms_current_without_reads_when_the_switch_is_off(): void {
        global $DB;

        $this->set_switch(false);
        $service = new consent_service();
        $userid = (int) $this->student->id;
        $guestid = (int) guest_user()->id;
        $noreplyid = (int) \core_user::get_noreply_user()->id;

        $reads = $DB->perf_get_reads();
        $this->assertTrue($service->terms_current($userid));
        $this->assertTrue($service->processing_current($userid));
        $this->assertFalse($service->show_manage_link($userid));
        foreach ([$guestid, 0, $noreplyid] as $other) {
            $this->assertFalse($service->terms_current($other), (string) $other);
            $this->assertFalse($service->processing_current($other), (string) $other);
        }
        $this->assertSame($reads, $DB->perf_get_reads());
    }

    /**
     * With the switch off, accepting and withdrawing write nothing and keep analytics.
     */
    public function test_decisions_are_not_recorded_when_the_switch_is_off(): void {
        global $DB;

        $this->set_switch(false);
        $service = new consent_service();
        $userid = (int) $this->student->id;
        $this->setUser($this->student);
        $eventid = (new tutor_usage_recorder())->record_message($userid, (int) $this->course->id);
        $this->assertGreaterThan(0, $eventid);
        $consents = $DB->count_records(consent_service::TABLE);
        $documents = $DB->count_records(consent_service::TABLE_DOCUMENT);

        $service->accept($userid);
        $service->set_processing($userid, true);
        $service->withdraw_terms($userid);
        $service->set_processing($userid, false);

        $this->assertSame($consents, $DB->count_records(consent_service::TABLE));
        $this->assertSame($documents, $DB->count_records(consent_service::TABLE_DOCUMENT));
        $this->assertTrue($DB->record_exists(tutor_usage_recorder::TABLE_EVENT, ['id' => $eventid]));
    }

    /**
     * Tutor usage is recorded for a real student while the switch is off, never for the guest account.
     */
    public function test_tutor_usage_recording_follows_the_switch(): void {
        global $DB;

        $recorder = new tutor_usage_recorder();
        $userid = (int) $this->student->id;
        $guestid = (int) guest_user()->id;

        $this->set_switch(false);
        $this->assertGreaterThan(0, $recorder->record_message($userid, (int) $this->course->id));
        $this->assertSame(0, $recorder->record_message($guestid, (int) $this->course->id));
        $this->assertFalse($DB->record_exists(tutor_usage_recorder::TABLE_EVENT, ['userid' => $guestid]));

        $this->set_switch(true);
        $this->assertSame(0, $recorder->record_message($userid, (int) $this->course->id));
    }
}
