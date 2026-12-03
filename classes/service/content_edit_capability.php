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

namespace local_dixeo\service;

/**
 * Owner edit capability of the content stored in a file area.
 *
 * The map names the capability Moodle itself requires to edit the content of a component's
 * file area (an activity intro, a page, a book chapter, an HTML block, a course section...),
 * checked in the file's own context (module, block or course). Callers add their own feature
 * capability (for example `filter/dixeo_imageeditor:edit` or `local/dixeo:edit`) on top.
 *
 * Unmapped areas return null and callers must fail closed. The class does no login or context
 * validation and runs no query of its own (`has_capability()` is request-cached).
 *
 * @package    local_dixeo
 * @copyright  2026 Dixeo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class content_edit_capability {
    /** @var string Capability for any mod_* intro, and for module content edited through the module form. */
    public const MANAGE_ACTIVITIES = 'moodle/course:manageactivities';

    /** @var array<string, array<string, string>> Owner capability keyed by component, then file area. */
    private const AREAS = [
        'course' => [
            'section' => 'moodle/course:update',
            'summary' => 'moodle/course:update',
        ],
        'format_tiles' => [
            'tilephoto' => 'moodle/course:update',
        ],
        'block_html' => [
            'content' => 'moodle/block:edit',
        ],
        'mod_page' => [
            'content' => self::MANAGE_ACTIVITIES,
        ],
        'mod_book' => [
            'chapter' => 'mod/book:edit',
        ],
        'mod_lesson' => [
            'page_contents' => 'mod/lesson:edit',
        ],
        'mod_slideshow' => [
            'content' => 'mod/slideshow:manageslides',
            'image' => 'mod/slideshow:manageslides',
        ],
    ];

    /**
     * Capability that Moodle requires to edit the content stored in a file area,
     * checked in the file's own context (module, block or course).
     *
     * An explicit entry in the map wins over the rule that any `mod_*` intro needs
     * {@see self::MANAGE_ACTIVITIES}.
     *
     * @param string $component Frankenstyle component of the stored file.
     * @param string $filearea File area of the stored file.
     * @return string|null Capability name, or null when the area is not mapped (callers must fail closed).
     */
    public static function for_area(string $component, string $filearea): ?string {
        if (isset(self::AREAS[$component][$filearea])) {
            return self::AREAS[$component][$filearea];
        }
        if ($filearea === 'intro' && str_starts_with($component, 'mod_')) {
            return self::MANAGE_ACTIVITIES;
        }
        return null;
    }

    /**
     * Whether a user may edit the content of a file area in the given context.
     *
     * @param string $component Frankenstyle component of the stored file.
     * @param string $filearea File area of the stored file.
     * @param \context $context The file's own context.
     * @param int|null $userid User id; null for the current user.
     * @return bool False for unmapped areas.
     */
    public static function can_edit_area(string $component, string $filearea, \context $context, ?int $userid = null): bool {
        $capability = self::for_area($component, $filearea);
        if ($capability === null) {
            return false;
        }
        return has_capability($capability, $context, $userid);
    }

    /**
     * Require the current user to hold the owner edit capability of a file area in the given context.
     *
     * @param string $component Frankenstyle component of the stored file.
     * @param string $filearea File area of the stored file.
     * @param \context $context The file's own context.
     * @return void
     * @throws \required_capability_exception When the capability is missing.
     * @throws \moodle_exception nopermissions When the area is not mapped.
     */
    public static function require_edit_area(string $component, string $filearea, \context $context): void {
        $capability = self::for_area($component, $filearea);
        if ($capability === null) {
            throw new \moodle_exception('nopermissions', 'error', '', $component . '/' . $filearea);
        }
        require_capability($capability, $context);
    }
}
