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
 * Database upgrade steps for the Dixeo plugin.
 *
 * @package    local_dixeo
 * @copyright  2025 Edunao SAS (contact@edunao.com)
 * @author     Pierre FACQ <pierre.facq@edunao.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the local_dixeo plugin.
 *
 * @param int $oldversion The old version of the plugin.
 * @return bool True on success.
 */
function xmldb_local_dixeo_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    // Upgrade to add the course_ai table for file sync tracking.
    if ($oldversion < 2026022300) {
        $table = new xmldb_table('local_dixeo_course_ai');

        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('enabled', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('sync_status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'none');
        $table->add_field('files_total', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('files_completed', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('progress_percent', XMLDB_TYPE_INTEGER, '3', null, null, null, null);
        $table->add_field('error_message', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('error_count', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('last_error_at', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('last_sync_started', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('last_sync_completed', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('enabled_by', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('enabled_at', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('disabled_by', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('disabled_at', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('fk_courseid', XMLDB_KEY_FOREIGN_UNIQUE, ['courseid'], 'course', ['id']);

        $table->add_index('idx_sync_status', XMLDB_INDEX_NOTUNIQUE, ['sync_status']);
        $table->add_index('idx_enabled', XMLDB_INDEX_NOTUNIQUE, ['enabled']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026022300, 'local', 'dixeo');
    }

    // Rename snake_case columns to concatenated lowercase per Moodle naming convention.
    if ($oldversion < 2026022301) {
        $table = new xmldb_table('local_dixeo_course_ai');

        // Only rename if the old columns still exist (idempotent upgrade).
        if ($dbman->field_exists($table, 'sync_status')) {
            $field = new xmldb_field('sync_status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'none', 'enabled');
            $dbman->rename_field($table, $field, 'syncstatus');
        }

        if ($dbman->field_exists($table, 'files_total')) {
            $field = new xmldb_field('files_total', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'syncstatus');
            $dbman->rename_field($table, $field, 'filestotal');
        }

        if ($dbman->field_exists($table, 'files_completed')) {
            $field = new xmldb_field('files_completed', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'filestotal');
            $dbman->rename_field($table, $field, 'filescompleted');
        }

        if ($dbman->field_exists($table, 'progress_percent')) {
            $field = new xmldb_field('progress_percent', XMLDB_TYPE_INTEGER, '3', null, null, null, null, 'filescompleted');
            $dbman->rename_field($table, $field, 'progresspercent');
        }

        if ($dbman->field_exists($table, 'error_message')) {
            $field = new xmldb_field('error_message', XMLDB_TYPE_TEXT, null, null, null, null, null, 'progresspercent');
            $dbman->rename_field($table, $field, 'errormessage');
        }

        if ($dbman->field_exists($table, 'error_count')) {
            $field = new xmldb_field('error_count', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'errormessage');
            $dbman->rename_field($table, $field, 'errorcount');
        }

        if ($dbman->field_exists($table, 'last_error_at')) {
            $field = new xmldb_field('last_error_at', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'errorcount');
            $dbman->rename_field($table, $field, 'lasterrorat');
        }

        if ($dbman->field_exists($table, 'last_sync_started')) {
            $field = new xmldb_field('last_sync_started', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'lasterrorat');
            $dbman->rename_field($table, $field, 'lastsyncstarted');
        }

        if ($dbman->field_exists($table, 'last_sync_completed')) {
            $field = new xmldb_field('last_sync_completed', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'lastsyncstarted');
            $dbman->rename_field($table, $field, 'lastsynccompleted');
        }

        if ($dbman->field_exists($table, 'enabled_by')) {
            $field = new xmldb_field('enabled_by', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'lastsynccompleted');
            $dbman->rename_field($table, $field, 'enabledby');
        }

        if ($dbman->field_exists($table, 'enabled_at')) {
            $field = new xmldb_field('enabled_at', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'enabledby');
            $dbman->rename_field($table, $field, 'enabledat');
        }

        if ($dbman->field_exists($table, 'disabled_by')) {
            $field = new xmldb_field('disabled_by', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'enabledat');
            $dbman->rename_field($table, $field, 'disabledby');
        }

        if ($dbman->field_exists($table, 'disabled_at')) {
            $field = new xmldb_field('disabled_at', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'disabledby');
            $dbman->rename_field($table, $field, 'disabledat');
        }

        // Replace the old snake_case index with the new concatenated name.
        $oldindex = new xmldb_index('idx_sync_status', XMLDB_INDEX_NOTUNIQUE, ['syncstatus']);
        if ($dbman->index_exists($table, $oldindex)) {
            $dbman->drop_index($table, $oldindex);
        }

        $newindex = new xmldb_index('idx_syncstatus', XMLDB_INDEX_NOTUNIQUE, ['syncstatus']);
        if (!$dbman->index_exists($table, $newindex)) {
            $dbman->add_index($table, $newindex);
        }

        upgrade_plugin_savepoint(true, 2026022301, 'local', 'dixeo');
    }

    // Add filehash column for manifest-based sync skip.
    if ($oldversion < 2026031600) {
        $table = new xmldb_table('local_dixeo_course_ai');
        $field = new xmldb_field('filehash', XMLDB_TYPE_CHAR, '64', null, null, null, null, 'lasterrorat');

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026031600, 'local', 'dixeo');
    }

    if ($oldversion < 2026032100) {
        $table = new xmldb_table('local_dixeo_course_ai');

        $field = new xmldb_field('uploadbytes', XMLDB_TYPE_INTEGER, '20', null, null, null, null, 'progresspercent');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('uploadbytestotal', XMLDB_TYPE_INTEGER, '20', null, null, null, null, 'uploadbytes');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026032100, 'local', 'dixeo');
    }

    if ($oldversion < 2026061200) {
        update_capabilities('local_dixeo');

        $oldcap = 'block/dixeo_designer:create';
        $newcap = 'local/dixeo:create';
        foreach ($DB->get_records('role_capabilities', ['capability' => $oldcap]) as $rc) {
            if (
                !$DB->record_exists('role_capabilities', [
                'roleid' => $rc->roleid,
                'capability' => $newcap,
                'contextid' => $rc->contextid,
                ])
            ) {
                $rc->capability = $newcap;
                unset($rc->id);
                $DB->insert_record('role_capabilities', $rc);
            }
        }

        upgrade_plugin_savepoint(true, 2026061200, 'local', 'dixeo');
    }

    if ($oldversion < 2026070601) {
        $DB->execute('UPDATE {local_dixeo_course_ai} SET enabled = 0 WHERE enabled = 1');

        $admin = get_admin();
        $filesync = \local_dixeo\external\service_factory::get_file_sync_service();
        foreach (\local_dixeo\service\file_sync_policy::get_courseids_with_sync_blocks() as $courseid) {
            $filesync->enable_sync((int) $courseid, (int) $admin->id);
        }

        upgrade_plugin_savepoint(true, 2026070601, 'local', 'dixeo');
    }

    // Local binding between remote Dixeo jobs and Moodle course/user.
    if ($oldversion < 2026071400) {
        $table = new xmldb_table('local_dixeo_jobs');

        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('jobid', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('namespace', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, 'default');
        $table->add_field('operation', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, 'unknown');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('idx_jobid', XMLDB_INDEX_UNIQUE, ['jobid']);
        $table->add_index('idx_courseid', XMLDB_INDEX_NOTUNIQUE, ['courseid']);
        $table->add_index('idx_userid', XMLDB_INDEX_NOTUNIQUE, ['userid']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026071400, 'local', 'dixeo');
    }

    // Credit usage table and component column on job bindings.
    if ($oldversion < 2026072801) {
        $jobstable = new xmldb_table('local_dixeo_jobs');
        $componentfield = new xmldb_field(
            'component',
            XMLDB_TYPE_CHAR,
            '100',
            null,
            null,
            null,
            null,
            'operation'
        );
        if (!$dbman->field_exists($jobstable, $componentfield)) {
            $dbman->add_field($jobstable, $componentfield);
        }

        $table = new xmldb_table('local_dixeo_credit_usage');

        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('transactionid', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
        $table->add_field('jobid', XMLDB_TYPE_CHAR, '64', null, null, null, null);
        $table->add_field('type', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('amount', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('credits', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('jobtype', XMLDB_TYPE_CHAR, '50', null, null, null, null);
        $table->add_field('moduletype', XMLDB_TYPE_CHAR, '50', null, null, null, null);
        $table->add_field('component', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('operation', XMLDB_TYPE_CHAR, '50', null, null, null, null);
        $table->add_field('description', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('contextid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timesynced', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('idx_transactionid', XMLDB_INDEX_UNIQUE, ['transactionid']);
        $table->add_index('idx_jobid', XMLDB_INDEX_NOTUNIQUE, ['jobid']);
        $table->add_index('idx_report', XMLDB_INDEX_NOTUNIQUE, ['timecreated', 'type', 'courseid', 'userid']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026072801, 'local', 'dixeo');
    }

    // Job binding metadata and credit usage module context for reporting.
    if ($oldversion < 2026072803) {
        $jobstable = new xmldb_table('local_dixeo_jobs');

        $moduletypefield = new xmldb_field(
            'moduletype',
            XMLDB_TYPE_CHAR,
            '50',
            null,
            null,
            null,
            null,
            'component'
        );
        if (!$dbman->field_exists($jobstable, $moduletypefield)) {
            $dbman->add_field($jobstable, $moduletypefield);
        }

        $contextidfield = new xmldb_field(
            'contextid',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'moduletype'
        );
        if (!$dbman->field_exists($jobstable, $contextidfield)) {
            $dbman->add_field($jobstable, $contextidfield);
        }

        $cmidfield = new xmldb_field(
            'cmid',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'contextid'
        );
        if (!$dbman->field_exists($jobstable, $cmidfield)) {
            $dbman->add_field($jobstable, $cmidfield);
        }

        $usagetable = new xmldb_table('local_dixeo_credit_usage');
        $usagecmidfield = new xmldb_field(
            'cmid',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'contextid'
        );
        if (!$dbman->field_exists($usagetable, $usagecmidfield)) {
            $dbman->add_field($usagetable, $usagecmidfield);
        }

        upgrade_plugin_savepoint(true, 2026072803, 'local', 'dixeo');
    }

    // Persist job access mode (default initiator_scoped; opt-in course_shared).
    if ($oldversion < 2026081100) {
        $jobstable = new xmldb_table('local_dixeo_jobs');
        $accessmodefield = new xmldb_field(
            'accessmode',
            XMLDB_TYPE_CHAR,
            '20',
            null,
            XMLDB_NOTNULL,
            null,
            'initiator_scoped',
            'operation'
        );
        if (!$dbman->field_exists($jobstable, $accessmodefield)) {
            $dbman->add_field($jobstable, $accessmodefield);
        }

        // Existing collaborative generate/fill jobs remain course-shared.
        $DB->set_field_select(
            'local_dixeo_jobs',
            'accessmode',
            'course_shared',
            "operation IN ('module_generate', 'module_fill')"
        );

        upgrade_plugin_savepoint(true, 2026081100, 'local', 'dixeo');
    }

    // Unified async image jobs (content + structure).
    if ($oldversion < 2026081801) {
        $table = new xmldb_table('local_dixeo_image_job');

        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('placeholderid', XMLDB_TYPE_CHAR, '36', null, null, null, null);
        $table->add_field('contextid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('component', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('filearea', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('itemid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('filepath', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('filename', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('locationhash', XMLDB_TYPE_CHAR, '40', null, XMLDB_NOTNULL, null, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('targettable', XMLDB_TYPE_CHAR, '64', null, null, null, null);
        $table->add_field('targetfield', XMLDB_TYPE_CHAR, '64', null, null, null, null);
        $table->add_field('targetid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('cmid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('origin', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'shortcode');
        $table->add_field('prompt', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('quality', XMLDB_TYPE_CHAR, '10', null, null, null, null);
        $table->add_field('mode', XMLDB_TYPE_CHAR, '20', null, null, null, null);
        $table->add_field('jobid', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('errormessage', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('placeholderid_idx', XMLDB_INDEX_NOTUNIQUE, ['placeholderid']);
        $table->add_index('locationhash_uix', XMLDB_INDEX_UNIQUE, ['locationhash']);
        $table->add_index('status_idx', XMLDB_INDEX_NOTUNIQUE, ['status']);
        $table->add_index('courseid_idx', XMLDB_INDEX_NOTUNIQUE, ['courseid']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $field = new xmldb_field('target_kind', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'content', 'id');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('objectid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'target_kind');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $index = new xmldb_index('target_kind_idx', XMLDB_INDEX_NOTUNIQUE, ['target_kind']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        upgrade_plugin_savepoint(true, 2026081801, 'local', 'dixeo');
    }

    // Repair local_dixeo_jobs schema drift from early dev deploys (orphan timemodified, missing columns).
    if ($oldversion < 2026081802) {
        $table = new xmldb_table('local_dixeo_jobs');

        if ($dbman->table_exists($table)) {
            $field = new xmldb_field('timemodified');
            if ($dbman->field_exists($table, $field)) {
                $dbman->drop_field($table, $field);
            }

            $field = new xmldb_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }

            $field = new xmldb_field('namespace', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, 'default');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }

            $field = new xmldb_field('operation', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, 'unknown');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        upgrade_plugin_savepoint(true, 2026081802, 'local', 'dixeo');
    }

    // Tutor usage analytics tables for events, daily rollups, and sessions.
    if ($oldversion < 2026081808) {
        $eventtable = new xmldb_table('local_dixeo_tutor_usage_event');
        $eventtable->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $eventtable->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $eventtable->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $eventtable->add_field('cmid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $eventtable->add_field('mode', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'normal');
        $eventtable->add_field('eventtype', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, null);
        $eventtable->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $eventtable->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $eventtable->add_index('idx_timecreated', XMLDB_INDEX_NOTUNIQUE, ['timecreated']);
        $eventtable->add_index('idx_course_user_time', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'userid', 'timecreated']);
        $eventtable->add_index('idx_course_cm_time', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'cmid', 'timecreated']);
        if (!$dbman->table_exists($eventtable)) {
            $dbman->create_table($eventtable);
        }

        $dailytable = new xmldb_table('local_dixeo_tutor_usage_daily');
        $dailytable->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $dailytable->add_field('daystart', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $dailytable->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $dailytable->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $dailytable->add_field('cmid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $dailytable->add_field('mode', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'normal');
        $dailytable->add_field('messages', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $dailytable->add_field('quizcreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $dailytable->add_field('lessoncreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $dailytable->add_field('lastactive', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $dailytable->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $dailytable->add_index('idx_daily_grain', XMLDB_INDEX_UNIQUE, ['daystart', 'courseid', 'userid', 'cmid', 'mode']);
        $dailytable->add_index('idx_daily_course_day', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'daystart']);
        $dailytable->add_index('idx_daily_user_day', XMLDB_INDEX_NOTUNIQUE, ['userid', 'daystart']);
        if (!$dbman->table_exists($dailytable)) {
            $dbman->create_table($dailytable);
        }

        $sessiontable = new xmldb_table('local_dixeo_tutor_usage_session');
        $sessiontable->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $sessiontable->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $sessiontable->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $sessiontable->add_field('timestart', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $sessiontable->add_field('timeend', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $sessiontable->add_field('duration', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $sessiontable->add_field('messagecount', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $sessiontable->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $sessiontable->add_index('idx_session_user_course', XMLDB_INDEX_NOTUNIQUE, ['userid', 'courseid', 'timestart']);
        $sessiontable->add_index('idx_session_course_time', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'timestart', 'timeend']);
        $sessiontable->add_index('idx_session_time', XMLDB_INDEX_NOTUNIQUE, ['timestart', 'timeend']);
        if (!$dbman->table_exists($sessiontable)) {
            $dbman->create_table($sessiontable);
        }

        $opentable = new xmldb_table('local_dixeo_tutor_usage_open');
        $opentable->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $opentable->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $opentable->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $opentable->add_field('timestart', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $opentable->add_field('lastmessage', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $opentable->add_field('messagecount', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $opentable->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $opentable->add_index('idx_open_user_course', XMLDB_INDEX_UNIQUE, ['userid', 'courseid']);
        if (!$dbman->table_exists($opentable)) {
            $dbman->create_table($opentable);
        }

        upgrade_plugin_savepoint(true, 2026081808, 'local', 'dixeo');
    }

    // Apply the new teacher archetype of local/dixeo:viewtutorusage to sites that already have the capability.
    // Sites upgrading from before it existed get it later from update_capabilities(), archetype included.
    if ($oldversion < 2026090800) {
        if ($DB->record_exists('capabilities', ['name' => 'local/dixeo:viewtutorusage'])) {
            $systemcontext = context_system::instance();

            foreach (get_archetype_roles('teacher') as $role) {
                assign_capability('local/dixeo:viewtutorusage', CAP_ALLOW, $role->id, $systemcontext->id);
            }
        }

        upgrade_plugin_savepoint(true, 2026090800, 'local', 'dixeo');
    }

    if ($oldversion < 2026101403) {
        // Copy file sync flags when the table is new, or when that copy has not run yet.
        $created = local_dixeo_ensure_setting_table();
        if ($created || $oldversion < 2026101205) {
            local_dixeo_copy_filesync_settings();
        }

        upgrade_plugin_savepoint(true, 2026101403, 'local', 'dixeo');
    }

    if ($oldversion < 2026101502) {
        $document = new xmldb_table('local_dixeo_consent_document');
        $document->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $document->add_field('lang', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, null);
        $document->add_field('version', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, null);
        $document->add_field('documenthash', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
        $document->add_field('documenttext', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $document->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $document->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $document->add_index('idx_consent_document_hash', XMLDB_INDEX_UNIQUE, ['documenthash']);
        if (!$dbman->table_exists($document)) {
            $dbman->create_table($document);
        }

        $table = new xmldb_table('local_dixeo_consent');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('documentid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('action', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('fk_documentid', XMLDB_KEY_FOREIGN, ['documentid'], 'local_dixeo_consent_document', ['id']);
        $table->add_index('idx_consent_user', XMLDB_INDEX_NOTUNIQUE, ['userid', 'timecreated']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026101502, 'local', 'dixeo');
    }

    if ($oldversion < 2026102001) {
        local_dixeo_install_dixeo_setting_defaults();

        upgrade_plugin_savepoint(true, 2026102001, 'local', 'dixeo');
    }

    if ($oldversion < 2026102200) {
        $table = new xmldb_table('local_dixeo_tutor_synthesis');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('namespace', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timestart', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timeend', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'pending');
        $table->add_field('jobid', XMLDB_TYPE_CHAR, '36', null, null, null, null);
        $table->add_field('summary', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('messagecount', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('latestmessageat', XMLDB_TYPE_CHAR, '40', null, null, null, null);
        $table->add_field('truncated', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('idx_tutor_synthesis_course', XMLDB_INDEX_UNIQUE, ['courseid', 'namespace']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026102200, 'local', 'dixeo');
    }

    if ($oldversion < 2026102203) {
        $table = new xmldb_table('local_dixeo_course_ai');
        $field = new xmldb_field('skippedfiles', XMLDB_TYPE_TEXT, null, null, null, null, null, 'filehash');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026102203, 'local', 'dixeo');
    }

    if ($oldversion < 2026102209) {
        // The stored synthesis keeps its own period and coverage while a job for another period runs.
        $table = new xmldb_table('local_dixeo_tutor_synthesis');
        $fields = [
            new xmldb_field('studentcount', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'truncated'),
            new xmldb_field('enrolledcount', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'studentcount'),
            new xmldb_field('pendingtimestart', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'enrolledcount'),
            new xmldb_field('pendingtimeend', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'pendingtimestart'),
            new xmldb_field('pendingenrolledcount', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'pendingtimeend'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        // Rows from the fixed three-month window describe no report period: drop them.
        $DB->delete_records('local_dixeo_tutor_synthesis');

        upgrade_plugin_savepoint(true, 2026102209, 'local', 'dixeo');
    }

    if ($oldversion < 2026102212) {
        // Generated quizzes get the top question category their course restore needs.
        local_dixeo_repair_question_categories();

        upgrade_plugin_savepoint(true, 2026102212, 'local', 'dixeo');
    }

    if ($oldversion < 2026102213) {
        // A repair that stopped after inserting the top category can leave extra empty tops.
        local_dixeo_remove_empty_duplicate_top_categories();

        upgrade_plugin_savepoint(true, 2026102213, 'local', 'dixeo');
    }

    if ($oldversion < 2026110400) {
        // The record of a first transfer to Dixeo moves from the tutor block to local_dixeo.
        local_dixeo_migrate_transfer_marker();

        upgrade_plugin_savepoint(true, 2026110400, 'local', 'dixeo');
    }

    if ($oldversion < 2026110401) {
        // Cached template names were stored before they were cleaned as plain text.
        cache_helper::purge_by_definition('local_dixeo', 'coursetemplates');

        upgrade_plugin_savepoint(true, 2026110401, 'local', 'dixeo');
    }

    if ($oldversion < 2026111200) {
        local_dixeo_remove_learning_intent();
        upgrade_plugin_savepoint(true, 2026111200, 'local', 'dixeo');
    }

    if ($oldversion < 2026111700) {
        // Daily totals are derived from the events, so the table is recreated empty and rebuilt by the task.
        $dailytable = new xmldb_table('local_dixeo_tutor_usage_daily');
        if ($dbman->table_exists($dailytable)) {
            $dbman->drop_table($dailytable);
        }
        $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', 'local_dixeo_tutor_usage_daily');

        $covertable = new xmldb_table('local_dixeo_tutor_usage_cover');
        if (!$dbman->table_exists($covertable)) {
            $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', 'local_dixeo_tutor_usage_cover');
        }

        unset_config('tutor_usage_rollup_timezone', 'local_dixeo');
        unset_config('tutor_usage_backfill_next', 'local_dixeo');

        upgrade_plugin_savepoint(true, 2026111700, 'local', 'dixeo');
    }

    if ($oldversion < 2026120902) {
        local_dixeo_make_global_settings_site_only();
        upgrade_plugin_savepoint(true, 2026120902, 'local', 'dixeo');
    }

    if ($oldversion < 2026120903) {
        local_dixeo_store_course_switch_values();
        upgrade_plugin_savepoint(true, 2026120903, 'local', 'dixeo');
    }

    return true;
}

/**
 * Record whether this site has ever sent data to Dixeo, for sites upgraded from earlier releases.
 *
 * The tutor block's own marker is kept when present. Otherwise a configured API client, or any
 * job or file sync row, shows that data may have been sent, so the time of the upgrade is stored.
 * An existing local_dixeo marker is left untouched.
 *
 * @return void
 */
function local_dixeo_migrate_transfer_marker(): void {
    global $DB;

    if (!empty(get_config('local_dixeo', 'hastransferred'))) {
        return;
    }

    $value = get_config('block_dixeo_tutor', 'hastransferred');
    if (empty($value)) {
        $configured = (new \local_dixeo\api\client())->is_configured();
        $hasrows = $DB->record_exists('local_dixeo_jobs', []) || $DB->record_exists('local_dixeo_course_ai', []);
        if ($configured || $hasrows) {
            $value = time();
        }
    }
    if (!empty($value)) {
        set_config('hastransferred', $value, 'local_dixeo');
    }
}

/**
 * Create the course setting table when it is not installed yet.
 *
 * @return bool True when this call created the table.
 */
function local_dixeo_ensure_setting_table(): bool {
    global $DB;

    $dbman = $DB->get_manager();
    $table = new xmldb_table('local_dixeo_setting');
    if ($dbman->table_exists($table)) {
        return false;
    }

    $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
    $table->add_field('contextid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
    $table->add_field('component', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null);
    $table->add_field('name', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null);
    $table->add_field('value', XMLDB_TYPE_TEXT, null, null, null, null, null);
    $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $table->add_index('idx_context_component_name', XMLDB_INDEX_UNIQUE, ['contextid', 'component', 'name']);
    $dbman->create_table($table);
    return true;
}

/**
 * Store each Dixeo-layer catalogue default that has no config row yet.
 *
 * Course-only settings are not site config. A row that is already stored is left unchanged.
 *
 * @return void
 */
function local_dixeo_install_dixeo_setting_defaults(): void {
    $components = [];
    foreach (\local_dixeo\settings\catalogue::load() as $definition) {
        $components[$definition->get_component()] = true;
    }
    foreach (array_keys($components) as $component) {
        \local_dixeo\settings\config::install_dixeo_defaults($component);
    }
}

/**
 * Copy each course file sync flag into the course setting table.
 *
 * @return void
 */
function local_dixeo_copy_filesync_settings(): void {
    global $DB;

    $records = $DB->get_records('local_dixeo_course_ai', null, '', 'id, courseid, enabled');
    foreach ($records as $record) {
        $context = \context_course::instance((int) $record->courseid, IGNORE_MISSING);
        if (!$context) {
            continue;
        }
        $existing = $DB->get_record('local_dixeo_setting', [
            'contextid' => $context->id,
            'component' => 'local_dixeo',
            'name' => 'filesync_enabled',
        ]);
        $value = ((int) $record->enabled) === 1 ? '1' : '0';
        if ($existing) {
            $existing->value = $value;
            $DB->update_record('local_dixeo_setting', $existing);
            continue;
        }
        $DB->insert_record('local_dixeo_setting', (object) [
            'contextid' => $context->id,
            'component' => 'local_dixeo',
            'name' => 'filesync_enabled',
            'value' => $value,
        ]);
    }
}

/**
 * Put the question categories of generated quizzes under the top category Moodle requires.
 *
 * Quiz generation used to create its category with no parent and the missing string
 * [[defaultcategory]] as its name, which breaks the restore of any course holding such a quiz.
 * Each one becomes the default category of its quiz: a top category is added to the quiz context
 * and the category moves under it with the name and description Moodle gives a default category.
 * Its questions stay where they are.
 */
function local_dixeo_repair_question_categories(): void {
    global $CFG, $DB;

    $categories = $DB->get_records('question_categories', ['parent' => 0, 'name' => '[[defaultcategory]]']);

    // A context name is the activity title passed through format_string(). The activity-names
    // filter then loads the course module list, which Moodle refuses while an upgrade is running.
    $filterall = $CFG->filterall;
    $CFG->filterall = 0;
    try {
        foreach ($categories as $category) {
            $context = context::instance_by_id($category->contextid, IGNORE_MISSING);
            if (!$context) {
                continue;
            }

            $tops = $DB->get_records('question_categories', [
                'contextid' => $context->id,
                'parent' => 0,
                'name' => 'top',
            ], 'id ASC', 'id', 0, 1);
            $top = $tops ? reset($tops) : null;
            if ($top && (int) $top->id !== (int) $category->id) {
                $topid = $top->id;
            } else {
                $topid = $DB->insert_record('question_categories', (object) [
                    'name' => 'top',
                    'info' => '',
                    'contextid' => $context->id,
                    'parent' => 0,
                    'sortorder' => 0,
                    'stamp' => make_unique_id_code(),
                ]);
            }

            $contextname = $context->get_context_name(false, true);
            $DB->update_record('question_categories', (object) [
                'id' => $category->id,
                'parent' => $topid,
                'name' => shorten_text(get_string('defaultfor', 'question', $contextname), 255),
                'info' => get_string('defaultinfofor', 'question', $contextname),
            ]);
        }
        local_dixeo_remove_empty_duplicate_top_categories();
    } finally {
        $CFG->filterall = $filterall;
    }
}

/**
 * Delete extra empty top question categories left in one context.
 *
 * One top category is kept. A top that still has a child category is kept as well.
 *
 * @return void
 */
function local_dixeo_remove_empty_duplicate_top_categories(): void {
    global $DB;

    $contexts = $DB->get_records_sql(
        "SELECT contextid
           FROM {question_categories}
          WHERE parent = 0
            AND name = :name
       GROUP BY contextid
         HAVING COUNT(1) > 1",
        ['name' => 'top']
    );
    foreach ($contexts as $row) {
        $tops = $DB->get_records('question_categories', [
            'contextid' => $row->contextid,
            'parent' => 0,
            'name' => 'top',
        ], 'id ASC');
        $keep = null;
        foreach ($tops as $top) {
            if ($DB->record_exists('question_categories', ['parent' => $top->id])) {
                $keep = $top;
                break;
            }
        }
        if (!$keep) {
            $keep = reset($tops);
        }
        foreach ($tops as $top) {
            if ((int) $top->id === (int) $keep->id) {
                continue;
            }
            if ($DB->record_exists('question_categories', ['parent' => $top->id])) {
                continue;
            }
            $DB->delete_records('question_categories', ['id' => $top->id]);
        }
    }
}

/**
 * Delete every stored value of the retired learning intent setting.
 *
 * @return void
 */
function local_dixeo_remove_learning_intent(): void {
    global $DB;

    if ($DB->get_manager()->table_exists('local_dixeo_setting')) {
        $DB->delete_records('local_dixeo_setting', ['component' => 'local_dixeo', 'name' => 'learning_intent']);
    }
    unset_config('learning_intent', 'local_dixeo');
}

/**
 * Keep only the site value of the global settings, which every course now follows.
 *
 * Deletes the course values of the file sync pill, the three image modes and the tutor
 * placement settings, and every value of the retired image generation switch.
 *
 * The site keeps behaving as before. A Dixeo-layer value is stored only when it differs from
 * the catalogue default, and the defaults of Dixeo, File Sync for new courses and the image
 * modes changed, so an unset value is stored as the old default. Where the retired switch was
 * off, which was its default, no image was generated, so the three modes are set to disabled.
 *
 * @return void
 */
function local_dixeo_make_global_settings_site_only(): void {
    global $DB;

    $imagesoff = get_config('local_dixeo', 'image_generation_enabled') !== '1';
    $olddefaults = [
        'enabled' => '1',
        'filesync_enabled_default' => '0',
        'image_generation_course_mode' => 'disabled',
        'image_generation_section_mode' => 'disabled',
        'image_generation_content_mode' => 'disabled',
    ];
    foreach ($olddefaults as $name => $old) {
        $imagemode = str_starts_with($name, 'image_generation_');
        if (($imagemode && $imagesoff) || get_config('local_dixeo', $name) === false) {
            set_config($name, $old, 'local_dixeo');
        }
    }
    unset_config('image_generation_enabled', 'local_dixeo');

    if (!$DB->get_manager()->table_exists('local_dixeo_setting')) {
        return;
    }
    $DB->delete_records('local_dixeo_setting', ['component' => 'local_dixeo', 'name' => 'image_generation_enabled']);

    $sitewide = [
        'local_dixeo' => ['filesync_pill', 'image_generation_course_mode', 'image_generation_section_mode',
            'image_generation_content_mode'],
        'block_dixeo_tutor' => ['displaymode', 'excludedmodules'],
    ];
    $systemid = \context_system::instance()->id;
    foreach ($sitewide as $component => $names) {
        [$insql, $params] = $DB->get_in_or_equal($names, SQL_PARAMS_NAMED);
        $params['component'] = $component;
        $params['systemid'] = $systemid;
        $DB->delete_records_select(
            'local_dixeo_setting',
            "component = :component AND name $insql AND contextid <> :systemid",
            $params
        );
    }
}

/**
 * Store every course's Dixeo switch from what the course already uses, and start new courses Off.
 *
 * An unset course value is now Off. A course without its own value gets On when Dixeo already
 * works there, which means an enabled file sync row or a Content Generator or Tutor block, and
 * Off otherwise. Stored values are kept. The new-course default starts Off when it is unset, so
 * new courses get Dixeo once the admin turns that default on. Safe to run again.
 *
 * @return void
 */
function local_dixeo_store_course_switch_values(): void {
    global $DB;

    if (get_config('local_dixeo', 'enabled_default') === false) {
        set_config('enabled_default', '0', 'local_dixeo');
    }
    if (!$DB->get_manager()->table_exists('local_dixeo_setting')) {
        return;
    }

    // A Content Generator or Tutor block marks a course where Dixeo was already in use.
    [$blocksql, $blockparams] = $DB->get_in_or_equal(['dixeo_modulegen', 'dixeo_tutor'], SQL_PARAMS_NAMED, 'blk');
    $sql = "SELECT ctx.id, CASE WHEN ai.id IS NOT NULL OR EXISTS (
                       SELECT 1
                         FROM {block_instances} bi
                        WHERE bi.parentcontextid = ctx.id AND bi.blockname $blocksql
                   ) THEN 1 ELSE 0 END AS inuse
              FROM {context} ctx
              JOIN {course} c ON c.id = ctx.instanceid
         LEFT JOIN {local_dixeo_setting} s
                ON s.contextid = ctx.id AND s.component = :component AND s.name = :name
         LEFT JOIN {local_dixeo_course_ai} ai
                ON ai.courseid = c.id AND ai.enabled = 1
             WHERE ctx.contextlevel = :level AND c.id <> :siteid AND s.id IS NULL";
    $params = ['component' => 'local_dixeo', 'name' => 'enabled', 'level' => CONTEXT_COURSE, 'siteid' => SITEID]
        + $blockparams;

    // Read every row first: the inserts go to the table the query joins.
    $values = [];
    $rs = $DB->get_recordset_sql($sql, $params);
    foreach ($rs as $row) {
        $values[(int) $row->id] = empty($row->inuse) ? '0' : '1';
    }
    $rs->close();

    foreach (array_chunk($values, 500, true) as $chunk) {
        $rows = [];
        foreach ($chunk as $contextid => $value) {
            $rows[] = ['contextid' => $contextid, 'component' => 'local_dixeo', 'name' => 'enabled', 'value' => $value];
        }
        $DB->insert_records('local_dixeo_setting', $rows);
    }
}
