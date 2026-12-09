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
 * Language strings for the Dixeo plugin.
 *
 * @package    local_dixeo
 * @copyright  2025 Edunao SAS (contact@edunao.com)
 * @author     Pierre FACQ <pierre.facq@edunao.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['account_frozen_warning'] = 'Your account is frozen due to low credit balance. Please add credits to continue using Dixeo AI features.';
$string['account_suspended_warning'] = 'Your account has been suspended. Please contact Dixeo support for assistance.';
$string['api_configuration'] = 'API Configuration';
$string['api_configuration_desc'] = 'Configure the connection to the Dixeo AI API.';
$string['api_error'] = 'API Error: {$a}';
$string['api_key'] = 'API Key';
$string['api_key_desc'] = 'Your Dixeo API key. Get one from the Dixeo dashboard.';
$string['api_key_not_configured'] = 'The Dixeo API key is not configured. Please configure it in the plugin settings.';
$string['api_url'] = 'API URL';
$string['api_url_desc'] = 'The base URL for the Dixeo API. Must use HTTPS (default: https://api.dixeo.com).';
$string['assign_submission_empty'] = 'There is no submission content to analyze yet.';
$string['assign_submission_no_readable_files'] = 'No analyzable files were found. Supported formats: PDF, plain text (.txt). Please submit files in one of these formats.';
$string['assign_submission_some_files_not_readable'] = 'The following file(s) could not be analyzed (unsupported format or read error): {$a}.';
$string['assign_submission_unsupported'] = 'Only online text and file submissions are supported for analysis. This assignment does not have either enabled.';
$string['assign_ux_authorship_final_incomplete'] = 'Final authorship evaluation requires initial confidence, questions, and answers.';
$string['assign_ux_authorship_mode_invalid'] = 'Invalid authorship mode. Use confidence, quiz, or final.';
$string['assign_ux_result_invalid'] = 'The AI proposed a grade that does not fit this assignment\'s grading setup, so it was not used.';
$string['assign_ux_result_missing'] = 'The AI response was missing or incomplete.';
$string['assign_ux_submission_invalid'] = '{$a}';
$string['cachedef_coursetemplates'] = 'Cached course structure templates from the Dixeo API';
$string['cachedef_installedplugintypes'] = 'Cached installed activity plugin types for Dixeo generation';
$string['cachedef_moduletypes'] = 'Cached module types from the Dixeo API';
$string['configure_api'] = 'Configure API';
$string['consent_close'] = 'Close';
$string['consent_continue'] = 'Continue';
$string['consent_error_terms_required'] = 'Tick both boxes before continuing.';
$string['consent_error_version'] = 'These terms were updated. Read the current version and continue again.';
$string['consent_exit'] = 'Exit';
$string['consent_manage'] = 'Dixeo terms and privacy';
$string['consent_manage_intro'] = 'Review the Terms of Use and Privacy Notice, or revoke your acceptance.';
$string['consent_privacy_body'] = 'This notice explains how your personal data is used when Dixeo is enabled, as required by GDPR Articles 13 and 14. Reading it does not, by itself, constitute consent.

Who is responsible. {$a->sitename}, the organisation that operates this site, is the controller: it decides why and how your personal data is used. Contact: {$a->contact}. Dixeo, which provides the plugins and AI services, is the processor. This site sends data to the Dixeo API at {$a->apiurl} so that Dixeo can provide the features described in the Terms of Use. Remote copies are kept under the contract between {$a->sitename} and Dixeo. This site cannot delete those remote copies through Moodle\'s privacy tools. For questions about Dixeo\'s services, contact contact@dixeo.com.

Data this site stores or sends, as declared to Moodle\'s privacy API:

- Your Moodle user ID, sent with requests you start
- Tutor messages you write, instructions, and visible page text, so the tutor can answer in the context of the page
- Course, section and activity titles and summaries; prompts; source images; and course files, including text extracted from SCORM packages, uploaded for generation, image editing or file synchronisation
- Names, descriptions and structure definitions of course templates stored on the Dixeo API
- Job identifiers, operation types, credit amounts, and the course or activity each job belongs to
- Image prompts and job status. Local image-job records are deleted 7 days after the job finishes
- The language you choose for quizzes and lessons generated by the tutor
- The user ID and time recorded when someone enables or disables file synchronisation for a course

Legal basis. Providing tutoring, generation, images, file synchronisation, credit accounting and tutor usage analytics is necessary to perform the Terms of Use (Article 6(1)(b)). Keeping operational records for security, support and credit accounting is in the legitimate interest of {$a->sitename} (Article 6(1)(f)).

Recipients. Your data is shared with the Dixeo API and, for credit reports, with staff this site has authorised. Tutor usage reports are visible only to authorised staff.

International transfers. Data is sent to the Dixeo API named above. Any transfer outside your country, and the safeguards that apply, are set out in the contract between {$a->sitename} and Dixeo. This site cannot see or describe the transfer mechanism itself.

Retention. Local image-job records are kept for 7 days after the job finishes. Other local records are kept while your account exists and are removed when your personal data is deleted in Moodle. Remote retention follows the contract between {$a->sitename} and Dixeo.

Your rights. You can ask {$a->sitename} for access, rectification, erasure, restriction or a portable copy of your data, and you can object to processing based on legitimate interests. You can also lodge a complaint with a supervisory authority. If this site has Moodle\'s data-privacy tools, use them to contact the privacy officer.

Accepting the terms. You accept the Terms of Use to open a course where Dixeo is enabled. Tutor usage analytics will be recorded. If you do not agree, choose Exit.

AI use. Dixeo uses AI to draft tutor replies, course content and images. Where a teacher enables it, it also produces assignment review or grading suggestions for people in the course. Any grade {$a->sitename} treats as final is controlled by the teacher and this site\'s own assessment rules.

Your data is not used for marketing.';
$string['consent_privacy_contact_admin'] = 'the site administrator';
$string['consent_privacy_dataprotection'] = 'Open your data privacy requests';
$string['consent_privacy_heading'] = 'Privacy Notice';
$string['consent_processing_body'] = 'Dixeo records tutor usage analytics: the number of messages, practice quizzes and lessons you create, the tutor mode, the course, the activity and the time. The text of your messages is not stored in these records. Authorised staff can view the figures in tutor usage reports.';
$string['consent_processing_checkbox'] = 'My tutor usage (message counts, modes, courses, activities, and timestamps, without message text) will be recorded for usage analytics and reports.';
$string['consent_processing_heading'] = 'Usage analytics';
$string['consent_review'] = 'Review';
$string['consent_save_processing'] = 'Save';
$string['consent_saved_processing'] = 'Your analytics choice has been saved.';
$string['consent_status_accepted'] = 'You accepted the Terms of Use (version {$a->version}) on {$a->time}. Tutor usage analytics will be recorded (version {$a->processingversion}) as of {$a->processingtime}.';
$string['consent_status_processing_off'] = 'Tutor usage analytics are not being recorded.';
$string['consent_status_processing_on'] = 'Tutor usage analytics will be recorded (version {$a->version}) as of {$a->time}.';
$string['consent_status_terms_accepted'] = 'You accepted the Terms of Use (version {$a->version}) on {$a->time}.';
$string['consent_status_terms_none'] = 'You have not accepted the current Terms of Use. A course where Dixeo is enabled will ask you before you can continue.';
$string['consent_terms_body'] = 'These terms are a contract between you and {$a->sitename}, the organisation that operates this site. They apply whenever you use Dixeo in a course.

Dixeo, the provider of the plugins and AI services used on this site, offers AI tutoring, content generation, image generation, course file synchronisation and credit accounting in courses where it is enabled. By continuing, you agree to use these features under these terms.

You must not submit content that is unlawful or that you have no right to share. AI output can be incomplete or inaccurate. You are responsible for how you use it, including any work you submit for the course.

Dixeo may be unavailable if the service is suspended or if credits are exhausted. File synchronisation and AI jobs depend on the Dixeo service remaining available.

If you do not agree, choose Exit. You will not be able to enter this course while Dixeo is enabled. You can withdraw your acceptance at any time in Dixeo configuration, under My preferences, and the course will ask you again. Withdrawal does not delete course work you have already created.

