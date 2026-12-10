<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Library functions for the Dixeo plugin.
 *
 * @package    local_dixeo
 * @copyright  2025 Edunao SAS (contact@edunao.com)
 * @author     Pierre FACQ <pierre.facq@edunao.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Add navigation nodes to the admin tree.
 *
 * This function extends the settings navigation tree with Dixeo-specific items.
 *
 * @param settings_navigation $settingsnav The settings navigation object.
 * @param context $context The context of the current page.
 */
function local_dixeo_extend_settings_navigation(settings_navigation $settingsnav, context $context): void {
    // No additional navigation items needed at this time.
    // The plugin uses admin settings and a dedicated report page.
}

/**
 * Add the tutor usage report to course navigation for users with access.
 *
 * @param navigation_node $navigation Course navigation node.
 * @param stdClass $course Course record.
 * @param context_course $context Course context.
 */
function local_dixeo_extend_navigation_course(navigation_node $navigation, stdClass $course, context_course $context): void {
    if (!\local_dixeo\external\service_factory::get_settings_config()->enabled_for($context)) {
        return;
    }
    if (!\local_dixeo\service\tutor_usage_report_service::can_view_course((int) $course->id)) {
        return;
    }

    $url = new moodle_url('/local/dixeo/tutor_usage_report.php', [
        'level' => \local_dixeo\service\tutor_usage_report_service::LEVEL_COURSE,
        'courseid' => (int) $course->id,
    ]);

    // Moodle removes the reports container when no report plugin populated it, so fall back to the course node.
    $parent = $navigation->get('coursereports') ?: $navigation;

    $parent->add(
        get_string('tutor_usage_report_nav', 'local_dixeo'),
        $url,
        navigation_node::TYPE_SETTING,
        null,
        'local_dixeo_tutor_usage',
        new pix_icon('i/report', '')
    );
}

/**
 * Add the Dixeo preferences link to the User account section of the user's own Preferences page.
 *
 * @param navigation_node $navigation User settings node.
 * @param stdClass $user User whose settings are built.
 * @param context $usercontext That user's context.
 * @param stdClass $course Current course.
 * @param context $coursecontext Current course context.
 */
function local_dixeo_extend_navigation_user_settings(
    navigation_node $navigation,
    stdClass $user,
    context $usercontext,
    stdClass $course,
    context $coursecontext
): void {
    global $USER, $PAGE;

    if (!isloggedin() || isguestuser()) {
        return;
    }
    if ((int) $user->id !== (int) $USER->id) {
        return;
    }
    if (!$PAGE->has_set_url() || !$PAGE->url->compare(new moodle_url('/user/preferences.php'), URL_MATCH_BASE)) {
        return;
    }
    // Core also builds the viewer's own settings on another user's Preferences page; the page context tells them apart.
    if ($PAGE->context->contextlevel != CONTEXT_USER || (int) $PAGE->context->instanceid !== (int) $USER->id) {
        return;
    }
    $useraccount = $navigation->find('useraccount', navigation_node::TYPE_CONTAINER);
    if (!$useraccount) {
        return;
    }
    // The link follows the Dixeo layer: with Dixeo off on the site, it is not offered.
    if (!\local_dixeo\external\service_factory::get_settings_config()->enabled_for(\context_system::instance())) {
        return;
    }
    if (!\local_dixeo\service\user_preference_service::offers_rows((int) $USER->id)) {
        return;
    }

    $useraccount->add_node(navigation_node::create(
        get_string('preferences_link', 'local_dixeo'),
        new moodle_url('/user/preferences.php', null, 'local-dixeo-preferences'),
        navigation_node::TYPE_SETTING,
        null,
        'local_dixeo_preferences'
    ));
    $PAGE->requires->js_call_amd('local_dixeo/preferences_link', 'init', ['local-dixeo-preferences']);
}

/**
 * Get the default namespace for this Moodle site.
 *
 * The namespace is only needed when multiple Moodle sites share the same API key.
 * In that case, each site should use a different namespace to keep their data separate.
 *
 * @return string The default namespace.
 */
