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
 * Tests for group pad deletion identifiers.
 *
 * @package mod_etherpadlite
 * @category test
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_etherpadlite;

use core\task\manager;
use mod_etherpadlite\task\delete_moodle_group_pad;

/**
 * Tests for group pad deletion identifiers.
 *
 * @package mod_etherpadlite
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class group_deletion_mapping_test extends \advanced_testcase {
    /**
     * Events that schedule a group pad deletion.
     *
     * @return array
     */
    public static function triggers(): array {
        return [
            'group deletion' => ['group deletion'],
            'grouping unassignment' => ['grouping unassignment'],
        ];
    }

    /**
     * The task must retain both the activity and mapping IDs for each affected activity.
     *
     * @dataProvider triggers
     * @param string $trigger Event that schedules deletion
     */
    public function test_task_targets_correct_mapping(string $trigger): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('deletemgrouppad', 2, 'etherpadlite');
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $grouping = $generator->create_grouping(['courseid' => $course->id]);
        $othergroup = $generator->create_group(['courseid' => $course->id]);
        $group = $generator->create_group(['courseid' => $course->id]);
        groups_assign_grouping($grouping->id, $othergroup->id);
        groups_assign_grouping($grouping->id, $group->id);
        $activities = [];
        $mappings = [];
        $othermappings = [];
        for ($i = 0; $i < 2; $i++) {
            $activity = $generator->create_module('etherpadlite', [
                'course' => $course->id,
                'groupmode' => SEPARATEGROUPS,
                'groupingid' => $grouping->id,
            ]);
            $activities[$activity->id] = $activity;
            $mappings[$activity->id] = $DB->get_record('etherpadlite_mgroups', [
                'padid' => $activity->id,
                'groupid' => $group->id,
            ], '*', MUST_EXIST);
            $othermappings[$activity->id] = $DB->get_record('etherpadlite_mgroups', [
                'padid' => $activity->id,
                'groupid' => $othergroup->id,
            ], '*', MUST_EXIST);
            $this->assertNotEquals($activity->id, $mappings[$activity->id]->id);
        }

        if ($trigger === 'group deletion') {
            groups_delete_group($group->id);
        } else {
            groups_unassign_grouping($grouping->id, $group->id);
        }

        $tasks = manager::get_adhoc_tasks(delete_moodle_group_pad::class);
        $this->assertCount(2, $tasks);
        $seen = [];
        foreach ($tasks as $task) {
            $data = $task->get_custom_data();
            $this->assertArrayHasKey($data->etherpadliteid, $activities);
            $activity = $activities[$data->etherpadliteid];
            $mapping = $mappings[$data->etherpadliteid];
            $this->assertEquals($mapping->id, $data->mrouppadid);
            $this->assertEquals($group->id, $data->mgroupid);
            $this->assertSame($activity->uri . $group->id, $data->paduri);
            $seen[] = $data->etherpadliteid;

            $task->execute();
            $this->assertFalse($DB->record_exists('etherpadlite_mgroups', ['id' => $mapping->id]));
        }
        $this->assertEqualsCanonicalizing(array_keys($activities), $seen);
        foreach ($othermappings as $mapping) {
            $this->assertTrue($DB->record_exists('etherpadlite_mgroups', ['id' => $mapping->id]));
        }
    }
}
