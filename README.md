# Dixeo AI — Core Plugin for Moodle

Foundation plugin that powers the Dixeo AI ecosystem for Moodle 4.5+. This plugin provides the shared services, API communication, and intelligence layer used by the other Dixeo plugins.

**This plugin does not provide a user interface on its own.** It is required by:

- **[Dixeo Editor](../../../moodle-local_dixeo_editor)** — AI-powered content editing for pages and labels
- **[Dixeo Module Generator](../../../moodle-block_dixeo_modulegen)** — Generate new course activities with AI
- **[Dixeo Tutor](../../../moodle-block_dixeo_tutor)** — AI tutor chatbot for students ("Ask Ed")
- **[Dixeo Course Designer](../../../moodle-block_dixeo_designer)** — Use AI to design a complete course from source documents with a customisable pedagogicial template

## What it does

- **Module generation** — Create pages, labels, quizzes, glossaries, and slideshows from natural language instructions
- **Content editing** — Make targeted AI edits to existing module content
- **Course generation** — Generate full course structures (sections + modules) from a description, optionally grounded in uploaded documents (PDF, DOCX, TXT, PPTX)
- **Course templates** — Reusable pedagogical templates that constrain how courses are structured (e.g., ABC Learning Design, Bloom's Taxonomy)
- **AI tutoring** — Context-aware conversational assistant that understands the course content
- **File sync** — Automatically indexes course documents so AI can reference them during generation and tutoring
- **Credit management** — Track usage, balance, and transaction history

## File Synchronisation

When at least one of the Dixeo Generator or Tutor blocks are deployed to a course, course documents are automatically synchronised with the Dixeo platform.
Synchronization to Dixeo allows generated activities to remain grounded in the latest course documentation.

The synchronization "pill" indicator displays:

| Colour | Meaning |
|---------|----------|
| Green | All files synchronized |
| Orange | Synchronization required |
| Blue | Synchronization in progress |
| Grey | No files available |
| Red | Synchronization error |

Teachers can:
- manually trigger synchronization;
- pause synchronization;
- disable synchronization;
- review the last synchronization date.

## Requirements

- Moodle 4.5+
- PHP 8.1+
- A Dixeo API key

## Aquiring a Dixeo API key

You will receive a Dixeo API key within 48 hours of payment.

In case of delay or difficulty, please contact support@dixeo.com.

## Installation

1. Copy `dixeo` to `/local/dixeo/`
2. Visit Site Administration > Notifications
3. Configure at Site Administration > Plugins > Local plugins > Dixeo AI

## Configuration

| Setting | Description |
|---------|-------------|
| **API URL** | Dixeo API endpoint (default: `https://api.dixeo.com`) |
| **API Key** | Your Dixeo API key (required) |
| **Namespace** | Site identifier for multi-site isolation (default: `default`) |

While API credentials are set, the hourly credit usage sync reads the site's credit
transactions from Dixeo, even when the Dixeo switch is off. It sends no course or user
content. Clearing the API key, not the Dixeo switch, stops all traffic to Dixeo.

## Consent switch

The Dixeo Terms of Use consent mechanism is controlled in code by `ENABLED` in
`classes/service/consent_switch.php`. It ships off. While it is off:

- no terms dialog locks course or site pages, and Dixeo features do not ask for acceptance;
- every real, non-guest user is treated as having accepted, so tutor usage analytics are recorded;
- no decision is recorded or withdrawn, and the consent page and web services refuse;
- My preferences offers no terms and privacy row.

To switch it back on, set `ENABLED` to `true` and purge caches. No data migration is needed:
stored decisions stay valid while `consent_service::VERSION` is unchanged.

Tests set the state they cover explicitly: `set_consent_enabled(true)` (or `false`) on the
`local_dixeo` data generator. Behat scenarios that depend on it start with
`Given the Dixeo consent switch is on` (or `off`) and are skipped in the other state.

## Data retention

Tutor usage analytics are kept with no time limit. They are deleted when the course or the user is deleted, when the user withdraws consent, and on privacy requests.

## Capabilities

| Capability | Description | Default Roles |
|------------|-------------|---------------|
| `local/dixeo:manage` | Manage settings and view admin reports | Manager |
| `local/dixeo:generate` | Generate new modules with AI | Editing Teacher, Manager |
| `local/dixeo:edit` | Edit existing modules with AI | Editing Teacher, Manager |
| `local/dixeo:create` | Create courses using Dixeo Course Designer | Manager, Course Creator |
| `local/dixeo:talktotutor` | Interact with the AI Tutor | Manager, Editing Teacher, Non-Editing Teacher, Student |
| `local/dixeo:viewusage` | View site-wide credit usage (overview, detailed report, and export). Exposes user and course names across the whole site. Assign only to trusted roles; managers receive it by default. Users with `local/dixeo:manage` can also access the report. | Manager |

## For developers — extending the AI context

The context Dixeo builds for a course only describes what the current user may see
(`uservisible` on both sections and modules). Two hooks let other plugins extend it.

Dixeo natively reads page, label, book, url and resource. Any other module type goes
through three steps, in order, and the first one that returns text wins:

1. its search area — a module shipping a `mod_<name>\search\activity` class is read
   through it (activity level only: the intro and whatever else the area puts in the
   document). The document is built on demand, so global search does not have to be
   enabled; the site only needs a search engine selected, which Moodle does by default;
2. the `extract_module_content` hook, for a module with no search area or one whose
   document says nothing useful;
3. its `intro`, when it declares `FEATURE_MOD_INTRO`.

**`\local_dixeo\hook\extract_module_content`** — dispatched for module types Dixeo does
not read natively and whose search area returned nothing. The first callback that answers
wins.

**`\local_dixeo\hook\extend_course_context`** — dispatched while building a course
context, so a plugin that links courses together can have their content described
too. `add_course($courseid)` adds a whole course, `add_course($courseid, [1, 2])`
only those section numbers. Linked course sections follow the same visibility rules
as the main course, so the callback only has to decide which courses the user is
entitled to. Their files are not sent to the Dixeo file index.

```php
// db/hooks.php
$callbacks = [
    [
        'hook' => \local_dixeo\hook\extract_module_content::class,
        'callback' => [\your_plugin\dixeo::class, 'extract_module_content'],
    ],
    [
        'hook' => \local_dixeo\hook\extend_course_context::class,
        'callback' => [\your_plugin\dixeo::class, 'extend_course_context'],
    ],
];

// classes/dixeo.php
public static function extract_module_content(\local_dixeo\hook\extract_module_content $hook): void {
    if ($hook->cm->modname === 'yourmodule') {
        $hook->set_content(your_plugin_get_text($hook->cm->instance));
    }
}

public static function extend_course_context(\local_dixeo\hook\extend_course_context $hook): void {
    foreach (your_plugin_linked_courses($hook->courseid) as $linked) {
        $hook->add_course($linked->courseid, $linked->sectionnums);
    }
}
```

## Upgrade notes

**Upgrade note (2026110601):**

- Every remote job submission (`job_service::submit_job()` and `submit_and_wait()`) throws `error:dixeo_disabled` while Dixeo is off for the job's context, course or site. Cancelling a job, reading its status and remote erasure are not affected.
- Image generation counts as off while Dixeo is off. Saving or decoding content there strips `[img-gen]` shortcodes instead of leaving placeholders that can never be generated.
- Draft HTML sent for an AI edit is limited to `input_limits::MAX_EDIT_CONTENT_BYTES` (512000 bytes); larger content throws `error:content_too_long`. One content encodes at most `input_limits::MAX_IMAGES_PER_CONTENT` (30) images for the request and queues at most 30 new images from the response; further new-image shortcodes are removed, while existing images are always restored.

**Upgrade note (2026110600):**

- After this upgrade, each user is asked once to accept the Dixeo Terms of Use again.
- From then on, changing the site name, site URL, support email or Dixeo API URL no longer asks again. A change of controller or processor is published by bumping the terms version.
- The stored notice text is the one rendered when that terms version was first accepted in that language.

**Upgrade note (2026110502):** teacher-side Dixeo actions now check on the server that the user has accepted the current Dixeo Terms of Use, as the course-page dialog already did in the browser. When the acting user has not accepted, the following throw the exception `error:consentrequired` (component `local_dixeo`, "Accept the current Dixeo Terms of Use on the course page to continue."):

- the web services `local_dixeo_generate_module`, `local_dixeo_create_module_from_job`, `local_dixeo_trigger_file_sync` and `local_dixeo_set_file_sync_enabled` (when enabling);
- the `block_dixeo_modulegen` generation services and manual upload;
- the course designer services;
- the `local_dixeo_editor` content regeneration services.

Queued activity generation for such a user fails with the same message. Status, cancel, turn-off and delete calls are not affected. Mobile apps and other web service clients should show the message and send the user to Moodle in a browser to accept the terms. Accepting once covers every course until the terms change.

Dixeo image generation and editing (course designer, image editor filter, Dixeo course format, and images queued from content) also require acceptance. A queued image whose user no longer accepts the terms is not sent and shows 'This was not sent to Dixeo because the current Dixeo Terms of Use are not accepted.' `[img-gen]` placeholders saved by such a user are removed, as when content image generation is off.

Terms of Use decisions cannot be recorded or withdrawn while an administrator is logged in as the user.

# Support

For documentation, licensing or technical support:

**Dixeo**

https://www.dixeo.com

support@dixeo.com

# License

Copyright © Edunao SAS

Licensed under the GNU General Public License v3.0 or later.
