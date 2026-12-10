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
use local_dixeo\service\consent_service;
use local_dixeo\service\course_dixeo_service;
use local_dixeo\service\settings_access;
use local_dixeo\settings\definition;
use renderable;
use renderer_base;
use templatable;

/**
 * Body of the course settings modal: the Dixeo switch, then the File Sync and Tutor tabs.
 *
 * For an existing course the rows show its stored values. For a course being created, opened in its
 * category, they show the values a new course starts with, and the course form saves them.
 *
 * @package    local_dixeo
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_settings_modal implements renderable, templatable {
    /** @var string Tab shown first when none is asked for. */
    public const DEFAULT_TAB = 'filesync';

    /** @var array<string, string> Label string of each tab, in tab order. */
    private const TAB_LABELS = [
        'filesync' => 'sitesettings_global_filesync',
        'tutor' => 'sitesettings_global_tutor',
    ];

    /**
     * Modal for one course, or for a course being created in a category.
     *
     * @param \context_course|\context_coursecat $context Course context, or the category of a new course.
     * @param string $tab Tab to show first: filesync or tutor.
     */
    public function __construct(
        /** @var \context_course|\context_coursecat Course context, or the category of a new course. */
        private \context_course|\context_coursecat $context,
        /** @var string Tab to show first. */
        private string $tab = self::DEFAULT_TAB
    ) {
    }

    /**
     * One line naming the course's Dixeo switch and, while it is On, the main switch of each tab.
     *
     * For example "Dixeo On · File Sync On · Tutor Off", or "Dixeo Off". Built from stored values.
     *
     * @param \context_course $context The course.
     * @return string Plain text.
     */
    public static function summary_line(\context_course $context): string {
        $config = service_factory::get_settings_config();
        $dixeoon = $config->get('local_dixeo', 'enabled', $context)->get_value() === '1';
        $items = [self::summary_item(get_string('settings_category', 'local_dixeo'), $dixeoon)];
        if ($dixeoon) {
            foreach (self::tab_switches() as $label => $definition) {
                $value = $config->get($definition->get_component(), $definition->get_key(), $context)->get_value();
                $items[] = self::summary_item($label, $value === '1');
            }
        }
        return implode(' · ', $items);
    }

    /**
     * The Dixeo switch, then the main switch of each tab, with the value a new course gets, for the new-course form.
     *
     * For example "Dixeo On · File Sync On · Tutor Off". Each item also carries its setting key, so the form can
     * show the values chosen in the modal instead.
     *
     * @return array List of ['key' => component/key, 'name' => label, 'value' => '1' or '0'].
     */
    public static function new_course_items(): array {
        $config = service_factory::get_settings_config();
        $items = [[
            'key' => 'local_dixeo/enabled',
            'name' => get_string('settings_category', 'local_dixeo'),
            'value' => $config->new_course_default_value('local_dixeo', 'enabled'),
        ]];
        foreach (self::tab_switches() as $label => $definition) {
            $items[] = [
                'key' => $definition->get_component() . '/' . $definition->get_key(),
                'name' => $label,
                'value' => $config->new_course_default_value($definition->get_component(), $definition->get_key()),
            ];
        }
        return $items;
    }

    /**
     * Summary line for new-course items: all of them while Dixeo is On, else "Dixeo Off", as for a saved course.
     *
     * @param array $items Items from new_course_items().
     * @return string Plain text.
     */
    public static function new_course_summary(array $items): string {
        if ($items && $items[0]['value'] !== '1') {
            $items = [$items[0]];
        }
        $parts = array_map(fn(array $item): string => self::summary_item($item['name'], $item['value'] === '1'), $items);
        return implode(' · ', $parts);
    }

    /**
     * The first yes/no course setting of each tab, keyed by the tab's label.
     *
     * @return definition[]
     */
    private static function tab_switches(): array {
        $definitions = (new course_dixeo_service())->course_definitions();
        $switches = [];
        foreach (self::TAB_LABELS as $tab => $label) {
            foreach ($definitions as $definition) {
                if ($definition->get_course_tab() === $tab && $definition->get_type() === 'bool') {
                    $switches[get_string($label, 'local_dixeo')] = $definition;
                    break;
                }
            }
        }
        return $switches;
    }

    /**
     * One "Name On" or "Name Off" item of a summary line.
     *
     * @param string $name Label.
     * @param bool $on Whether the setting is on.
     * @return string
     */
    private static function summary_item(string $name, bool $on): string {
        return get_string('coursesettings_summary_item', 'local_dixeo', (object) [
            'name' => $name,
            'value' => get_string($on ? 'sitesettings_on' : 'sitesettings_off', 'local_dixeo'),
        ]);
    }

    /**
     * Template data for local_dixeo/course_settings.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        global $USER;

        $isnew = $this->context instanceof \context_coursecat;
        $cards = new site_settings_cards($this->context);
        $config = service_factory::get_settings_config();
        $can = $isnew
            ? fn(string $capability): bool => guess_if_creator_will_have_course_capability($capability, $this->context)
            : fn(string $capability): bool => has_capability($capability, $this->context);
        $termscurrent = (new consent_service())->terms_current((int) $USER->id);

        $service = new course_dixeo_service();
        $definitions = $service->course_definitions();
        $master = $cards->rows([$definitions[course_dixeo_service::ENABLED]]);
        if ($master) {
            // The switch title states the course's Dixeo state; the modal script swaps it as the switch moves.
            $master[0]['titleon'] = get_string('coursesettings_enabled', 'local_dixeo');
            $master[0]['titleoff'] = get_string('coursesettings_disabled', 'local_dixeo');
            $master[0]['title'] = $master[0]['checked'] ? $master[0]['titleon'] : $master[0]['titleoff'];
        }
        $bytab = [];
        foreach ($definitions as $key => $definition) {
            if ($key !== course_dixeo_service::ENABLED) {
                $bytab[$definition->get_course_tab()][] = $definition;
            }
        }
        $cansync = $can('local/dixeo:syncfiles');

        // File Sync turns Off on save when the user may not start it: an existing course where it is
        // not running yet, or a new course. A setting that needs a block turns Off when the user may
        // not add that block and the course does not have it.
        $running = !$isnew && service_factory::get_file_sync_service()->is_enabled((int) $this->context->instanceid);
        $filesyncdeclined = !($cansync && $termscurrent) && !$running;
        $declined = function (array $members, array $rows) use ($can, $isnew, $filesyncdeclined): array {
            global $DB;
            $entries = [];
            foreach ($members as $index => $definition) {
                $field = $rows[$index]['field'];
                $block = $definition->get_course_block();
                if ($definition->get_component() === 'local_dixeo' && $definition->get_key() === 'filesync_enabled') {
                    if ($filesyncdeclined) {
                        $entries[] = ['field' => $field, 'kind' => 'filesync',
                            'text' => get_string('coursesettings_filesync_declined', 'local_dixeo')];
                    }
                } else if ($block !== null && !$can("block/{$block}:addinstance")) {
                    $present = !$isnew && $DB->record_exists(
                        'block_instances',
                        ['blockname' => $block, 'parentcontextid' => $this->context->id]
                    );
                    if (!$present) {
                        $entries[] = ['field' => $field, 'kind' => 'block',
                            'text' => get_string('coursesettings_tutor_declined', 'local_dixeo')];
                    }
                }
            }
            return $entries;
        };

        $tabs = [];
        foreach (self::TAB_LABELS as $tabid => $label) {
            $members = $bytab[$tabid] ?? [];
            if (!$members) {
                continue;
            }
            // The tab's switch first, then its other rows.
            usort($members, fn(definition $a, definition $b): int => [
                $a->get_type() !== 'bool', $a->get_component(), $a->get_key(),
            ] <=> [
                $b->get_type() !== 'bool', $b->get_component(), $b->get_key(),
            ]);
            $rows = $cards->rows($members);
            foreach ($rows as $index => &$row) {
                $capability = $members[$index]->get_edit_capability();
                if ($capability !== null && !$can($capability)) {
                    $row['disabled'] = true;
                }
                // With the tab's switch off, its other rows are hidden.
                if ($index > 0 && $rows[0]['isswitch'] && empty($row['requires'])) {
                    $row['requires'] = $rows[0]['field'];
                    $row['hidden'] = !$rows[0]['checked'];
                }
            }
            unset($row);
            $tab = ['id' => $tabid, 'icon' . $tabid => true, 'rows' => $rows, 'filesync' => false, 'cansync' => false,
                'declined' => $declined($members, $rows), 'label' => get_string($label, 'local_dixeo')];
            if ($tabid === 'filesync') {
                // Sync now starts disabled while File Sync is off; the modal keeps it in step with the switch.
                $tab['filesync'] = !$isnew;
                $tab['cansync'] = $cansync;
                $tab['filesyncon'] = !empty($rows[0]['checked']);
                $tab['canreadstatus'] = !$isnew && settings_access::can_read_sync_status($this->context);
            }
            $tabs[] = $tab;
        }
        $ids = array_column($tabs, 'id');
        $current = in_array($this->tab, $ids, true) ? $this->tab : ($ids[0] ?? '');
        foreach ($tabs as &$tab) {
            $tab['current'] = $tab['id'] === $current;
        }
        unset($tab);

        $data = [
            'contextid' => $this->context->id,
            'courseid' => 0,
            'coursename' => '',
            'newcourse' => $isnew,
            'basis' => '',
            'enableddefault' => $config->get('local_dixeo', 'enabled_default', \context_system::instance())->get_value(),
            'master' => $master[0] ?? null,
            'tabs' => $tabs,
            'hastabs' => (bool) $tabs,
        ];
        if (!$isnew) {
            $course = get_course($this->context->instanceid);
            $data['courseid'] = (int) $course->id;
            $data['coursename'] = format_string($course->fullname, true, ['context' => $this->context]);
            $data['basis'] = (new course_dixeo_service())->basis($this->context);
        }
        return $data;
    }
}
