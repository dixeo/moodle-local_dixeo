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

use local_dixeo\service\consent_service;

/**
 * Data generator for local_dixeo.
 *
 * @package    local_dixeo
 * @category   test
 * @copyright  2026 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class local_dixeo_generator extends component_generator_base {
    /**
     * Set the Terms of Use consent switch for the current test.
     *
     * The override lasts for the current test only: the dependency injection container is
     * reset between tests. Call it before {@see self::create_terms_acceptance()}, which
     * records nothing while the switch is off.
     *
     * @param bool $enabled True to run the consent mechanism, false to turn it off.
     * @return void
     */
    public function set_consent_enabled(bool $enabled): void {
        \core\di::set(\local_dixeo\service\consent_switch::class, new \local_dixeo\service\consent_switch($enabled));
    }

    /**
     * Record that a user accepted the current Dixeo Terms of Use.
     *
     * @param array $record Must contain userid.
     * @return void
     */
    public function create_terms_acceptance(array $record): void {
        if (empty($record['userid'])) {
            throw new coding_exception('create_terms_acceptance() requires userid');
        }
        (new consent_service())->accept((int) $record['userid']);
    }
}
