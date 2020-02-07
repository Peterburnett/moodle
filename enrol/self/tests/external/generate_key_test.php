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

namespace enrol_self;
/**
 * External function for generating new enrolment key.
 *
 * @package enrol_self
 * @copyright Gleimer Mora <gleimermora@catalyst-au.net>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class generate_key_test extends \advanced_testcase {
    /**
     * Test execute
     *
     * @covers \enrol_self_external::execute
     */
    public function test_generate_key() {
        self::resetAfterTest(true);
        $keylength = 10;
        set_config('randomkeylen', $keylength, 'enrol_self');
        $this->setAdminUser();

        $courseidnumber = 123;
        $course = self::getDataGenerator()->create_course(['idnumber' => $courseidnumber]);
        $result = \enrol_self\external\generate_key::execute($course->id, 'course');
        $result = \external_api::clean_returnvalue(\enrol_self\external\generate_key::execute_returns(), $result);
        self::assertEquals($keylength, strlen($result['key']));
        self::assertCount(0, $result['warnings']);

        // Test course enrol key template.
        set_config('coursekeytemplate', 'idnumber', 'enrol_self');
        $result = \enrol_self\external\generate_key::execute($course->id, 'course');
        $result = \external_api::clean_returnvalue(\enrol_self\external\generate_key::execute_returns(), $result);
        self::assertStringStartsWith($courseidnumber . '-', $result['key']);
        self::assertEquals($keylength, strlen($result['key']) - 4);
        self::assertCount(0, $result['warnings']);

        $groupidnumber = 456;
        $group = $this->getDataGenerator()->create_group(['courseid' => $course->id, 'idnumber' => $groupidnumber]);

        // Setting groupkeytemplate not set.
        $result = \enrol_self\external\generate_key::execute($group->id, 'group');
        $result = \external_api::clean_returnvalue(\enrol_self\external\generate_key::execute_returns(), $result);
        self::assertEquals($keylength, strlen($result['key']));
        self::assertCount(0, $result['warnings']);

        // Set course idnumber for group enrol template.
        set_config('groupkeytemplate', 'cidnumber', 'enrol_self');
        $result = \enrol_self\external\generate_key::execute($group->id, 'group');
        $result = \external_api::clean_returnvalue(\enrol_self\external\generate_key::execute_returns(), $result);
        $prefix = join('-', [$courseidnumber]);
        self::assertStringStartsWith($prefix . '-', $result['key']);
        self::assertEquals($keylength, strlen($result['key']) - 4);
        self::assertCount(0, $result['warnings']);

        // Set course and group idnumber for group enrol template.
        set_config('groupkeytemplate', 'cidnumber,gidnumber', 'enrol_self');
        $result = \enrol_self\external\generate_key::execute($group->id, 'group');
        $result = \external_api::clean_returnvalue(\enrol_self\external\generate_key::execute_returns(), $result);
        $prefix = join('-', [$courseidnumber, $groupidnumber]);
        self::assertStringStartsWith($prefix . '-', $result['key']);
        self::assertEquals($keylength, strlen($result['key']) - 8);
        self::assertCount(0, $result['warnings']);
    }

    /**
     * Test execute with missing course.
     *
     * @covers \enrol_self_external::execute
     */
    public function test_generate_key_missing_course() {
        // Test invalid course id.
        $this->expectException('dml_missing_record_exception');
        $result = \enrol_self\external\generate_key::execute(500, 'course');
    }

    /**
     * Test execute with missing group.
     *
     * @covers \enrol_self_external::execute
     */
    public function test_generate_key_missing_group() {
        $this->resetAfterTest(true);
        // Test invalid course id.
        $courseidnumber = 123;
        $course = self::getDataGenerator()->create_course(['idnumber' => $courseidnumber]);
        $group = $this->getDataGenerator()->create_group(['courseid' => $course->id, 'idnumber' => 456]);

        $this->expectException('invalid_parameter_exception');
        $result = \enrol_self\external\generate_key::execute($courseidnumber, 'group');
    }
}
