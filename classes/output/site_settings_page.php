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
use local_dixeo\service\credit_service;
use renderable;
use renderer_base;
use templatable;

/**
 * The Dixeo site page: connection card, the Dixeo features switch and the global settings.
 *
 * @package    local_dixeo
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class site_settings_page implements renderable, templatable {
    /** @var string Connection state: a key and URL are stored. */
    public const STATE_CONNECTED = 'connected';

    /** @var string Connection state: no key or no URL. */
    public const STATE_NOTCONNECTED = 'notconnected';

    /** @var string Connection state: connected, with a balance of zero credits. */
    public const STATE_NOCREDITS = 'nocredits';

    /**
     * Site-wide settings on the Global settings card, by form field name.
     *
     * Every course follows these values. Each entry is the component, the catalogue key and,
     * for a dropdown, the stored values in display order.
     */
    public const GLOBAL_SETTINGS = [
        'filesync_pill' => ['local_dixeo', 'filesync_pill', ['coursetitle', 'footer', 'hidden']],
        'tutor_excludedmodules' => ['block_dixeo_tutor', 'excludedmodules', null],
        'tutor_displaymode' => ['block_dixeo_tutor', 'displaymode', ['popup', 'drawer']],
        'image_course' => ['local_dixeo', 'image_generation_course_mode', ['disabled', 'generate', 'generate_edit']],
        'image_section' => ['local_dixeo', 'image_generation_section_mode', ['disabled', 'generate', 'generate_edit']],
        'image_content' => ['local_dixeo', 'image_generation_content_mode', ['disabled', 'generate', 'generate_edit']],
    ];

    /** @var array<string, array<string, string>> Option labels, by stored value, for each dropdown field. */
    private const OPTION_LABELS = [
        'filesync_pill' => ['coursetitle' => 'pill_coursetitle', 'footer' => 'pill_footer', 'hidden' => 'pill_hidden'],
        'tutor_displaymode' => ['popup' => 'tutor_opens_popup', 'drawer' => 'tutor_opens_drawer'],
        'image' => ['disabled' => 'image_none', 'generate' => 'image_generate', 'generate_edit' => 'image_generate_edit'],
    ];

    /** @var \moodle_url Where the page form posts. */
    private \moodle_url $formaction;

    /** @var int Credit balance from the live check. */
    private int $credits = 0;

    /**
     * Build the page.
     *
     * @param \moodle_url $formaction Where the page form posts.
     */
    public function __construct(\moodle_url $formaction) {
        $this->formaction = $formaction;
    }

    /**
     * Data for templates/site_settings.mustache.
     *
     * @param renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $host = $this->api_host();
        $reporturl = $this->report_url();
        $real = $this->real_connection($host, $reporturl);
        $connected = $real['state'] !== self::STATE_NOTCONNECTED;
        $enabled = $this->features_enabled();
        return [
            'logourl' => $output->image_url('dixeo', 'local_dixeo')->out(false),
            'formaction' => $this->formaction->out(false),
            'sesskey' => sesskey(),
            'connection' => $real,
            'features' => [
                'uniqid' => 'real',
                'enabled' => $enabled && $connected,
                'disabled' => !$connected,
                'preview' => false,
            ],
            'modaljson' => json_encode($this->modal_data($connected, $reporturl)),
            'global' => $this->global_settings(!$connected),
        ];
    }

    /**
     * Data for the Global settings card.
     *
     * @param bool $disabled Whether the fields are disabled until the site is connected.
     * @return array
     */
    private function global_settings(bool $disabled): array {
        return [
            'disabled' => $disabled,
            'groups' => [
                ['isfilesync' => true, 'title' => self::str('filesync'), 'rows' => [
                    $this->select_row('filesync_pill', 'pill', 'filesync_pill', $disabled),
                ]],
                ['istutor' => true, 'title' => self::str('tutor'), 'rows' => [
                    $this->modules_row($disabled),
                    $this->select_row('tutor_displaymode', 'tutor_opens', 'tutor_displaymode', $disabled),
                ]],
                ['isimages' => true, 'title' => self::str('images'), 'rows' => [
                    $this->select_row('image_course', 'image_course', 'image', $disabled),
                    $this->select_row('image_section', 'image_section', 'image', $disabled),
                    $this->select_row('image_content', 'image_content', 'image', $disabled),
                ]],
            ],
        ];
    }

    /**
     * One dropdown row of the Global settings card.
     *
     * @param string $field Form field name, a key of GLOBAL_SETTINGS.
     * @param string $string String suffix of the row title; the description adds _desc.
     * @param string $labels Key of OPTION_LABELS.
     * @param bool $disabled Whether the field is disabled.
     * @return array
     */
    private function select_row(string $field, string $string, string $labels, bool $disabled): array {
        [, , $values] = self::GLOBAL_SETTINGS[$field];
        $current = self::site_value($field);
        $options = [];
        foreach ($values as $value) {
            $options[] = [
                'value' => $value,
                'label' => self::str(self::OPTION_LABELS[$labels][$value]),
                'selected' => $value === $current,
            ];
        }
        return [
            'field' => $field,
            'title' => self::str($string),
            'desc' => self::str($string . '_desc'),
            'isselect' => true,
            'options' => $options,
            'disabled' => $disabled,
        ];
    }

    /**
     * The "Hide the tutor on" row: every installed activity type, with the stored ones selected.
     *
     * @param bool $disabled Whether the field is disabled.
     * @return array
     */
    private function modules_row(bool $disabled): array {
        $selected = array_filter(array_map('trim', explode(',', self::site_value('tutor_excludedmodules'))));
        $options = [];
        foreach (self::activity_types() as $name => $label) {
            $options[] = ['value' => $name, 'label' => $label, 'selected' => in_array($name, $selected, true)];
        }
        return [
            'field' => 'tutor_excludedmodules',
            'title' => self::str('tutor_hide'),
            'desc' => self::str('tutor_hide_desc'),
            'ismulti' => true,
            'options' => $options,
            'disabled' => $disabled,
        ];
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
     * Stored site value of one Global settings field.
     *
     * @param string $field Form field name, a key of GLOBAL_SETTINGS.
     * @return string
     */
    private static function site_value(string $field): string {
        [$component, $key] = self::GLOBAL_SETTINGS[$field];
        return service_factory::get_settings_config()->get($component, $key, \context_system::instance())->get_value();
    }

    /**
     * A Global settings string.
     *
     * @param string $suffix String name after sitesettings_global_.
     * @return string
     */
    private static function str(string $suffix): string {
        return get_string('sitesettings_global_' . $suffix, 'local_dixeo');
    }

    /**
     * The card for this site: connected once a key and URL are stored.
     *
     * @param string $host API host, or an empty string.
     * @param string|null $reporturl Credit usage report link, or null when the user cannot open it.
     * @return array
     */
    private function real_connection(string $host, ?string $reporturl): array {
        if (empty(get_config('local_dixeo', 'api_key')) || empty(get_config('local_dixeo', 'api_url'))) {
            return self::connection(self::STATE_NOTCONNECTED, '', null, null);
        }

        // Live check: connected only when Dixeo returns the credit balance. No answer or a refused key is not connected.
        try {
            $balance = (new credit_service())->get_balance();
        } catch (\Throwable $e) {
            return self::connection(self::STATE_NOTCONNECTED, '', null, null);
        }
        $credits = (int) $balance->credits;
        $state = $credits > 0 ? self::STATE_CONNECTED : self::STATE_NOCREDITS;
        $this->credits = $credits;

        return self::connection($state, $host, number_format($credits), $reporturl);
    }

    /**
     * Data for the Connect to Dixeo modal, passed to amd/src/site_settings.js.
     *
     * @param bool $connected Whether the live check passed.
     * @param string|null $reporturl Credit usage report link, or null.
     * @return array
     */
    public function modal_data(bool $connected, ?string $reporturl): array {
        global $DB;
        $key = (string) get_config('local_dixeo', 'api_key');
        $namespace = (string) get_config('local_dixeo', 'namespace');
        $synccourses = $DB->count_records('local_dixeo_course_ai', ['enabled' => 1]);
        return [
            'connected' => $connected,
            'url' => (string) get_config('local_dixeo', 'api_url') ?: 'https://api.dixeo.com',
            'maskedkey' => $key === '' ? '' : str_repeat('*', 13) . substr($key, -4),
            'namespace' => $namespace !== '' ? $namespace : 'default',
            'credits' => $connected ? number_format($this->credits) : '',
            'reporturl' => $connected ? $reporturl : null,
            'synccourses' => $synccourses,
            'onesynccourse' => $synccourses === 1,
        ];
    }

    /**
     * Template data for one connection card.
     *
     * @param string $state One of the STATE_ constants.
     * @param string $host API host shown under the title.
     * @param string|null $credits Formatted credit balance, or null when unknown.
     * @param string|null $reporturl Credit usage report link, or null.
     * @return array
     */
    private static function connection(string $state, string $host, ?string $credits, ?string $reporturl): array {
        return [
            'state' => $state,
            'isconnected' => $state === self::STATE_CONNECTED,
            'isnotconnected' => $state === self::STATE_NOTCONNECTED,
            'isnocredits' => $state === self::STATE_NOCREDITS,
            'host' => $host,
            'showcredits' => $state !== self::STATE_NOTCONNECTED,
            'credits' => $credits,
            // Mustache treats the string '0' as false, so the template tests this flag instead.
            'hascredits' => $credits !== null,
            'reporturl' => $reporturl,
        ];
    }

    /**
     * Host part of the stored API URL.
     *
     * @return string
     */
    private function api_host(): string {
        $url = (string) get_config('local_dixeo', 'api_url');
        return $url === '' ? '' : (string) parse_url($url, PHP_URL_HOST);
    }

    /**
     * Credit usage report link, when the user may open the report.
     *
     * @return string|null
     */
    private function report_url(): ?string {
        $context = \context_system::instance();
        if (!has_capability('local/dixeo:manage', $context) && !has_capability('local/dixeo:viewusage', $context)) {
            return null;
        }
        return (new \moodle_url('/local/dixeo/credit_report.php'))->out(false);
    }

    /**
     * Stored site value of the Dixeo features switch. Unset is the catalogue default, Off.
     *
     * @return bool
     */
    private function features_enabled(): bool {
        return service_factory::get_settings_config()
            ->get('local_dixeo', 'enabled', \context_system::instance())
            ->get_value() === '1';
    }
}
