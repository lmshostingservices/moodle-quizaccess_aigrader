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
 * Upgrade script for quizaccess_aigrader.
 *
 * @package   quizaccess_aigrader
 * @copyright 2026 Essay Grader AI
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the quizaccess_aigrader plugin.
 *
 * @param int $oldversion Previously installed version number.
 * @return bool
 */
function xmldb_quizaccess_aigrader_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    // v1.9.0 (2026032700601): Add three columns to quizaccess_aigrader table for
    //   the hide-correct-questions-on-reattempt feature.
    //   hidecorrect                   — 0=off, 1=correct only, 2=correct+partial.
    //   hidecorrect_autograde         — 0=off, 1=auto-grade hidden questions from prev attempt.
    //   hidecorrect_prevent_reattempt — 0=off, 1=block reattempt once all questions correct.
    //   NULL in any column means "use the site-wide admin default".
    //   No data migration needed — existing records default to 0 (disabled), which
    //   means site-wide defaults apply to every quiz after upgrade.
    if ($oldversion < 2026032700601) {

        $table = new xmldb_table('quizaccess_aigrader');

        $field = new xmldb_field('hidecorrect', XMLDB_TYPE_INTEGER, 9, null, false, null, '0', 'requiregrading');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('hidecorrect_autograde', XMLDB_TYPE_INTEGER, 9, null, false, null, '0', 'hidecorrect');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('hidecorrect_prevent_reattempt', XMLDB_TYPE_INTEGER, 9, null, false, null, '0', 'hidecorrect_autograde');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026032700601, 'quizaccess', 'aigrader');
    }

    // v1.9.1 (2026032700602): No DB changes — documentation update and minor platform fixes.
    if ($oldversion < 2026032700602) {
        upgrade_plugin_savepoint(true, 2026032700602, 'quizaccess', 'aigrader');
    }

    // v1.9.2 (2026032700603): BUG FIX — get_settings_sql() SELECT aliases renamed from
    //   "hidecorrect / hidecorrect_autograde / hidecorrect_prevent_reattempt" to
    //   "aigrader_hidecorrect / aigrader_hidecorrect_autograde / aigrader_hidecorrect_prevent_reattempt"
    //   to prevent MySQL "Column 'hidecorrect' in SELECT is ambiguous" when quizaccess_hidecorrect
    //   (LMSACE) is also installed. No DB schema changes.
    if ($oldversion < 2026032700603) {
        upgrade_plugin_savepoint(true, 2026032700603, 'quizaccess', 'aigrader');
    }

    // v1.9.3 (2026032700604): BUG FIX (complete) — get_settings_sql() now returns an empty
    //   JOIN fragment so {quizaccess_aigrader} is not included in Moodle's combined
    //   access_manager SELECT at all. Root cause: both {quizaccess_aigrader} and LMSACE's
    //   {quizaccess_hidecorrect} table have a column named "hidecorrect"; LMSACE injects it
    //   with no table prefix, causing MySQL ambiguity regardless of how we alias our column.
    //   Settings are now fetched via get_aigrader_settings() (lazy DB load injected through
    //   the constructor from make()). No DB schema changes.
    if ($oldversion < 2026032700604) {
        upgrade_plugin_savepoint(true, 2026032700604, 'quizaccess', 'aigrader');
    }

    // v1.9.4: NAMING FIX — pluginname lang string renamed from
    //   'AI Grader — Essay Grading Gate + Hide Correct Questions' to 'AI Essay Grading Gate'.
    //   Root cause: the feature name 'Hide Correct Questions' was appended to pluginname in
    //   v1.9.0 when that feature was added, resulting in an overly long and awkward name in
    //   Moodle's admin plugin list (Site administration → Plugins). The Hide Correct Questions
    //   feature remains fully present — only the display name is cleaned up.
    //   Changed file: lang/en/quizaccess_aigrader.php. No DB schema changes.
    //   version.php → 2026033103800.
    if ($oldversion < 2026033103800) {
        upgrade_plugin_savepoint(true, 2026033103800, 'quizaccess', 'aigrader');
    }

    // v1.9.5: FIX — settings.php now explicitly registers the settings page in the admin tree
    //   under 'localplugins' to ensure it is accessible via
    //   /admin/settings.php?section=quizaccess_aigrader on all Moodle 4.x builds.
    //   Root cause: Moodle 4.4's quizaccess plugin loader passes 'modsettingquiz' as the
    //   parent node when calling load_settings(), but modsettingquiz is an admin_settingpage
    //   (leaf node), not an admin_category. Adding a child page to a leaf node silently fails,
    //   so the settings page was never registered in the admin navigation tree. Adding an
    //   explicit $ADMIN->add('localplugins', $settings) inside settings.php (guarded by
    //   $hassiteconfig && $settings && !$ADMIN->locate('quizaccess_aigrader')) guarantees
    //   the page is always findable. No DB schema changes. version.php → 2026033103801.
    if ($oldversion < 2026033103801) {
        upgrade_plugin_savepoint(true, 2026033103801, 'quizaccess', 'aigrader');
    }
    // v1.9.8: AMD ENCODING FIX: All non-ASCII characters (em dashes, arrows, box-drawing chars, ellipsis, bullets, emoji, accented Latin) scrubbed from all AMD JS files (amd/src, amd/build, amd/build/*.min.js). Root cause of Moodle primary/secondary navigation menus disappearing site-wide: non-ASCII bytes in any installed plugin's AMD file cause a SyntaxError inside RequireJS's first.js bundle, throwing "No define call for core/first" and aborting the entire AMD module chain. No PHP, DB schema, or functional changes in this release.
    if ($oldversion < 2026042200098) {
        upgrade_plugin_savepoint(true, 2026042200098, 'quizaccess', 'aigrader');
    }

    if ($oldversion < 2026042200101) {
        // FIX-API-DOMAIN: Reverted API endpoint to lms-labs.com (correct domain).
        // essaygraderai.app was the original single-plugin domain; lms-labs.com is correct.
        if (function_exists('opcache_invalidate')) {
            $_pluginDir = realpath(__DIR__ . '/..');
            foreach (['version.php', 'db/upgrade.php'] as $_f) {
                $_full = $_pluginDir . '/' . $_f;
                if (file_exists($_full)) { opcache_invalidate($_full, true); }
            }
        } elseif (function_exists('opcache_reset')) { opcache_reset(); }
        upgrade_plugin_savepoint(true, 2026042200101, 'quizaccess', 'aigrader');
    }

    if ($oldversion < 2026042200102) {
        // Domain update: lms-labs.com → lms-labs.com
        if (function_exists('opcache_invalidate')) {
            $_pluginDir = realpath(__DIR__ . '/..');
            foreach (['version.php', 'lib.php', 'db/upgrade.php'] as $_f) {
                $_full = $_pluginDir . '/' . $_f;
                if (file_exists($_full)) { opcache_invalidate($_full, true); }
            }
        } elseif (function_exists('opcache_reset')) { opcache_reset(); }
        upgrade_plugin_savepoint(true, 2026042200102, 'quizaccess', 'aigrader');
    }

    return true;
}