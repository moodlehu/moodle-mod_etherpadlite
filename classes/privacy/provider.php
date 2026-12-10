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

namespace mod_etherpadlite\privacy;

use core_privacy\local\metadata\collection;

/**
 * Privacy Subsystem implementation for mod_etherpadlite.
 *
 * @package     mod_etherpadlite
 * @copyright   Catalyst IT Canada LTD
 * @author      Karl Michael Reyes <michaelreyes@catalyst-ca.net>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements \core_privacy\local\metadata\provider {
    /**
     * Describe the personal data sent to the Etherpad server.
     *
     * @param collection $collection The collection of privacy metadata.
     * @return collection The updated collection.
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_external_location_link('etherpad', [
            'userid' => 'privacy:metadata:etherpad:userid',
            'fullname' => 'privacy:metadata:etherpad:fullname',
            'content' => 'privacy:metadata:etherpad:content',
            'session' => 'privacy:metadata:etherpad:session',
        ], 'privacy:metadata:etherpad');

        return $collection;
    }
}
