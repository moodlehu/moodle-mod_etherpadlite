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
 * This page prints a particular instance of etherpadlite.
 *
 * @package    mod_etherpadlite
 *
 * @author     Timo Welde <tjwelde@gmail.com>
 * @copyright  2012 Humboldt-Universität zu Berlin <moodle-support@cms.hu-berlin.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(dirname(__DIR__, 2) . '/config.php');
require_once(__DIR__ . '/lib.php');

$cmid = required_param('id', PARAM_INT);
[$course, $cm, $etherpadlite] = \mod_etherpadlite\util::get_coursemodule($cmid);
$context = context_module::instance($cm->id);

// This must be here, so that require login doesn't throw a warning.
$url = new moodle_url('/mod/etherpadlite/view.php', ['id' => $cm->id]);
$PAGE->set_url($url);

require_login($course, true, $cm);

$config = get_config('etherpadlite');

// Set up the pad session and get the url for the iframe.
$fullurl = \mod_etherpadlite\util::setup_pad_session(
    $course,
    $cm,
    $etherpadlite,
    $config,
    $context
);

$PAGE->set_title(get_string('modulename', 'mod_etherpadlite') . ': ' . format_string($etherpadlite->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

// Add the keepalive system to keep checking for a connection.
\core\session\manager::keepalive();

/** @var \mod_collabora\output\renderer $renderer */
$renderer = $PAGE->get_renderer('mod_etherpadlite');

// Get the etherpad content.
$content = new \mod_etherpadlite\output\component\content($etherpadlite, $cm, $fullurl);

// Print the page.
echo $renderer->header();
echo $renderer->render($content);
echo $renderer->footer();
