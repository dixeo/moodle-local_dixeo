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
 * Admin settings for the Dixeo plugin.
 *
 * @package    local_dixeo
 * @copyright  2025 Edunao SAS (contact@edunao.com)
 * @author     Pierre FACQ <pierre.facq@edunao.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();
if ($hassiteconfig) {
    // The Dixeo site page, an external page: admin/settings.php?section=local_dixeo does not open it, link to its URL.
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_dixeo',
        get_string('pluginname', 'local_dixeo'),
        new moodle_url('/local/dixeo/site_settings.php'),
        'moodle/site:config'
    ));

    // Hidden settings page that registers the stored admin settings. The site page above is the visible entry.
    $settings = new admin_settingpage(
        'local_dixeo_legacy',
        get_string('pluginname', 'local_dixeo'),
        'moodle/site:config',
        true
    );

    // Opens the Dixeo-layer settings modal. This page keeps its own stored admin controls.
    \local_dixeo\admin_setting_modal_open::add($settings, 'local_dixeo');

    // Master switch. This page stays available so the site can be turned back on.
    $settings->add(new \local_dixeo\admin_setting_enabled());

    // API Configuration section.
    $settings->add(new admin_setting_heading(
        'local_dixeo/api_config',
        get_string('api_configuration', 'local_dixeo'),
        get_string('api_configuration_desc', 'local_dixeo')
    ));

    // API URL setting (HTTPS required).
    $settings->add(new \local_dixeo\admin_setting_configapiurl(
        'local_dixeo/api_url',
        get_string('api_url', 'local_dixeo'),
        get_string('api_url_desc', 'local_dixeo'),
        'https://api.dixeo.com',
        PARAM_URL
    ));

    // API Key setting (password field for security).
    $settings->add(new admin_setting_configpasswordunmask(
        'local_dixeo/api_key',
        get_string('api_key', 'local_dixeo'),
        get_string('api_key_desc', 'local_dixeo'),
        ''
    ));

    // Namespace setting.
    $settings->add(new admin_setting_configtext(
        'local_dixeo/namespace',
        get_string('namespace', 'local_dixeo'),
        get_string('namespace_desc', 'local_dixeo'),
        'default',
        PARAM_ALPHANUMEXT
    ));

    // Credit Balance Display section.
    $settings->add(new admin_setting_heading(
        'local_dixeo/credit_info',
        get_string('credit_information', 'local_dixeo'),
        ''
    ));

    // Add credit balance display (read-only info).
    $settings->add(new \local_dixeo\admin_setting_credit_balance(
        'local_dixeo/credit_balance_display',
        get_string('current_balance', 'local_dixeo'),
        get_string('current_balance_desc', 'local_dixeo')
    ));

    // Reports link (only when the current user may open the report).
    $systemcontext = \context_system::instance();
    if (
        has_capability('local/dixeo:manage', $systemcontext)
        || has_capability('local/dixeo:viewusage', $systemcontext)
    ) {
        $reporturl = new moodle_url('/local/dixeo/credit_report.php');
        $settings->add(new admin_setting_description(
            'local_dixeo/credit_report_link',
            '',
            html_writer::div(
                html_writer::link(
                    $reporturl,
                    get_string('view_credit_report', 'local_dixeo'),
                    ['class' => 'btn btn-secondary']
                ),
                'mb-3'
            ) . html_writer::div(get_string('credit_report_link_desc', 'local_dixeo'), 'form-text text-muted')
        ));
    }

    // Add to admin tree.
    $ADMIN->add('localplugins', $settings);

    $ADMIN->add('reports', new admin_externalpage(
        'local_dixeo_credit_usage',
        get_string('credit_usage_report_nav', 'local_dixeo'),
        new moodle_url('/local/dixeo/credit_report.php'),
        ['local/dixeo:manage', 'local/dixeo:viewusage']
    ));

    $ADMIN->add('reports', new admin_externalpage(
        'local_dixeo_tutor_usage',
        get_string('tutor_usage_report_nav', 'local_dixeo'),
        new moodle_url('/local/dixeo/tutor_usage_report.php'),
        ['local/dixeo:viewtutorusagesite']
    ));
}

// Design a course: listed for every user with the designer capability while Dixeo is on site-wide.
// Block settings load only for site administrators, so this entry lives here.
if (
    \local_dixeo\service\plugin_installation_service::is_plugin_installed('block_dixeo_designer')
    && \local_dixeo\external\service_factory::get_settings_config()->enabled_for(\context_system::instance())
) {
    $ADMIN->add(
        'courses',
        new admin_externalpage(
            'block_dixeo_designer_designacourse',
            get_string('designacourse', 'block_dixeo_designer'),
            new moodle_url('/blocks/dixeo_designer/designer.php'),
            ['local/dixeo:create']
        ),
        $ADMIN->locate('restorecourse') ? 'restorecourse' : null
    );
}
