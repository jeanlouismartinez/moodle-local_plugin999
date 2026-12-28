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

/**
 * Events of the core: a competency or a framework was created or changed.
 *
 * @package    local_plugin999
 * @copyright  2026 Jean-Louis Martinez <jeanlouis@martinez.pro>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_plugin999;

use local_plugin999\local\repairer;

/**
 * Repairs a name that was cut, as soon as Moodle says that it was written.
 *
 * @package    local_plugin999
 * @copyright  2026 Jean-Louis Martinez <jeanlouis@martinez.pro>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * A competency was created or updated.
     *
     * @param \core\event\base $event
     */
    public static function competency(\core\event\base $event): void {
        repairer::touched('competency', (int) $event->objectid);
    }

    /**
     * A framework was created or updated.
     *
     * @param \core\event\base $event
     */
    public static function framework(\core\event\base $event): void {
        repairer::touched('framework', (int) $event->objectid);
    }
}
