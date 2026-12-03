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

namespace local_dixeo\service\image;

use local_dixeo\external\service_factory;
use local_dixeo\repository\image\job_repository;
use local_dixeo\service\image\content\location;
use local_dixeo\service\image\poll\manager as poll_manager;
use local_dixeo\service\job_service;

/**
 * Tests for exclusive paid starts on an image target.
 *
 * @covers \local_dixeo\service\image\job_orchestrator
 * @package    local_dixeo
 * @copyright  2026 Dixeo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class job_orchestrator_test extends \advanced_testcase {
    /** @var string Core lock type used by the orchestrator. */
    private const LOCK_TYPE = 'local_dixeo_image_job';

    /** @var content_target Target under test. */
    private content_target $target;

    /** @var int Job owner. */
    private int $userid;

    protected function setUp(): void {
        global $CFG;

        parent::setUp();
        $this->resetAfterTest();
        // The record lock factory refuses a second lock on the same key within one process.
        $CFG->lock_factory = '\\core\\lock\\db_record_lock_factory';
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $this->userid = (int) $user->id;
        $this->target = content_target::from_location(new location(3, 'mod_page', 'content', 0, '/', 'pic.png', 2));
    }

    protected function tearDown(): void {
        service_factory::reset();
        parent::tearDown();
    }

    /**
     * An accepted submit leaves one pending row with the remote id and one poll task.
     */
    public function test_submit_exclusive_tracks_job_and_queues_poll(): void {
        $jobid = job_orchestrator::submit_exclusive(
            $this->target,
            $this->userid,
            fn(): string => ' remote-1 ',
            ['origin' => job_repository::ORIGIN_MODAL, 'prompt' => 'A tree']
        );

        $this->assertSame('remote-1', $jobid);
        $row = job_repository::get_by_target($this->target);
        $this->assertNotNull($row);
        $this->assertSame(job_repository::STATUS_PENDING, $row->status);
        $this->assertSame('remote-1', $row->jobid);
        $this->assertSame('A tree', $row->prompt);
        $this->assertSame($this->userid, (int) $row->userid);
        $this->assertTrue(poll_manager::has_poll_task($this->target));
        $this->assert_lock_free();
    }

    /**
     * A concurrent request holding the target lock refuses the start before any submit.
     */
    public function test_submit_exclusive_refuses_when_lock_held(): void {
        $held = \core\lock\lock_config::get_lock_factory(self::LOCK_TYPE)
            ->get_lock('target_' . $this->target->get_location_hash(), 0);
        $this->assertNotFalse($held);

        $called = false;
        try {
            job_orchestrator::submit_exclusive($this->target, $this->userid, function () use (&$called): string {
                $called = true;
                return 'remote-1';
            });
            $this->fail('A held target lock must refuse the start.');
        } catch (\moodle_exception $e) {
            $this->assertSame('dixeo_image_job_locked', $e->errorcode);
        } finally {
            $held->release();
        }

        $this->assertFalse($called);
        $this->assertNull(job_repository::get_by_target($this->target));
        $this->assert_lock_free();
    }

    /**
     * A job already in flight on the target refuses the start before any submit.
     */
    public function test_submit_exclusive_refuses_when_job_in_flight(): void {
        job_repository::upsert($this->target, 'remote-existing', $this->userid);

        $called = false;
        try {
            job_orchestrator::submit_exclusive($this->target, $this->userid, function () use (&$called): string {
                $called = true;
                return 'remote-new';
            });
            $this->fail('A job in flight must refuse the start.');
        } catch (\moodle_exception $e) {
            $this->assertSame('dixeo_image_job_locked', $e->errorcode);
        }

        $this->assertFalse($called);
        $this->assertSame('remote-existing', job_repository::get_by_target($this->target)->jobid);
        $this->assert_lock_free();
    }

    /**
     * A finished job on the target does not block a new start.
     */
    public function test_submit_exclusive_allows_after_finished_job(): void {
        $row = job_repository::upsert($this->target, 'remote-old', $this->userid);
        job_repository::update_status((int) $row->id, job_repository::STATUS_APPLIED);

        $jobid = job_orchestrator::submit_exclusive($this->target, $this->userid, fn(): string => 'remote-new');

        $this->assertSame('remote-new', $jobid);
        $this->assertSame('remote-new', job_repository::get_by_target($this->target)->jobid);
        $this->assert_lock_free();
    }

    /**
     * A submit that returns no job id is refused and leaves no row.
     */
    public function test_submit_exclusive_refuses_empty_job_id(): void {
        try {
            job_orchestrator::submit_exclusive($this->target, $this->userid, fn(): string => '  ');
            $this->fail('An empty job id must be refused.');
        } catch (\moodle_exception $e) {
            $this->assertSame('dixeo_image_job_empty_result', $e->errorcode);
        }

        $this->assertNull(job_repository::get_by_target($this->target));
        $this->assertFalse(poll_manager::has_poll_task($this->target));
        $this->assert_lock_free();
    }

    /**
     * A failing submit is rethrown without tracking or cancelling anything.
     */
    public function test_submit_exclusive_rethrows_submit_failure(): void {
        $jobservice = $this->createMock(job_service::class);
        $jobservice->expects($this->never())->method('cancel_job');
        service_factory::set_test_job_service($jobservice);

        try {
            job_orchestrator::submit_exclusive($this->target, $this->userid, function (): string {
                throw new \moodle_exception('dixeo_image_job_empty_result', 'local_dixeo');
            });
            $this->fail('A submit failure must be rethrown.');
        } catch (\moodle_exception $e) {
            $this->assertSame('dixeo_image_job_empty_result', $e->errorcode);
        }

        $this->assertNull(job_repository::get_by_target($this->target));
        $this->assert_lock_free();
    }

    /**
     * When tracking fails after an accepted submit, the remote job is cancelled and the error rethrown.
     */
    public function test_submit_exclusive_cancels_remote_job_when_tracking_fails(): void {
        $jobservice = $this->createMock(job_service::class);
        $jobservice->expects($this->once())->method('cancel_job')->with('remote-accepted');
        service_factory::set_test_job_service($jobservice);

        $target = $this->target;
        $userid = $this->userid;
        try {
            job_orchestrator::submit_exclusive($target, $userid, function () use ($target, $userid): string {
                // A competing row appears for the same location while the remote job is accepted.
                job_repository::upsert($target, 'remote-competing', $userid);
                return 'remote-accepted';
            });
            $this->fail('A tracking failure must be rethrown.');
        } catch (\moodle_exception $e) {
            $this->assertSame('dixeo_image_job_locked', $e->errorcode);
        }

        $this->assertSame('remote-competing', job_repository::get_by_target($this->target)->jobid);
        $this->assertFalse(poll_manager::has_poll_task($this->target));
        $this->assert_lock_free();
    }

    /**
     * Assert the target lock was released.
     */
    private function assert_lock_free(): void {
        $lock = \core\lock\lock_config::get_lock_factory(self::LOCK_TYPE)
            ->get_lock('target_' . $this->target->get_location_hash(), 0);
        $this->assertNotFalse($lock);
        $lock->release();
    }
}