Document version {$a->version}.';
$string['consent_terms_checkbox'] = 'I have read and agree to the Terms of Use and acknowledge the Privacy Notice.';
$string['consent_terms_heading'] = 'Terms of Use';
$string['consent_title'] = 'Terms of Use and Privacy Notice';
$string['consent_withdraw_confirm'] = 'Revoking withdraws your acceptance of the Terms of Use. Tutor usage already stored for usage analytics is deleted. A course where Dixeo is enabled will ask you again.';
$string['consent_withdraw_confirm_title'] = 'Revoke acceptance?';
$string['consent_withdraw_terms'] = 'Revoke';
$string['consent_withdrawn_terms'] = 'Your acceptance of the Terms of Use has been withdrawn. A Dixeo course will ask you again.';
$string['content_image_failed'] = 'An error occurred';
$string['content_image_generating'] = 'Generating...';
$string['contentimagetitlefallback'] = 'Content image';
$string['credit_action_assign_authorship_confidence'] = 'Assignment authorship confidence';
$string['credit_action_assign_authorship_evaluation'] = 'Assignment authorship quiz evaluation';
$string['credit_action_assign_authorship_quiz'] = 'Assignment authorship quiz';
$string['credit_action_assign_grade'] = 'Assignment AI grading';
$string['credit_action_assign_review'] = 'Assignment review';
$string['credit_action_course_structure'] = 'Course structure';
$string['credit_action_edit_module'] = 'Edit module';
$string['credit_action_fill_module'] = 'Fill module';
$string['credit_action_generate_module'] = 'Generate module';
$string['credit_action_image_edit'] = 'Edit image';
$string['credit_action_image_generate'] = 'Generate image';
$string['credit_action_module_edit'] = 'Edit module';
$string['credit_action_module_fill'] = 'Fill module';
$string['credit_action_module_generate'] = 'Generate module';
$string['credit_action_tutor'] = 'Tutor message';
$string['credit_action_tutor_message'] = 'Tutor message';
$string['credit_action_tutor_synthesis'] = 'Student conversation synthesis';
$string['credit_action_unknown'] = 'Unknown action';
$string['credit_balance'] = 'Credit Balance';
$string['credit_component_block_dixeo_designer'] = 'Course Designer';
$string['credit_component_block_dixeo_modulegen'] = 'Module Generator';
$string['credit_component_block_dixeo_tutor'] = 'Student Tutor';
$string['credit_component_filter_dixeo_imageeditor'] = 'Image Editor';
$string['credit_component_local_dixeo'] = 'Dixeo Core';
$string['credit_component_local_dixeo_editor'] = 'Content Editor';
$string['credit_component_plagiarism_dixeo'] = 'Assignment UX';
$string['credit_component_unknown'] = 'Unknown';
$string['credit_context_site'] = 'Site';
$string['credit_information'] = 'Credit Information';
$string['credit_moduletype_assign'] = 'Assignment';
$string['credit_moduletype_glossary'] = 'Glossary';
$string['credit_moduletype_h5pactivity'] = 'H5P activity';
$string['credit_moduletype_label'] = 'Label';
$string['credit_moduletype_page'] = 'Page';
$string['credit_moduletype_quiz'] = 'Quiz';
$string['credit_moduletype_simplequiz2'] = 'Simple quiz';
$string['credit_moduletype_slideshow'] = 'Slideshow';
$string['credit_report_apply_filters'] = 'Apply filters';
$string['credit_report_breakdown'] = 'Credits by module';
$string['credit_report_column_action'] = 'Action';
$string['credit_report_column_course'] = 'Course: Activity';
$string['credit_report_column_credits'] = 'Credits';
$string['credit_report_column_date'] = 'Date';
$string['credit_report_column_module'] = 'Component';
$string['credit_report_column_user'] = 'User';
$string['credit_report_filter_action'] = 'Action';
$string['credit_report_filter_component'] = 'Component';
$string['credit_report_filter_course'] = 'Course';
$string['credit_report_filter_course_placeholder'] = 'Search courses…';
$string['credit_report_filter_moduletype'] = 'Activity type';
$string['credit_report_filter_placeholder'] = 'Search or select…';
$string['credit_report_filter_user'] = 'User';
$string['credit_report_filter_user_placeholder'] = 'Search users…';
$string['credit_report_filters'] = 'Filters';
$string['credit_report_histogram'] = 'Credits over time';
$string['credit_report_kpi_courses'] = 'Total courses';
$string['credit_report_kpi_credits'] = 'Total credits';
$string['credit_report_kpi_rows'] = 'Total transactions';
$string['credit_report_kpi_users'] = 'Total users';
$string['credit_report_last_synced'] = 'Last synced: {$a}';
$string['credit_report_link_desc'] = 'Requires the local/dixeo:manage or local/dixeo:viewusage capability at system level. The report and export include site-wide user and course names.';
$string['credit_report_never_synced'] = 'Never synced';
$string['credit_report_next_period'] = 'Next period';
$string['credit_report_no_rows'] = 'No credit usage records found for the selected period and filters.';
$string['credit_report_period'] = 'Time period';
$string['credit_report_prev_period'] = 'Previous period';
$string['credit_report_range_too_long'] = 'Custom date ranges cannot exceed one year.';
$string['credit_report_refresh'] = 'Refresh now';
$string['credit_report_reset_filters'] = 'Reset';
$string['credit_report_summary'] = 'Summary';
$string['credit_report_sync_busy'] = 'Credit usage is being synced. Reload the page in a minute to see the latest data.';
$string['credit_report_sync_done'] = 'Credit usage is synced.';
$string['credit_report_sync_failed'] = 'Credit usage could not be synced. The report shows the data stored on {$a}.';
$string['credit_report_sync_failed_never'] = 'Credit usage could not be synced. No data has been synced yet.';
$string['credit_report_sync_throttled'] = 'Credit usage was synced less than a minute ago.';
$string['credit_report_view_custom'] = 'Custom range';
$string['credit_report_view_month'] = 'Month';
$string['credit_report_view_week'] = 'Week';
$string['credit_usage_report_nav'] = 'Dixeo Credit Usage';
$string['credit_user_unknown'] = 'Unknown';
$string['credits'] = 'credits';
$string['current_balance'] = 'Current Balance';
$string['current_balance_desc'] = 'Your current Dixeo credit balance. Credits are used for AI operations.';
$string['day_fri'] = 'Fri';
$string['day_mon'] = 'Mon';
$string['day_sat'] = 'Sat';
$string['day_sun'] = 'Sun';
$string['day_thu'] = 'Thu';
$string['day_tue'] = 'Tue';
$string['day_wed'] = 'Wed';
$string['description'] = 'Description';
$string['designerstructurevalidate_aggregate_prefix_section'] = 'Section {$a->section}, activity {$a->module}:';
$string['designerstructurevalidate_aggregate_prefix_section_only'] = 'Section {$a->section}:';
$string['designerstructurevalidate_course_summary_too_long'] = 'The course summary is too long (maximum {$a->max} characters).';
$string['designerstructurevalidate_course_title_required'] = 'The course title is a required field.';
$string['designerstructurevalidate_course_title_too_long'] = 'The course title must be at most {$a->max} characters.';
$string['designerstructurevalidate_fill_instructions_too_long'] = 'The instructions sent to the AI are too long (maximum {$a->max} characters).';
$string['designerstructurevalidate_instructions_api_min'] = 'Instructions must be at least {$a->min} characters.';
$string['designerstructurevalidate_invalid_root'] = 'The course structure data is invalid.';
$string['designerstructurevalidate_module_instructions_required'] = 'Instructions for the AI are required (at least {$a->min} characters).';
$string['designerstructurevalidate_module_instructions_too_long'] = 'The instructions are too long (maximum {$a->max} characters).';
$string['designerstructurevalidate_module_invalid'] = 'The module at position {$a->module} in section {$a->section} is invalid.';
$string['designerstructurevalidate_module_summary_placeholder'] = 'Replace the default summary with a real description of what this activity covers.';
$string['designerstructurevalidate_module_summary_too_long'] = 'The activity summary is too long (maximum {$a->max} characters).';
$string['designerstructurevalidate_module_title_placeholder'] = 'Replace the default title "New page" with a real activity name.';
$string['designerstructurevalidate_module_title_required'] = 'The activity title is a required field.';
$string['designerstructurevalidate_module_title_too_long'] = 'The activity title is too long (maximum {$a->max} characters).';
$string['designerstructurevalidate_module_type_not_usable'] = 'The type "{$a->type}" cannot be used on this site (missing plugin or required content library).';
$string['designerstructurevalidate_module_type_required'] = 'The activity type is a required field.';
$string['designerstructurevalidate_modules_not_array'] = 'The modules list in section {$a} is invalid.';
$string['designerstructurevalidate_section_invalid'] = 'Section {$a} in the structure is invalid.';
$string['designerstructurevalidate_section_summary_too_long'] = 'The section summary is too long (maximum {$a->max} characters).';
$string['designerstructurevalidate_section_title_too_long'] = 'The section title is too long (maximum {$a->max} characters).';
$string['designerstructurevalidate_section_too_many_modules'] = 'Section {$a->section} has too many activities (maximum {$a->max}).';
$string['designerstructurevalidate_sections_not_array'] = 'The course structure sections list is invalid.';
$string['designerstructurevalidate_too_many_modules'] = 'The course has too many activities (maximum {$a}).';
$string['designerstructurevalidate_too_many_sections'] = 'The course has too many sections (maximum {$a}).';
$string['disabled_block_course'] = 'This block is not available because Dixeo has been disabled for this course.';
$string['disabled_block_site'] = 'This block is not available because Dixeo has been disabled. You can ask an administrator to enable it.';
$string['dixeo:contentimageedit'] = 'Edit embedded content images with AI';
$string['dixeo:contentimagegenerate'] = 'Generate embedded content images with AI';
$string['dixeo:create'] = 'Create courses using Course Designer';
$string['dixeo:edit'] = 'Edit existing modules using AI';
$string['dixeo:generate'] = 'Generate new modules using AI (page, label, quiz, glossary)';
$string['dixeo:manage'] = 'Manage Dixeo settings and view reports';
$string['dixeo:syncfiles'] = 'Enable, disable, or trigger Dixeo course file synchronisation to the external API';
$string['dixeo:viewtutorusage'] = 'View tutor usage report in courses';
$string['dixeo:viewtutorusagesite'] = 'View site-wide tutor usage report';
$string['dixeo:viewusage'] = 'View site-wide credit usage reports and export data';
$string['dixeo_course_image_unsupported_type'] = 'Unsupported generated image type.';
$string['dixeo_image_generation_disabled'] = 'Image generation is disabled by site settings.';
$string['dixeo_image_job_empty_result'] = 'The image job returned no image data.';
$string['dixeo_image_job_failed'] = 'Image generation failed. Please try again.';
$string['dixeo_image_job_locked'] = 'An image job is already in progress for this image.';
$string['dixeo_image_not_eligible'] = 'This image cannot be edited.';
$string['dixeo_pluginfile_not_found'] = 'Could not read the image file from storage.';
$string['dsl_error'] = 'Module creation failed: {$a}';
$string['editorimageorphaned'] = 'Image removed from editor content before completion';
$string['enabled'] = 'Enable Dixeo';
$string['enabled_help'] = 'Enable or disable Dixeo features globally.';
$string['error:activity_not_available'] = 'The activity type {$a} is not installed or not enabled.';
$string['error:api_url_https_required'] = 'The Dixeo API URL must be an absolute HTTPS address (for example https://api.dixeo.com).';
$string['error:authentication'] = 'Authentication failed. Please check your API key.';
$string['error:busy'] = 'The AI service is busy. Please try again in a few minutes.';
$string['error:consent_loggedinas'] = 'You are logged in as another user. Only that user can accept or withdraw the Dixeo Terms of Use.';
$string['error:consent_not_current'] = 'This was not sent to Dixeo because the current Dixeo Terms of Use are not accepted.';
$string['error:consent_subject_not_current'] = 'This student has not accepted the current Dixeo Terms of Use, so their work cannot be sent to Dixeo.';
$string['error:consentrequired'] = 'Accept the current Dixeo Terms of Use on the course page to continue.';
$string['error:content_rejected'] = 'The prompt was refused by the model. Try rewording it.';
$string['error:content_too_long'] = 'This content is too large to edit with Dixeo AI (maximum {$a}).';
$string['error:dixeo_disabled'] = 'Dixeo is turned off.';
$string['error:generation_incomplete'] = 'Dixeo could not generate a valid quiz from these instructions. Try again, or check the numbers of options and correct answers you asked for. No activity was created.';
$string['error:generation_not_allowed'] = 'The person who requested this activity can no longer generate activities in this course.';
$string['error:image_dimensions'] = 'The image is too large. Each side must be at most {$a->dimension} pixels, and the image at most {$a->megapixels} megapixels.';
$string['error:image_edit_source'] = 'This image cannot be edited with Dixeo AI. It must be a PNG, JPEG or WebP image of at most {$a->size} and {$a->dimension} pixels per side.';
$string['error:instructions_too_long'] = 'Instructions must be {$a} characters or fewer.';
$string['error:job_not_found'] = 'The requested job was not found.';
$string['error:job_quota_exceeded'] = 'You have sent too many requests to Dixeo for this activity recently. Try again later.';
$string['error:module_type_mismatch'] = 'The generated activity type does not match the requested type.';
$string['error:notslideshow'] = 'The course module is not a slideshow activity.';
$string['error:payment_required'] = 'Insufficient credits. Please add credits to continue.';
$string['error:prompt_too_long'] = 'The image description must be {$a} characters or fewer.';
$string['error:scope_unavailable'] = 'This topic is not available. Choose another section or activity.';
$string['error:slidenotinslideshow'] = 'The requested slide does not belong to this slideshow.';
$string['error:tutor_synthesis_busy'] = 'A synthesis is already being requested. Try again in a moment.';
$string['error:tutor_synthesis_unavailable'] = 'This service is not available. Contact your administrator.';
$string['error:unavailable'] = 'The AI service is temporarily unavailable. Please try again later.';
$string['error:unexpected'] = 'Something went wrong. Please try again, or ask your administrator to check the site logs.';
$string['error:validation_failed'] = 'The request is invalid. Check the values and try again.';
$string['error_connection'] = 'The connection to the server was lost. Check your network and try again.';
$string['error_connection_synthesis'] = 'The connection was lost while the synthesis was being requested. It may have been started anyway: reload the page before requesting it again.';
$string['error_unexpected'] = 'Something went wrong. Please try again or contact your administrator.';
$string['event_credit_usage_refreshed'] = 'Credit usage refreshed';
$string['eventcreditreportexported'] = 'Credit usage report exported';
$string['eventcreditreportexporteddesc'] = 'The user with id \'{$a->userid}\' exported the credit usage report (view={$a->view}, format={$a->dataformat}, rows={$a->rowcount}).';
$string['eventcreditreportviewed'] = 'Credit usage report viewed';
$string['eventcreditreportvieweddesc'] = 'The user with id \'{$a->userid}\' viewed the credit usage report (view={$a->view}, rows={$a->rowcount}).';
$string['eventfilesyncdisabled'] = 'Dixeo course file sync disabled';
$string['eventfilesyncdisableddesc'] = 'The user with id \'{$a->userid}\' disabled Dixeo file synchronisation for the course with id \'{$a->courseid}\' (removefiles={$a->removefiles}, remotedelete={$a->remotedeletestatus}).';
$string['eventfilesyncenabled'] = 'Dixeo course file sync enabled';
$string['eventfilesyncenableddesc'] = 'The user with id \'{$a->userid}\' enabled Dixeo file synchronisation for the course with id \'{$a->courseid}\'.';
$string['eventfilesynctriggered'] = 'Dixeo course file sync triggered';
$string['eventfilesynctriggereddesc'] = 'The user with id \'{$a->userid}\' triggered Dixeo file synchronisation for the course with id \'{$a->courseid}\'.';
$string['eventjobcancelled'] = 'Dixeo job cancelled';
$string['eventjobcancelleddesc'] = 'The user with id \'{$a->userid}\' cancelled Dixeo job \'{$a->jobid}\' for the course with id \'{$a->courseid}\'.';
$string['eventprivacyrequestfailed'] = 'Dixeo privacy request failed';
$string['eventprivacyrequestfaileddesc'] = 'A privacy request concerning {$a->component} could not be completed at the Dixeo API for the user with id \'{$a->userid}\' (errorcode=\'{$a->errorcode}\').';
$string['eventsettingupdated'] = 'Dixeo setting updated';
$string['eventsettingupdateddesc'] = 'The user with id \'{$a->userid}\' updated the Dixeo setting \'{$a->component}/{$a->name}\' in the context with id \'{$a->contextid}\'.';
$string['eventtutorusagereportexported'] = 'Tutor usage report exported';
$string['eventtutorusagereportexporteddesc'] = 'User {$a->userid} exported the tutor usage report (level: {$a->level}, view: {$a->view}, format: {$a->dataformat}, rows: {$a->rowcount}).';
$string['eventtutorusagereportviewed'] = 'Tutor usage report viewed';
$string['eventtutorusagereportvieweddesc'] = 'User {$a->userid} viewed the tutor usage report (level: {$a->level}, view: {$a->view}, rows: {$a->rowcount}).';
$string['feedback_correct'] = 'Well done, you got this one right. Keep it up!';
$string['feedback_incorrect'] = 'Not quite this time. Reviewing the topic will help you improve.';
$string['feedback_partial'] = 'You\'re on the right track. Review the material and you\'ll get there.';
$string['file_synchronization'] = 'File Synchronization';
$string['files'] = 'files';
$string['filesync_disable_remove'] = 'Turn off & clear sync data';
$string['filesync_enable'] = 'Enable sync';
$string['filesync_enabled'] = 'File sync';
$string['filesync_enabled_default'] = 'File sync for new courses';
$string['filesync_enabled_default_help'] = 'Enables file sync for new courses (existing courses are unaffected). Course Designer must sync files during course generation; if this setting is off, automatic sync is paused once the course is ready.';
$string['filesync_enabled_help'] = 'Turn file sync on or pause it for this course. Pausing keeps files that are already synced.';
$string['filesync_failed'] = 'File sync failed: {$a}';
$string['filesync_file_empty'] = 'This file is empty and was not synchronized.';
$string['filesync_file_error'] = 'This file could not be synchronized.';
$string['filesync_file_notext'] = 'This file contains no readable text and was not synchronized.';
$string['filesync_file_notext_pdf'] = 'This PDF contains only images and no readable text, so it was not synchronized.';
$string['filesync_file_retry'] = 'This file could not be sent to Dixeo. It will be sent again at a later sync.';
$string['filesync_file_too_large'] = 'This file is larger than 20 MB and was not synchronized.';
$string['filesync_file_unmanaged'] = 'This file is not synchronized.';
$string['filesync_file_unsupported'] = 'This file type is not synchronized. Dixeo syncs PDF, DOCX, TXT, and PPTX files.';
$string['filesync_files_count'] = '{$a} files synced';
$string['filesync_files_count_partial'] = 'Files synced: {$a->synced}, left out: {$a->skipped}';
$string['filesync_pause'] = 'Pause sync';
$string['filesync_pending_deletion'] = 'Remote file deletion is still pending for this course';
$string['filesync_pill'] = 'Status pill location';
$string['filesync_pill_coursetitle'] = 'Course title';
$string['filesync_pill_footer'] = 'Page footer';
$string['filesync_pill_help'] = 'Where the Dixeo status pill is shown on a course page.';
$string['filesync_pill_hidden'] = 'Hidden';
$string['filesync_progress'] = '{$a}% complete';
$string['filesync_resync'] = 'Sync now';
$string['filesync_status_disabled'] = 'Sync disabled';
$string['filesync_status_error'] = 'Sync error';
$string['filesync_status_none'] = 'No files synced';
$string['filesync_status_outdated'] = 'Content changed, sync needed';
$string['filesync_status_partial'] = 'Files synchronized, some files left out';
$string['filesync_status_paused'] = 'Sync paused';
$string['filesync_status_pending_deletion'] = 'Remote file deletion pending';
$string['filesync_status_synchronized'] = 'Files synchronized';
$string['filesync_status_syncing'] = 'Syncing files...';
$string['filesync_timeout'] = 'File sync timed out before course files were indexed';
$string['filesync_title'] = 'Dixeo File Sync';
$string['filesync_uptodate'] = 'Course already up to date';
$string['generation_language'] = 'Generation language';
$string['generation_language_desc'] = 'Language used for quizzes and lessons the tutor generates. Defaults to your preferred language.';
$string['generation_output_language'] = 'LANGUAGE: Generate all learner-facing content (questions, answers, lesson text, and titles) in {$a->language}.';
$string['image_generation'] = 'Image generation';
$string['image_generation_content_mode'] = 'Content images';
$string['image_generation_content_mode_disabled'] = 'Disabled';
$string['image_generation_content_mode_generate'] = 'Generate';
$string['image_generation_content_mode_generate_edit'] = 'Generate and Edit';
$string['image_generation_content_mode_help'] = 'Controls AI image actions for images in activity content, such as Pages and Books.';
$string['image_generation_course_mode'] = 'Course images';
$string['image_generation_course_mode_disabled'] = 'Disabled';
$string['image_generation_course_mode_generate'] = 'Generate';
$string['image_generation_course_mode_generate_edit'] = 'Generate and Edit';
$string['image_generation_course_mode_help'] = 'Controls AI image actions for the course overview image.';
$string['image_generation_mode_disabled'] = 'Disabled';
$string['image_generation_mode_generate'] = 'Generate';
$string['image_generation_mode_generate_edit'] = 'Generate and Edit';
$string['image_generation_section_mode'] = 'Section images';
$string['image_generation_section_mode_disabled'] = 'Disabled';
$string['image_generation_section_mode_generate'] = 'Generate';
$string['image_generation_section_mode_generate_edit'] = 'Generate and Edit';
$string['image_generation_section_mode_help'] = 'Controls AI image actions for chapter/section images.';
$string['last_sync'] = 'Last sync';
$string['messageprovider:privacyfailure'] = 'Dixeo privacy request failures';
$string['namespace'] = 'Namespace';
$string['namespace_desc'] = 'Only needed when multiple Moodle sites share the same API key. Each site should use a different namespace (e.g., "production", "staging", "site1") to keep their data separate. Leave as "default" if this is the only site using this API key.';
$string['overview'] = 'Dixeo Overview';
$string['pagination'] = 'Page navigation';
$string['period'] = 'Period';
$string['pluginname'] = 'Dixeo AI';
$string['practice_quiz_default_title'] = 'Practice quiz';
$string['practice_quiz_difficulty_easy'] = 'easy (basic recall, straightforward concepts, suitable for beginners)';
$string['practice_quiz_difficulty_hard'] = 'hard (challenging application, analysis, or synthesis of advanced concepts)';
$string['practice_quiz_difficulty_medium'] = 'medium (moderate depth requiring understanding beyond simple recall)';
$string['practice_quiz_error_invalid_result'] = 'Invalid job result.';
$string['practice_quiz_error_job_not_completed'] = 'Job is not completed. Status: {$a->status}';
$string['practice_quiz_error_no_questions'] = 'No questions in job result.';
$string['practice_quiz_error_wrong_module_type'] = 'Job is not a simplequiz2 generation.';
$string['practice_quiz_instructions'] = 'Generate a practice quiz for {$a->scopedescription}.