function local_dixeo_get_default_namespace(): string {
    return 'default';
}

/**
 * Get the configured namespace for API requests.
 *
 * Returns the namespace from plugin settings, falling back to the default.
 * This is the single source of truth for namespace resolution across all services.
 *
 * @return string The configured namespace.
 */
function local_dixeo_get_configured_namespace(): string {
    $namespace = get_config('local_dixeo', 'namespace');

    if (!empty($namespace)) {
        return $namespace;
    }

    return local_dixeo_get_default_namespace();
}

/**
 * Whether a job id looks like a UUID (canonical 8-4-4-4-12 hex form).
 *
 * Kept for plugins that call it; {@see \local_dixeo\api\job_id} holds the rule.
 *
 * @param string $jobid Candidate job UUID.
 * @return bool True when the string matches a UUID pattern.
 */
function local_dixeo_is_valid_job_uuid(string $jobid): bool {
    return \local_dixeo\api\job_id::is_valid($jobid);
}

/**
 * Dixeo settings owned by local_dixeo.
 *
 * Plain arrays so the catalogue does not depend on loader classes. A setting with no `core`
 * key does not override a Moodle setting. A `core` key names the Moodle admin setting it overrides.
 *
 * @return array[]
 */
function local_dixeo_dixeo_settings(): array {
    return [
        [
            'key' => 'enabled',
            'shortname' => 'enabled',
            'component' => 'local_dixeo',
            'type' => 'bool',
            'default' => '0',
            'levels' => ['dixeo', 'course'],
            'feature' => 'dixeo',
            'plugingroup' => 'dixeo_core',
            'help' => 'enabled_help',
            'sensitive' => false,
            'retain' => true,
            'retainparent' => 'enabled_default',
            'title' => 'coursesettings_enabled',
            'description' => 'coursesettings_enabled_desc',
        ],
        [
            'key' => 'enabled_default',
            'shortname' => 'enabled_default',
            'component' => 'local_dixeo',
            'type' => 'bool',
            'default' => '0',
            'levels' => ['dixeo'],
            'feature' => 'dixeo',
            'plugingroup' => 'dixeo_core',
            'help' => 'enabled_default_help',
            'sensitive' => false,
            'sitecard' => 'newcourses',
            'siteorder' => 10,
            'sitegroup' => 'dixeo_core',
            'siteicon' => 'dixeo',
            'title' => 'sitesettings_courses_enabled',
            'description' => 'sitesettings_courses_enabled_desc',
        ],
        [
            'key' => 'filesync_enabled_default',
            'shortname' => 'filesync_enabled_default',
            'component' => 'local_dixeo',
            'type' => 'bool',
            'default' => '1',
            'levels' => ['dixeo'],
            'feature' => 'filesync',
            'plugingroup' => 'dixeo_core',
            'help' => 'filesync_enabled_default_help',
            'sensitive' => false,
            'sitecard' => 'newcourses',
            'siteorder' => 20,
            'siteicon' => 'filesync',
            'title' => 'sitesettings_courses_filesync',
            'description' => 'sitesettings_courses_filesync_desc',
        ],
        [
            'key' => 'filesync_enabled',
            'shortname' => 'filesync_enabled',
            'component' => 'local_dixeo',
            'type' => 'bool',
            'default' => '0',
            'levels' => ['course'],
            'feature' => 'filesync',
            'plugingroup' => 'dixeo_core',
            'help' => 'filesync_enabled_help',
            'sensitive' => false,
            'retain' => true,
            'retainparent' => 'filesync_enabled_default',
            'editcapability' => 'local/dixeo:syncfiles',
            'coursetab' => 'filesync',
            'title' => 'sitesettings_courses_filesync',
            'description' => 'coursesettings_filesync_desc',
        ],
        [
            'key' => 'filesync_pill',
            'shortname' => 'filesync_pill',
            'component' => 'local_dixeo',
            'type' => 'select',
            'default' => 'coursetitle',
            'options' => ['hidden', 'coursetitle', 'footer'],
            'levels' => ['dixeo'],
            'feature' => 'filesync',
            'plugingroup' => 'dixeo_core',
            'help' => 'filesync_pill_help',
            'sensitive' => false,
            'sitecard' => 'global',
            'siteorder' => 10,
            'siteicon' => 'filesync',
            'title' => 'sitesettings_global_pill',
            'description' => 'sitesettings_global_pill_desc',
        ],
        [
            'key' => 'image_generation_course_mode',
            'shortname' => 'image_generation_course_mode',
            'component' => 'local_dixeo',
            'type' => 'select',
            'default' => 'generate_edit',
            'options' => ['disabled', 'generate', 'generate_edit'],
            'levels' => ['dixeo'],
            'feature' => 'imagegeneration',
            'plugingroup' => 'dixeo_core',
            'help' => 'image_generation_course_mode_help',
            'sensitive' => false,
            'sitecard' => 'global',
            'siteorder' => 30,
            'sitegroup' => 'images',
            'siteicon' => 'images',
            'title' => 'sitesettings_global_image_course',
            'description' => 'sitesettings_global_image_course_desc',
        ],
        [
            'key' => 'image_generation_section_mode',
            'shortname' => 'image_generation_section_mode',
            'component' => 'local_dixeo',
            'type' => 'select',
            'default' => 'disabled',
            'options' => ['disabled', 'generate', 'generate_edit'],
            'levels' => ['dixeo'],
            'feature' => 'imagegeneration',
            'plugingroup' => 'dixeo_core',
            'help' => 'image_generation_section_mode_help',
            'sensitive' => false,
            'sitecard' => 'global',
            'siteorder' => 31,
            'sitegroup' => 'images',
            'title' => 'sitesettings_global_image_section',
            'description' => 'sitesettings_global_image_section_desc',
        ],
        [
            'key' => 'image_generation_content_mode',
            'shortname' => 'image_generation_content_mode',
            'component' => 'local_dixeo',
            'type' => 'select',
            'default' => 'generate_edit',
            'options' => ['disabled', 'generate', 'generate_edit'],
            'levels' => ['dixeo'],
            'feature' => 'imagegeneration',
            'plugingroup' => 'dixeo_core',
            'help' => 'image_generation_content_mode_help',
            'sensitive' => false,
            'sitecard' => 'global',
            'siteorder' => 32,
            'sitegroup' => 'images',
            'title' => 'sitesettings_global_image_content',
            'description' => 'sitesettings_global_image_content_desc',
        ],
    ];
}

