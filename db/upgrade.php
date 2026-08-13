<?php
defined('MOODLE_INTERNAL') || die();

function xmldb_quizaccess_aigrader_upgrade($oldversion) {
    if ($oldversion < 2026042200) {
        upgrade_plugin_savepoint(true, 2026042200, 'quizaccess', 'aigrader');
    }
    return true;
}