MANDATORY REQUIREMENTS — you MUST follow these exactly:
1. QUESTION COUNT: The "questions" array MUST contain exactly {$a->count} questions. Do not output {$a->count} minus one, {$a->count} plus one, or any other number — exactly {$a->count}.
2. DIFFICULTY LEVEL: Every question MUST be at {$a->difficultylabel} difficulty.
3. FORMAT: Each question MUST be multiple-choice with 3 or 4 answer options and exactly one correct answer.

Before finishing, verify the questions array length equals {$a->count} and that all questions match the {$a->difficulty} difficulty level.
Focus on the provided course context.';
$string['practice_quiz_scope_activity_description'] = 'the activity "{$a->name}"';
$string['practice_quiz_scope_course_description'] = 'the entire course "{$a->name}"';
$string['practice_quiz_scope_section_description'] = 'the section "{$a->name}"';
$string['preferences_delete_conversation'] = 'Delete Tutor conversation';
$string['preferences_delete_conversation_desc'] = 'This deletes your tutor conversation in the current course only. Conversations in other courses are left unchanged.';
$string['preferences_link'] = 'Dixeo preferences';
$string['privacy:metadata:consent'] = 'Records of Terms of Use acceptance, including the user, the time, and the notice they were shown.';
$string['privacy:metadata:consent:action'] = 'Whether the user granted or withdrew acceptance.';
$string['privacy:metadata:consent:documentid'] = 'The stored notice this decision refers to.';
$string['privacy:metadata:consent:timecreated'] = 'When the user granted or withdrew.';
$string['privacy:metadata:consent:userid'] = 'The user the record belongs to.';
$string['privacy:metadata:course_ai'] = 'Per-course AI file synchronisation configuration and status.';
$string['privacy:metadata:course_ai:courseid'] = 'The course this synchronisation configuration belongs to.';
$string['privacy:metadata:course_ai:disabledat'] = 'The time when file synchronisation was disabled.';
$string['privacy:metadata:course_ai:disabledby'] = 'The user who disabled file synchronisation for the course.';
$string['privacy:metadata:course_ai:enabled'] = 'Whether file synchronisation is enabled for the course.';
$string['privacy:metadata:course_ai:enabledat'] = 'The time when file synchronisation was enabled.';
$string['privacy:metadata:course_ai:enabledby'] = 'The user who enabled file synchronisation for the course.';
$string['privacy:metadata:course_ai:errormessage'] = 'The last synchronisation error message, if any.';
$string['privacy:metadata:course_ai:syncstatus'] = 'The current synchronisation status.';
$string['privacy:metadata:course_ai:timecreated'] = 'The time when the synchronisation record was created.';
$string['privacy:metadata:course_ai:timemodified'] = 'The time when the synchronisation record was last modified.';
$string['privacy:metadata:credit_usage'] = 'Synced Dixeo credit usage records enriched with Moodle context.';
$string['privacy:metadata:credit_usage:amount'] = 'The signed transaction amount.';
$string['privacy:metadata:credit_usage:cmid'] = 'The course module id when known.';
$string['privacy:metadata:credit_usage:component'] = 'The originating Dixeo component.';
$string['privacy:metadata:credit_usage:contextid'] = 'The Moodle context when known.';
$string['privacy:metadata:credit_usage:courseid'] = 'The course when known.';
$string['privacy:metadata:credit_usage:credits'] = 'The normalized credit usage amount.';
$string['privacy:metadata:credit_usage:description'] = 'The API transaction description.';
$string['privacy:metadata:credit_usage:jobid'] = 'The remote Dixeo job identifier when available.';
$string['privacy:metadata:credit_usage:jobtype'] = 'The API job type when available.';
$string['privacy:metadata:credit_usage:moduletype'] = 'The Moodle activity type when available.';
$string['privacy:metadata:credit_usage:operation'] = 'The local operation fallback.';
$string['privacy:metadata:credit_usage:timecreated'] = 'The transaction timestamp.';
$string['privacy:metadata:credit_usage:timesynced'] = 'When the row was last synced.';
$string['privacy:metadata:credit_usage:transactionid'] = 'The remote Dixeo transaction identifier.';
$string['privacy:metadata:credit_usage:type'] = 'The transaction type.';
$string['privacy:metadata:credit_usage:userid'] = 'The initiating user when known.';
$string['privacy:metadata:external:context'] = 'Course, section or module context provided for generation or editing.';
$string['privacy:metadata:external:courseid'] = 'The Moodle course ID associated with the request.';
$string['privacy:metadata:external:description'] = 'Human-readable description of a course structure template stored on the Dixeo API.';
$string['privacy:metadata:external:files'] = 'Course files, extracted SCORM text, and related file manifests uploaded for synchronisation or retrieval-augmented generation.';
$string['privacy:metadata:external:images'] = 'Source images (for example course or section images) sent when requesting an AI image edit.';
$string['privacy:metadata:external:instructions'] = 'Instructions or prompts used to guide AI processing.';
$string['privacy:metadata:external:message'] = 'Tutor or user messages submitted for AI processing.';
$string['privacy:metadata:external:moduletype'] = 'The activity module type requested for generation.';
$string['privacy:metadata:external:name'] = 'Display name of a course structure template stored on the Dixeo API.';
$string['privacy:metadata:external:namespace'] = 'The site namespace used to separate data for this Moodle instance on the Dixeo API.';
$string['privacy:metadata:external:pagecontext'] = 'Visible page text or context sent with tutor messages to ground the AI response.';
$string['privacy:metadata:external:summary'] = 'Course or section summary text used as input for image generation.';
$string['privacy:metadata:external:templatedefinition'] = 'Structured definition of a course template (sections and activity slots) sent to or stored on the Dixeo API.';
$string['privacy:metadata:external:templateid'] = 'Identifier of a course structure template used when generating a course outline.';
$string['privacy:metadata:external:title'] = 'Course or section title used as input for image generation.';
$string['privacy:metadata:external:userid'] = 'The Moodle user ID associated with the request (for example tutor conversations).';
$string['privacy:metadata:externalpurpose'] = 'Data is sent to the Dixeo AI API to provide content generation, tutoring, image generation, credit reporting and course file synchronisation. Remote retention and deletion are managed by Dixeo according to the institutional contract; this plugin cannot delete remote copies through Moodle privacy workflows.';
$string['privacy:metadata:image_job'] = 'Async image generation and editing jobs for course content and structure.';
$string['privacy:metadata:image_job:courseid'] = 'The course the image job belongs to.';
$string['privacy:metadata:image_job:errormessage'] = 'The failure code or message when the image job failed.';
$string['privacy:metadata:image_job:jobid'] = 'The remote Dixeo job identifier.';
$string['privacy:metadata:image_job:prompt'] = 'The image generation or edit prompt.';
$string['privacy:metadata:image_job:status'] = 'The current status of the image job.';
$string['privacy:metadata:image_job:timecreated'] = 'The time when the image job record was created.';
$string['privacy:metadata:image_job:timemodified'] = 'The time when the image job record was last modified.';
$string['privacy:metadata:image_job:userid'] = 'The user who started the image job.';
$string['privacy:metadata:jobs'] = 'Local records linking remote Dixeo AI jobs to Moodle courses and users.';
$string['privacy:metadata:jobs:accessmode'] = 'Whether the job is initiator-scoped or course-shared for access control.';
$string['privacy:metadata:jobs:cmid'] = 'The course module id when known.';
$string['privacy:metadata:jobs:component'] = 'The originating Dixeo component for the job.';
$string['privacy:metadata:jobs:contextid'] = 'The Moodle context when known.';
$string['privacy:metadata:jobs:courseid'] = 'The course the job is bound to.';
$string['privacy:metadata:jobs:jobid'] = 'The remote Dixeo job identifier.';
$string['privacy:metadata:jobs:moduletype'] = 'The Moodle activity type when known.';
$string['privacy:metadata:jobs:namespace'] = 'The Dixeo API namespace used for the job.';
$string['privacy:metadata:jobs:operation'] = 'The logical operation type for the job.';
$string['privacy:metadata:jobs:timecreated'] = 'The time when the local job binding was created.';
$string['privacy:metadata:jobs:userid'] = 'The user who initiated the job.';
$string['privacy:metadata:preference:generation_language'] = 'The language chosen for quizzes and lessons generated by the tutor.';
$string['privacy:metadata:tutor_synthesis'] = 'Course-level synthesis of student tutor conversations. The text is an aggregate and is not linked to one student.';
$string['privacy:metadata:tutor_synthesis:courseid'] = 'The course the synthesis belongs to';
$string['privacy:metadata:tutor_synthesis:status'] = 'Whether the synthesis is pending, ready, or failed';
$string['privacy:metadata:tutor_synthesis:timecreated'] = 'When the synthesis was requested';
$string['privacy:metadata:tutor_synthesis:userid'] = 'The teacher who requested the synthesis';
$string['privacy:metadata:tutor_usage_daily'] = 'Daily tutor usage totals per course and user';
$string['privacy:metadata:tutor_usage_daily:courseid'] = 'The course id';
$string['privacy:metadata:tutor_usage_daily:daystart'] = 'The day the rollup covers';
$string['privacy:metadata:tutor_usage_daily:lastactive'] = 'Last activity timestamp';
$string['privacy:metadata:tutor_usage_daily:lessoncreated'] = 'Teach lessons created';
$string['privacy:metadata:tutor_usage_daily:messages'] = 'Message count for the day';
$string['privacy:metadata:tutor_usage_daily:msgguide'] = 'Messages sent in guide mode';
$string['privacy:metadata:tutor_usage_daily:msgnormal'] = 'Messages sent in normal mode';
$string['privacy:metadata:tutor_usage_daily:msgquiz'] = 'Messages sent in quiz mode';
$string['privacy:metadata:tutor_usage_daily:msgteach'] = 'Messages sent in teach mode';
$string['privacy:metadata:tutor_usage_daily:quizcreated'] = 'Practice quizzes created';
$string['privacy:metadata:tutor_usage_daily:slot'] = 'Messages sent in a three-hour slot of the day';
$string['privacy:metadata:tutor_usage_daily:userid'] = 'The user id';
$string['privacy:metadata:tutor_usage_event'] = 'Tutor usage events';
$string['privacy:metadata:tutor_usage_event:cmid'] = 'The course module id when known';
$string['privacy:metadata:tutor_usage_event:courseid'] = 'The course where the event occurred';
$string['privacy:metadata:tutor_usage_event:eventtype'] = 'The type of tutor usage event';
$string['privacy:metadata:tutor_usage_event:mode'] = 'The tutor interaction mode';
$string['privacy:metadata:tutor_usage_event:timecreated'] = 'When the event was recorded';
$string['privacy:metadata:tutor_usage_event:userid'] = 'The user who triggered the tutor event';
$string['privacy:metadata:tutor_usage_open'] = 'Open tutor sessions';
$string['privacy:metadata:tutor_usage_open:courseid'] = 'The course id';
$string['privacy:metadata:tutor_usage_open:lastmessage'] = 'Last message timestamp';
$string['privacy:metadata:tutor_usage_open:messagecount'] = 'Messages so far in the session';
$string['privacy:metadata:tutor_usage_open:timestart'] = 'Session start time';
$string['privacy:metadata:tutor_usage_open:userid'] = 'The user id';
$string['privacy:metadata:tutor_usage_session'] = 'Closed tutor usage sessions';
$string['privacy:metadata:tutor_usage_session:courseid'] = 'The course id';
$string['privacy:metadata:tutor_usage_session:duration'] = 'Session duration in seconds';
$string['privacy:metadata:tutor_usage_session:messagecount'] = 'Messages in the session';
$string['privacy:metadata:tutor_usage_session:timeend'] = 'Session end time';
$string['privacy:metadata:tutor_usage_session:timestart'] = 'Session start time';
$string['privacy:metadata:tutor_usage_session:userid'] = 'The user id';
$string['privacy:path:consent'] = 'Terms and privacy choices';
$string['privacy:path:conversation'] = 'Tutor conversation';
$string['privacy:path:course_ai'] = 'Course AI synchronisation';
$string['privacy:path:credit_usage'] = 'Credit usage';
$string['privacy:path:image_jobs'] = 'Dixeo image jobs';
$string['privacy:path:jobs'] = 'Dixeo AI jobs';
$string['privacy:path:tutor_synthesis'] = 'Student conversation synthesis';
$string['privacy:path:tutor_usage'] = 'Tutor usage analytics';
$string['privacyfailure_body_abandoned'] = 'A queued erasure of {$a->component} data at Dixeo for {$a->user} failed on its last attempt and will not be retried. Fix the Dixeo API connection or key, then run the data deletion request again.';
$string['privacyfailure_body_nokey'] = 'The {$a->component} privacy request for {$a->user} could not be completed: data was sent to the Dixeo API from this site, but the Dixeo API key is no longer configured. Restore the key, then run the request again. Queued erasures are retried automatically.';
$string['privacyfailure_body_unreachable'] = 'The {$a->component} privacy request for {$a->user} could not be completed: the Dixeo API was unreachable. Run the request again once the API is back.';
$string['privacyfailure_everyone'] = 'all users';
$string['privacyfailure_subject'] = 'Dixeo privacy request not completed';
$string['recent_transactions'] = 'Transaction History';
$string['settings_badge_customised'] = 'Customised';
$string['settings_badge_dixeo'] = 'Dixeo default';
$string['settings_badge_site'] = 'Site default';
$string['settings_button'] = 'Settings';
$string['settings_category'] = 'Dixeo';
$string['settings_category_designer'] = 'Course designer';
$string['settings_category_dixeo_core'] = 'Dixeo';
$string['settings_category_dixeo_designer'] = 'Course Designer';
$string['settings_category_dixeo_tutor'] = 'Student Tutor';
$string['settings_category_filesync'] = 'File Sync';
$string['settings_category_imagegeneration'] = 'Image generation';
$string['settings_category_tutor'] = 'Tutor';
$string['settings_column_activity'] = 'Assignment';
$string['settings_column_course'] = 'Course';
$string['settings_column_dixeo'] = 'Dixeo';
$string['settings_column_setting'] = 'Setting';
$string['settings_column_site'] = 'Site default';
$string['settings_group_feature'] = 'Feature';
$string['settings_group_plugin'] = 'Plugin';
$string['settings_grouping'] = 'Group by';
$string['settings_modal_advanced'] = 'Advanced';
$string['settings_modal_all_features'] = 'All features';
$string['settings_modal_all_plugins'] = 'All plugins';
$string['settings_modal_breadcrumb'] = 'Site / Dixeo / Course: {$a}';
$string['settings_modal_breadcrumb_activity'] = 'Site / Dixeo / Course: {$a->course} / Assignment: {$a->activity}';
$string['settings_modal_categories'] = 'Categories';
$string['settings_modal_count'] = '{$a} settings';
$string['settings_modal_customised'] = 'Customised only';
$string['settings_modal_empty'] = 'Clear the search, turn off Customised only, or pick another area.';
$string['settings_modal_error'] = 'Dixeo settings could not be loaded.';
$string['settings_modal_loading'] = 'Loading settings';
$string['settings_modal_preferences'] = 'My preferences';
$string['settings_modal_save_course'] = 'Save the course before loading its Dixeo settings.';
$string['settings_modal_save_error'] = 'Dixeo settings could not be saved.';
$string['settings_modal_saving'] = 'Saving changes...';
$string['settings_modal_search'] = 'Search settings';
$string['settings_modal_search_placeholder'] = 'Search by name, key or plugin';
$string['settings_modal_status'] = 'Status';
$string['settings_modal_title'] = 'Dixeo settings';
$string['settings_modal_unsaved_close'] = 'Close without saving';
$string['settings_modal_unsaved_confirm'] = 'Close without saving these changes?';
$string['settings_modal_unsaved_count'] = '{$a} unsaved changes';
$string['settings_modal_unsaved_none'] = 'No unsaved changes';
$string['settings_modal_unsaved_title'] = 'Unsaved changes';
$string['settings_number_range'] = 'Enter a whole number from {$a->min} to {$a->max}.';
$string['settings_readonly'] = 'This setting cannot be changed';
$string['settings_revert'] = 'Revert changes to {$a}';
$string['settings_value_empty'] = 'empty';
$string['settings_value_off'] = 'Off';
$string['settings_value_on'] = 'On';
$string['sitesettings_conn_https'] = 'The URL must start with https://';
$string['sitesettings_conn_intro'] = 'Get your URL and API key from the Dixeo dashboard.';
$string['sitesettings_conn_key'] = 'API key';
$string['sitesettings_conn_namespace'] = 'Namespace';
$string['sitesettings_conn_namespace_hint'] = 'Leave as "default" unless several Moodle sites share this API key. Then give each site its own, e.g. "production" or "staging".';
$string['sitesettings_conn_nokey'] = 'Enter your API key.';
$string['sitesettings_conn_ok'] = 'Connected';
$string['sitesettings_conn_ok_credits'] = '{$a} credits left';
$string['sitesettings_conn_optional'] = '(optional)';
$string['sitesettings_conn_rejected'] = 'Dixeo didn\'t accept this key.';
$string['sitesettings_conn_rejected_desc'] = 'Check your key and try again.';
$string['sitesettings_conn_testsave'] = 'Test and save';
$string['sitesettings_conn_title'] = 'Connect to Dixeo';
$string['sitesettings_conn_unreachable'] = 'Dixeo didn\'t answer at this URL.';
$string['sitesettings_conn_unreachable_desc'] = 'Check the URL and try again.';
$string['sitesettings_conn_url'] = 'Dixeo URL';
$string['sitesettings_conn_url_hint'] = 'Must start with https://';
$string['sitesettings_conn_warning'] = '<strong>Changing the connection moves this site to a separate space in Dixeo.</strong> When you test and save:';
$string['sitesettings_conn_warning_file'] = 'Course files are sent again in the course that syncs them. The tutor and generators can\'t use those files until they finish.';
$string['sitesettings_conn_warning_files'] = 'Course files are sent again in the {$a} courses that sync them. The tutor and generators can\'t use those files until they finish.';
$string['sitesettings_conn_warning_kept'] = 'Everything stored under "{$a}" stays in Dixeo, but this site can\'t reach it.';
$string['sitesettings_conn_warning_tutor'] = 'Students\' tutor conversations from "{$a}" no longer show.';
$string['sitesettings_connect'] = 'Connect';
$string['sitesettings_connected'] = 'Connected';
$string['sitesettings_connectfirst'] = 'Connect to Dixeo first.';
$string['sitesettings_credits'] = 'Credits left';
$string['sitesettings_creditsunavailable'] = 'Unavailable';
$string['sitesettings_discard'] = 'Discard';
$string['sitesettings_features'] = 'Dixeo features';
$string['sitesettings_features_desc'] = 'Off stops every Dixeo feature on the site.';
$string['sitesettings_global'] = 'Global settings';
$string['sitesettings_global_desc'] = 'Applies to all courses where Dixeo is enabled.';
$string['sitesettings_global_filesync'] = 'File Sync';
$string['sitesettings_global_image_content'] = 'Content images';
$string['sitesettings_global_image_content_desc'] = 'Images inside pages, books and other activities.';
$string['sitesettings_global_image_course'] = 'Course image';
$string['sitesettings_global_image_course_desc'] = 'The image displayed on the course card.';
$string['sitesettings_global_image_generate'] = 'Generate';
$string['sitesettings_global_image_generate_edit'] = 'Generate and edit';
$string['sitesettings_global_image_none'] = 'None';
$string['sitesettings_global_image_section'] = 'Section images';
$string['sitesettings_global_image_section_desc'] = 'Images displayed on the section tile or card (requires a compatible course format).';
$string['sitesettings_global_images'] = 'Images';
$string['sitesettings_global_live'] = 'Live';
$string['sitesettings_global_pill'] = 'Pill location';
$string['sitesettings_global_pill_coursetitle'] = 'By the title';
$string['sitesettings_global_pill_desc'] = 'Shows teachers whether the course\'s files are synced, and opens the course settings.';
$string['sitesettings_global_pill_footer'] = 'In the footer';
$string['sitesettings_global_pill_hidden'] = 'Hidden';
$string['sitesettings_global_tutor'] = 'Tutor';
$string['sitesettings_global_tutor_hide'] = 'Hide the tutor on';
$string['sitesettings_global_tutor_hide_add'] = 'Add an activity type';
$string['sitesettings_global_tutor_hide_desc'] = 'Do not display the tutor on these activity types.';
$string['sitesettings_global_tutor_opens'] = 'Where the tutor opens';
$string['sitesettings_global_tutor_opens_desc'] = 'As a popup or in a side panel.';
$string['sitesettings_global_tutor_opens_drawer'] = 'Side panel';
$string['sitesettings_global_tutor_opens_popup'] = 'Popup';
$string['sitesettings_heading'] = 'Dixeo';
$string['sitesettings_manage'] = 'Manage';
$string['sitesettings_nocredits'] = 'No credits left';
$string['sitesettings_nocredits_desc'] = 'Dixeo features are paused on this site until credits are added. Teachers only see that Dixeo is paused.';
$string['sitesettings_notconnected'] = 'Not connected';
$string['sitesettings_notconnected_desc'] = 'Enter your URL and API key to start using Dixeo and all its features.';
$string['sitesettings_pending_many'] = '<b>{$a} changes</b> waiting to be saved';
$string['sitesettings_pending_one'] = '<b>1 change</b> waiting to be saved';
$string['sitesettings_viewusage'] = 'View credit usage report';
$string['state_active'] = 'Active';
$string['state_frozen'] = 'Frozen';
$string['state_suspended'] = 'Suspended';
$string['task_aggregate_tutor_usage'] = 'Build Dixeo tutor usage statistics';
$string['task_cleanup_image_jobs'] = 'Clean up Dixeo image job records';
$string['task_cleanup_settings'] = 'Clean up stored Dixeo settings';
$string['task_erase_tutor_conversations'] = 'Erase tutor conversations at Dixeo';
$string['task_poll_image'] = 'Poll Dixeo image job';
$string['task_poll_image_generation'] = 'Poll Dixeo image generation job';
$string['task_process_file_sync'] = 'Process Dixeo file synchronization';
$string['task_process_remote_file_deletion'] = 'Retry Dixeo remote file deletion';
$string['task_sync_credit_usage'] = 'Sync Dixeo credit usage';
$string['teach_lesson_default_title'] = 'Custom lesson';
$string['teach_lesson_error_invalid_result'] = 'Invalid job result.';
$string['teach_lesson_error_job_not_completed'] = 'Job is not completed. Status: {$a->status}';
$string['teach_lesson_error_no_content'] = 'No content in job result.';
$string['teach_lesson_error_wrong_module_type'] = 'Job is not a page generation.';
$string['teach_lesson_instructions'] = 'Generate a custom Page module lesson for {$a->scopedescription}.

