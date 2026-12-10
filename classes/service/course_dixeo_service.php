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
use local_dixeo\settings\catalogue;
use local_dixeo\settings\config;
use local_dixeo\settings\definition;

/**
 * The Dixeo switch of a course and the features it brings: one place for every path that changes them.
 *
 * Saving the course settings, creating a course, restoring one and generating one all end in
 * {@see self::reconcile()}, which pauses File Sync while Dixeo is off, starts it when the actor may,
 * and places the blocks the course needs. A start or a block the actor may not authorise turns its
 * setting Off when the change is the actor's own, and is reported as declined.
 *
 * @package    local_dixeo
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class course_dixeo_service {
    /** @var string File Sync was started by this change. */
    public const FILESYNC_STARTED = 'started';

    /** @var string File Sync was turned Off because the actor may not start it. */
    public const FILESYNC_DECLINED = 'declined';

    /** @var string File Sync did not start or stop. */
    public const FILESYNC_UNCHANGED = 'unchanged';

    /** @var string The course's Dixeo switch, as 'component/key'. */
    public const ENABLED = 'local_dixeo/enabled';

    /** @var string The course's File Sync setting, as 'component/key'. */
    public const FILESYNC = 'local_dixeo/filesync_enabled';

    /** @var config Settings store. */
    private config $config;

    /** @var file_sync_service File Sync service. */
    private file_sync_service $filesync;

    /** @var course_blocks_service Block placement. */
    private course_blocks_service $blocks;

    /**
     * Create the service.
     *
     * @param config|null $config Settings store, or null for the shared one.
     * @param file_sync_service|null $filesync File Sync service, or null for the shared one.
     * @param course_blocks_service|null $blocks Block placement, or null for a new one.
     */
    public function __construct(
        ?config $config = null,
        ?file_sync_service $filesync = null,
        ?course_blocks_service $blocks = null
    ) {
        $this->config = $config ?? service_factory::get_settings_config();
        $this->filesync = $filesync ?? service_factory::get_file_sync_service();
        $this->blocks = $blocks ?? new course_blocks_service($this->config);
    }

    /**
     * Settings of the course settings modal: the Dixeo switch, then every setting with a course tab.
     *
     * @return definition[] Keyed by 'component/key'; the switch first, then by component and key.
     */
    public function course_definitions(): array {
        $definitions = [];
        foreach (catalogue::load() as $definition) {
            if ($definition->get_course_tab() === null) {
                continue;
            }
            $definitions[$definition->get_component() . '/' . $definition->get_key()] = $definition;
        }
        uasort($definitions, fn(definition $a, definition $b): int => [$a->get_component(), $a->get_key()]
            <=> [$b->get_component(), $b->get_key()]);
        $enabled = catalogue::load()['enabled'];
        return [self::ENABLED => $enabled] + $definitions;
    }

    /**
     * Fingerprint of the stored course settings of the modal, to detect a change made by someone else.
     *
     * It covers the stored value of each setting of {@see self::course_definitions()}, in that order,
     * with '' for a setting the course has no value for.
     *
     * @param \context_course $context The course.
     * @return string
     */
    public function basis(\context_course $context): string {
        global $DB;

        $stored = [];
        $rows = $DB->get_records(config::TABLE, ['contextid' => $context->id], '', 'id, component, name, value');
        foreach ($rows as $row) {
            $stored[$row->component . '/' . $row->name] = (string) $row->value;
        }
        $values = [];
        foreach (array_keys($this->course_definitions()) as $key) {
            $values[] = $stored[$key] ?? '';
        }
        return sha1(json_encode($values));
    }

    /**
     * Save the course settings an editor changed, then start or pause what they bring.
     *
     * Each value is written with the editor's own capability checks. A save that turns Dixeo On first
     * gives the course the current defaults of the settings it has no value for.
     *
     * @param \context_course $context The course.
     * @param array $values New values, keyed by 'component/key'.
     * @param int $actorid The editor.
     * @return array{filesync: string, declined: string[]} The File Sync outcome and the settings turned Off.
     * @throws \invalid_parameter_exception When a key is not a course setting of the modal.
     */
    public function save(\context_course $context, array $values, int $actorid): array {
        $definitions = $this->course_definitions();
        foreach (array_keys($values) as $key) {
            if (!isset($definitions[$key])) {
                throw new \invalid_parameter_exception('Not a Dixeo course setting: ' . $key);
            }
        }

        $wason = $this->value($context, self::ENABLED) === '1';
        $turnedon = !$wason && array_key_exists(self::ENABLED, $values) && (string) $values[self::ENABLED] === '1';
        if ($turnedon) {
            $this->config->copy_course_defaults($context);
        }

        foreach ($this->switch_first($values) as $key => $value) {
            [$component, $name] = explode('/', $key, 2);
            $this->config->set($component, $name, $context, (string) $value, true);
        }

        return $this->reconcile($context, course_actor::editor($context, $actorid), true, $turnedon);
    }

    /**
     * Apply the creator's choices to a course that has just been created, then start what they bring.
     *
     * A value equal to the default copied into the course is not a choice. With no choice, the site
     * defaults authorise every start and block. When the creator turned Dixeo On against the site
     * default, every start and block is checked against the creator's rights. Otherwise only the
     * changed settings are checked. A changed value whose setting has its own edit capability is kept
     * only when the creator will hold that capability, except turning a setting Off.
     *
     * @param \context_course $context The new course.
     * @param int $creatorid The creator.
     * @param array $values The creator's values, keyed by 'component/key', already filtered to course settings.
     * @return array{filesync: string, declined: string[]} The File Sync outcome and the settings turned Off.
     */
    public function apply_new_course(\context_course $context, int $creatorid, array $values = []): array {
        $this->config->copy_course_defaults($context);

        $definitions = $this->course_definitions();
        $changed = [];
        $unchanged = [];
        foreach ($definitions as $key => $definition) {
            if (array_key_exists($key, $values) && (string) $values[$key] !== $this->value($context, $key)) {
                $changed[$key] = (string) $values[$key];
            } else {
                $unchanged[] = $key;
            }
        }

        if ($changed === []) {
            $actor = course_actor::site_default($creatorid);
        } else if (($changed[self::ENABLED] ?? null) === '1') {
            $actor = course_actor::creator($context, $creatorid, [], false);
        } else {
            $actor = course_actor::creator($context, $creatorid, $unchanged, true);
        }

        $declined = [];
        foreach ($this->switch_first($changed) as $key => $value) {
            $definition = $definitions[$key];
            $capability = $definition->get_edit_capability();
            $turnsoff = $definition->get_type() === 'bool' && $value === '0';
            if ($capability !== null && !$turnsoff && !$actor->can($capability)) {
                $declined[] = $key;
                continue;
            }
            [$component, $name] = explode('/', $key, 2);
            $this->config->set($component, $name, $context, $value, false);
        }

        $result = $this->reconcile($context, $actor, true, true);
        $result['declined'] = array_values(array_unique(array_merge($declined, $result['declined'])));
        return $result;
    }

    /**
     * Give a restored course the defaults it has no value for, then start what the restorer may start.
     *
     * The restored course keeps the blocks of its backup: no block is placed.
     *
     * @param \context_course $context The restored course.
     * @param int $restorerid The user running the restore, or 0 for a system restore.
     */
    public function apply_restore(\context_course $context, int $restorerid): void {
        $this->config->copy_course_defaults($context);
        $this->reconcile($context, course_actor::editor($context, $restorerid), false, false);
    }

    /**
     * Turn Dixeo and File Sync on for a course while it is generated, so its source files are indexed.
     *
     * The caller has checked that the user may create the course. No block is placed.
     *
     * @param \context_course $context The course being generated.
     * @param int $userid The user generating it.
     */
    public function start_generation(\context_course $context, int $userid): void {
        $this->config->set('local_dixeo', 'enabled', $context, '1', false);
        $this->config->set('local_dixeo', 'filesync_enabled', $context, '1', false);
        $this->reconcile($context, course_actor::site_default($userid), false, true);
    }

    /**
     * Give a generated course the new-course defaults of Dixeo and File Sync, and its blocks when Dixeo ends On.
     *
     * @param \context_course $context The generated course.
     * @param int $userid The user who generated it.
     */
    public function finish_generation(\context_course $context, int $userid): void {
        $system = \context_system::instance();
        $enabled = $this->config->get('local_dixeo', 'enabled_default', $system)->get_value() === '1' ? '1' : '0';
        $filesync = $this->config->get('local_dixeo', 'filesync_enabled_default', $system)->get_value() === '1' ? '1' : '0';
        $this->config->set('local_dixeo', 'enabled', $context, $enabled, false);
        $this->config->set('local_dixeo', 'filesync_enabled', $context, $filesync, false);
        $this->reconcile($context, course_actor::site_default($userid), true, true);
    }

    /**
     * Bring File Sync and the blocks in line with the stored settings, as far as the actor may.
     *
     * While the Dixeo layer or the course switch is off, File Sync is paused and nothing else happens.
     * Otherwise a stored File Sync On starts the operational row when the actor may start it; when the
     * actor may not and this change turned Dixeo on, File Sync is stored Off. A running row is kept.
     * With $placeblocks, the blocks the course needs are added, and a setting whose block the actor may
     * not add is stored Off.
     *
     * @param \context_course $context The course.
     * @param course_actor $actor Who acts.
     * @param bool $placeblocks Whether to add the blocks the course needs.
     * @param bool $turnedon Whether this change turned Dixeo on in the course, or created the course.
     * @return array{filesync: string, declined: string[]}
     */
    private function reconcile(\context_course $context, course_actor $actor, bool $placeblocks, bool $turnedon): array {
        $courseid = (int) $context->instanceid;
        $result = ['filesync' => self::FILESYNC_UNCHANGED, 'declined' => []];

        $siteon = $this->config->get('local_dixeo', 'enabled', \context_system::instance())->get_value() === '1';
        if (!$siteon || $this->value($context, self::ENABLED) !== '1') {
            $this->filesync->apply_course_filesync($courseid, $actor->userid, false);
            return $result;
        }

        $running = $this->filesync->is_enabled($courseid);
        if ($this->value($context, self::FILESYNC) !== '1') {
            if ($running) {
                $this->filesync->apply_course_filesync($courseid, $actor->userid, false);
            }
        } else if (!$running) {
            if ($actor->may_start_sync()) {
                if ($this->filesync->start_course_sync($courseid, $actor->userid)) {
                    $result['filesync'] = self::FILESYNC_STARTED;
                }
            } else if ($turnedon) {
                $this->downgrade($context, self::FILESYNC);
                $result['filesync'] = self::FILESYNC_DECLINED;
                $result['declined'][] = self::FILESYNC;
            }
        }

        if ($placeblocks) {
            $skipped = $this->blocks->ensure_blocks($courseid, $actor);
            foreach ($this->blocks->block_settings() as $key => $definition) {
                if (!in_array($definition->get_course_block(), $skipped, true) || $this->value($context, $key) !== '1') {
                    continue;
                }
                $this->downgrade($context, $key);
                $result['declined'][] = $key;
            }
        }

        return $result;
    }

    /**
     * Store a setting Off as a trusted write: lowering a value needs no right.
     *
     * @param \context_course $context The course.
     * @param string $key Setting as 'component/key'.
     */
    private function downgrade(\context_course $context, string $key): void {
        [$component, $name] = explode('/', $key, 2);
        $this->config->set($component, $name, $context, '0', false);
    }

    /**
     * Effective value of a setting in the course.
     *
     * @param \context_course $context The course.
     * @param string $key Setting as 'component/key'.
     * @return string
     */
    private function value(\context_course $context, string $key): string {
        [$component, $name] = explode('/', $key, 2);
        return $this->config->get($component, $name, $context)->get_value();
    }

    /**
     * Values with the Dixeo switch first, so the course is on before its features change.
     *
     * @param array $values Values keyed by 'component/key'.
     * @return array<string, string>
     */
    private function switch_first(array $values): array {
        if (!array_key_exists(self::ENABLED, $values)) {
            return $values;
        }
        return [self::ENABLED => $values[self::ENABLED]] + $values;
    }
}
