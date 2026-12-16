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
 * Tests for iframe titles.
 *
 * @package    mod_etherpadlite
 * @category   test
 * @copyright  2026 mod_etherpadlite contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_etherpadlite;

/**
 * Tests for iframe titles.
 *
 * @package    mod_etherpadlite
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class iframe_title_test extends \advanced_testcase {
    /**
     * Both iframe templates must render a localized title containing the activity name.
     *
     * @coversNothing
     */
    public function test_iframe_titles(): void {
        global $PAGE;

        $this->resetAfterTest();
        $PAGE->set_context(\context_system::instance());
        $renderer = $PAGE->get_renderer('core');
        $name = 'Notes "A" & <B>, C';
        foreach (['iframe', 'modal'] as $template) {
            $html = $renderer->render_from_template('mod_etherpadlite/' . $template, [
                'id' => 42,
                'name' => $name,
                'emptyurl' => 'about:blank',
                'minwidth' => '400px',
                'courseurl' => '/course/view.php?id=1',
            ]);
            $document = new \DOMDocument();
            $document->loadHTML('<?xml encoding="UTF-8">' . $html);
            $frames = $document->getElementsByTagName('iframe');
            $this->assertCount(1, $frames);
            $this->assertSame(get_string('iframetitle', 'mod_etherpadlite', $name), $frames->item(0)->getAttribute('title'));
        }
    }
}
