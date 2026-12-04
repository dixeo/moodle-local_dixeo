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

namespace local_dixeo;

/**
 * Error presentation of the Dixeo AMD modules.
 *
 * Failures in the browser are shown through the network module's alert dialog, never through the
 * core exception dialog, and each component that uses forComponent() ships its generic error string
 * in every language pack. Components that are not installed are skipped, and so is a component with a
 * generic error string while its declared local_dixeo dependency predates the alert dialog.
 *
 * @package    local_dixeo
 * @category   test
 * @copyright  2026 Dixeo (contact@dixeo.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
final class amd_error_presentation_test extends \advanced_testcase {
    /** @var string[] Patterns of a call to or an import of the core exception dialog. */
    private const EXCEPTION_PATTERNS = [
        '/\bNotification\.exception\b/',
        '/\bexception\s+as\s+\w+\s*\}?\s*from\s*[\'"]core\/notification[\'"]/',
        '/\{[^}]*\bexception\b[^}]*\}\s*from\s*[\'"]core\/notification[\'"]/',
    ];

    /** @var int First local_dixeo version whose network module opens the alert dialog. */
    private const ALERT_VERSION = 2026112707;

    /**
     * Dixeo suite components with browser code, and the string shown for an unexpected failure.
     *
     * @return array<string, array{0: string, 1: ?string}>
     */
    public static function component_provider(): array {
        return [
            'local_dixeo' => ['local_dixeo', 'error_unexpected'],
            'local_dixeo_editor' => ['local_dixeo_editor', 'unexpectederror'],
            'mod_slideshow' => ['mod_slideshow', 'error_unexpected'],
            'mod_simplequiz2' => ['mod_simplequiz2', 'error_unexpected'],
            'block_dixeo_designer' => ['block_dixeo_designer', 'designer_error_unexpected'],
            'block_dixeo_modulegen' => ['block_dixeo_modulegen', 'error_unexpected'],
            'plagiarism_dixeo' => ['plagiarism_dixeo', 'error_unexpected'],
            'filter_dixeo_imageeditor' => ['filter_dixeo_imageeditor', 'error_unexpected'],
            'block_dixeo_tutor' => ['block_dixeo_tutor', null],
        ];
    }

    /**
     * No AMD source of the component opens the core exception dialog.
     *
     * @dataProvider component_provider
     * @param string $component Frankenstyle component.
     * @param string|null $key Generic error string of the component.
     */
    public function test_no_core_exception_dialog(string $component, ?string $key): void {
        $directory = $this->component_directory($component);
        $this->require_alert_adoption($component, $key);
        $source = $directory . '/amd/src';
        if (!is_dir($source)) {
            $this->markTestSkipped($component . ' has no AMD sources');
        }

        $offending = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($source) + 1));
            if (!$file->isFile() || substr($relative, -3) !== '.js' || strpos($relative, 'lib/') === 0) {
                continue;
            }
            $code = file_get_contents($file->getPathname());
            foreach (self::EXCEPTION_PATTERNS as $pattern) {
                if (preg_match($pattern, $code)) {
                    $offending[] = $relative . ' matches ' . $pattern;
                }
            }
        }

        $this->assertSame([], $offending, $component . ' must report failures through the network module alert');
    }

    /**
     * Every language pack of the component defines its generic error string.
     *
     * @dataProvider component_provider
     * @param string $component Frankenstyle component.
     * @param string|null $key Generic error string of the component.
     */
    public function test_generic_string_in_every_pack(string $component, ?string $key): void {
        $directory = $this->component_directory($component);
        if ($key === null) {
            $this->markTestSkipped($component . ' does not use the network module alert');
        }
        $this->require_alert_adoption($component, $key);

        [$type, $name] = \core_component::normalize_component($component);
        $file = ($type === 'mod' ? $name : $component) . '.php';
        $packs = glob($directory . '/lang/*/' . $file);
        $this->assertNotEmpty($packs, $component . ' has no language packs');

        foreach ($packs as $pack) {
            $strings = $this->load_strings($pack);
            $this->assertArrayHasKey($key, $strings, $pack . ' must define ' . $key);
            $this->assertNotSame('', trim((string) $strings[$key]), $pack . ' must not leave ' . $key . ' empty');
        }
    }

    /**
     * Directory of an installed component; skips the test when the component is not installed.
     *
     * @param string $component Frankenstyle component.
     * @return string
     */
    private function component_directory(string $component): string {
        $directory = \core_component::get_component_directory($component);
        if ($directory === null || !is_dir($directory)) {
            $this->markTestSkipped($component . ' is not installed');
        }
        return $directory;
    }

    /**
     * Skips the test while a component that ships a generic error string still depends on a
     * local_dixeo version without the alert dialog.
     *
     * The component's declared dependency marks the version in which it adopted the alert, so a
     * sibling branch that has not adopted it yet is not reported as a failure. Components without
     * a generic error string, and those without a local_dixeo dependency (local_dixeo itself and
     * the standalone activity modules), are always checked.
     *
     * @param string $component Frankenstyle component.
     * @param string|null $key Generic error string of the component.
     */
    private function require_alert_adoption(string $component, ?string $key): void {
        if ($key === null) {
            return;
        }
        $info = \core_plugin_manager::instance()->get_plugin_info($component);
        $needs = $info->dependencies['local_dixeo'] ?? null;
        if ($needs !== null && (int) $needs < self::ALERT_VERSION) {
            $this->markTestSkipped($component . ' has not adopted the network module alert yet');
        }
    }

    /**
     * Strings defined by a language file, loaded in isolation.
     *
     * @param string $path Language file.
     * @return array<string, string>
     */
    private function load_strings(string $path): array {
        $string = [];
        include($path);
        return $string;
    }
}
