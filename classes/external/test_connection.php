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

namespace local_dixeo\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_dixeo\api\client;
use local_dixeo\api\exception\api_exception;
use local_dixeo\service\credit_service;

/**
 * Test a Dixeo URL and API key, and save them when Dixeo accepts them.
 *
 * @package    local_dixeo
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class test_connection extends external_api {
    /** @var string Result: the URL and key work and were saved. */
    public const RESULT_SAVED = 'saved';

    /** @var string Result: the URL is not https. */
    public const RESULT_HTTPS = 'https';

    /** @var string Result: no API key given and none saved. */
    public const RESULT_NOKEY = 'nokey';

    /** @var string Result: Dixeo refused the key. */
    public const RESULT_REJECTED = 'rejected';

    /** @var string Result: no valid answer from the URL. */
    public const RESULT_UNREACHABLE = 'unreachable';

    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'url' => new external_value(PARAM_URL, 'Dixeo API URL'),
            'apikey' => new external_value(PARAM_RAW_TRIMMED, 'API key; empty keeps the saved key', VALUE_DEFAULT, ''),
            'namespace' => new external_value(PARAM_ALPHANUMEXT, 'Namespace', VALUE_DEFAULT, 'default'),
        ]);
    }

    /**
     * Test the connection and save it when the credit balance can be read.
     *
     * @param string $url Dixeo API URL.
     * @param string $apikey API key, or empty to keep the saved one.
     * @param string $namespace Namespace.
     * @return array
     */
    public static function execute(string $url, string $apikey = '', string $namespace = 'default'): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'url' => $url,
            'apikey' => $apikey,
            'namespace' => $namespace,
        ]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('moodle/site:config', $context);

        $url = rtrim($params['url'], '/');
        $oldurl = rtrim((string) get_config('local_dixeo', 'api_url'), '/');
        $oldkey = (string) get_config('local_dixeo', 'api_key');
        $oldnamespace = (string) get_config('local_dixeo', 'namespace');
        $namespace = $params['namespace'] !== '' ? $params['namespace'] : 'default';

        if (!client::is_https_url($url)) {
            return self::result(self::RESULT_HTTPS);
        }
        // The saved key is only ever sent to the saved URL: a new URL needs its key again.
        if ($params['apikey'] === '' && $url !== $oldurl) {
            return self::result(self::RESULT_NOKEY);
        }
        $key = $params['apikey'] !== '' ? $params['apikey'] : $oldkey;
        if ($key === '') {
            return self::result(self::RESULT_NOKEY);
        }

        try {
            $balance = (new credit_service(new client($url, $key, 15, 5)))->get_balance();
        } catch (api_exception $e) {
            $status = $e->get_http_status();
            return self::result(in_array($status, [401, 403], true) ? self::RESULT_REJECTED : self::RESULT_UNREACHABLE);
        } catch (\Throwable $e) {
            return self::result(self::RESULT_UNREACHABLE);
        }

        set_config('api_url', $url, 'local_dixeo');
        set_config('api_key', $key, 'local_dixeo');
        set_config('namespace', $namespace, 'local_dixeo');
        \cache::make('local_dixeo', 'creditbalance')->purge();
        add_to_config_log('api_url', $oldurl, $url, 'local_dixeo');
        add_to_config_log('namespace', $oldnamespace, $namespace, 'local_dixeo');
        // The key itself never goes to the log.
        add_to_config_log('api_key', $oldkey === '' ? '' : '********', '********', 'local_dixeo');

        // Course files live under the URL and namespace: a new one needs every synced course sent again.
        if ($url !== $oldurl || $namespace !== ($oldnamespace !== '' ? $oldnamespace : 'default')) {
            service_factory::get_file_sync_service()->resend_after_connection_change();
        }

        return self::result(self::RESULT_SAVED, (int) $balance->credits);
    }

    /**
     * Build the return value.
     *
     * @param string $result One of the RESULT_ constants.
     * @param int $credits Credit balance, when saved.
     * @return array
     */
    private static function result(string $result, int $credits = 0): array {
        return ['result' => $result, 'credits' => $credits];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'result' => new external_value(PARAM_ALPHA, 'saved, https, nokey, rejected or unreachable'),
            'credits' => new external_value(PARAM_INT, 'Credit balance when saved'),
        ]);
    }
}
