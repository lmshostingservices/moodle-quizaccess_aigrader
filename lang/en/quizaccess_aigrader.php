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
 * Language strings for the AI Grader quiz access rule plugin.
 *
 * @package   quizaccess_aigrader
 * @copyright 2025 Essay Grader AI
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'AI Essay Grading Gate';

// Feature 1: require grading before reattempt.
$string['requiregradingbeforereattempt'] = 'Require essay grading before reattempt';
$string['requiregradingbeforereattempt_help'] = 'If enabled, students cannot start a new quiz attempt until all essay and short-answer questions from their previous attempt have been graded by a teacher or the AI Essay Grader.

When a student tries to start a new attempt while ungraded responses remain, they see a clear message showing the submission time and the number of questions still awaiting grading, rather than being silently blocked. This rule ensures that feedback from one attempt is available to the student before they begin the next, supporting meaningful reflective learning rather than blind reattempting. It works with both teacher-graded and AI-graded essay questions.';
$string['blocked_until_graded'] = 'You cannot start a new attempt. Your previous attempt (submitted {$a->time}) has {$a->count} essay question(s) awaiting grading. Please wait for your teacher to grade your work before retrying.';
$string['plugindescription'] = 'New attempts are blocked until all essay questions from your previous attempt have been graded.';
$string['privacy:metadata'] = 'The AI Grader quiz access rule plugin does not store any personal data.';

// API Credentials.
$string['apicredentials']       = 'API Credentials';
$string['apicredentials_desc']  = 'Enter your AI Grader credentials to enable plugin unlock verification. These credentials are available from your AI Grader dashboard at lms-labs.com.';
$string['siteid']               = 'Site ID';
$string['siteid_desc']          = 'Your unique Site ID from the AI Grader dashboard.';
$string['apikey']               = 'API Key';
$string['apikey_desc']          = 'Your API Key from the AI Grader dashboard.';
$string['centralconfig_fallback'] = '(Fallback - Central Config takes priority if installed)';

// Feature 2: hide correctly-answered questions on reattempt (v1.9.0).
$string['hidecorrect']         = 'Hide certain questions on reattempt';
$string['hidecorrect_help']    = 'When enabled, questions the student answered correctly in their previous attempt are hidden in new attempts — they only see the questions they got wrong.
<b>NOTE: "Each attempt builds on the last" must be enabled under Question behaviour for this quiz.</b>
Leave on "Use site default" to inherit the site-wide admin setting.';
$string['hidecorrectenable']   = 'Hide correctly answered questions in new attempts';
$string['hidepartiallycorrect'] = 'Hide correctly <b>AND</b> partially correctly answered questions in new attempts';
$string['autograde']           = 'Auto-grade hidden questions';
$string['autograde_help']      = 'When enabled, the grade from the previous attempt is automatically carried over to hidden questions in the new attempt, so the teacher does not need to re-grade them.';
$string['autogradeenable']     = 'Auto-grade correct questions from previous attempt';
$string['preventreattempt']    = 'Prevent re-attempting the quiz';
$string['preventreattempt_help'] = 'When enabled, students cannot start a new attempt once they have answered all questions correctly in a previous attempt.';
$string['preventreattemptenable'] = 'Prevent re-attempt after all questions are answered correctly';
$string['usesitedefault']      = 'Use site default';
$string['pagequestioncompletes'] = '<b>All questions on this page were answered correctly in a previous attempt. There is nothing to redo here.</b>';
$string['questioncompletes']   = 'You answered all questions correctly in a previous attempt. You cannot attempt the quiz again.';

// Site-wide admin settings (settings.php).
$string['hidecorrect_siteheading']      = 'Hide Correct Questions — site-wide defaults';
$string['hidecorrect_siteheading_desc'] = 'These defaults apply to every quiz on the site that has "Each attempt builds on the last" enabled, without any per-quiz configuration. Individual quizzes can still override them by selecting a specific option (not "Use site default") in their quiz settings.';
$string['sitewide_hidecorrect']         = 'Default hide mode (site-wide)';
$string['sitewide_hidecorrect_desc']    = 'Choose which questions are hidden when a student reattempts a quiz. Applies globally to all eligible quizzes whose per-quiz setting is "Use site default".';
$string['sitewide_autograde']           = 'Default auto-grade (site-wide)';
$string['sitewide_autograde_desc']      = 'When enabled, marks from the previous attempt are automatically carried over to hidden questions. Applies to all quizzes using the site default.';
$string['sitewide_prevent_reattempt']   = 'Default prevent re-attempt (site-wide)';
$string['sitewide_prevent_reattempt_desc'] = 'When enabled, students who answered all questions correctly cannot start a new attempt. Applies to all quizzes using the site default.';
