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

namespace local_dixeo\output;

use local_dixeo\external\service_factory;
use local_dixeo\settings\catalogue;
use local_dixeo\settings\definition;

/**
 * The settings cards of the Dixeo site page, built from the settings catalogue.
 *
 * Every row edits one Dixeo-layer value. A setting places itself on the page with its catalogue
 * fields (sitecard, siteorder, sitegroup, siteicon, sitecollapsed, title, description, control); the
 * list of cards belongs to this page. The same list drives the page and the save in site_settings.php,
 * so a field can only be saved when it is on the page. The course settings modal builds its rows here
 * too, with the values of its course.
 *
 * @package    local_dixeo
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class site_settings_cards {
    /** @var array<string, string> Option label string prefixes of local_dixeo's own settings, by catalogue key. */
    private const LABEL_PREFIXES = [
        'filesync_pill' => 'sitesettings_global_pill_',
        'image_generation_course_mode' => 'sitesettings_global_image_',
        'image_generation_section_mode' => 'sitesettings_global_image_',
        'image_generation_content_mode' => 'sitesettings_global_image_',
    ];

    /** @var array<string, string> Option values renamed for their label string, by catalogue key. */
    private const LABEL_RENAMES = [
        'image_generation_course_mode' => ['disabled' => 'none'],
        'image_generation_section_mode' => ['disabled' => 'none'],
        'image_generation_content_mode' => ['disabled' => 'none'],
    ];

    /** @var array<string, definition>|null Catalogue entries by component/key. */
    private ?array $definitions = null;

    /** @var array<string, string> Values of the rows already built, by field name. */
    private array $values = [];

    /** @var \context Context whose values the rows show: the system context, a course, or a new course's category. */
    private \context $context;

    /**
     * Rows built for one context.
     *
     * In a category context the rows show the values a new course starts with.
     *
     * @param \context|null $context The system context (the default), a course context, or a category context.
     */
    public function __construct(?\context $context = null) {
        $this->context = $context ?? \context_system::instance();
    }

    /**
     * The cards of the page, in order, with their own strings (local_dixeo).
     *
     * A card with a "more" string shows a link that reveals its collapsed groups.
     *
     * @return array[]
     */
    private static function cards(): array {
        return [
            ['id' => 'global', 'title' => 'sitesettings_global', 'desc' => 'sitesettings_global_desc',
                'badge' => 'live', 'tip' => 'sitesettings_badge_live_tip'],
            ['id' => 'newcourses', 'title' => 'sitesettings_courses', 'desc' => 'sitesettings_courses_desc',
                'badge' => 'copy', 'tip' => 'sitesettings_badge_copy_tip'],
            ['id' => 'newassign', 'title' => 'sitesettings_assign', 'desc' => 'sitesettings_assign_desc',
                'badge' => 'copy', 'tip' => 'sitesettings_badge_copy_assign_tip', 'more' => 'sitesettings_assign_more'],
            ['id' => 'designer', 'title' => 'sitesettings_designer', 'desc' => 'sitesettings_designer_desc',
                'more' => 'sitesettings_designer_more'],
        ];
    }

    /**
     * Settings on the page, in page order: by card, then by order inside the card.
     *
     * @return definition[]
     */
    private function page_definitions(): array {
        $cards = array_flip(array_column(self::cards(), 'id'));
        $definitions = array_filter(
            $this->definitions(),
            fn(definition $definition): bool => isset($cards[(string) $definition->get_site_card()])
        );
        usort($definitions, fn(definition $a, definition $b): int => [
            $cards[$a->get_site_card()], $a->get_site_order(), $a->get_component(), $a->get_key(),
        ] <=> [
            $cards[$b->get_site_card()], $b->get_site_order(), $b->get_component(), $b->get_key(),
        ]);
        return $definitions;
    }

    /**
     * Data for the cards in templates/site_settings_card.mustache.
     *
     * Rows are grouped by component and group id, and groups follow the order of their first row.
     * A card with no row is left out.
     *
     * @return array[]
     * @throws \coding_exception When the rows of a group disagree on its icon or on being collapsed.
     */
    public function export(): array {
        $bycard = [];
        foreach ($this->page_definitions() as $definition) {
            $group = $definition->get_component() . '/' . $definition->get_site_group();
            $bycard[$definition->get_site_card()][$group][] = $definition;
        }

        $cards = [];
        foreach (self::cards() as $card) {
            $groups = [];
            $hasmore = false;
            foreach ($bycard[$card['id']] ?? [] as $members) {
                $icon = null;
                $collapsed = $members[0]->is_site_collapsed();
                foreach ($members as $definition) {
                    $rowicon = $definition->get_site_icon();
                    if ($rowicon !== null && $icon !== null && $rowicon !== $icon) {
                        throw new \coding_exception(
                            "Dixeo setting \"{$definition->get_key()}\" has another icon than its group."
                        );
                    }
                    $icon = $icon ?? $rowicon;
                    if ($definition->is_site_collapsed() !== $collapsed) {
                        throw new \coding_exception(
                            "Dixeo setting \"{$definition->get_key()}\" disagrees with its group on sitecollapsed."
                        );
                    }
                }
                $hasmore = $hasmore || $collapsed;
                $group = [
                    'title' => self::group_title($members[0]),
                    'rows' => $this->rows($members),
                    'collapsed' => $collapsed,
                ];
                if ($icon !== null) {
                    $group['icon' . $icon] = true;
                }
                $groups[] = $group;
            }
            if (!$groups) {
                continue;
            }
            $cards[] = [
                'id' => $card['id'],
                'title' => get_string($card['title'], 'local_dixeo'),
                'desc' => get_string($card['desc'], 'local_dixeo'),
                'badgelive' => ($card['badge'] ?? '') === 'live',
                'badgecopy' => ($card['badge'] ?? '') === 'copy',
                'tip' => isset($card['tip']) ? get_string($card['tip'], 'local_dixeo') : '',
                'groups' => $groups,
                'more' => $hasmore && isset($card['more']) ? get_string($card['more'], 'local_dixeo') : null,
            ];
        }
        return $cards;
    }

    /**
     * Every field on the page, for the save: field name => [component, key, type, allowed values or null].
     *
     * @return array<string, array>
     */
    public function fields(): array {
        $fields = [];
        foreach ($this->page_definitions() as $definition) {
            $type = self::type_of($definition);
            $allowed = match ($type) {
                'modules' => array_map('strval', array_keys(self::activity_types())),
                'select', 'multiselect' => array_map('strval', $definition->get_options()),
                default => null,
            };
            $fields[self::field($definition->get_component(), $definition->get_key())] = [
                $definition->get_component(),
                $definition->get_key(),
                $type,
                $allowed,
            ];
        }
        return $fields;
    }

    /**
     * Title of a group: settings_subcategory_<id>, else settings_category_<id>, in the owning component.
     *
     * @param definition $definition First row of the group.
     * @return string
     */
    private static function group_title(definition $definition): string {
        $component = $definition->get_component();
        $group = $definition->get_site_group();
        foreach (['settings_subcategory_', 'settings_category_'] as $prefix) {
            if (get_string_manager()->string_exists($prefix . $group, $component)) {
                return get_string($prefix . $group, $component);
            }
        }
        return $group;
    }

    /**
     * Form field name of a setting.
     *
     * @param string $component Frankenstyle component.
     * @param string $key Catalogue key.
     * @return string
     */
    public static function field(string $component, string $key): string {
        return $component . '__' . $key;
    }

    /**
     * Installed activity types, by module name, sorted by their display name.
     *
     * @return array<string, string>
     */
    public static function activity_types(): array {
        global $DB;
        $types = [];
        foreach ($DB->get_fieldset_select('modules', 'name', '1 = 1') as $name) {
            $types[$name] = get_string_manager()->string_exists('modulename', 'mod_' . $name)
                ? get_string('modulename', 'mod_' . $name)
                : $name;
        }
        \core_collator::asort($types);
        return $types;
    }

    /**
     * Template rows for catalogue entries.
     *
     * @param definition[] $definitions Catalogue entries, in display order.
     * @return array[]
     */
    public function rows(array $definitions): array {
        return array_map(fn(definition $definition): array => $this->row($definition), array_values($definitions));
    }

    /**
     * Template data for one row.
     *
     * The title and description are the setting's own strings, else its short name and help.
     *
     * @param definition $definition Catalogue entry.
     * @return array
     */
    private function row(definition $definition): array {
        $component = $definition->get_component();
        $key = $definition->get_key();
        $field = self::field($component, $key);
        $config = service_factory::get_settings_config();
        $value = $this->context instanceof \context_coursecat
            ? $config->new_course_default_value($component, $key)
            : $config->get($component, $key, $this->context)->get_value();
        $this->values[$field] = $value;

        $type = self::type_of($definition);
        $title = $definition->get_title();
        $desc = $definition->get_description();
        $row = [
            'field' => $field,
            'title' => self::catalogue_string($component, $title ?? $definition->get_shortname()),
            'desc' => self::catalogue_string($component, $desc ?? $definition->get_help(), ''),
            'value' => $value,
            'isswitch' => $type === 'bool',
            'checked' => $value === '1',
            'isselect' => $type === 'select',
            'ismulti' => $type === 'multiselect' || $type === 'modules',
            'istext' => $type === 'text',
            'istextarea' => $type === 'textarea',
            'isnumber' => $type === 'number',
            'min' => $definition->get_min(),
            'max' => $definition->get_max(),
            'hasmin' => $definition->get_min() !== null,
            'hasmax' => $definition->get_max() !== null,
        ];

        $labels = [];
        if ($row['isselect'] || $row['ismulti']) {
            $selected = $row['ismulti'] ? array_filter(array_map('trim', explode(',', $value)), 'strlen') : [$value];
            $options = [];
            foreach ($this->option_labels($definition, $type) as $option => $label) {
                $option = (string) $option;
                $isselected = in_array($option, $selected, true);
                $options[] = ['value' => $option, 'label' => $label, 'selected' => $isselected];
                if ($isselected) {
                    $labels[] = $label;
                }
            }
            $row['options'] = $options;
        }
        if ($row['isswitch']) {
            $row['initiallabel'] = get_string($value === '1' ? 'sitesettings_on' : 'sitesettings_off', 'local_dixeo');
        } else if ($row['isselect'] || $row['ismulti']) {
            $row['initiallabel'] = $labels ? implode(', ', $labels) : get_string('sitesettings_none', 'local_dixeo');
        } else {
            $row['initiallabel'] = $value !== '' ? shorten_text($value, 40) : get_string('sitesettings_empty', 'local_dixeo');
        }

        $row['changedlabel'] = get_string('sitesettings_changed_was', 'local_dixeo', $row['initiallabel']);

        // In a course, a list copied from a site default names that default under the control.
        $parent = $definition->get_retain_parent();
        if ($row['ismulti'] && $parent !== null && $this->context->contextlevel === CONTEXT_COURSE) {
            $default = $config->get($component, $parent, \context_system::instance())->get_value();
            $defaults = array_filter(array_map('trim', explode(',', $default)), 'strlen');
            $names = array_values(array_intersect_key($this->option_labels($definition, $type), array_flip($defaults)));
            $row['defaultlabel'] = get_string(
                'coursesettings_default',
                'local_dixeo',
                $names ? implode(', ', $names) : get_string('sitesettings_none', 'local_dixeo')
            );
        }

        // A row whose parent switch is off is hidden, here and in the page script.
        $requires = $definition->get_requires();
        if ($requires !== null) {
            $parent = self::field($component, $requires);
            $row['requires'] = $parent;
            $row['hidden'] = ($this->values[$parent] ?? '1') !== '1';
        }
        return $row;
    }

    /**
     * Display labels of a dropdown or multiselect, by option value.
     *
     * @param definition $definition Catalogue entry.
     * @param string $type Row type.
     * @return array<string, string>
     */
    private function option_labels(definition $definition, string $type): array {
        if ($type === 'modules') {
            return self::activity_types();
        }
        $component = $definition->get_component();
        $key = $definition->get_key();
        $supplied = $definition->get_labels();
        // The tutor mode default uses the labels of the course setting.
        $stringkey = preg_replace('/_default$/', '', $key);
        $labels = [];
        foreach ($definition->get_options() as $option) {
            $option = (string) $option;
            if (isset(self::LABEL_PREFIXES[$key])) {
                $name = self::LABEL_RENAMES[$key][$option] ?? $option;
                $labels[$option] = get_string(self::LABEL_PREFIXES[$key] . $name, 'local_dixeo');
            } else if (array_key_exists($option, $supplied)) {
                $labels[$option] = (string) $supplied[$option];
            } else {
                $labels[$option] = self::catalogue_string($component, $stringkey . '_' . $option, $option);
            }
        }
        return $labels;
    }

    /**
     * A string of the setting's plugin, or a fallback when the plugin does not define it.
     *
     * @param string $component Frankenstyle component.
     * @param string $identifier String identifier.
     * @param string|null $fallback Text when the string is missing; null uses the identifier.
     * @return string
     */
    private static function catalogue_string(string $component, string $identifier, ?string $fallback = null): string {
        if ($identifier !== '' && get_string_manager()->string_exists($identifier, $component)) {
            return get_string($identifier, $component);
        }
        return $fallback ?? $identifier;
    }

    /**
     * Row type: the catalogue type, or the control that replaces it.
     *
     * @param definition $definition Catalogue entry.
     * @return string
     */
    private static function type_of(definition $definition): string {
        return $definition->get_control() ?? $definition->get_type();
    }

    /**
     * Catalogue entries by component/key.
     *
     * @return array<string, definition>
     */
    private function definitions(): array {
        if ($this->definitions === null) {
            $this->definitions = [];
            foreach (catalogue::load() as $definition) {
                $this->definitions[$definition->get_component() . '/' . $definition->get_key()] = $definition;
            }
        }
        return $this->definitions;
    }
}
