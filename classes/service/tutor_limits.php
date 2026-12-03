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

use local_dixeo\dto\job_quota;

/**
 * Per-learner limits on paid tutor jobs, applied by the tutor services.
 *
 * Both limits count one learner's jobs in one course over a sliding window of 3,600 seconds:
 * a slot frees 3,600 seconds after the job that used it. There is no clock-hour budget and no
 * stored counter. Tutor replies (operation tutor_message) and generated practice quizzes and
 * lessons (operation module_generate) are counted separately.
 *
 * @package    local_dixeo
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class tutor_limits {
    /** @var int Tutor replies a learner may request in one course within any rolling 3,600 seconds. */
    public const TURNS_PER_HOUR = 60;

    /** @var int Practice quizzes and lessons a learner may generate in one course within any rolling 3,600 seconds. */
    public const GENERATIONS_PER_HOUR = 10;

    /**
     * Quota on tutor replies.
     *
     * @return job_quota
     */
    public static function turns(): job_quota {
        return job_quota::per_course(self::TURNS_PER_HOUR, HOURSECS);
    }

    /**
     * Quota on generated practice quizzes and lessons.
     *
     * @return job_quota
     */
    public static function generations(): job_quota {
        return job_quota::per_course(self::GENERATIONS_PER_HOUR, HOURSECS);
    }
}
