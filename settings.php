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
 * Admin settings for quizaccess_aigrader.
 *
 * Site-wide defaults for the hide-correct feature mean admins do NOT have to
 * configure each quiz individually — enabling the setting here applies it to
 * every quiz that has "Each attempt builds on the last" turned on.
 *
 * @package   quizaccess_aigrader
 * @copyright 2026 Essay Grader AI
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// NOTE: Do NOT manually call $ADMIN->add() here.
// For quizaccess plugins, Moodle's quiz module settings loader automatically
// registers $settings under the quiz category after this file is included.
// Any manual $ADMIN->add() call duplicates that registration and causes
// "Duplicate admin page name: modsettingsquizcataigrader" debugging errors.

if ($hassiteconfig) {
    // -----------------------------------------------------------------------
    // Section: API credentials (existing).
    // -----------------------------------------------------------------------.
    $settings->add(new admin_setting_heading(
        'quizaccess_aigrader/apicredentials_heading',
        get_string('apicredentials', 'quizaccess_aigrader'),
        get_string('apicredentials_desc', 'quizaccess_aigrader')
    ));

    $settings->add(new admin_setting_configtext(
        'quizaccess_aigrader/siteid',
        get_string('siteid', 'quizaccess_aigrader'),
        get_string('siteid_desc', 'quizaccess_aigrader'),
        ''
    ));

    $settings->add(new admin_setting_configpasswordunmask(
        'quizaccess_aigrader/apikey',
        get_string('apikey', 'quizaccess_aigrader'),
        get_string('apikey_desc', 'quizaccess_aigrader'),
        ''
    ));

    // -----------------------------------------------------------------------
    // Section: Hide correct questions — site-wide defaults (new v1.9.0).
    // -----------------------------------------------------------------------.
    $settings->add(new admin_setting_heading(
        'quizaccess_aigrader/hidecorrect_heading',
        get_string('hidecorrect_siteheading', 'quizaccess_aigrader'),
        get_string('hidecorrect_siteheading_desc', 'quizaccess_aigrader')
    ));

    $hideoptions = [
        0 => get_string('disable'),
        1 => get_string('hidecorrectenable', 'quizaccess_aigrader'),
        2 => get_string('hidepartiallycorrect', 'quizaccess_aigrader'),
    ];
    $settings->add(new admin_setting_configselect(
        'quizaccess_aigrader/sitewide_hidecorrect',
        get_string('sitewide_hidecorrect', 'quizaccess_aigrader'),
        get_string('sitewide_hidecorrect_desc', 'quizaccess_aigrader'),
        0,
        $hideoptions
    ));

    $autooptions = [
        0 => get_string('disable'),
        1 => get_string('autogradeenable', 'quizaccess_aigrader'),
    ];
    $settings->add(new admin_setting_configselect(
        'quizaccess_aigrader/sitewide_autograde',
        get_string('sitewide_autograde', 'quizaccess_aigrader'),
        get_string('sitewide_autograde_desc', 'quizaccess_aigrader'),
        0,
        $autooptions
    ));

    $preoptions = [
        0 => get_string('disable'),
        1 => get_string('preventreattemptenable', 'quizaccess_aigrader'),
    ];
    $settings->add(new admin_setting_configselect(
        'quizaccess_aigrader/sitewide_prevent_reattempt',
        get_string('sitewide_prevent_reattempt', 'quizaccess_aigrader'),
        get_string('sitewide_prevent_reattempt_desc', 'quizaccess_aigrader'),
        0,
        $preoptions
    ));
}
