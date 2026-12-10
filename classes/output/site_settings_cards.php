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
 * Every row edits one Dixeo-layer value. The same list drives the page and the save in
 * site_settings.php, so a field can only be saved when it is on the page. The course settings
 * modal builds its rows here too, with the values of its course.
 *
 * @package    local_dixeo
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class site_settings_cards {
    /** @var array<string, string> Option label string prefixes in local_dixeo, by catalogue key. */
    private const LABEL_PREFIXES = [
        'filesync_pill' => 'sitesettings_global_pill_',
        'displaymode' => 'sitesettings_global_tutor_opens_',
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
     * The cards, their groups and rows.
     *
     * A row is [component, key, title, description]. A title or description that is null comes
     * from the catalogue (the setting's short name and help strings); otherwise it is a string
     * of local_dixeo. A card lists groups, each with an icon, a title (a local_dixeo string, or
     * [string, component]) and rows. A collapsed group stays hidden until the card's "more"
     * link is clicked; rows that depend on a switch show with that switch, not the link.
     *
     * @return array[]
     */
    private static function spec(): array {
        return [
            [
                'id' => 'global',
                'title' => 'sitesettings_global',
                'desc' => 'sitesettings_global_desc',
                'badge' => 'live',
                'tip' => 'sitesettings_badge_live_tip',
                'groups' => [
                    ['icon' => 'filesync', 'title' => 'sitesettings_global_filesync', 'rows' => [
                        ['local_dixeo', 'filesync_pill', 'sitesettings_global_pill', 'sitesettings_global_pill_desc'],
                    ]],
                    ['icon' => 'tutor', 'title' => 'sitesettings_global_tutor', 'rows' => [
                        ['block_dixeo_tutor', 'excludedmodules', 'sitesettings_global_tutor_hide',
                            'sitesettings_global_tutor_hide_desc'],
                        ['block_dixeo_tutor', 'displaymode', 'sitesettings_global_tutor_opens',
                            'sitesettings_global_tutor_opens_desc'],
                    ]],
                    ['icon' => 'images', 'title' => 'sitesettings_global_images', 'rows' => [
                        ['local_dixeo', 'image_generation_course_mode', 'sitesettings_global_image_course',
                            'sitesettings_global_image_course_desc'],
                        ['local_dixeo', 'image_generation_section_mode', 'sitesettings_global_image_section',
                            'sitesettings_global_image_section_desc'],
                        ['local_dixeo', 'image_generation_content_mode', 'sitesettings_global_image_content',
                            'sitesettings_global_image_content_desc'],
                    ]],
                ],
            ],
            [
                'id' => 'newcourses',
                'title' => 'sitesettings_courses',
                'desc' => 'sitesettings_courses_desc',
                'badge' => 'copy',
                'tip' => 'sitesettings_badge_copy_tip',
                'groups' => [
                    ['icon' => 'dixeo', 'title' => 'sitesettings_courses_dixeo', 'rows' => [
                        ['local_dixeo', 'enabled_default', 'sitesettings_courses_enabled', 'sitesettings_courses_enabled_desc'],
                    ]],
                    ['icon' => 'filesync', 'title' => 'sitesettings_global_filesync', 'rows' => [
                        ['local_dixeo', 'filesync_enabled_default', 'sitesettings_courses_filesync',
                            'sitesettings_courses_filesync_desc'],
                    ]],
                    ['icon' => 'tutor', 'title' => 'sitesettings_global_tutor', 'rows' => [
                        ['block_dixeo_tutor', 'tutor_enabled_default', 'sitesettings_courses_tutor',
                            'sitesettings_courses_tutor_desc'],
                        ['block_dixeo_tutor', 'enabledmodes_default', 'sitesettings_courses_modes',
                            'sitesettings_courses_modes_desc'],
                    ]],
                ],
            ],
            [
                'id' => 'newassign',
                'title' => 'sitesettings_assign',
                'desc' => 'sitesettings_assign_desc',
                'badge' => 'copy',
                'tip' => 'sitesettings_badge_copy_assign_tip',
                'more' => 'sitesettings_assign_more',
                'groups' => [
                    ['icon' => 'feedback', 'title' => ['settings_subcategory_feedback', 'plagiarism_dixeo'], 'rows' => [
                        ['plagiarism_dixeo', 'assignment_feedback_enabled', 'sitesettings_assign_feedback',
                            'sitesettings_assign_feedback_desc'],
                        ['plagiarism_dixeo', 'assign_trigger', 'sitesettings_assign_trigger',
                            'sitesettings_assign_trigger_desc'],
                        ['plagiarism_dixeo', 'student_disclosure', 'sitesettings_assign_notice',
                            'sitesettings_assign_notice_desc'],
                    ]],
                    ['icon' => 'authorship', 'title' => ['settings_subcategory_authorship', 'plagiarism_dixeo'],
                        'collapsed' => true, 'rows' => [
                        ['plagiarism_dixeo', 'authorship_enabled', 'sitesettings_assign_authorship',
                            'sitesettings_assign_authorship_desc'],
                        ['plagiarism_dixeo', 'verification_test', 'sitesettings_assign_quiz',
                            'sitesettings_assign_quiz_desc'],
                        ['plagiarism_dixeo', 'authorship_threshold', 'sitesettings_assign_threshold',
                            'sitesettings_assign_threshold_desc'],
                        ['plagiarism_dixeo', 'show_initial_score', 'sitesettings_assign_showinitial',
                            'sitesettings_assign_showinitial_desc'],
                        ['plagiarism_dixeo', 'show_test_score', 'sitesettings_assign_showquiz',
                            'sitesettings_assign_showquiz_desc'],
                        ['plagiarism_dixeo', 'show_final_score', 'sitesettings_assign_showfinal',
                            'sitesettings_assign_showfinal_desc'],
                    ]],
                    ['icon' => 'grading', 'title' => ['settings_subcategory_grading', 'plagiarism_dixeo'],
                        'collapsed' => true, 'rows' => [
                        ['plagiarism_dixeo', 'grading_enabled', 'sitesettings_assign_grading',
                            'sitesettings_assign_grading_desc'],
                    ]],
                ],
            ],
            [
                'id' => 'designer',
                'title' => 'sitesettings_designer',
                'desc' => 'sitesettings_designer_desc',
                'more' => 'sitesettings_designer_more',
                'groups' => [
                    ['icon' => 'course', 'title' => 'sitesettings_designer_group_courses', 'rows' => [
                        ['block_dixeo_designer', 'categoryname', 'sitesettings_designer_category',
                            'sitesettings_designer_category_desc'],
                        ['block_dixeo_designer', 'coursetemplate', 'sitesettings_designer_template',
                            'sitesettings_designer_template_desc'],
                    ]],
                    ['icon' => 'certificate', 'title' => ['settings_subcategory_certificate', 'block_dixeo_designer'],
                        'collapsed' => true, 'rows' => [
                        ['block_dixeo_designer', 'certificate_generation', 'sitesettings_designer_certificate',
                            'sitesettings_designer_certificate_desc'],
                        ['block_dixeo_designer', 'certificate_template', 'sitesettings_designer_certtemplate',
                            'sitesettings_designer_certtemplate_desc'],
                        ['block_dixeo_designer', 'certificate_location', 'sitesettings_designer_certlocation',
                            'sitesettings_designer_certlocation_desc'],
                    ]],
                    ['icon' => 'lti', 'title' => ['settings_subcategory_lti', 'block_dixeo_designer'],
                        'collapsed' => true, 'rows' => [
                        ['block_dixeo_designer', 'lti_publication_enabled', 'sitesettings_designer_lti',
                            'sitesettings_designer_lti_desc'],
                        ['block_dixeo_designer', 'lti_maxenrolled', 'sitesettings_designer_ltimax',
                            'sitesettings_designer_ltimax_desc'],
                        ['block_dixeo_designer', 'lti_membersync', 'sitesettings_designer_ltisync',
                            'sitesettings_designer_ltisync_desc'],
                        ['block_dixeo_designer', 'lti_membersyncmode', 'sitesettings_designer_ltisyncmode',
                            'sitesettings_designer_ltisyncmode_desc'],
                    ]],
                    ['icon' => 'enrol', 'title' => ['settings_subcategory_selfenrol', 'block_dixeo_designer'],
                        'collapsed' => true, 'rows' => [
                        ['block_dixeo_designer', 'self_enrol_configure', 'sitesettings_designer_selfenrol',
                            'sitesettings_designer_selfenrol_desc'],
                        ['block_dixeo_designer', 'self_enrol_generate_key', 'sitesettings_designer_enrolkey',
                            'sitesettings_designer_enrolkey_desc'],
                    ]],
                ],
            ],
        ];
    }

    /**
     * Data for the cards in templates/site_settings_card.mustache.
     *
     * A card or row whose plugin is not installed is left out.
     *
     * @return array[]
     */
    public function export(): array {
        $cards = [];
        foreach (self::spec() as $card) {
            $groups = [];
            $hasmore = false;
            foreach ($card['groups'] as $group) {
                $rows = $this->rows($group['rows']);
                if ($rows) {
                    $collapsed = !empty($group['collapsed']);
                    $hasmore = $hasmore || $collapsed;
                    [$string, $component] = is_array($group['title']) ? $group['title'] : [$group['title'], 'local_dixeo'];
                    $groups[] = [
                        'title' => get_string($string, $component),
                        'icon' . $group['icon'] => true,
                        'rows' => $rows,
                        'collapsed' => $collapsed,
                    ];
                }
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
                'more' => $hasmore ? get_string($card['more'], 'local_dixeo') : null,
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
        foreach (self::spec() as $card) {
            $specs = [];
            foreach ($card['groups'] as $group) {
                $specs = array_merge($specs, $group['rows']);
            }
            foreach ($specs as [$component, $key]) {
                $definition = $this->definition($component, $key);
                if ($definition === null) {
                    continue;
                }
                $type = self::is_modules($definition) ? 'modules' : $definition->get_type();
                $allowed = match ($type) {
                    'modules' => array_map('strval', array_keys(self::activity_types())),
                    'select', 'multiselect' => array_map('strval', $definition->get_options()),
                    default => null,
                };
                $fields[self::field($component, $key)] = [$component, $key, $type, $allowed];
            }
        }
        return $fields;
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
     * Template rows for a list of row specs.
     *
     * @param array $specs Rows as [component, key, title, description].
     * @return array[]
     */
    public function rows(array $specs): array {
        $rows = [];
        foreach ($specs as [$component, $key, $title, $desc]) {
            $definition = $this->definition($component, $key);
            if ($definition !== null) {
                $rows[] = $this->row($definition, $title, $desc);
            }
        }
        return $rows;
    }

    /**
     * Template data for one row.
     *
     * @param definition $definition Catalogue entry.
     * @param string|null $title local_dixeo string, or null for the catalogue short name.
     * @param string|null $desc local_dixeo string, or null for the catalogue help.
     * @return array
     */
    private function row(definition $definition, ?string $title, ?string $desc): array {
        $component = $definition->get_component();
        $key = $definition->get_key();
        $field = self::field($component, $key);
        $config = service_factory::get_settings_config();
        $value = $this->context instanceof \context_coursecat
            ? $config->new_course_default_value($component, $key)
            : $config->get($component, $key, $this->context)->get_value();
        $this->values[$field] = $value;

        $type = self::is_modules($definition) ? 'modules' : $definition->get_type();
        $row = [
            'field' => $field,
            'title' => $title !== null
                ? get_string($title, 'local_dixeo')
                : self::catalogue_string($component, $definition->get_shortname()),
            'desc' => $desc !== null
                ? get_string($desc, 'local_dixeo')
                : self::catalogue_string($component, $definition->get_help(), ''),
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
            $row['defaultlabel'] = get_string('coursesettings_default', 'local_dixeo',
                $names ? implode(', ', $names) : get_string('sitesettings_none', 'local_dixeo'));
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
     * Whether this is the tutor's list of activity types, edited as a multiselect of installed modules.
     *
     * @param definition $definition Catalogue entry.
     * @return bool
     */
    private static function is_modules(definition $definition): bool {
        return $definition->get_component() === 'block_dixeo_tutor' && $definition->get_key() === 'excludedmodules';
    }

    /**
     * Catalogue entry, or null when its plugin is not installed.
     *
     * @param string $component Frankenstyle component.
     * @param string $key Catalogue key.
     * @return definition|null
     */
    private function definition(string $component, string $key): ?definition {
        if ($this->definitions === null) {
            $this->definitions = [];
            foreach (catalogue::load() as $definition) {
                $this->definitions[$definition->get_component() . '/' . $definition->get_key()] = $definition;
            }
        }
        return $this->definitions[$component . '/' . $key] ?? null;
    }
}