The learner has asked:
"{$a->learnerrequest}"

MANDATORY REQUIREMENTS — you MUST follow these exactly:
1. MODULE TYPE: Output a Page module with a clear, descriptive name, a brief introductory summary (intro), and rich main content (content).
2. STRUCTURE: Organize the lesson with clear headings and logical sections. Use examples where helpful.
3. LEARNER REQUEST: Address the learner\'s request directly — go deeper into the subject or explain it in simpler terms as they asked.
4. ALIGNMENT: Base the lesson on the provided course context. Do not invent facts that contradict the source material.
5. TEXT ONLY: Produce text only. Do not include images, illustrations, <img> tags, or [img-gen ...] placeholders. Custom lessons do not process image placeholders.

Before finishing, verify the content field is substantive, text-only, and directly responds to the learner\'s request.';
$string['total_used'] = 'Total Used';
$string['tutor_usage_duration_days'] = '{$a->days}d {$a->hours}h {$a->minutes}m';
$string['tutor_usage_duration_hours'] = '{$a->hours}h {$a->minutes}m';
$string['tutor_usage_duration_minutes'] = '{$a} min';
$string['tutor_usage_duration_seconds'] = '{$a}s';
$string['tutor_usage_mode_guide'] = 'Guide';
$string['tutor_usage_mode_normal'] = 'Standard';
$string['tutor_usage_mode_quiz'] = 'Quiz';
$string['tutor_usage_mode_teach'] = 'Teach';
$string['tutor_usage_report_breadcrumb'] = 'Report navigation';
$string['tutor_usage_report_cell_tooltip_adoption'] = '{$a->active} out of {$a->total} users';
$string['tutor_usage_report_change_since_month'] = 'since last month';
$string['tutor_usage_report_change_since_week'] = 'since last week';
$string['tutor_usage_report_column_guide'] = 'Guide';
$string['tutor_usage_report_column_lastactive'] = 'Last active';
$string['tutor_usage_report_column_messages'] = 'Messages';
$string['tutor_usage_report_column_moduletype'] = 'Activity type';
$string['tutor_usage_report_column_name'] = 'Name';
$string['tutor_usage_report_column_quiz'] = 'Quiz';
$string['tutor_usage_report_column_standard'] = 'Standard';
$string['tutor_usage_report_column_teach'] = 'Teach';
$string['tutor_usage_report_course_page'] = 'Course page';
$string['tutor_usage_report_filter_roles'] = 'Users';
$string['tutor_usage_report_heatmap'] = 'Activity heatmap';
$string['tutor_usage_report_heatmap_info'] = 'Total number of messages sent in each three-hour time slot, by day of the week.';
$string['tutor_usage_report_kpi_adoption'] = 'Adoption';
$string['tutor_usage_report_kpi_adoption_info'] = 'Share of the users in scope who used the tutor at least once during the period.';
$string['tutor_usage_report_kpi_adoption_secondary'] = '{$a->active} active / {$a->inactive} inactive / {$a->total} total';
$string['tutor_usage_report_kpi_duration'] = 'Duration';
$string['tutor_usage_report_kpi_duration_info'] = 'Total time spent interacting with the tutor during the period.';
$string['tutor_usage_report_kpi_duration_secondary'] = 'Median {$a->median} / Average {$a->average}';
$string['tutor_usage_report_kpi_engagement'] = 'Engagement';
$string['tutor_usage_report_kpi_engagement_info'] = 'The total of the number of days that users interacted with the tutor during the period';
$string['tutor_usage_report_kpi_engagement_info_user'] = 'Number of distinct days this user used the tutor during the period.';
$string['tutor_usage_report_kpi_engagement_secondary'] = 'Last active: {$a}';
$string['tutor_usage_report_kpi_engagement_secondary_aggregate'] = 'Median {$a->median} / Average {$a->average} active days per active user';
$string['tutor_usage_report_kpi_engagement_value'] = '{$a} days';
$string['tutor_usage_report_kpi_messages'] = 'Messages';
$string['tutor_usage_report_kpi_messages_info'] = 'Total number of messages sent to the tutor during the period.';
$string['tutor_usage_report_kpi_messages_secondary'] = 'Median {$a->median} / Average {$a->average}';
$string['tutor_usage_report_kpi_mode_desc_lesson'] = 'lessons created';
$string['tutor_usage_report_kpi_mode_desc_messages'] = 'messages sent';
$string['tutor_usage_report_kpi_mode_desc_quiz'] = 'quizzes submitted';
$string['tutor_usage_report_kpi_mode_info_guide'] = 'Messages sent in Guide mode, where the tutor leads the learner to the answer instead of giving it.';
$string['tutor_usage_report_kpi_mode_info_normal'] = 'Messages sent in Standard mode, where the tutor answers questions directly.';
$string['tutor_usage_report_kpi_mode_info_quiz'] = 'Messages sent in Quiz mode, quiz results are submitted to the tutor for analysis.';
$string['tutor_usage_report_kpi_mode_info_teach'] = 'Messages sent in Teach mode, the generated lessons become part of the conversation.';
$string['tutor_usage_report_kpi_mode_secondary_quiz'] = 'Quizzes created: {$a}';
$string['tutor_usage_report_kpi_sessions'] = 'Sessions';
$string['tutor_usage_report_kpi_sessions_info'] = 'Number of tutor sessions. A session starts with the first message and closes after {$a} without a new one.';
$string['tutor_usage_report_kpi_sessions_secondary'] = 'Median {$a->median} / Average {$a->average}';
$string['tutor_usage_report_level_site'] = 'All courses';
$string['tutor_usage_report_nav'] = 'Dixeo Tutor Usage';
$string['tutor_usage_report_next_period'] = 'Next period';
$string['tutor_usage_report_no_courses'] = 'No course has tutor activity in this period.';
$string['tutor_usage_report_no_rows'] = 'No tutor usage records found for the selected period and filters.';
$string['tutor_usage_report_performance'] = 'Performance';
$string['tutor_usage_report_performance_activities'] = 'Graded activities';
$string['tutor_usage_report_performance_axis_grade'] = 'Grade (%)';
$string['tutor_usage_report_performance_axis_usage'] = 'Messages (all time)';
$string['tutor_usage_report_performance_column_average'] = 'Average grade';
$string['tutor_usage_report_performance_column_user_vs_average'] = 'User / average';
$string['tutor_usage_report_performance_course_total'] = 'Course total';
$string['tutor_usage_report_performance_mean_grade'] = 'Average grade';
$string['tutor_usage_report_performance_mean_usage'] = 'Average usage';
$string['tutor_usage_report_performance_na'] = '—';
$string['tutor_usage_report_performance_scatter'] = 'Usage vs grade';
$string['tutor_usage_report_performance_scatter_empty'] = 'No graded students to plot yet.';
$string['tutor_usage_report_performance_user_vs_average'] = '{$a->user} / {$a->average}';
$string['tutor_usage_report_period'] = 'Time period';
$string['tutor_usage_report_prev_period'] = 'Previous period';
$string['tutor_usage_report_range_too_long'] = 'Custom date ranges cannot exceed six months.';
$string['tutor_usage_report_rolescope_all'] = 'All';
$string['tutor_usage_report_rolescope_students'] = 'Students';
$string['tutor_usage_report_rolescope_teachers'] = 'Teachers';
$string['tutor_usage_report_stacked_bar'] = 'Messages by mode over time';
$string['tutor_usage_report_summary'] = 'Summary';
$string['tutor_usage_report_synthesis_button'] = 'Generate the synthesis';
$string['tutor_usage_report_synthesis_coverage'] = '{$a->students} / {$a->enrolled} enrolled students used the tutor';
$string['tutor_usage_report_synthesis_coverage_low'] = 'Fewer than half of the enrolled students used the tutor, so the synthesis may not represent the group.';
$string['tutor_usage_report_synthesis_coverage_students'] = '{$a} students used the tutor';
$string['tutor_usage_report_synthesis_failed'] = 'The synthesis could not be generated.';
$string['tutor_usage_report_synthesis_generate_period'] = 'Generate for this period';
$string['tutor_usage_report_synthesis_generating'] = 'Generating the synthesis…';
$string['tutor_usage_report_synthesis_intro'] = 'Generate a summary of what students asked the tutor during the report period.';
$string['tutor_usage_report_synthesis_messages'] = '{$a} student messages in the period';
$string['tutor_usage_report_synthesis_nostudent'] = 'No student used the tutor during the period covered.';
$string['tutor_usage_report_synthesis_pending_other'] = 'A synthesis is being generated for the period from {$a->from} to {$a->to}.';
$string['tutor_usage_report_synthesis_stale'] = 'This synthesis covers {$a->from} to {$a->to}.';
$string['tutor_usage_report_synthesis_title'] = 'Student conversation synthesis';
$string['tutor_usage_report_synthesis_toofew'] = 'Too few students used the tutor during the period covered for an anonymous synthesis. Choose a longer period.';
$string['tutor_usage_report_synthesis_truncated'] = 'The synthesis read a sample of each student\'s most recent exchanges.';
$string['tutor_usage_report_synthesis_unchanged'] = 'No new messages since the last synthesis.';
$string['tutor_usage_report_synthesis_update'] = 'Update';
$string['tutor_usage_report_table_courses'] = 'Courses';
$string['tutor_usage_report_table_modules'] = 'Activities';
$string['tutor_usage_report_table_users'] = 'Users';
$string['tutor_usage_report_timezone_note'] = 'Dates and times use the site timezone ({$a}).';
$string['tutor_usage_report_view_custom'] = 'Custom range';
$string['tutor_usage_report_view_month'] = 'Month';
$string['tutor_usage_report_view_week'] = 'Week';
$string['type'] = 'Type';
$string['view_credit_report'] = 'View Credit Usage Report';
$string['viewtutorusage'] = 'View tutor usage report in courses';
$string['viewtutorusage_desc'] = 'Allows viewing tutor usage analytics and user drill-down within courses where this capability is assigned. Includes user names in reports and exports.';
$string['viewtutorusagesite'] = 'View site-wide tutor usage report';
$string['viewtutorusagesite_desc'] = 'Allows viewing tutor usage analytics across all courses, including exports with user and course names. Assign only to trusted roles.';
$string['viewusage_desc'] = 'Grants access to the credit usage overview, detailed report, and export downloads across the whole site. The report includes user and course names. Assign only to trusted roles; managers receive this by default. Users with local/dixeo:manage can also access the report.';