/**
 * Body of the course settings modal, for core/fragment.
 *
 * A course context opens that course. A category context opens the modal of a course being created
 * there, with the values a new course starts with.
 *
 * @param array $args The course or category context, and tab: the tab to show first (filesync or tutor).
 * @return string
 */
function local_dixeo_output_fragment_course_settings(array $args): string {
    global $PAGE;
    $context = $args['context'];
    if ($context instanceof \context_course) {
        if (!\local_dixeo\service\settings_access::can_configure_course($context)) {
            throw new \required_capability_exception($context, 'moodle/course:update', 'nopermissions', '');
        }
    } else if ($context instanceof \context_coursecat) {
        if (!\local_dixeo\service\settings_access::can_configure_new_course($context)) {
            throw new \required_capability_exception($context, 'moodle/course:create', 'nopermissions', '');
        }
    } else {
        throw new \moodle_exception('invalidcontext');
    }
    $tab = clean_param($args['tab'] ?? '', PARAM_ALPHA);
    $modal = new \local_dixeo\output\course_settings_modal(
        $context,
        $tab ?: \local_dixeo\output\course_settings_modal::DEFAULT_TAB
    );
    $output = $PAGE->get_renderer('core');
    return $output->render_from_template('local_dixeo/course_settings', $modal->export_for_template($output));
}
