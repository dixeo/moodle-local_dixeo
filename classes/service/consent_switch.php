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
 * Code-level switch for the Dixeo Terms of Use consent mechanism.
 *
 * When the switch is off:
 * - no terms dialog locks course or site pages;
 * - every real, non-guest user is treated as having accepted the current terms;
 * - no decision is recorded, and stored decisions are kept unchanged;
 * - the consent page and the consent web services refuse, and no preferences row is offered.
 *
 * Setting {@see self::ENABLED} to true restores the full mechanism with no data change:
 * stored decisions stay valid while {@see consent_service::VERSION} is unchanged.
 *
 * {@see consent_service} is the only reader. Tests register an instance with an explicit
 * value through `\core\di::set()`.
 *
 * @package    local_dixeo
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class consent_switch {
    /** @var bool Whether the Dixeo Terms of Use consent mechanism is active. Set to true to activate it. */
    public const ENABLED = false;

    /**
     * Constructor.
     *
     * @param bool|null $enabled Explicit state for tests; null uses {@see self::ENABLED}.
     */
    public function __construct(
        /** @var bool|null Explicit state, or null for the shipped default. */
        private readonly ?bool $enabled = null
    ) {
    }

    /**
     * Whether the consent mechanism is active.
     *
     * @return bool
     */
    public function enabled(): bool {
        return $this->enabled ?? self::ENABLED;
    }
}
