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
 * Unit tests for teach_lesson_service.
 *
 * @package    local_dixeo
 * @category   test
 * @copyright  2026 Edunao SAS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_dixeo;

use local_dixeo\api\client;
use local_dixeo\dto\job_status;
use local_dixeo\exception\job_quota_exceeded_exception;
use local_dixeo\external\service_factory;
use local_dixeo\repository\job_repository;
use local_dixeo\service\job_service;
use local_dixeo\service\module_generation_service;
use local_dixeo\service\teach_lesson_service;
use local_dixeo\service\tutor_limits;

/**
 * Tests for teach_lesson_service_test.
 * @covers \local_dixeo\service\teach_lesson_service
 */
final class teach_lesson_service_test extends \advanced_testcase {
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->getDataGenerator()->get_plugin_generator('local_dixeo')->enable_dixeo();
    }

    /**
     * build_instructions includes learner request and scope.
     */
    public function test_build_instructions_includes_learner_request(): void {
        $this->resetAfterTest();

        $service = new teach_lesson_service();
        $instructions = $service->build_instructions(
            teach_lesson_service::SCOPE_SECTION,
            'Unit 2',
            'Explain photosynthesis in simpler terms'
        );

        $this->assertStringContainsString('Unit 2', $instructions);
        $this->assertStringContainsString('Explain photosynthesis in simpler terms', $instructions);
        $this->assertStringContainsString('MANDATORY REQUIREMENTS', $instructions);
        $this->assertStringContainsString('Page module', $instructions);
        $this->assertStringContainsString('TEXT ONLY', $instructions);
        $this->assertStringContainsString('[img-gen', $instructions);
    }

    /**
     * Teach lessons never ask the API for content images.
     */
    public function test_lesson_payloads_never_request_images(): void {
        $this->resetAfterTest();
        set_config('image_generation_content_mode', 'generate', 'local_dixeo');

        $modulegeneration = new module_generation_service();
        new teach_lesson_service($modulegeneration);

        $payload = $modulegeneration->build_edit_payload('page', 'Explain cells', 'Course context');

        $this->assertArrayNotHasKey('generateImages', $payload);
        $this->assertArrayNotHasKey('packageImages', $payload);
    }

    /**
     * submit_from_setup rejects empty learner request.
     */
    public function test_submit_from_setup_rejects_empty_learner_request(): void {
        $this->resetAfterTest();

        $service = new teach_lesson_service();

        $this->expectException(\invalid_parameter_exception::class);
        $service->submit_from_setup(1, teach_lesson_service::SCOPE_COURSE, 0, 0, 'Course', '   ');
    }

    /**
     * Oversized titles and learner requests are refused before any generation call.
     */
    public function test_submit_from_setup_refuses_oversized_input(): void {
        $this->resetAfterTest();
        $generation = $this->createMock(module_generation_service::class);
        $generation->expects($this->never())->method('submit_generate_job');
        $service = new teach_lesson_service($generation, $this->createMock(job_service::class));

        try {
            $service->submit_from_setup(SITEID + 1, 'course', 0, 0, str_repeat('a', 256), 'Teach me');
            $this->fail('A 256-byte title must be refused.');
        } catch (\invalid_parameter_exception $e) {
            $this->assertStringContainsString('topictitle is too long', $e->getMessage());
        }

        $this->expectException(\invalid_parameter_exception::class);
        $service->submit_from_setup(SITEID + 1, 'course', 0, 0, 'Topic', str_repeat('a', 2001));
    }

    /**
     * submit_from_setup rejects invalid scope values.
     */
    public function test_submit_from_setup_rejects_invalid_scope(): void {
        $this->resetAfterTest();

        $service = new teach_lesson_service();

        $this->expectException(\invalid_parameter_exception::class);
        $service->submit_from_setup(1, 'invalid', 0, 0, 'Topic', 'Tell me more');
    }

    /**
     * finalize_from_job transforms completed page job data.
     */
    public function test_finalize_from_job_success(): void {
        $this->resetAfterTest(true);

        $mockjob = $this->getMockBuilder(job_service::class)
            ->onlyMethods(['get_job_status'])
            ->getMock();

        $mockjob->method('get_job_status')->willReturn(new job_status(
            jobid: 'test-job-id',
            type: 'generate_module',
            status: job_status::STATUS_COMPLETED,
            progress: 100,
            createdat: time(),
            result: [
                'moduleType' => 'page',
                'data' => [
                    'name' => 'Introduction to cells',
                    'intro' => '<p>A brief overview.</p>',
                    'content' => '<p>Cells are the basic unit of life.</p>',
                ],
            ]
        ));

        service_factory::set_test_job_service($mockjob);

        $service = new teach_lesson_service(null, $mockjob);
        $result = $service->finalize_from_job('test-job-id');

        $this->assertTrue($result['success']);
        $this->assertEquals('Introduction to cells', $result['title']);
        $this->assertStringContainsString('brief overview', $result['introhtml']);
        $this->assertStringContainsString('basic unit of life', $result['contenthtml']);

        service_factory::reset();
    }

    /**
     * Lesson intro and content HTML are cleaned before they are returned for display.
     */
    public function test_finalize_from_job_strips_active_content(): void {
        $this->resetAfterTest(true);

        $mockjob = $this->getMockBuilder(job_service::class)
            ->onlyMethods(['get_job_status'])
            ->getMock();

        $mockjob->method('get_job_status')->willReturn(new job_status(
            jobid: 'test-job-id',
            type: 'generate_module',
            status: job_status::STATUS_COMPLETED,
            progress: 100,
            createdat: time(),
            result: [
                'moduleType' => 'page',
                'data' => [
                    'name' => 'Cells',
                    'intro' => '<p>Safe intro</p><script>alert(1)</script>',
                    'content' => '<p>Safe content</p><img src="x" onerror="alert(1)">',
                ],
            ]
        ));

        service_factory::set_test_job_service($mockjob);

        $service = new teach_lesson_service(null, $mockjob);
        $result = $service->finalize_from_job('test-job-id');

        $this->assertTrue($result['success']);
        $this->assertStringContainsString('Safe intro', $result['introhtml']);
        $this->assertStringContainsString('Safe content', $result['contenthtml']);
        $this->assertStringNotContainsString('<script', strtolower($result['introhtml']));
        $this->assertStringNotContainsString('onerror', strtolower($result['contenthtml']));

        service_factory::reset();
    }

    /**
     * finalize_from_job rejects wrong module type.
     */
    public function test_finalize_from_job_wrong_module_type(): void {
        $this->resetAfterTest(true);

        $mockjob = $this->getMockBuilder(job_service::class)
            ->onlyMethods(['get_job_status'])
            ->getMock();

        $mockjob->method('get_job_status')->willReturn(new job_status(
            jobid: 'test-job-id',
            type: 'generate_module',
            status: job_status::STATUS_COMPLETED,
            progress: 100,
            createdat: time(),
            result: [
                'moduleType' => 'simplequiz2',
                'data' => ['content' => '<p>Test</p>'],
            ]
        ));

        service_factory::set_test_job_service($mockjob);

        $service = new teach_lesson_service(null, $mockjob);
        $result = $service->finalize_from_job('test-job-id');

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('page', $result['error']);

        service_factory::reset();
    }

    /**
     * finalize_from_job rejects empty content.
     */
    public function test_finalize_from_job_no_content(): void {
        $this->resetAfterTest(true);

        $mockjob = $this->getMockBuilder(job_service::class)
            ->onlyMethods(['get_job_status'])
            ->getMock();

        $mockjob->method('get_job_status')->willReturn(new job_status(
            jobid: 'test-job-id',
            type: 'generate_module',
            status: job_status::STATUS_COMPLETED,
            progress: 100,
            createdat: time(),
            result: [
                'moduleType' => 'page',
                'data' => [
                    'name' => 'Empty lesson',
                    'content' => '',
                ],
            ]
        ));

        service_factory::set_test_job_service($mockjob);

        $service = new teach_lesson_service(null, $mockjob);
        $result = $service->finalize_from_job('test-job-id');

        $this->assertFalse($result['success']);
        $this->assertNotEmpty($result['error']);

        service_factory::reset();
    }

    /**
     * Once the learner used up the tutor generations for the course in the window, the next
     * generation is refused before anything is posted.
     */
    public function test_submit_job_refuses_a_generation_over_the_limit_without_post(): void {
        global $DB;

        $this->resetAfterTest();
        [$course, $user] = $this->quota_course_and_user();
        $this->register_tutor_jobs((int) $course->id, (int) $user->id, 'module_generate', tutor_limits::GENERATIONS_PER_HOUR);
        $client = $this->createMock(client::class);
        $client->expects($this->never())->method('post');
        $jobs = $DB->count_records('local_dixeo_jobs');

        try {
            $this->service_over_client($client)->submit_job((int) $course->id, 'Instructions', 'Course context');
            $this->fail('A generation over the limit must be refused.');
        } catch (job_quota_exceeded_exception $e) {
            $this->assertSame('error:job_quota_exceeded', $e->errorcode);
        }
        $this->assertSame($jobs, $DB->count_records('local_dixeo_jobs'));
    }

    /**
     * Tutor turns and generations are separate buckets: with the turns used up, a generation passes.
     */
    public function test_submit_job_is_not_limited_by_tutor_turns(): void {
        global $DB;

        $this->resetAfterTest();
        [$course, $user] = $this->quota_course_and_user();
        $this->register_tutor_jobs((int) $course->id, (int) $user->id, 'tutor_message', tutor_limits::TURNS_PER_HOUR);
        $this->register_tutor_jobs((int) $course->id, (int) $user->id, 'module_generate', tutor_limits::GENERATIONS_PER_HOUR - 1);
        $client = $this->createMock(client::class);
        $client->expects($this->once())
            ->method('post')
            ->with('/v1/modules/generate', $this->callback(fn(array $payload): bool => $payload['moduleType'] === 'page'))
            ->willReturn(['id' => 'job-generation']);

        $result = $this->service_over_client($client)->submit_job((int) $course->id, 'Instructions', 'Course context');

        $this->assertSame('job-generation', $result->jobid);
        $this->assertSame('block_dixeo_tutor', $DB->get_field('local_dixeo_jobs', 'component', ['jobid' => 'job-generation']));
    }

    /**
     * A course and a learner acting in it.
     *
     * @return \stdClass[] Course and user.
     */
    private function quota_course_and_user(): array {
        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        return [$course, $user];
    }

    /**
     * Register tutor jobs the learner started in the course just now.
     *
     * @param int $courseid Course id.
     * @param int $userid User id.
     * @param string $operation API operation label.
     * @param int $count Number of jobs.
     */
    private function register_tutor_jobs(int $courseid, int $userid, string $operation, int $count): void {
        $repo = new job_repository();
        for ($i = 0; $i < $count; $i++) {
            $repo->register('job-' . $operation . '-' . $i, $courseid, $userid, 'default', $operation, 'block_dixeo_tutor');
        }
    }

    /**
     * The service over a real job service and the given API client.
     *
     * @param client $client Mocked API client.
     * @return teach_lesson_service
     */
    private function service_over_client(client $client): teach_lesson_service {
        $jobservice = new job_service($client, null, new job_repository());
        return new teach_lesson_service(new module_generation_service($jobservice, null, 'block_dixeo_tutor'), $jobservice);
    }
}
