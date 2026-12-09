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

use local_dixeo\api\client;
use local_dixeo\external\service_factory;
use local_dixeo\service\credit_service;
use renderable;
use renderer_base;
use templatable;

/**
 * The Dixeo site page: connection card, the Dixeo features switch and the settings cards.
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
                'enabled' => $enabled && $connected,
                'disabled' => !$connected,
            ],
            'modaljson' => json_encode($this->modal_data($connected, $reporturl)),
            'cards' => (new site_settings_cards())->export(),
        ];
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

        // Connected only when Dixeo returns the credit balance, cached for a minute. No answer or a refused key
        // is not connected, and a failure is not cached, so the next view tries again.
        $cache = \cache::make('local_dixeo', 'creditbalance');
        $credits = $cache->get('balance');
        if ($credits === false) {
            try {
                $balance = (new credit_service((new client())->with_timeouts(5, 3)))->get_balance();
            } catch (\Throwable $e) {
                return self::connection(self::STATE_NOTCONNECTED, '', null, null);
            }
            $credits = (int) $balance->credits;
            $cache->set('balance', $credits);
        }
        $credits = (int) $credits;
        $state = $credits > 0 ? self::STATE_CONNECTED : self::STATE_NOCREDITS;
        $this->credits = $credits;

        return self::connection($state, $host, format_float($credits, 0, true), $reporturl);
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
            'credits' => $connected ? format_float($this->credits, 0, true) : '',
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
