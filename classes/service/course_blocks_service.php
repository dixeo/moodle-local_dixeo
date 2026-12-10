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

use local_dixeo\external\service_factory;
use local_dixeo\settings\catalogue;
use local_dixeo\settings\config;
use local_dixeo\settings\definition;
use local_dixeo\settings\resolver;

/**
 * Adds the Dixeo blocks a course needs, and turns off the settings of a block that is removed.
 *
 * A course with Dixeo on needs the Dixeo blocks, and the block of every course setting that declares
 * a courseblock and is On. Blocks are only ever added here: turning a feature off leaves them where
 * they are.
 *
 * @package    local_dixeo
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class course_blocks_service {
    /** @var string[] Blocks a course with Dixeo on needs, whatever its settings, top first. */
    public const DIXEO_BLOCKS = ['dixeo_modulegen'];

    /** @var config Settings store. */
    private config $config;

    /**
     * Create the service.
     *
     * @param config|null $config Settings store, or null for the shared one.
     */
    public function __construct(?config $config = null) {
        $this->config = $config ?? service_factory::get_settings_config();
    }

    /**
     * Add each block the course needs and does not have yet, in the course page's default region.
     *
     * Blocks whose plugin is missing or disabled on the site, and blocks already in the course, are left
     * out. A block the actor may not add is skipped and returned.
     *
     * @param int $courseid Course id.
     * @param course_actor $actor Who places the blocks.
     * @return string[] The blocks skipped because the actor may not add them, by name without the block_ prefix.
     */
    public function ensure_blocks(int $courseid, course_actor $actor): array {
        global $CFG, $DB;

        if ($courseid <= SITEID) {
            return [];
        }
        $context = \context_course::instance($courseid, IGNORE_MISSING);
        if (!$context) {
            return [];
        }

        $missing = [];
        $skipped = [];
        foreach ($this->needed_blocks($context) as $blockname => $setting) {
            if (!$DB->record_exists('block', ['name' => $blockname, 'visible' => 1])) {
                continue;
            }
            if ($DB->record_exists('block_instances', ['blockname' => $blockname, 'parentcontextid' => $context->id])) {
                continue;
            }
            if (!$actor->may_add_block($setting, $blockname)) {
                $skipped[] = $blockname;
                continue;
            }
            $missing[] = $blockname;
        }
        if ($missing !== []) {
            require_once($CFG->libdir . '/blocklib.php');
            $course = get_course($courseid);
            $page = new \moodle_page();
            $page->set_course($course);
            $page->set_pagelayout('course');
            $page->set_pagetype('course-view-' . $course->format);
            $page->blocks->add_blocks([$page->blocks->get_default_region() => $missing], 'course-view-*');
        }

        return $skipped;
    }

    /**
     * Course settings that ask for a block while they are On.
     *
     * @return definition[] Keyed by 'component/key'.
     */
    public function block_settings(): array {
        $settings = [];
        foreach (catalogue::load() as $definition) {
            if (
                $definition->get_course_block() === null
                || $definition->get_type() !== 'bool'
                || !in_array(resolver::LAYER_COURSE, $definition->get_levels(), true)
            ) {
                continue;
            }
            $settings[$definition->get_component() . '/' . $definition->get_key()] = $definition;
        }
        return $settings;
    }

    /**
     * Turn off every course setting that needs a block, after that block was removed from the course.
     *
     * Only lowers values, as a trusted write. A course that no longer exists is left alone. Never throws:
     * block deletion must not fail because of Dixeo.
     *
     * @param int $courseid Course id.
     * @param string $blockname Block name without the block_ prefix.
     */
    public function block_removed(int $courseid, string $blockname): void {
        try {
            if ($courseid <= SITEID) {
                return;
            }
            $context = \context_course::instance($courseid, IGNORE_MISSING);
            if (!$context) {
                return;
            }
            foreach ($this->block_settings() as $definition) {
                if ($definition->get_course_block() !== $blockname) {
                    continue;
                }
                $component = $definition->get_component();
                $key = $definition->get_key();
                if ($this->config->get($component, $key, $context)->get_value() !== '1') {
                    continue;
                }
                $this->config->set($component, $key, $context, '0', false);
            }
        } catch (\Throwable $e) {
            debugging('Dixeo could not update the settings of course ' . $courseid . ' after a block was removed: '
                . get_class($e), DEBUG_DEVELOPER);
        }
    }

    /**
     * Blocks the course needs, with the setting that asks for each one.
     *
     * @param \context_course $context The course.
     * @return array<string, string|null> Block name => 'component/key' of the setting, or null for a Dixeo block.
     */
    private function needed_blocks(\context_course $context): array {
        $blocks = array_fill_keys(self::DIXEO_BLOCKS, null);
        foreach ($this->block_settings() as $setting => $definition) {
            $blockname = $definition->get_course_block();
            if (array_key_exists($blockname, $blocks)) {
                continue;
            }
            if ($this->config->get($definition->get_component(), $definition->get_key(), $context)->get_value() !== '1') {
                continue;
            }
            $blocks[$blockname] = $setting;
        }
        return $blocks;
    }
}
