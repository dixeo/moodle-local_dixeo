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

namespace local_dixeo\settings;

/**
 * Reads and writes catalogue settings.
 *
 * A setting is stored only at levels it declares. The Dixeo level, when declared, is plugin
 * config, and the catalogue default is that layer's value when nothing is stored. A site
 * layer exists only for a core Moodle config the setting overrides. A course value is a row
 * in local_dixeo_setting. A course value that matches its parent is removed, except a retained
 * setting, which stays stored including Off. A recorded course value is a snapshot: unset stays
 * empty and does not inherit Dixeo, and a value equal to Dixeo stays stored. The module generator
 * stores each activity-level setting's Dixeo value on a new assignment, including a value equal
 * to that default, and a later Dixeo change does not rewrite it. A module with no row still uses
 * the Dixeo default. A course-only setting
 * has no stored Dixeo parent; its unset value is still the Dixeo catalogue default.
 * A bool that locks the course when its parent is off reads as Off for every course while the
 * Dixeo layer is Off, and a course write of On is ignored until the Dixeo layer is On.
 * {@see self::enabled_for()} is the master switch: Dixeo off is off in every context.
 * Callers do not query the table. {@see self::get_moodle()} is the read path for a Moodle admin
 * setting: a catalogue entry that overrides it supplies the effective value, and otherwise the
 * live Moodle value is returned.
 *
 * @package    local_dixeo
 * @copyright  2026 Dixeo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class config {
    /** @var string Course and activity override table. */
    public const TABLE = 'local_dixeo_setting';

    /** @var string Component that owns the master switch. */
    private const COMPONENT = 'local_dixeo';

    /** @var string Catalogue key for the master switch. */
    private const ENABLED = 'enabled';

    /** @var int Seconds a request reuses a course's master switch value. */
    private const ENABLED_MEMO_TTL = 30;

    /** @var bool True while {@see self::copy_activity_defaults()} or {@see self::copy_course_defaults()} stores defaults. */
    private bool $copyingdefaults = false;

    /** @var bool True while {@see self::restore_value()} stores a value from a backup. */
    private bool $restoring = false;

    /**
     * Effective value at $context, falling back through the parent chain.
     *
     * @param string $component Frankenstyle component.
     * @param string $name Catalogue key.
     * @param \context $context System context for the Dixeo layer, or a course context.
     * @return resolved_value
     */
    public function get(string $component, string $name, \context $context): resolved_value {
        $definition = $this->definition($component, $name);
        $level = $this->level_for($definition, $context);
        if ($level === resolver::LAYER_COURSE && $this->course_locked_off($definition)) {
            return new resolved_value('0', resolver::LAYER_DIXEO);
        }
        if ($definition->records_course_value() && $level === resolver::LAYER_COURSE) {
            $own = $this->own_value($definition, $context, $level);
            return new resolved_value($own ?? '', resolver::LAYER_COURSE);
        }
        if ($definition->retains_value()) {
            $own = $this->own_value($definition, $context, $level);
            $value = $own ?? $definition->get_default();
            $parent = $this->retained_parent_value($definition);
            $source = $value === $parent ? resolver::LAYER_DIXEO : resolver::LAYER_COURSE;
            return new resolved_value($value, $source);
        }
        $stored = $this->stored_values($definition, $context, $level);
        $effective = resolver::effective($level, $stored, $definition->get_default());
        return new resolved_value($effective['value'], $effective['source']);
    }

    /**
     * Effective value of a Moodle admin setting.
     *
     * A catalogue entry whose core target is this plugin and name supplies the value, including
     * its Dixeo and course layers. Any other name is the live Moodle value. An unset Moodle
     * value is an empty string.
     *
     * @param string $plugin Frankenstyle plugin, or an empty string for a legacy $CFG name.
     * @param string $name Setting name within the plugin, or the legacy config name.
     * @param \context $context System context, or a course context when a course override can apply.
     * @return string
     */
    public function get_moodle(string $plugin, string $name, \context $context): string {
        $definition = $this->definition_overriding($plugin, $name);
        if ($definition !== null) {
            $readcontext = $context;
            if (!in_array($this->open_level($context), $definition->get_levels(), true)) {
                if (!in_array(resolver::LAYER_DIXEO, $definition->get_levels(), true)) {
                    $definition = null;
                } else {
                    $readcontext = \context_system::instance();
                }
            }
            if ($definition !== null) {
                return $this->get($definition->get_component(), $definition->get_key(), $readcontext)->get_value();
            }
        }
        return $this->raw_moodle($plugin, $name);
    }

    /**
     * Moodle admin config for one plugin, with catalogue overrides applied to matching names.
     *
     * @param string $plugin Frankenstyle plugin, such as `scorm` or `resource`.
     * @param \context $context System context, or a course context when a course override can apply.
     * @return \stdClass
     */
    public function moodle_plugin_config(string $plugin, \context $context): \stdClass {
        $config = get_config($plugin);
        $object = is_object($config) ? $config : new \stdClass();
        foreach ($this->definitions_overriding_plugin($plugin) as $name) {
            $object->{$name} = $this->get_moodle($plugin, $name, $context);
        }
        return $object;
    }

    /**
     * Store $value at $context, or delete the override when it matches the parent.
     *
     * A retained setting is always written, including Off and a value equal to its parent.
     *
     * @param string $component Frankenstyle component.
     * @param string $name Catalogue key.
     * @param \context $context System context for the Dixeo layer, or a course context.
     * @param string $value New text.
     * @param bool $checkcapability False when a trusted caller has already authorised the write.
     */
    public function set(
        string $component,
        string $name,
        \context $context,
        string $value,
        bool $checkcapability = true
    ): void {
        $definition = $this->definition($component, $name);
        $level = $this->level_for($definition, $context);
        if ($checkcapability) {
            $this->require_definition_edit($definition, $level, $context);
            if ($definition->is_readonly_at($level)) {
                throw new \coding_exception("Dixeo setting \"{$definition->get_key()}\" is read-only at this level.");
            }
        }
        $value = clean_param($value, PARAM_TEXT);
        if ($definition->records_course_value() && $level === resolver::LAYER_COURSE) {
            $this->write_recorded_course($definition, $context, $value);
            return;
        }
        if ($definition->get_type() === 'multiselect') {
            $value = $this->normalise_multiselect($definition, $value);
        }
        if ($definition->get_type() === 'select' && !in_array($value, $definition->get_options(), true)) {
            throw new \coding_exception("Dixeo setting \"{$definition->get_key()}\" does not allow \"{$value}\".");
        }
        if ($definition->get_type() === 'number' && !preg_match('/^(0|[1-9]\d*)$/', $value)) {
            throw new \coding_exception("Dixeo setting \"{$definition->get_key()}\" does not allow \"{$value}\".");
        }
        $min = $definition->get_min();
        $max = $definition->get_max();
        if ($min !== null && $max !== null && ((int) $value < $min || (int) $value > $max)) {
            throw new \moodle_exception('settings_number_range', 'local_dixeo', '', (object) [
                'min' => $min,
                'max' => $max,
            ]);
        }
        if (
            $level === resolver::LAYER_COURSE
            && $value === '1'
            && $definition->locks_course_when_parent_off()
            && $this->course_locked_off($definition)
        ) {
            return;
        }
        if ($definition->retains_value() && $definition->get_type() === 'bool' && $value !== '0' && $value !== '1') {
            throw new \coding_exception("Dixeo setting \"{$definition->get_key()}\" does not allow \"{$value}\".");
        }
        $stored = $this->stored_values($definition, $context, $level);
        $current = $this->own_value($definition, $context, $level);

        if ($definition->retains_value()) {
            if ($current === $value) {
                return;
            }
            $this->write_stored($definition, $context, $level, $value);
            $this->notify_updated($definition, $context);
            return;
        }

        if (!resolver::stores_override($level, $value, $stored, $definition->get_default())) {
            if ($current === null) {
                return;
            }
            $this->delete_stored($definition, $context, $level);
            $this->notify_updated($definition, $context);
            return;
        }
        if ($current === $value) {
            return;
        }
        $this->write_stored($definition, $context, $level, $value);
        $this->notify_updated($definition, $context);
    }

    /**
     * Store a course or activity value read from a backup.
     *
     * A backup is user-editable input, so a value guarded by an edit capability below the Dixeo
     * level is restored only for a restorer who holds that capability in the target context;
     * otherwise nothing is written and the item keeps its existing or inherited value. With no
     * restoring user (0) the value is written as a system write. The write itself skips the
     * level capability check, and its setting_updated event carries other['restored'] = true so
     * observers can tell it from a choice made by the restoring user.
     *
     * @param string $component Frankenstyle component.
     * @param string $name Catalogue key.
     * @param \context $context Course or module context of the restored item.
     * @param string $value Value from the backup.
     * @param int $userid User running the restore, or 0 for a system restore.
     * @return bool True when the value was handed to the store, false when the restorer may not set it.
     * @throws \coding_exception When the catalogue refuses the setting, context or value.
     * @throws \moodle_exception When a number is out of range.
     */
    public function restore_value(string $component, string $name, \context $context, string $value, int $userid = 0): bool {
        $definition = $this->definition($component, $name);
        $level = $this->level_for($definition, $context);
        $capability = $definition->get_edit_capability();
        if (
            $userid > 0
            && $level !== resolver::LAYER_DIXEO
            && $capability !== null
            && !has_capability($capability, $context, $userid)
        ) {
            return false;
        }

        $this->restoring = true;
        try {
            $this->set($component, $name, $context, $value, false);
        } finally {
            $this->restoring = false;
        }
        return true;
    }

    /**
     * Store the catalogue default of each Dixeo-level setting of a component that has no stored value.
     *
     * Called by a component from its install script. A stored value is kept, and course- or
     * activity-only settings are skipped. Only the catalogue and config_plugins are used, so this
     * also works while local_dixeo itself is not installed yet.
     *
     * @param string $component Frankenstyle component whose defaults are stored.
     */
    public static function install_dixeo_defaults(string $component): void {
        foreach (catalogue::load() as $definition) {
            if ($definition->get_component() !== $component) {
                continue;
            }
            if (!in_array(resolver::LAYER_DIXEO, $definition->get_levels(), true)) {
                continue;
            }
            if (get_config($component, $definition->get_key()) !== false) {
                continue;
            }
            set_config($definition->get_key(), $definition->get_default(), $component);
        }
    }

    /**
     * Store the current Dixeo value of every activity-level setting on a new module.
     *
     * The row is kept even when it equals the Dixeo value. Settings that omit the activity
     * level stay on the Dixeo layer. Settings without a Dixeo level get no copy and resolve
     * to their catalogue default. The caller decides which modules receive a copy.
     * Each resulting setting_updated event carries other['defaultcopy'] = true.
     *
     * @param \context_module $context The new module.
     */
    public function copy_activity_defaults(\context_module $context): void {
        $system = \context_system::instance();
        $this->copyingdefaults = true;
        try {
            foreach (catalogue::load() as $definition) {
                $levels = $definition->get_levels();
                if (
                    !in_array(resolver::LAYER_ACTIVITY, $levels, true)
                    || !in_array(resolver::LAYER_DIXEO, $levels, true)
                ) {
                    continue;
                }
                $value = $this->get($definition->get_component(), $definition->get_key(), $system)->get_value();
                $this->set($definition->get_component(), $definition->get_key(), $context, $value, false);
            }
        } finally {
            $this->copyingdefaults = false;
        }
    }

    /**
     * Store the new-course default of every retained course setting the course has no value for.
     *
     * The value is the Dixeo value of the setting's retainparent, else its shipped default. A stored
     * value is kept, so a second call writes nothing. The site defaults authorise the writes, so no
     * capability is checked. Each resulting setting_updated event carries other['defaultcopy'] = true.
     *
     * @param \context_course $context The course.
     */
    public function copy_course_defaults(\context_course $context): void {
        $this->copyingdefaults = true;
        try {
            foreach (catalogue::load() as $definition) {
                if (!$definition->retains_value() || !in_array(resolver::LAYER_COURSE, $definition->get_levels(), true)) {
                    continue;
                }
                if ($this->read_course($definition, $context) !== null) {
                    continue;
                }
                $this->set(
                    $definition->get_component(),
                    $definition->get_key(),
                    $context,
                    $this->retained_parent_value($definition),
                    false
                );
            }
        } finally {
            $this->copyingdefaults = false;
        }
    }

    /**
     * Catalogue rows for the level opened at $context.
     *
     * A system context is the Dixeo layer and requires moodle/site:config. A course
     * context requires moodle/course:update. Each row is the effective value plus
     * every layer in that setting's chain. A layer's stored value is null when that
     * layer has no own row. Customised is true only for an own stored row. A
     * sensitive setting is omitted unless the user has moodle/site:config. A row
     * whose setting declares an edit capability is read-only for a user without it.
     * {@see self::get()} is unchanged and does not require a capability.
     *
     * @param \context $context System context or a course context.
     * @return array[]
     */
    public function get_layers(\context $context): array {
        $level = $this->open_level($context);
        $this->require_edit($level, $context);
        $seesensitive = has_capability('moodle/site:config', \context_system::instance());

        $rows = [];
        foreach (catalogue::load() as $definition) {
            if (!in_array($level, $definition->get_levels(), true)) {
                continue;
            }
            if ($definition->is_sensitive() && !$seesensitive) {
                continue;
            }
            $rows[] = $this->layer_row($definition, $context, $level);
        }
        return $rows;
    }

    /**
     * Drop cached course output so the next page load shows the stored setting.
     *
     * A course write clears that course. A Dixeo-layer write can change every course page,
     * so those caches are cleared too.
     *
     * @param \context $context System or course context that was written.
     */
    public function clear_applied_cache(\context $context): void {
        if ($context->contextlevel == CONTEXT_COURSE) {
            rebuild_course_cache((int) $context->instanceid, true);
            return;
        }
        if ($context->contextlevel == CONTEXT_MODULE) {
            $coursecontext = $context->get_course_context(false);
            if ($coursecontext instanceof \context) {
                rebuild_course_cache((int) $coursecontext->instanceid, true);
                return;
            }
        }
        rebuild_course_cache(0, true);
    }

    /**
     * Whether Dixeo features run in $context.
     *
     * The Dixeo layer is absolute. Off is off everywhere, including a course whose own
     * value is On. When the Dixeo layer is On, a course and contexts inside it use the
     * course value. Any other context follows the Dixeo layer. This read does not
     * require an edit capability.
     *
     * The Dixeo layer is read on every call. The course layer is kept in a request cache per
     * course for up to {@see self::ENABLED_MEMO_TTL} seconds, because filters and output hooks
     * ask once per formatted text. A write through this class is visible at once.
     *
     * @param \context $context System, course, or a context inside a course.
     * @return bool
     */
    public function enabled_for(\context $context): bool {
        if ($this->get(self::COMPONENT, self::ENABLED, \context_system::instance())->get_value() !== '1') {
            return false;
        }
        $coursecontext = $context->get_course_context(false);
        if (!$coursecontext instanceof \context) {
            return true;
        }
        $cache = self::enabled_course_memo();
        $now = \core\di::get(\core\clock::class)->time();
        $cached = $cache->get($coursecontext->id);
        if (is_array($cached) && ($now - (int) $cached['t']) < self::ENABLED_MEMO_TTL) {
            return $cached['v'] === 1;
        }
        $enabled = $this->get(self::COMPONENT, self::ENABLED, $coursecontext)->get_value() === '1';
        $cache->set($coursecontext->id, ['v' => $enabled ? 1 : 0, 't' => $now]);
        return $enabled;
    }

    /**
     * Request cache of time-stamped course master switch values, keyed by course context id.
     *
     * @return \cache
     */
    private static function enabled_course_memo(): \cache {
        return \cache::make_from_params(\cache_store::MODE_REQUEST, 'local_dixeo', 'enabledcourse');
    }

    /**
     * Forget request-cached reads that a stored value can change.
     *
     * @param definition $definition Catalogue entry that was written.
     */
    private function forget_memos(definition $definition): void {
        catalogue::reset();
        if ($definition->get_component() === self::COMPONENT && $definition->get_key() === self::ENABLED) {
            self::enabled_course_memo()->purge();
        }
    }

    /**
     * Stop when Dixeo features must not run in $context.
     *
     * @param \context $context System, course, or a context inside a course.
     * @throws \moodle_exception When {@see self::enabled_for()} is false.
     */
    public function require_enabled(\context $context): void {
        if (!$this->enabled_for($context)) {
            throw new \moodle_exception('error:dixeo_disabled', 'local_dixeo');
        }
    }

    /**
     * Dixeo-layer value a new course starts with for a retained course setting.
     *
     * @param string $component Frankenstyle component.
     * @param string $name Catalogue key of the retained course setting.
     * @return string The value of its retainparent at the Dixeo layer, else its shipped default.
     * @throws \coding_exception When the setting is not retained at course level.
     */
    public function new_course_default_value(string $component, string $name): string {
        return $this->retained_parent_value($this->retained_course_definition($component, $name));
    }

    /**
     * Write the new-course default of a retained setting on a new course.
     *
     * The Dixeo setting authorises the write, so no capability is checked. A later change to the
     * default does not rewrite the stored value. The value is written while Dixeo is off for the
     * course too, so the course has it when Dixeo is turned on there.
     *
     * @param string $component Frankenstyle component.
     * @param string $name Catalogue key of the retained course setting.
     * @param \context_course $context The new course.
     * @return string The value written.
     * @throws \coding_exception When the setting is not retained at course level.
     */
    public function apply_new_course_default(string $component, string $name, \context_course $context): string {
        $value = $this->new_course_default_value($component, $name);
        $this->set($component, $name, $context, $value, false);
        return $value;
    }

    /**
     * Context that carries the Dixeo switch for a course id.
     *
     * @param int $courseid Course id, or SITEID or 0 for the site.
     * @return \context Course context for $courseid > SITEID when the course exists, else the system context.
     */
    public function context_for_course(int $courseid): \context {
        if ($courseid > SITEID) {
            $context = \context_course::instance($courseid, IGNORE_MISSING);
            if ($context instanceof \context_course) {
                return $context;
            }
        }
        return \context_system::instance();
    }

    /**
     * Whether Dixeo features may run for a course, or for the site.
     *
     * @param int $courseid Course id, or SITEID or 0 for the site.
     * @return bool {@see self::enabled_for()} on {@see self::context_for_course()}.
     */
    public function enabled_for_course(int $courseid): bool {
        return $this->enabled_for($this->context_for_course($courseid));
    }

    /**
     * Stop when Dixeo features must not run for a course, or for the site.
     *
     * @param int $courseid Course id, or SITEID or 0 for the site.
     * @return void
     * @throws \moodle_exception error:dixeo_disabled when {@see self::enabled_for_course()} is false.
     */
    public function require_enabled_for_course(int $courseid): void {
        $this->require_enabled($this->context_for_course($courseid));
    }

    /**
     * Editing-mode text for a block that is hidden because Dixeo is off.
     *
     * The Dixeo layer asks for an administrator. A course that is off while the
     * Dixeo layer is on names that course.
     *
     * @param \context $context Page context used by {@see self::enabled_for()}.
     * @return string
     */
    public function disabled_block_text(\context $context): string {
        $siteoff = $this->get(self::COMPONENT, self::ENABLED, \context_system::instance())->get_value() !== '1';
        $incourse = $context->get_course_context(false) instanceof \context;
        $identifier = (!$siteoff && $incourse) ? 'disabled_block_course' : 'disabled_block_site';
        return get_string($identifier, 'local_dixeo');
    }

    /**
     * Catalogue entry for this component and key.
     *
     * @param string $component Frankenstyle component.
     * @param string $name Catalogue key.
     * @return definition
     */
    private function definition(string $component, string $name): definition {
        foreach (catalogue::load() as $definition) {
            if ($definition->get_component() === $component && $definition->get_key() === $name) {
                return $definition;
            }
        }
        throw new \coding_exception("Dixeo setting \"{$component}/{$name}\" is not in the catalogue.");
    }

    /**
     * Dixeo or course, for a context the layer read accepts.
     *
     * @param \context $context Requested context.
     * @return string
     */
    private function open_level(\context $context): string {
        if ($context->contextlevel == CONTEXT_SYSTEM) {
            return resolver::LAYER_DIXEO;
        }
        if ($context->contextlevel == CONTEXT_COURSE) {
            return resolver::LAYER_COURSE;
        }
        if ($context->contextlevel == CONTEXT_MODULE) {
            return resolver::LAYER_ACTIVITY;
        }
        throw new \coding_exception('Dixeo settings layers are only available for the system, a course, or an activity.');
    }

    /**
     * One catalogue row and the layers that lead to its effective value.
     *
     * A loaded definition has already resolved any core target, so the row is not coremissing.
     *
     * @param definition $definition Catalogue entry declared at $level.
     * @param \context $context System or course context.
     * @param string $level Dixeo or course.
     * @return array
     */
    private function layer_row(definition $definition, \context $context, string $level): array {
        if ($definition->records_course_value() && $level === resolver::LAYER_COURSE) {
            return $this->recorded_layer_row($definition, $context);
        }
        if ($definition->retains_value()) {
            if ($level === resolver::LAYER_DIXEO) {
                return $this->retained_dixeo_layer_row($definition, $context);
            }
            return $this->retained_layer_row($definition, $context);
        }
        $stored = $this->stored_values($definition, $context, $level);
        $fallback = $definition->get_default();
        $effective = resolver::effective($level, $stored, $fallback);
        $layers = [];
        foreach ($this->chain_for($definition, $level) as $layer) {
            $own = $layer === resolver::LAYER_SITE ? null : ($stored[$layer] ?? null);
            $layers[] = [
                'level' => $layer,
                'value' => $this->value_at($layer, $stored, $fallback),
                'stored' => $own,
                'customised' => $own !== null,
            ];
        }

        return $this->present_row($definition, $context, $level, $this->with_choice_fields($definition, $level, [
            'component' => $definition->get_component(),
            'name' => $definition->get_key(),
            'shortname' => $definition->get_shortname(),
            'type' => $definition->get_type(),
            'feature' => $definition->get_feature(),
            'plugingroup' => $definition->get_plugingroup(),
            'help' => $definition->get_help(),
            'options' => $definition->get_options(),
            'coremissing' => false,
            'value' => $effective['value'],
            'source' => $effective['source'],
            'layers' => $layers,
        ]));
    }

    /**
     * Course snapshot that does not inherit the Dixeo value.
     *
     * The Dixeo cell still shows the default used for new generated structures. The course cell
     * is the stored template, or empty when this course was not generated with one.
     *
     * @param definition $definition Catalogue entry with {@see definition::records_course_value()}.
     * @param \context $context Course context.
     * @return array
     */
    private function recorded_layer_row(definition $definition, \context $context): array {
        $own = $this->read_course($definition, $context);
        $value = $own ?? '';
        $dixeo = $this->read_dixeo($definition);
        $parent = $dixeo ?? $definition->get_default();
        $options = $definition->get_options();
        if ($value !== '' && !in_array($value, $options, true) && preg_match('/^[a-zA-Z0-9_-]+$/', $value)) {
            $options[] = $value;
        }

        return $this->present_row(
            $definition,
            $context,
            resolver::LAYER_COURSE,
            $this->with_choice_fields(
                $definition,
                resolver::LAYER_COURSE,
                [
                    'component' => $definition->get_component(),
                    'name' => $definition->get_key(),
                    'shortname' => $definition->get_shortname(),
                    'type' => $definition->get_type(),
                    'feature' => $definition->get_feature(),
                    'plugingroup' => $definition->get_plugingroup(),
                    'help' => $definition->get_help(),
                    'options' => $options,
                    'coremissing' => false,
                    'value' => $value,
                    'source' => resolver::LAYER_COURSE,
                    'layers' => [
                        [
                            'level' => resolver::LAYER_DIXEO,
                            'value' => $parent,
                            'stored' => $dixeo,
                            'customised' => $dixeo !== null,
                        ],
                        [
                            'level' => resolver::LAYER_COURSE,
                            'value' => $value,
                            'stored' => $own,
                            'customised' => $own !== null,
                        ],
                    ],
                ]
            )
        );
    }

    /**
     * Attach select labels and whether the open level can be saved.
     *
     * An option that is not in the catalogue list keeps its id as the label so a stored
     * template can still be shown after it leaves the remote list.
     *
     * @param definition $definition Catalogue entry.
     * @param string $level Open level.
     * @param array $row Layer row that already contains options.
     * @return array
     */
    private function with_choice_fields(definition $definition, string $level, array $row): array {
        $options = array_values($row['options'] ?? $definition->get_options());
        $labels = $definition->get_labels();
        $known = $definition->get_options();
        $optionlabels = [];
        foreach ($options as $option) {
            if (array_key_exists($option, $labels)) {
                $optionlabels[] = ['value' => $option, 'label' => $labels[$option]];
            } else if (!in_array($option, $known, true)) {
                $optionlabels[] = ['value' => $option, 'label' => $option];
            }
        }
        $row['options'] = $options;
        $row['optionlabels'] = $optionlabels;
        $row['readonly'] = $definition->is_readonly_at($level);
        $row['defaultvalue'] = $definition->get_default();
        return $row;
    }

    /**
     * Store a course snapshot, including a value equal to the Dixeo default.
     *
     * An empty value deletes the row. The course then reads as empty rather than as Dixeo.
     *
     * @param definition $definition Catalogue entry with {@see definition::records_course_value()}.
     * @param \context $context Course context.
     * @param string $value Template id, or an empty string when none was used.
     */
    private function write_recorded_course(definition $definition, \context $context, string $value): void {
        $current = $this->read_course($definition, $context);
        if ($value === '') {
            if ($current === null) {
                return;
            }
            $this->delete_stored($definition, $context, resolver::LAYER_COURSE);
            $this->notify_updated($definition, $context);
            return;
        }
        if ($current === $value) {
            return;
        }
        $this->write_stored($definition, $context, resolver::LAYER_COURSE, $value);
        $this->notify_updated($definition, $context);
    }

    /**
     * Course value that is always stored, with a read-only Dixeo cell for the comparison parent.
     *
     * The course value does not follow later changes to that parent. A missing row reads as the
     * catalogue default. The badge source is Dixeo when the course value still matches the parent.
     *
     * @param definition $definition Catalogue entry with {@see definition::retains_value()}.
     * @param \context $context Course context.
     * @return array
     */
    private function retained_layer_row(definition $definition, \context $context): array {
        $own = $this->read_course($definition, $context);
        $value = $own ?? $definition->get_default();
        $parent = $this->retained_parent_value($definition);
        $matches = $value === $parent;

        return $this->present_row(
            $definition,
            $context,
            resolver::LAYER_COURSE,
            $this->with_choice_fields(
                $definition,
                resolver::LAYER_COURSE,
                [
                    'component' => $definition->get_component(),
                    'name' => $definition->get_key(),
                    'shortname' => $definition->get_shortname(),
                    'type' => $definition->get_type(),
                    'feature' => $definition->get_feature(),
                    'plugingroup' => $definition->get_plugingroup(),
                    'help' => $definition->get_help(),
                    'options' => $definition->get_options(),
                    'coremissing' => false,
                    'value' => $value,
                    'source' => $matches ? resolver::LAYER_DIXEO : resolver::LAYER_COURSE,
                    'layers' => [
                        [
                            'level' => resolver::LAYER_DIXEO,
                            'value' => $parent,
                            'stored' => null,
                            'customised' => false,
                        ],
                        [
                            'level' => resolver::LAYER_COURSE,
                            'value' => $value,
                            'stored' => $own,
                            'customised' => $own !== null && !$matches,
                        ],
                    ],
                ]
            )
        );
    }

    /**
     * Dixeo-level row of a retained setting: the stored Dixeo value, as {@see self::get()} reads it.
     *
     * The course snapshot and its retainparent apply only at a course. A stored value equal to the
     * catalogue default is not an own value, so the row is customised only when it differs.
     *
     * @param definition $definition Catalogue entry.
     * @param \context $context System context.
     * @return array
     */
    private function retained_dixeo_layer_row(definition $definition, \context $context): array {
        $default = $definition->get_default();
        $value = $this->read_dixeo($definition) ?? $default;
        $own = $value === $default ? null : $value;

        return $this->present_row(
            $definition,
            $context,
            resolver::LAYER_DIXEO,
            $this->with_choice_fields(
                $definition,
                resolver::LAYER_DIXEO,
                [
                    'component' => $definition->get_component(),
                    'name' => $definition->get_key(),
                    'shortname' => $definition->get_shortname(),
                    'type' => $definition->get_type(),
                    'feature' => $definition->get_feature(),
                    'plugingroup' => $definition->get_plugingroup(),
                    'help' => $definition->get_help(),
                    'options' => $definition->get_options(),
                    'coremissing' => false,
                    'value' => $value,
                    'source' => resolver::LAYER_DIXEO,
                    'layers' => [
                        [
                            'level' => resolver::LAYER_DIXEO,
                            'value' => $value,
                            'stored' => $own,
                            'customised' => $own !== null,
                        ],
                    ],
                ]
            )
        );
    }

    /**
     * Add catalogue flags, and force a locked course switch Off while Dixeo is Off.
     *
     * @param definition $definition Catalogue entry.
     * @param \context $context System or course context.
     * @param string $level Open level.
     * @param array $row Row from {@see self::with_choice_fields()}.
     * @return array
     */
    private function present_row(definition $definition, \context $context, string $level, array $row): array {
        $row['parentofflocks'] = $definition->locks_course_when_parent_off();
        $row['requires'] = $definition->get_requires() ?? '';
        $row['sub'] = $definition->get_sub();
        if (!$this->can_edit_definition($definition, $level, $context)) {
            $row['readonly'] = true;
        }
        if ($level !== resolver::LAYER_COURSE || !$this->course_locked_off($definition)) {
            return $row;
        }

        $row['value'] = '0';
        $row['source'] = resolver::LAYER_DIXEO;
        $row['readonly'] = true;
        foreach ($row['layers'] as $index => $layer) {
            if ($layer['level'] !== resolver::LAYER_COURSE) {
                continue;
            }
            $row['layers'][$index]['value'] = '0';
            $row['layers'][$index]['customised'] = false;
        }
        return $row;
    }

    /**
     * True when this bool is Off at the Dixeo layer and the course is not allowed to turn it On.
     *
     * @param definition $definition Catalogue entry.
     * @return bool
     */
    private function course_locked_off(definition $definition): bool {
        if (!$definition->locks_course_when_parent_off()) {
            return false;
        }
        $parent = $this->get($definition->get_component(), $definition->get_key(), \context_system::instance());
        return $parent->get_value() !== '1';
    }

    /**
     * Catalogue entry of a setting retained at course level.
     *
     * @param string $component Frankenstyle component.
     * @param string $name Catalogue key.
     * @return definition
     * @throws \coding_exception When the setting is not retained, or has no course level.
     */
    private function retained_course_definition(string $component, string $name): definition {
        $definition = $this->definition($component, $name);
        if (!$definition->retains_value() || !in_array(resolver::LAYER_COURSE, $definition->get_levels(), true)) {
            throw new \coding_exception("Dixeo setting \"{$component}/{$name}\" is not retained at course level.");
        }
        return $definition;
    }

    /**
     * Value a retained course setting is compared with for the Dixeo badge.
     *
     * A retainparent key is read at the Dixeo layer. Otherwise the shipped default is the parent.
     *
     * @param definition $definition Retained catalogue entry.
     * @return string
     */
    private function retained_parent_value(definition $definition): string {
        $parentkey = $definition->get_retain_parent();
        if ($parentkey !== null) {
            return $this->get($definition->get_component(), $parentkey, \context_system::instance())->get_value();
        }
        return $definition->get_default();
    }

    /**
     * Store a multiselect as a comma-separated list in option order.
     *
     * @param definition $definition Multiselect catalogue entry.
     * @param string $value Submitted list.
     * @return string
     */
    private function normalise_multiselect(definition $definition, string $value): string {
        $allowed = array_flip($definition->get_options());
        $picked = [];
        foreach (explode(',', $value) as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            if (!isset($allowed[$part])) {
                throw new \coding_exception("Dixeo setting \"{$definition->get_key()}\" does not allow \"{$part}\".");
            }
            $picked[$part] = true;
        }
        $ordered = [];
        foreach ($definition->get_options() as $option) {
            if (isset($picked[$option])) {
                $ordered[] = $option;
            }
        }
        return implode(',', $ordered);
    }

    /**
     * Core site value when this setting overrides one, then Dixeo when declared, then course.
     *
     * @param definition $definition Catalogue entry.
     * @param string $level Dixeo or course.
     * @return string[]
     */
    private function chain_for(definition $definition, string $level): array {
        $chain = [];
        if ($definition->has_core()) {
            $chain[] = resolver::LAYER_SITE;
        }
        if (in_array(resolver::LAYER_DIXEO, $definition->get_levels(), true)) {
            $chain[] = resolver::LAYER_DIXEO;
        }
        if (
            in_array(resolver::LAYER_COURSE, $definition->get_levels(), true)
            && ($level === resolver::LAYER_COURSE || $level === resolver::LAYER_ACTIVITY)
        ) {
            $chain[] = resolver::LAYER_COURSE;
        }
        if ($level === resolver::LAYER_ACTIVITY) {
            $chain[] = resolver::LAYER_ACTIVITY;
        }
        return $chain;
    }

    /**
     * Effective text at one layer, walking parents when that layer has no own row.
     *
     * @param string $layer Site, Dixeo, or course.
     * @param array $stored Own values. Null means no row.
     * @param string $fallback Catalogue default for a Dixeo-only setting.
     * @return string
     */
    private function value_at(string $layer, array $stored, string $fallback): string {
        if ($layer === resolver::LAYER_SITE) {
            return (string) ($stored[resolver::LAYER_SITE] ?? '');
        }
        return resolver::effective($layer, $stored, $fallback)['value'];
    }

    /**
     * Dixeo or course level declared for this context.
     *
     * @param definition $definition Catalogue entry.
     * @param \context $context Requested context.
     * @return string
     */
    private function level_for(definition $definition, \context $context): string {
        $level = null;
        if ($context->contextlevel == CONTEXT_SYSTEM) {
            $level = resolver::LAYER_DIXEO;
        } else if ($context->contextlevel == CONTEXT_COURSE) {
            $level = resolver::LAYER_COURSE;
        } else if ($context->contextlevel == CONTEXT_MODULE) {
            $level = resolver::LAYER_ACTIVITY;
        }
        if ($level === null || !in_array($level, $definition->get_levels(), true)) {
            throw new \coding_exception(
                "Dixeo setting \"{$definition->get_component()}/{$definition->get_key()}\" cannot be used at this context."
            );
        }
        return $level;
    }

    /**
     * Require the capability that edits this level.
     *
     * @param string $level Dixeo or course.
     * @param \context $context Context being edited.
     */
    private function require_edit(string $level, \context $context): void {
        if ($level === resolver::LAYER_DIXEO) {
            require_capability('moodle/site:config', $context);
            return;
        }
        require_capability('moodle/course:update', $context);
    }

    /**
     * Require the level capability and any extra capability the setting declares for writes below the Dixeo level.
     *
     * @param definition $definition Catalogue entry.
     * @param string $level Dixeo or course.
     * @param \context $context Context being edited.
     */
    private function require_definition_edit(definition $definition, string $level, \context $context): void {
        $this->require_edit($level, $context);
        $capability = $definition->get_edit_capability();
        if ($level !== resolver::LAYER_DIXEO && $capability !== null) {
            require_capability($capability, $context);
        }
    }

    /**
     * True when the current user holds the extra capability this setting declares for writes below the Dixeo level.
     *
     * The level capability is checked separately, before any row is built.
     *
     * @param definition $definition Catalogue entry.
     * @param string $level Dixeo or course.
     * @param \context $context Context being edited.
     * @return bool
     */
    private function can_edit_definition(definition $definition, string $level, \context $context): bool {
        $capability = $definition->get_edit_capability();
        if ($level === resolver::LAYER_DIXEO || $capability === null) {
            return true;
        }
        return has_capability($capability, $context);
    }

    /**
     * Own values for the layers this setting declares.
     *
     * The site key is present only for a core Moodle config, and holds that live value.
     * A Dixeo plugin setting has no site key; its catalogue default is applied by the resolver.
     *
     * @param definition $definition Catalogue entry.
     * @param \context $context Context being read. Course rows are read only for a course context.
     * @param string $level Level being read or written.
     * @return array<string, string|null>
     */
    private function stored_values(definition $definition, \context $context, string $level): array {
        $stored = [];
        if ($definition->has_core()) {
            $stored[resolver::LAYER_SITE] = $this->read_core($definition);
        }
        if (in_array(resolver::LAYER_DIXEO, $definition->get_levels(), true)) {
            $stored[resolver::LAYER_DIXEO] = $this->read_dixeo($definition);
        }
        if ($level === resolver::LAYER_COURSE) {
            $stored[resolver::LAYER_COURSE] = $this->read_course($definition, $context);
        }
        if ($level === resolver::LAYER_ACTIVITY) {
            if (in_array(resolver::LAYER_COURSE, $definition->get_levels(), true)) {
                $coursecontext = $context->get_course_context(false);
                if ($coursecontext instanceof \context) {
                    $stored[resolver::LAYER_COURSE] = $this->read_course($definition, $coursecontext);
                }
            }
            $stored[resolver::LAYER_ACTIVITY] = $this->read_course($definition, $context);
        }
        return $stored;
    }

    /**
     * Own stored value at the level being written, or null when that level has no row.
     *
     * @param definition $definition Catalogue entry.
     * @param \context $context Context being written.
     * @param string $level Dixeo or course.
     * @return string|null
     */
    private function own_value(definition $definition, \context $context, string $level): ?string {
        if ($level === resolver::LAYER_DIXEO) {
            return $this->read_dixeo($definition);
        }
        return $this->read_course($definition, $context);
    }

    /**
     * Record that a stored value changed. The log names the key and context, not the text.
     *
     * @param definition $definition Catalogue entry.
     * @param \context $context Context that changed.
     */
    private function notify_updated(definition $definition, \context $context): void {
        $other = [
            'component' => $definition->get_component(),
            'name' => $definition->get_key(),
        ];
        if ($this->copyingdefaults) {
            $other['defaultcopy'] = true;
        }
        if ($this->restoring) {
            $other['restored'] = true;
        }
        \local_dixeo\event\setting_updated::create([
            'context' => $context,
            'other' => $other,
        ])->trigger();
    }

    /**
     * Live value of the core Moodle setting this entry overrides.
     *
     * An unset core config uses that admin setting's own default, not the Dixeo catalogue default.
     *
     * @param definition $definition Catalogue entry with a core target.
     * @return string
     */
    private function read_core(definition $definition): string {
        $core = $definition->get_core();
        if ($core === null) {
            return '';
        }
        if ($core->legacycfg) {
            global $CFG;
            $name = $core->name;
            if (isset($CFG->{$name})) {
                return (string) $CFG->{$name};
            }
        } else {
            $value = get_config($core->plugin, $core->name);
            if ($value !== false) {
                return (string) $value;
            }
        }
        $setting = core_lookup::find($core->admin_setting_name());
        if ($setting === null) {
            return '';
        }
        $default = $setting->get_defaultsetting();
        if ($default === null || $default === false || is_array($default)) {
            return '';
        }
        return (string) $default;
    }

    /**
     * Stored Dixeo value, or null when plugin config has no row.
     *
     * @param definition $definition Catalogue entry.
     * @return string|null Null when plugin config has no row.
     */
    private function read_dixeo(definition $definition): ?string {
        $value = get_config($definition->get_component(), $definition->get_key());
        if ($value === false) {
            return null;
        }
        return (string) $value;
    }

    /**
     * Whether course setting rows can be read.
     *
     * A course has no stored override until local_dixeo_setting exists.
     *
     * @return bool
     */
    private function course_table_ready(): bool {
        static $ready = null;
        if ($ready === null) {
            global $DB;
            $ready = $DB->get_manager()->table_exists(self::TABLE);
        }
        return $ready;
    }

    /**
     * Stored course value, or null when this course has no override.
     *
     * @param definition $definition Catalogue entry.
     * @param \context $context Course context.
     * @return string|null Null when this course has no override.
     */
    private function read_course(definition $definition, \context $context): ?string {
        global $DB;
        if (!$this->course_table_ready()) {
            return null;
        }
        $value = $DB->get_field(self::TABLE, 'value', [
            'contextid' => $context->id,
            'component' => $definition->get_component(),
            'name' => $definition->get_key(),
        ]);
        if ($value === false) {
            return null;
        }
        return (string) $value;
    }

    /**
     * Remove the stored value at this context.
     *
     * @param definition $definition Catalogue entry.
     * @param \context $context Context whose stored value is removed.
     * @param string $level Dixeo or course.
     */
    private function delete_stored(definition $definition, \context $context, string $level): void {
        global $DB;
        $this->forget_memos($definition);
        if ($level === resolver::LAYER_DIXEO) {
            unset_config($definition->get_key(), $definition->get_component());
            return;
        }
        if (!$this->course_table_ready()) {
            return;
        }
        $DB->delete_records(self::TABLE, [
            'contextid' => $context->id,
            'component' => $definition->get_component(),
            'name' => $definition->get_key(),
        ]);
    }

    /**
     * Store a cleaned value at this context.
     *
     * @param definition $definition Catalogue entry.
     * @param \context $context Context being written.
     * @param string $level Dixeo or course.
     * @param string $value Cleaned value.
     */
    private function write_stored(definition $definition, \context $context, string $level, string $value): void {
        global $DB;
        $this->forget_memos($definition);
        if ($level === resolver::LAYER_DIXEO) {
            set_config($definition->get_key(), $value, $definition->get_component());
            return;
        }
        if (!$this->course_table_ready()) {
            return;
        }

        $conditions = [
            'contextid' => $context->id,
            'component' => $definition->get_component(),
            'name' => $definition->get_key(),
        ];
        $existingid = $DB->get_field(self::TABLE, 'id', $conditions);
        if ($existingid) {
            $DB->update_record(self::TABLE, (object) [
                'id' => $existingid,
                'value' => $value,
            ]);
            return;
        }
        $DB->insert_record(self::TABLE, (object) ($conditions + ['value' => $value]));
    }

    /**
     * Catalogue entry that overrides this Moodle admin setting, if one is declared.
     *
     * @param string $plugin Frankenstyle plugin, or an empty string for a legacy $CFG name.
     * @param string $name Setting name.
     * @return definition|null
     */
    private function definition_overriding(string $plugin, string $name): ?definition {
        foreach (catalogue::load() as $definition) {
            $core = $definition->get_core();
            if ($core !== null && $core->plugin === $plugin && $core->name === $name) {
                return $definition;
            }
        }
        return null;
    }

    /**
     * Moodle setting names in one plugin that a catalogue entry overrides.
     *
     * @param string $plugin Frankenstyle plugin.
     * @return string[]
     */
    private function definitions_overriding_plugin(string $plugin): array {
        if ($plugin === '') {
            return [];
        }
        $names = [];
        foreach (catalogue::load() as $definition) {
            $core = $definition->get_core();
            if ($core !== null && !$core->legacycfg && $core->plugin === $plugin) {
                $names[] = $core->name;
            }
        }
        return $names;
    }

    /**
     * Live Moodle value, without a Dixeo override.
     *
     * @param string $plugin Frankenstyle plugin, or an empty string for a legacy $CFG name.
     * @param string $name Setting name.
     * @return string
     */
    private function raw_moodle(string $plugin, string $name): string {
        if ($plugin === '') {
            global $CFG;
            return isset($CFG->{$name}) ? (string) $CFG->{$name} : '';
        }
        $value = get_config($plugin, $name);
        if ($value === false || $value === null) {
            return '';
        }
        return (string) $value;
    }
}
