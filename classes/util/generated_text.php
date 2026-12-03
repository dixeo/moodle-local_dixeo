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

namespace local_dixeo\util;

/**
 * Generated plain text written into Moodle HTML fields.
 *
 * Plain text produced by Dixeo (summaries, descriptions) is escaped at the Moodle boundary before
 * it is stored in an HTML field. It is never sanitised as HTML and never passed through
 * format_text() before storage: filters run when the field is displayed, not when it is saved.
 *
 * @package    local_dixeo
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class generated_text {
    /**
     * HTML for generated plain text stored in an HTML field: escaped, line breaks kept, never formatted or filtered.
     *
     * @param string $text Plain text.
     * @return string Escaped HTML, or an empty string for blank text.
     */
    public static function to_html(string $text): string {
        $text = trim($text);
        return $text === '' ? '' : nl2br(s($text), false);
    }
}
