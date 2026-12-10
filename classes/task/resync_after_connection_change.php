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
 * Adhoc task that queues a file sync for every synced course after a connection change.
 *
 * @package    local_dixeo
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_dixeo\task;

use core\task\adhoc_task;
use local_dixeo\external\service_factory;

/**
 * Queues a sync for each course with file sync on, after the API URL or namespace changed.
 *
 * It makes no remote call itself: the process_file_sync tasks it queues send the files.
 */
class resync_after_connection_change extends adhoc_task {
    /**
     * Queue the syncs.
     *
     * @return void
     */
    public function execute(): void {
        $service = service_factory::get_file_sync_service();
        $queued = 0;
        foreach ($service->resend_courseids() as $courseid) {
            $service->queue_sync($courseid);
            $queued++;
        }
        mtrace("resync_after_connection_change: queued a file sync for {$queued} course(s)");
    }
}
