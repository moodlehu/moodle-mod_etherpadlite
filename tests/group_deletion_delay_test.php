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
 * Tests for group pad deletion delays.
 *
 * @package mod_etherpadlite
 * @category test
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_etherpadlite;

use core\task\manager;
use mod_etherpadlite\observer\group as group_observer;
use mod_etherpadlite\task\delete_moodle_group_pad;

/**
 * Tests for group pad deletion delays.
 *
 * @package mod_etherpadlite
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class group_deletion_delay_test extends \advanced_testcase {
    /**
     * Configured delays and the events that schedule deletion.
     *
     * @return array
     */
    public static function delays(): array {
        $cases = [];
        foreach (['group deletion', 'grouping unassignment', 'group mode disabled'] as $trigger) {
            foreach ([1 => 0, 2 => HOURSECS, 3 => 12 * HOURSECS, 4 => DAYSECS] as $setting => $delay) {
                $cases["$trigger: $setting"] = [$trigger, $setting, $delay];
            }
        }
        return $cases;
    }

    /**
     * Verify scheduled delays on each event and execute tasks without waiting for delayed times.
     *
     * @dataProvider delays
     * @param string $trigger Event that schedules deletion
     * @param int $setting Configured deletion option
     * @param int $delay Expected delay in seconds
     */
    public function test_deletion_delay(string $trigger, int $setting, int $delay): void {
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
        $cm = get_coursemodule_from_instance('etherpadlite', $activity->id, $course->id, false, MUST_EXIST);
        $mapping = $DB->get_record('etherpadlite_mgroups', [
            'padid' => $activity->id,
            'groupid' => $group->id,
        ], '*', MUST_EXIST);

        $before = time();
        if ($trigger === 'group deletion') {
            groups_delete_group($group->id);
        } else if ($trigger === 'grouping unassignment') {
            groups_unassign_grouping($grouping->id, $group->id);
        } else {
            set_coursemodule_groupmode($cm->id, NOGROUPS);
            $cm = get_coursemodule_from_id('etherpadlite', $cm->id, $course->id, false, MUST_EXIST);
            \core\event\course_module_updated::create_from_cm($cm)->trigger();
        }
        $after = time();

        $tasks = manager::get_adhoc_tasks(delete_moodle_group_pad::class);
        $this->assertCount(1, $tasks);
        $task = reset($tasks);
        $this->assertGreaterThanOrEqual($before + $delay, $task->get_next_run_time());
        $this->assertLessThanOrEqual($after + $delay, $task->get_next_run_time());

        if ($trigger === 'group mode disabled') {
            $task->execute();
            $this->assertFalse($DB->record_exists('etherpadlite_mgroups', ['id' => $mapping->id]));
        }
    }

    /**
     * Disabled deletion does not have a scheduled runtime.
     */
    public function test_disabled_deletion_has_no_runtime(): void {
        $this->assertNull(group_observer::get_next_runtime(0));
    }

    /**
     * Cron can run an immediately scheduled task.
     */
    public function test_delete_now_runs_through_cron(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('deletemgrouppad', 1, 'etherpadlite');
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $group = $generator->create_group(['courseid' => $course->id]);
        $activity = $generator->create_module('etherpadlite', ['course' => $course->id, 'groupmode' => SEPARATEGROUPS]);
        $cm = get_coursemodule_from_instance('etherpadlite', $activity->id, $course->id, false, MUST_EXIST);
        $mapping = $DB->get_record('etherpadlite_mgroups', ['padid' => $activity->id, 'groupid' => $group->id], '*', MUST_EXIST);
        set_coursemodule_groupmode($cm->id, NOGROUPS);
        $cm = get_coursemodule_from_id('etherpadlite', $cm->id, $course->id, false, MUST_EXIST);
        \core\event\course_module_updated::create_from_cm($cm)->trigger();

        $tasks = manager::get_adhoc_tasks(delete_moodle_group_pad::class);
        $this->assertCount(1, $tasks);
        $task = reset($tasks);
        $this->assertLessThanOrEqual(time(), $task->get_next_run_time());
        ob_start();
        try {
            \core\cron::run_adhoc_task($task->get_id());
        } finally {
            ob_end_clean();
        }
        $this->assertFalse($DB->record_exists('task_adhoc', ['id' => $task->get_id()]));
        $this->assertFalse($DB->record_exists('etherpadlite_mgroups', ['id' => $mapping->id]));
    }
}
