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

namespace enrol_self\external;
use external_api;
use external_function_parameters;
use external_value;
use external_single_structure;
use external_warnings;

/**
 * External function for generating new enrolment key.
 *
 * @package enrol_self
 * @copyright Gleimer Mora <gleimermora@catalyst-au.net>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class generate_key extends external_api {
    /**
     * Returns description of method parameters
     *
     * @return external_function_parameters
     */
    public static function execute_parameters() {
        return new external_function_parameters([
            'id' => new external_value(PARAM_INT, 'Course or Group id'),
            'ctx' => new external_value(PARAM_TEXT, 'Context'),
        ]);
    }

    /**
     * Generates a random enrol key.
     *
     * @param int $id
     * @param string $ctx
     * @return array
     * @throws invalid_parameter_exception
     */
    public static function execute($id, $ctx) {
        $warnings = [];
        $key = '';
        $params = self::validate_parameters(self::execute_parameters(), ['id' => $id, 'ctx' => $ctx]);
        // Update params to validated types.
        $id = $params['id'];
        $ctx = $params['ctx'];

        $obj = null;
        if ($ctx === 'course') {
            $obj = get_course($params['id']);
        } else if ($ctx === 'group') {
            // New group.
            if (0 === $params['id']) {
                $len = get_config('enrol_self', 'randomkeylen');
                return ['key' => generate_password($len), 'warnings' => $warnings];
            }
            $obj = groups_get_group($params['id']);
        }
        $enrol = enrol_get_plugin('self');
        if (empty($enrol) || empty($obj)) {
            throw new \invalid_parameter_exception('generatefailed', 'enrol_self');
        }

        // We know this is being called AJAX. We need to do some simple permission checks here on the user.
        // There could be a potential vulnerability here for someone to mass generate keys and attempt a crypto attack.
        // We should atleast ensure the user has permissions to generate the key.
        if ($ctx === 'course') {
            $context = \context_course::instance($obj->id);
            require_capability('enrol/self:config', $context);
        } else {
            $context = \context_course::instance($obj->courseid);
            require_capability('moodle/course:managegroups', $context);
        }

        $key = $enrol->get_enrol_key_from_template($obj);

        // Check whether this key was adheres to the password policy (is complex enough).
        $valid = check_password_policy($key, $errs);
        if (!$valid) {
            // We only want to warn users but still provide a key, they may only need to make a small change to pass.
            $warnings[] = [
                'warningcode' => 'insufficient',
                'message' => get_string('insufficientcomplexity', 'enrol_self'),
            ];
        }

        return [
            'key' => $key,
            'warnings' => $warnings,
        ];
    }

    /**
     * Returns a random enrol key.
     *
     * @return external_single_structure
     */
    public static function execute_returns() {
        return new external_single_structure(
            [
                'key' => new external_value(PARAM_TEXT, 'Generated enrolment key'),
                'warnings' => new external_warnings()
            ]
        );
    }
}
