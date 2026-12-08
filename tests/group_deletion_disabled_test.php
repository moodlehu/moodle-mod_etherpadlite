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
 * Tests for disabled group pad deletion.
 *
 * @package mod_etherpadlite
 * @category test
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_etherpadlite;

use core\task\manager;
use mod_etherpadlite\task\delete_moodle_group_pad;

/**
 * Tests for disabled group pad deletion.
 *
 * @package mod_etherpadlite
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class group_deletion_disabled_test extends \advanced_testcase {
    /**
     * Deletion triggers with disabled and enabled settings.
     *
     * @return array
     */
    public static function settings(): array {
        $cases = [];
        foreach (['group deletion', 'grouping unassignment', 'group mode disabled'] as $trigger) {
            $cases["$trigger: never"] = [$trigger, 0, 0];
            $cases["$trigger: one hour"] = [$trigger, 2, 1];
        }
        return $cases;
    }

    /**
     * Only schedule a deletion task when deletion is enabled.
     *
     * @dataProvider settings
     * @param string $trigger Event that schedules deletion
     * @param int $setting Configured deletion option
     * @param int $expectedtasks Expected number of deletion tasks
     */
    public function test_deletion_setting(string $trigger, int $setting, int $expectedtasks): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('deletemgrouppad', $setting, 'etherpadlite');
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $grouping = $generator->create_grouping(['courseid' => $course->id]);
        $group = $generator->create_group(['courseid' => $course->id]);
        groups_assign_grouping($grouping->id, $group->id);
        $activity = $generator->create_module('etherpadlite', [
            'course' => $course->id,
            'groupmode' => SEPARATEGROUPS,
            'groupingid' => $grouping->id,
        ]);
        $mapping = $DB->get_record('etherpadlite_mgroups', [
            'padid' => $activity->id,
            'groupid' => $group->id,
        ], '*', MUST_EXIST);

        if ($trigger === 'group deletion') {
            groups_delete_group($group->id);
        } else if ($trigger === 'grouping unassignment') {
            groups_unassign_grouping($grouping->id, $group->id);
        } else {
            $cm = get_coursemodule_from_instance('etherpadlite', $activity->id, $course->id, false, MUST_EXIST);
            set_coursemodule_groupmode($cm->id, NOGROUPS);
            $cm = get_coursemodule_from_id('etherpadlite', $cm->id, $course->id, false, MUST_EXIST);
            \core\event\course_module_updated::create_from_cm($cm)->trigger();
        }

        $this->assertCount($expectedtasks, manager::get_adhoc_tasks(delete_moodle_group_pad::class));
        $this->assertTrue($DB->record_exists('etherpadlite_mgroups', ['id' => $mapping->id]));
    }
}
