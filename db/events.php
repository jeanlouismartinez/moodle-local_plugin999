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
 * Event observers.
 *
 * @package    local_plugin999
 * @copyright  2026 Jean-Louis Martinez <jeanlouis@martinez.pro>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Not internal: called once the transaction of the core is over, so that a repair that fails cannot undo its work.
$observers = [
    [
        'eventname' => '\core\event\competency_created',
        'callback' => '\local_plugin999\observer::competency',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\competency_updated',
        'callback' => '\local_plugin999\observer::competency',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\competency_framework_created',
        'callback' => '\local_plugin999\observer::framework',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\competency_framework_updated',
        'callback' => '\local_plugin999\observer::framework',
        'internal' => false,
    ],
];
