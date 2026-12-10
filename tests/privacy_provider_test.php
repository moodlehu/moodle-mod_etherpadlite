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
 * Tests for the privacy metadata provider.
 *
 * @package    mod_etherpadlite
 * @category   test
 * @copyright  2026 mod_etherpadlite contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_etherpadlite;

use core_privacy\local\metadata\collection;
use core_privacy\local\metadata\null_provider;
use core_privacy\local\metadata\types\external_location;
use mod_etherpadlite\privacy\provider;

/**
 * Tests for the privacy metadata provider.
 *
 * @package    mod_etherpadlite
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_etherpadlite\privacy\provider
 */
final class privacy_provider_test extends \advanced_testcase {
    /**
     * The provider declares all external data categories with valid descriptions.
     */
    public function test_external_metadata(): void {
        $this->assertFalse(is_subclass_of(provider::class, null_provider::class));
        $collection = new collection('mod_etherpadlite');
        $this->assertSame($collection, provider::get_metadata($collection));
        $items = $collection->get_collection();
        $this->assertCount(1, $items);
        $location = reset($items);
        $this->assertInstanceOf(external_location::class, $location);
        $this->assertSame('etherpad', $location->get_name());
        $this->assertSame('privacy:metadata:etherpad', $location->get_summary());
        $this->assertSame([
            'userid' => 'privacy:metadata:etherpad:userid',
            'fullname' => 'privacy:metadata:etherpad:fullname',
            'content' => 'privacy:metadata:etherpad:content',
            'session' => 'privacy:metadata:etherpad:session',
        ], $location->get_privacy_fields());

        $strings = array_merge([$location->get_summary()], array_values($location->get_privacy_fields()));
        foreach ($strings as $identifier) {
            $this->assertTrue(get_string_manager()->string_exists($identifier, 'mod_etherpadlite'));
            $this->assertNotEmpty(get_string($identifier, 'mod_etherpadlite'));
        }
    }

    /**
     * Moodle must discover the metadata rather than treating the plugin as a null provider.
     */
    public function test_metadata_is_discoverable(): void {
        $manager = new \core_privacy\manager();
        $metadata = $manager->get_metadata_for_components();
        $this->assertArrayHasKey('mod_etherpadlite', $metadata);
        $items = $metadata['mod_etherpadlite']->get_collection();
        $this->assertCount(1, $items);
        $this->assertInstanceOf(external_location::class, reset($items));
    }
}
