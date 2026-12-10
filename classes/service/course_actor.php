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
 * Who acts on a course, and what that actor may start there.
 *
 * Starting File Sync and adding a block are either authorised by a site default or checked against
 * the actor's own capabilities and Terms of Use. An editor's capabilities are read in the course. A
 * creator holds no role in the new course yet, so theirs are guessed from the role they will get.
 *
 * @package    local_dixeo
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class course_actor {
    /**
     * Describe an actor.
     *
     * @param int $userid User recorded as the one who started File Sync.
     * @param \Closure $can Whether the actor holds a capability in the course: fn(string $capability): bool.
     * @param bool $termscurrent Whether the actor has accepted the current Terms of Use.
     * @param string[] $bydefault Settings, as 'component/key', that a site default authorises.
     * @param bool $blocksbydefault Whether a site default authorises the Dixeo blocks that no setting asks for.
     */
    public function __construct(
        /** @var int User recorded as the one who started File Sync. */
        public readonly int $userid,
        /** @var \Closure Whether the actor holds a capability in the course. */
        public readonly \Closure $can,
        /** @var bool Whether the actor has accepted the current Terms of Use. */
        public readonly bool $termscurrent,
        /** @var string[] Settings, as 'component/key', that a site default authorises. */
        public readonly array $bydefault,
        /** @var bool Whether a site default authorises the Dixeo blocks that no setting asks for. */
        public readonly bool $blocksbydefault,
    ) {
    }

    /**
     * A user editing an existing course, or restoring into it.
     *
     * @param \context_course $context The course.
     * @param int $userid The user.
     * @return self
     */
    public static function editor(\context_course $context, int $userid): self {
        return new self(
            $userid,
            fn(string $capability): bool => has_capability($capability, $context, $userid),
            (new consent_service())->terms_current($userid),
            [],
            false
        );
    }

    /**
     * The user who has just created a course, with the choices the site defaults authorise.
     *
     * @param \context_course $context The new course.
     * @param int $userid The creator.
     * @param string[] $bydefault Settings, as 'component/key', whose value is the site default.
     * @param bool $blocksbydefault Whether the Dixeo blocks that no setting asks for come from the site default.
     * @return self
     */
    public static function creator(\context_course $context, int $userid, array $bydefault, bool $blocksbydefault): self {
        return new self(
            $userid,
            fn(string $capability): bool => guess_if_creator_will_have_course_capability($capability, $context, $userid),
            (new consent_service())->terms_current($userid),
            array_values($bydefault),
            $blocksbydefault
        );
    }

    /**
     * An action the site defaults authorise in full: course creation with no creator choice, and generation.
     *
     * @param int $userid User recorded as the one who started File Sync.
     * @return self
     */
    public static function site_default(int $userid): self {
        return new self($userid, fn(string $capability): bool => true, true, [], true);
    }

    /**
     * Whether the actor holds a capability in the course.
     *
     * @param string $capability Capability name.
     * @return bool
     */
    public function can(string $capability): bool {
        return (bool) ($this->can)($capability);
    }

    /**
     * Whether the actor may start File Sync in the course.
     *
     * @return bool
     */
    public function may_start_sync(): bool {
        return in_array('local_dixeo/filesync_enabled', $this->bydefault, true)
            || ($this->can('local/dixeo:syncfiles') && $this->termscurrent);
    }

    /**
     * Whether the actor may add a block to the course.
     *
     * @param string|null $setting The setting, as 'component/key', that asks for the block, or null for a Dixeo block.
     * @param string $blockname Block name without the block_ prefix.
     * @return bool
     */
    public function may_add_block(?string $setting, string $blockname): bool {
        $bydefault = $setting === null ? $this->blocksbydefault : in_array($setting, $this->bydefault, true);
        return $bydefault || $this->can("block/{$blockname}:addinstance");
    }
}
