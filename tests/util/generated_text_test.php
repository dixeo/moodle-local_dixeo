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

namespace local_dixeo\util;

/**
 * Tests for generated plain text conversion to stored HTML.
 *
 * @package    local_dixeo
 * @category   test
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_dixeo\util\generated_text
 */
final class generated_text_test extends \basic_testcase {
    public function test_empty_text_gives_empty_html(): void {
        $this->assertSame('', generated_text::to_html(''));
    }

    public function test_blank_text_gives_empty_html(): void {
        $this->assertSame('', generated_text::to_html("  \n "));
    }

    public function test_special_characters_are_escaped_and_line_breaks_kept(): void {
        $this->assertSame(
            "a &lt; b &amp; &quot;c&quot;<br>\nline2",
            generated_text::to_html("a < b & \"c\"\nline2")
        );
    }

    public function test_surrounding_whitespace_is_trimmed(): void {
        $this->assertSame('summary', generated_text::to_html("\n  summary \t\n"));
    }

    public function test_markup_is_fully_escaped(): void {
        $this->assertSame(
            '&lt;script&gt;x&lt;/script&gt;',
            generated_text::to_html('<script>x</script>')
        );
    }

    public function test_numeric_entity_stays_text(): void {
        $html = generated_text::to_html('&#60;b&#62;bold&#60;/b&#62;');

        $this->assertSame('&#60;b&#62;bold&#60;/b&#62;', $html);
        $this->assertStringNotContainsString('<b', $html);
        $this->assertSame('<b>bold</b>', html_entity_decode($html, ENT_QUOTES | ENT_HTML5));
    }
}
