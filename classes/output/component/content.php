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

namespace mod_etherpadlite\output\component;

/**
 * Output component to render a notification.
 *
 * @package    mod_etherpadlite
 * @author     Andreas Grabs <moodle@grabs-edv.de>
 * @copyright  2019 Humboldt-Universität zu Berlin <moodle-support@cms.hu-berlin.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class content implements \renderable, \templatable {
    /** @var array */
    protected $data = [];
    /** @var \cm_info */
    protected $cm;

    /**
     * Constructor
     *
     * @param \stdClass $etherpadlite
     * @param \cm_info $cm
     * @param string $frameurl
     */
    public function __construct(\stdClass $etherpadlite, \cm_info $cm, string $frameurl) {
        $this->cm = $cm;
        $config = get_config('etherpadlite');

        $summaryguest = '';
        if (isguestuser() && !etherpadlite_guestsallowed($etherpadlite)) {
            $summaryguest = get_string('summaryguest', 'etherpadlite');
        }

        $this->data = [
            'id'            => $this->cm->id,
            'name'          => $etherpadlite->name,
            'summaryguest'  => $summaryguest,
            'frameurl'      => $frameurl,
            'emptyurl'      => new \moodle_url('/mod/etherpadlite/empty.html'),
            'minwidth'      => (empty($config->minwidth) ? 10 : $config->minwidth) . 'px',
            'courseurl'     => new \moodle_url('/course/view.php', ['id' => $etherpadlite->course]),
            'groupselector' => $this->get_groupselector(),
        ];

        // Add a warning notice.
        if (\mod_etherpadlite\api\client::is_testing()) {
            $this->data['hasnotice']  = true;
            $this->data['noticetype'] = \core\notification::WARNING;
            $this->data['notice']     = get_string('urlnotset', 'mod_etherpadlite');
        }
    }

    /**
     * Get the html fragment for the group selector.
     *
     * @return string
     */
    protected function get_groupselector() {
        global $CFG;

        require_once($CFG->libdir . '/grouplib.php');
        $groupselecturl = new \moodle_url(
            '/mod/etherpadlite/view.php',
            ['id' => $this->cm->id],
        );

        return groups_print_activity_menu($this->cm, $groupselecturl, true);
    }

    /**
     * Get the mustache context data.
     *
     * @param  \renderer_base  $output
     * @return \stdClass|array
     */
    public function export_for_template(\renderer_base $output) {
        return $this->data;
    }
}
