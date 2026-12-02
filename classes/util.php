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
 * Contains utility functions.
 *
 * @package   mod_etherpadlite
 * @copyright 2022 Andreas Grabs <moodle@grabs-edv.de>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_etherpadlite;

/**
 * Class for fetching the important dates in mod_etherpadlite for a given module instance and a user.
 *
 * @copyright 2022 Adrian Czermak <adrian.czermak@univie.ac.at>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class util {
    /**
     * Get an existing activity instance.
     * An array with the following elements will be returned.
     * [
     *     $course,
     *     $cm,
     *     $etherpadlite,
     * ].
     *
     * @param  int   $cmid The coursemodule id
     * @return array
     */
    public static function get_coursemodule($cmid) {
        global $DB;

        [$course, $cm] = get_course_and_cm_from_cmid($cmid, 'etherpadlite');
        $etherpadlite = $DB->get_record('etherpadlite', ['id' => $cm->instance], '*', MUST_EXIST);

        return [$course, $cm, $etherpadlite];
    }

    /**
     * Reset the content of an etherpadlite instance. This affects the main pad and also all related group pads.
     *
     * @param  \stdClass                    $etherpadlite
     * @param  \mod_etherpadlite\api\client $client
     * @return bool
     */
    public static function reset_etherpad_content(\stdClass $etherpadlite, api\client $client) {
        $config = get_config('etherpadlite');

        $padid  = $etherpadlite->uri;
        $groups = groups_get_all_groups($etherpadlite->course);

        $epgroupid = explode('$', $padid);
        $epgroupid = $epgroupid[0];

        try {
            if ($groups) {
                // Empty the content of the group pads.
                foreach ($groups as $group) {
                    $grouppadid = $padid . $group->id;
                    $client->delete_pad($grouppadid);
                }
            }
            $client->delete_pad($padid);
            $result = true;
        } catch (\Exception $e) {
            $result = false;
        }

        return $result;
    }

    /**
     * Create a new pad an the session to access it.
     *
     * @param \stdClass $course
     * @param \cm_info $cm
     * @param \stdClass $etherpadlite
     * @param \stdClass $config
     * @param \context $context
     */
    public static function setup_pad_session(
        \stdClass $course,
        \cm_info $cm,
        \stdClass $etherpadlite,
        \stdClass $config,
        \context $context
    ) {
        // We only create a real pad by using the API we are not in testing mode.
        if (!\mod_etherpadlite\api\client::is_testing()) {
            $fullurl = static::get_fullurl($cm, $etherpadlite, $config, $context);
        } else {
            $fullurl = new \moodle_url('/mod/etherpadlite/tests/fixtures/dummyoutput.html');
        }

        // Trigger module_viewed event.
        $eventparams = [
            'context'  => $context,
            'objectid' => $etherpadlite->id,
        ];
        $event = \mod_etherpadlite\event\course_module_viewed::create($eventparams);
        $event->add_record_snapshot('course_modules', $cm);
        $event->add_record_snapshot('course', $course);
        $event->add_record_snapshot('etherpadlite', $etherpadlite);
        $event->trigger();

        return $fullurl;
    }

    /**
     * Get the full url of the pad using in iframe.
     *
     * @param \cm_info $cm
     * @param \stdClass $etherpadlite
     * @param \stdClass $config
     * @param \context $context
     * @throws \moodle_exception
     * @return string
     */
    protected static function get_fullurl(
        \cm_info $cm,
        \stdClass $etherpadlite,
        \stdClass $config,
        \context $context
    ) {
        global $USER;

        // Get the pad identifier.
        $padid = $etherpadlite->uri;

        // Make a new intance from the etherpadlite client. It might throw an exception.
        $client = \mod_etherpadlite\api\client::get_instance($config->apikey, $config->url);

        // Get group mode.
        $groupmode      = groups_get_activity_groupmode($cm);
        $canaddinstance = has_capability('mod/etherpadlite:addinstance', $context);
        $isgroupmember  = true;
        $urlpadid       = $padid;

        // Get the groupID (Etherpad group not moodle group!).
        $uriparts = explode('$', $padid);
        $epgroupid = $uriparts[0]; // The etherpad group id (not the moodle group id!).
        $padname = $uriparts[1]; // The padname should be the same as in $config->padname.

        // If groupmode is enabled and a group is active, we add the groupID to the urlpadid and to the padname.
        if ($groupmode) {
            $activegroup = groups_get_activity_group($cm, true);
            if ($activegroup != 0) {
                $isgroupmember = groups_is_member($activegroup);
                // Add the moodle group-id to the urlpdid and padname.
                $urlpadid .= $activegroup;
                $padname .= $activegroup;
            }
        }

        // Create the pad. If it already exists, nothing happens.
        $client->create_group_pad($epgroupid, $padname);

        // Check if Activity is in the open timeframe.
        $time            = time();
        $openrestricted  = !empty($etherpadlite->timeopen) && ($etherpadlite->timeopen >= $time);
        $closerestricted = !empty($etherpadlite->timeclose) && ($etherpadlite->timeclose <= $time);
        $timerestricted  = ($openrestricted || $closerestricted) && !$canaddinstance;

        // Are there some guest restrictions?
        $guestrestricted = isguestuser() && !etherpadlite_guestsallowed($etherpadlite);

        // Are there some groups restrictions?
        $grouprestricted = !$isgroupmember && !$canaddinstance;

        // Fullurl generation depending on the restrictions.
        if ($guestrestricted || $grouprestricted || $timerestricted) {
            if (!$readonlyid = $client->get_readonly_id($urlpadid)) {
                throw new \moodle_exception('could not get readonly id');
            }
            $fullurl = $client->get_baseurl() . '/p/' . $readonlyid;
        } else {
            $fullurl = $client->get_baseurl() . '/p/' . $urlpadid;
        }

        // Create author if not exists for logged in user (with full name as it is obtained from Moodle core library).
        if ((isguestuser() && etherpadlite_guestsallowed($etherpadlite)) || !$isgroupmember) {
            $authorid = $client->create_author('Guest-' . etherpadlite_gen_random_string());
        } else {
            $authorid = $client->create_author_if_not_exists_for($USER->id, fullname($USER));
        }
        if (!$authorid) {
            throw new \moodle_exception('could not create etherpad author');
        }

        // Create a browser session to the etherpad lite server.
        if (!$client->create_session($epgroupid, $authorid)) {
            throw new \moodle_exception('could not create etherpad session');
        }

        return $fullurl;
    }


    /**
     * Add an etherpadlite grouppad.
     *
     * @param  \stdClass                    $formdata
     * @param  string                       $mpadid
     * @param  string                       $paduri
     * @return void
     */
    public static function add_mgrouppads(\stdClass $formdata, string $mpadid, string $paduri) {
        global $DB;

        $groups = groups_get_all_groups($formdata->course, 0, $formdata->groupingid);

        $epgroupid = explode('$', $paduri);
        $epgroupid = $epgroupid[0];

        $mgroupdb = [];
        foreach ($groups as $group) {
            $mgroup = new \stdClass();
            if (!$DB->record_exists('etherpadlite_mgroups', ['padid' => $mpadid, 'groupid' => $group->id])) {
                $mgroup->padid   = $mpadid;
                $mgroup->groupid = $group->id;
                $mgroupdb[]      = $mgroup;
            }
        }
        $DB->insert_records('etherpadlite_mgroups', $mgroupdb);
    }

    /**
     * Delete all grouppads.
     *
     * @param  string                       $padid
     * @param  string                       $paduri
     * @param  \mod_etherpadlite\api\client $client
     * @return void
     */
    public static function delete_all_mgrouppads(string $padid, string $paduri, \mod_etherpadlite\api\client $client) {
        global $DB;

        $mgrouppads = $DB->get_records('etherpadlite_mgroups', ['padid' => $padid]);
        if ($mgrouppads) {
            if (!\mod_etherpadlite\api\client::is_testing()) {
                foreach ($mgrouppads as $mgrouppad) {
                    $client->delete_pad($paduri . $mgrouppad->groupid);
                }
            }
            $DB->delete_records('etherpadlite_mgroups', ['padid' => $padid]);
        }
    }
}
