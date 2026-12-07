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
 * Quiz access rule — AI Grader + Hide Correct Questions on Reattempt.
 *
 * Feature 1 (original): Block quiz reattempts until essay questions are graded.
 * Feature 2 (new v1.9.0): On a new attempt, hide questions the student answered
 *   correctly in their previous attempt so they only need to redo the wrong ones.
 *   Site-wide admin defaults mean no per-quiz configuration is needed.
 *
 * Hide-correct logic is based on quizaccess_hidecorrect by LMSACE Dev Team.
 * Integrated and enhanced with site-wide defaults for EssayGradeAI platform.
 *
 * @package   quizaccess_aigrader
 * @copyright 2026 Essay Grader AI
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Access rule that:
 *   1. Blocks reattempts until essay questions are graded.
 *   2. Hides correctly-answered questions in new attempts (optional, with auto-grade).
 */
class quizaccess_aigrader extends \mod_quiz\local\access_rule_base {
    // -----------------------------------------------------------------------
    // Constants for the hide-correct feature.
    // -----------------------------------------------------------------------.

    /** Hide correct feature is disabled for this quiz (or site default is off). */
    const HIDE_DISABLE = 0;

    /** Hide only fully correctly answered questions. */
    const HIDE_CORRECT = 1;

    /** Hide both fully correct AND partially correct answers. */
    const HIDE_PARTIAL = 2;

    // -----------------------------------------------------------------------
    // Settings cache — populated by make() and lazy-loaded as a fallback.
    // We do NOT join {quizaccess_aigrader} in get_settings_sql() because when
    // quizaccess_hidecorrect (LMSACE) is also active, Moodle concatenates both
    // plugins' SQL fragments into one SELECT.  LMSACE uses a bare "hidecorrect"
    // column reference; if our table is also joined, MySQL cannot resolve which
    // table owns it and throws "Column 'hidecorrect' in SELECT is ambiguous".
    // -----------------------------------------------------------------------.

    /** @var \stdClass|null cached row from {quizaccess_aigrader} */
    private $aigradersettings = null;

    /**
     * Override constructor so make() can inject the already-fetched settings row,
     * avoiding an extra DB query per request.
     *
     * @param \mod_quiz\quiz_settings $quizobj
     * @param int                     $timenow
     * @param \stdClass|null          $settings Row from {quizaccess_aigrader}, or null.
     */
    public function __construct($quizobj, $timenow, $settings = null) {
        parent::__construct($quizobj, $timenow);
        $this->aigradersettings = $settings;
    }

    /**
     * Return the {quizaccess_aigrader} row for this quiz, fetching from DB only
     * if it was not already injected via the constructor.
     *
     * @return \stdClass  Always an object (empty stdClass when no row exists).
     */
    private function get_aigrader_settings() {
        global $DB;
        if ($this->aigradersettings === null) {
            $row = $DB->get_record('quizaccess_aigrader', ['quizid' => $this->quiz->id]);
            $this->aigradersettings = $row ?: new \stdClass();
        }
        return $this->aigradersettings;
    }

    // -----------------------------------------------------------------------
    // Core access-rule API.
    // -----------------------------------------------------------------------.

    /**
     * Return an instance of this rule if either feature is active for this quiz.
     *
     * @param \mod_quiz\quiz_settings $quizobj
     * @param int $timenow
     * @param bool $canignoretimelimits
     */
    public static function make(\mod_quiz\quiz_settings $quizobj, $timenow, $canignoretimelimits) {
        global $DB, $SESSION;

        // Store "previous page" navigation info for hide-correct redirect logic.
        if (optional_param('previous', false, PARAM_BOOL)) {
            $attemptid = optional_param('attempt', 0, PARAM_INT);
            $thispage  = optional_param('thispage', 0, PARAM_INT);
            $SESSION->quizaccess_aigrader_hc_prev[] = ['attemptid' => $attemptid, 'thispage' => $thispage];
        }

        $quiz     = $quizobj->get_quiz();
        $settings = $DB->get_record('quizaccess_aigrader', ['quizid' => $quiz->id]);

        // Feature 1: require grading before reattempt.
        $requiregrading = $settings ? !empty($settings->requiregrading) : false;

        // Feature 2: hide correct questions
        // Per-quiz setting (NULL = "use site default").
        $hidecorrect = ($settings && $settings->hidecorrect !== null) ? (int) $settings->hidecorrect : null;
        if ($hidecorrect === null) {
            $hidecorrect = (int) get_config('quizaccess_aigrader', 'sitewide_hidecorrect');
        }
        // The hide-correct feature requires "each attempt builds on the last".
        $hidecorrectactive = ($hidecorrect > self::HIDE_DISABLE) && !empty($quiz->attemptonlast);

        if ($requiregrading || $hidecorrectactive) {
            return new self($quizobj, $timenow, $settings ?: null);
        }

        return null;
    }

    /**
     * Called when a quiz attempt page is loaded.
     * Injects CSS/JS to hide correctly-answered questions from the previous attempt.
     *
     * @param int $page
     */
    public function setup_attempt_page($page) {

        if ($page->pagetype !== 'mod-quiz-attempt') {
            return false;
        }

        if (!$this->get_effective_hidecorrect()) {
            return false;
        }

        // Only works when "each attempt builds on the last" is configured.
        if (empty($this->quiz->attemptonlast)) {
            return false;
        }

        $this->get_correct_questions_fromprevious($page);
    }

    /**
     * Called when the current attempt is finished.
     * Auto-grades hidden questions by carrying over marks from the previous attempt.
     */
    public function current_attempt_finished() {

        // Feature 1: no action needed at finish.

        // Feature 2: auto-grade hidden questions.
        $autograde = $this->get_effective_autograde();
        if (!$autograde) {
            return true;
        }

        if ($attemptid = optional_param('attempt', 0, PARAM_INT)) {
            $lastattempt = $this->user_previous_finished_attempt($attemptid);
            if (!$lastattempt) {
                return false;
            }

            $attemptobj = quiz_create_attempt_handling_errors($attemptid, $this->quizobj->get_cmid());
            $quba       = question_engine::load_questions_usage_by_activity($attemptobj->get_attempt()->uniqueid);
            $prevquba   = question_engine::load_questions_usage_by_activity($lastattempt->uniqueid);
            $hidecorrect = $this->get_effective_hidecorrect();

            $attempthasmanualgrade = false;
            foreach ($attemptobj->get_slots() as $slot) {
                $qa         = $quba->get_question_attempt($slot);
                $prevqstate = $prevquba->get_question_state($slot, true);

                if (
                    ($qa->get_state() == question_state::$needsgrading && $qa->get_num_steps() == 2)
                        || $prevqstate == question_state::$mangrright
                ) {
                    $result = false;
                    if ($hidecorrect == self::HIDE_PARTIAL) {
                        if (
                            $prevqstate == question_state::$gradedright
                                || $prevqstate == question_state::$mangrright
                                || $prevqstate == question_state::$mangrpartial
                                || $prevqstate == question_state::$gradedpartial
                        ) {
                            $result = true;
                        }
                    } else {
                        if (
                            $prevqstate == question_state::$gradedright
                                || $prevqstate == question_state::$mangrright
                        ) {
                            $result = true;
                        }
                    }

                    if ($result) {
                        $gradedmark      = $prevquba->get_question_mark($slot);
                        $prevqa          = $prevquba->get_question_attempt($slot);
                        $comment         = '';
                        $prevgradeduser  = '';
                        $commentformat   = '';

                        foreach ($prevqa->get_step_iterator() as $step) {
                            if ($step->get_state()->is_commented()) {
                                $prevgradeduser = $step->get_user_id();
                                $comment        = $step->get_behaviour_var('comment');
                                $commentformat  = $step->get_behaviour_var('commentformat');
                            }
                        }

                        if ($prevgradeduser) {
                            $attempthasmanualgrade = true;
                            $qa->manual_grade($comment, $gradedmark, $commentformat, null, $prevgradeduser);
                            $quba->get_observer()->notify_attempt_modified($qa);
                        }
                    }
                }
            }

            if ($attempthasmanualgrade) {
                $this->process_autograded_actions($quba, $attemptobj);
            }
        }
    }

    /**
     * Add quiz settings form fields for both features.
     *
     * @param \mod_quiz_mod_form $quizform
     * @param \MoodleQuickForm $mform
     */
    public static function add_settings_form_fields(
        \mod_quiz_mod_form $quizform,
        \MoodleQuickForm $mform
    ) {
        global $DB;

        // Load saved settings for this quiz (if editing)
        // We cannot rely on get_settings_sql() — it returns empty to avoid the
        // "Column 'hidecorrect' is ambiguous" MySQL error when quizaccess_hidecorrect
        // (LMSACE) is also installed. And get_settings_form_fields_data() is only
        // called by Moodle 4.3+. The safest cross-version approach: read the URL
        // param 'update' (the cmid), resolve it to the quiz instance ID, and
        // query our table directly. optional_param is safe here — Moodle's own
        // form submission already validated the sesskey before rendering.
        $saved = null;
        $cmid  = optional_param('update', 0, PARAM_INT); // Present when editing existing activity.
        if ($cmid > 0) {
            $cm = get_coursemodule_from_id('quiz', $cmid);
            if ($cm) {
                $saved = $DB->get_record('quizaccess_aigrader', ['quizid' => $cm->instance]);
            }
        }

        // Helpers: pick saved value, fall back to supplied default.
        $req   = ($saved && !empty($saved->requiregrading)) ? 1 : 0;
        $hc    = ($saved && $saved->hidecorrect !== null) ? (int)$saved->hidecorrect : -1;
        $ag    = ($saved && $saved->hidecorrect_autograde !== null) ? (int)$saved->hidecorrect_autograde : -1;
        $pr    = ($saved && $saved->hidecorrect_prevent_reattempt !== null) ? (int)$saved->hidecorrect_prevent_reattempt : -1;

        // Feature 1: require grading before reattempt.
        $mform->addElement(
            'advcheckbox',
            'aigraderrequiregrading',
            get_string('requiregradingbeforereattempt', 'quizaccess_aigrader'),
            get_string('requiregradingbeforereattempt_help', 'quizaccess_aigrader')
        );
        $mform->setDefault('aigraderrequiregrading', $req);

        // Feature 2: hide correct questions.
        $sitedefaultvalue  = (int) get_config('quizaccess_aigrader', 'sitewide_hidecorrect');
        $sitedefaultlabels = [
            self::HIDE_DISABLE => get_string('disable'),
            self::HIDE_CORRECT => get_string('hidecorrectenable', 'quizaccess_aigrader'),
            self::HIDE_PARTIAL => get_string('hidepartiallycorrect', 'quizaccess_aigrader'),
        ];
        $sitedefaultlabel  = $sitedefaultlabels[$sitedefaultvalue] ?? get_string('disable');

        $hideoptions = [
            -1 => get_string('usesitedefault', 'quizaccess_aigrader') . ' (' . $sitedefaultlabel . ')',
            self::HIDE_DISABLE => get_string('disable'),
            self::HIDE_CORRECT => get_string('hidecorrectenable', 'quizaccess_aigrader'),
            self::HIDE_PARTIAL => get_string('hidepartiallycorrect', 'quizaccess_aigrader'),
        ];
        $mform->addElement(
            'select',
            'hidecorrect',
            get_string('hidecorrect', 'quizaccess_aigrader'),
            $hideoptions
        );
        $mform->addHelpButton('hidecorrect', 'hidecorrect', 'quizaccess_aigrader');
        $mform->setDefault('hidecorrect', $hc);

        $siteautogradevalue = (int) get_config('quizaccess_aigrader', 'sitewide_autograde');
        $siteautogradelabel = $siteautogradevalue
            ? get_string('autogradeenable', 'quizaccess_aigrader')
            : get_string('disable');
        $autooptions = [
            -1 => get_string('usesitedefault', 'quizaccess_aigrader') . ' (' . $siteautogradelabel . ')',
            self::HIDE_DISABLE => get_string('disable'),
            self::HIDE_CORRECT => get_string('autogradeenable', 'quizaccess_aigrader'),
        ];
        $mform->addElement(
            'select',
            'hidecorrect_autograde',
            get_string('autograde', 'quizaccess_aigrader'),
            $autooptions
        );
        $mform->addHelpButton('hidecorrect_autograde', 'autograde', 'quizaccess_aigrader');
        $mform->setDefault('hidecorrect_autograde', $ag);
        $mform->hideIf('hidecorrect_autograde', 'hidecorrect', 'eq', self::HIDE_DISABLE);

        $siteprevrevalue  = (int) get_config('quizaccess_aigrader', 'sitewide_prevent_reattempt');
        $siteprevrelabel  = $siteprevrevalue
            ? get_string('preventreattemptenable', 'quizaccess_aigrader')
            : get_string('disable');
        $preoptions = [
            -1 => get_string('usesitedefault', 'quizaccess_aigrader') . ' (' . $siteprevrelabel . ')',
            self::HIDE_DISABLE => get_string('disable'),
            self::HIDE_CORRECT => get_string('preventreattemptenable', 'quizaccess_aigrader'),
        ];
        $mform->addElement(
            'select',
            'hidecorrect_prevent_reattempt',
            get_string('preventreattempt', 'quizaccess_aigrader'),
            $preoptions
        );
        $mform->addHelpButton('hidecorrect_prevent_reattempt', 'preventreattempt', 'quizaccess_aigrader');
        $mform->setDefault('hidecorrect_prevent_reattempt', $pr);
        $mform->hideIf('hidecorrect_prevent_reattempt', 'hidecorrect', 'eq', self::HIDE_DISABLE);
    }

    /**
     * Save settings for both features.
     *
     * When hidecorrect = -1 ("use site default"), we store NULL in the DB.
     * NULL = "inherit site-wide default" (no per-quiz override).
     *
     * @param mixed $quiz
     */
    public static function save_settings($quiz) {
        global $DB;

        $requiregrading = !empty($quiz->aigraderrequiregrading) ? 1 : 0;

        // 1 means "use site default" → store NULL.
        $hidecorrect = isset($quiz->hidecorrect) ? (int) $quiz->hidecorrect : -1;
        if ($hidecorrect === -1) {
            $hidecorrect = null;
        }
        $autograde = isset($quiz->hidecorrect_autograde) ? (int) $quiz->hidecorrect_autograde : -1;
        if ($autograde === -1) {
            $autograde = null;
        }
        $preventreattempt = isset($quiz->hidecorrect_prevent_reattempt) ? (int) $quiz->hidecorrect_prevent_reattempt : -1;
        if ($preventreattempt === -1) {
            $preventreattempt = null;
        }

        $existing = $DB->get_record('quizaccess_aigrader', ['quizid' => $quiz->id]);
        $anythingset = ($requiregrading || $hidecorrect !== null || $autograde !== null || $preventreattempt !== null);

        if ($existing) {
            $existing->requiregrading              = $requiregrading;
            $existing->hidecorrect                 = $hidecorrect;
            $existing->hidecorrect_autograde       = $autograde;
            $existing->hidecorrect_prevent_reattempt = $preventreattempt;
            $DB->update_record('quizaccess_aigrader', $existing);
        } else if ($anythingset) {
            $record                              = new \stdClass();
            $record->quizid                      = $quiz->id;
            $record->requiregrading              = $requiregrading;
            $record->hidecorrect                 = $hidecorrect;
            $record->hidecorrect_autograde       = $autograde;
            $record->hidecorrect_prevent_reattempt = $preventreattempt;
            $DB->insert_record('quizaccess_aigrader', $record);
        }
    }

    /**
     * Load saved settings back into the quiz settings form.
     *
     * Without this method, reopening quiz settings always shows the form
     * defaults (unchecked / "Use site default") regardless of what was saved.
     *
     * @param  \stdClass $quiz  Quiz record (must have ->id).
     * @return array           Keyed array of form field name → saved value.
     */
    public static function get_settings_form_fields_data($quiz) {
        global $DB;
        $settings = $DB->get_record('quizaccess_aigrader', ['quizid' => $quiz->id]);
        if (!$settings) {
            return [];
        }
        // NULL in DB means "use site default" which maps to form value -1.
        return [
            'aigraderrequiregrading'       => !empty($settings->requiregrading) ? 1 : 0,
            'hidecorrect'                  => ($settings->hidecorrect !== null)
                                                ? (int) $settings->hidecorrect : -1,
            'hidecorrect_autograde'        => ($settings->hidecorrect_autograde !== null)
                                                ? (int) $settings->hidecorrect_autograde : -1,
            'hidecorrect_prevent_reattempt' => ($settings->hidecorrect_prevent_reattempt !== null)
                                                ? (int) $settings->hidecorrect_prevent_reattempt : -1,
        ];
    }

    /**
     * Delete settings when quiz is deleted.
     *
     * @param mixed $quiz
     */
    public static function delete_settings($quiz) {
        global $DB;
        $DB->delete_records('quizaccess_aigrader', ['quizid' => $quiz->id]);
    }

    /**
     * SQL to load settings.
     * Returns numeric indexed array [0, 1, 2] for Moodle 4.x access_manager compatibility.
     *
     * @param int $quizid
     */
    public static function get_settings_sql($quizid) {
        // Return an empty JOIN so {quizaccess_aigrader} is NOT added to Moodle's combined
        // access_manager SELECT.  When quizaccess_hidecorrect (LMSACE Dev Team) is also
        // active, that plugin injects a bare "hidecorrect" column reference into the same
        // SELECT.  If our table is also joined, MySQL sees two tables with a "hidecorrect"
        // column and cannot resolve the ambiguous reference, throwing:
        // "Column 'hidecorrect' in SELECT is ambiguous"
        // Our settings are instead fetched via get_aigrader_settings() (lazy DB load,
        // pre-populated from the $settings row already retrieved in make()).
        return ['', '', []];
    }

    /**
     * Prevent a new attempt if:
     *   - Feature 1: previous attempt has ungraded essay questions, or
     *   - Feature 2: prevent_reattempt is on and all questions were answered correctly.
     *
     * @param mixed $numprevattempts
     * @param mixed $lastattempt
     */
    public function prevent_new_attempt($numprevattempts, $lastattempt) {
        global $CFG;

        if (!$lastattempt) {
            return false;
        }
        if ($lastattempt->state !== 'finished') {
            return false;
        }

        // Feature 1: block until essays are graded.
        if (!empty($this->get_aigrader_settings()->requiregrading)) {
            require_once($CFG->dirroot . '/question/engine/lib.php');
            $ungraded = 0;
            try {
                $quba = \question_engine::load_questions_usage_by_activity($lastattempt->uniqueid);
                foreach ($quba->get_slots() as $slot) {
                    $qa       = $quba->get_question_attempt($slot);
                    $question = $qa->get_question();
                    if (!$question->qtype->is_manual_graded()) {
                        continue;
                    }
                    $state = $qa->get_state()->__toString();
                    if (in_array($state, ['complete', 'needsgrading'])) {
                        $ungraded++;
                    }
                }
            } catch (\Exception $e) {
                return false;
            }

            if ($ungraded > 0) {
                $a        = new \stdClass();
                $a->count = $ungraded;
                $a->time  = userdate($lastattempt->timefinish);
                return get_string('blocked_until_graded', 'quizaccess_aigrader', $a);
            }
        }

        // Feature 2: prevent reattempt when all questions correct.
        $preventreattempt = $this->get_effective_prevent_reattempt();
        $hidecorrect      = $this->get_effective_hidecorrect();

        if ($preventreattempt && $hidecorrect > self::HIDE_DISABLE) {
            $quba              = question_engine::load_questions_usage_by_activity($lastattempt->uniqueid);
            $completedquestions = [];
            foreach ($quba->get_slots() as $slot) {
                $state = $quba->get_question_state($slot, true);
                if ($hidecorrect == self::HIDE_PARTIAL) {
                    if (
                        $state == question_state::$gradedright || $state == question_state::$gradedpartial
                            || $state == question_state::$mangrright || $state == question_state::$mangrpartial
                    ) {
                        $completedquestions[] = $slot;
                    }
                } else {
                    if ($state == question_state::$mangrright || $state == question_state::$gradedright) {
                        $completedquestions[] = $slot;
                    }
                }
            }
            if (count($quba->get_slots()) == count($completedquestions)) {
                global $OUTPUT;
                return $OUTPUT->render_from_template(
                    'core/notification_warning',
                    ['message' => get_string('questioncompletes', 'quizaccess_aigrader')]
                );
            }
        }

        return false;
    }

    /**
     * Description shown on quiz page.
     */
    public function description() {
        return get_string('plugindescription', 'quizaccess_aigrader');
    }

    /**
     * No preflight check needed.
     *
     * @param int $attemptid
     */
    public function is_preflight_check_required($attemptid) {
        return false;
    }

    // -----------------------------------------------------------------------
    // Effective-value helpers (per-quiz → site-wide fallback).
    // -----------------------------------------------------------------------.

    /**
     * Get the effective hide-correct mode for this quiz.
     * Reads per-quiz setting first; falls back to site-wide admin setting.
     *
     * @return int HIDE_DISABLE | HIDE_CORRECT | HIDE_PARTIAL
     */
    protected function get_effective_hidecorrect() {
        $s = $this->get_aigrader_settings();
        $perquiz = isset($s->hidecorrect) ? $s->hidecorrect : null;
        if ($perquiz !== null && $perquiz >= 0) {
            return (int) $perquiz;
        }
        return (int) get_config('quizaccess_aigrader', 'sitewide_hidecorrect');
    }

    /**
     * Get the effective auto-grade setting for this quiz.
     *
     * @return int 0 = off, 1 = on
     */
    protected function get_effective_autograde() {
        $s = $this->get_aigrader_settings();
        $perquiz = isset($s->hidecorrect_autograde) ? $s->hidecorrect_autograde : null;
        if ($perquiz !== null && $perquiz >= 0) {
            return (int) $perquiz;
        }
        return (int) get_config('quizaccess_aigrader', 'sitewide_autograde');
    }

    /**
     * Get the effective prevent-reattempt setting for this quiz.
     *
     * @return int 0 = off, 1 = on
     */
    protected function get_effective_prevent_reattempt() {
        $s = $this->get_aigrader_settings();
        $perquiz = isset($s->hidecorrect_prevent_reattempt) ? $s->hidecorrect_prevent_reattempt : null;
        if ($perquiz !== null && $perquiz >= 0) {
            return (int) $perquiz;
        }
        return (int) get_config('quizaccess_aigrader', 'sitewide_prevent_reattempt');
    }

    // -----------------------------------------------------------------------
    // Hide-correct helpers (adapted from quizaccess_hidecorrect by LMSACE).
    // -----------------------------------------------------------------------.

    /**
     * Find the most recent finished attempt for the current user.
     *
     * @return stdClass|false
     */
    protected function user_last_finished_attempt() {
        global $USER;
        $attempts = quiz_get_user_attempts($this->quiz->id, $USER->id, 'finished', false);
        if (empty($attempts)) {
            return false;
        }
        return end($attempts);
    }

    /**
     * Find the finished attempt immediately before the given attempt ID.
     *
     * @param int $attemptid Current attempt id.
     * @return stdClass|false
     */
    protected function user_previous_finished_attempt($attemptid) {
        global $USER;
        $attempts = quiz_get_user_attempts($this->quiz->id, $USER->id, 'finished', false);
        if (empty($attempts)) {
            return false;
        }
        $attempts = array_reverse($attempts);
        return next($attempts);
    }

    /**
     * Clean up the session entry for the given attempt.
     *
     * @param int|null $attemptid
     */
    protected function clean_up_session($attemptid = null) {
        global $SESSION;
        if (!isset($SESSION->quizaccess_aigrader_hc_prev) || !$attemptid) {
            return;
        }
        $list  = $SESSION->quizaccess_aigrader_hc_prev;
        $index = array_search($attemptid, array_column($list, 'attemptid'));
        if ($index !== false) {
            unset($list[$index]);
            $SESSION->quizaccess_aigrader_hc_prev = array_values($list);
        }
    }

    /**
     * Check whether the session has a stored "previous page" for this attempt.
     *
     * @param int $attemptid
     * @return int|false  The stored page number, or false.
     */
    protected function has_previous_in_session($attemptid) {
        global $SESSION;
        if (empty($SESSION->quizaccess_aigrader_hc_prev)) {
            return false;
        }
        foreach ($SESSION->quizaccess_aigrader_hc_prev as $entry) {
            if (isset($entry['attemptid']) && $entry['attemptid'] == $attemptid) {
                return $entry['thispage'] ?? false;
            }
        }
        return false;
    }

    /**
     * Core hide-correct logic: loads previous attempt, injects CSS/JS to hide
     * correctly-answered question blocks and nav buttons.
     *
     * @param moodle_page $PAGE
     */
    protected function get_correct_questions_fromprevious($PAGE) {
        $lastattempt = $this->user_last_finished_attempt();
        if (!$lastattempt) {
            $this->clean_up_session(optional_param('attempt', 0, PARAM_INT));
            return false;
        }

        $attemptid  = required_param('attempt', PARAM_INT);
        $attemptobj = quiz_create_attempt_handling_errors($attemptid, $this->quizobj->get_cmid());
        $quba       = question_engine::load_questions_usage_by_activity($lastattempt->uniqueid);
        $page       = optional_param('page', 0, PARAM_INT);
        $slots      = $attemptobj->get_slots($page);
        if (empty($slots)) {
            $slots = $quba->get_slots();
        }

        [$hasincompletequestions, $completed] = $this->is_page_has_incomplete_questions($page, $attemptobj, $quba);

        $hidecorrect       = $this->get_effective_hidecorrect();
        $completedquestions = [];
        $pendingquestions   = [];
        foreach ($attemptobj->get_slots() as $slot) {
            $state = $quba->get_question_state($slot, true);
            if ($hidecorrect == self::HIDE_PARTIAL) {
                if (
                    $state == question_state::$gradedright || $state == question_state::$gradedpartial
                        || $state == question_state::$mangrright || $state == question_state::$mangrpartial
                ) {
                    $completedquestions[] = $slot;
                } else {
                    $pendingquestions[] = $slot;
                }
            } else {
                if ($state == question_state::$mangrright || $state == question_state::$gradedright) {
                    $completedquestions[] = $slot;
                } else {
                    $pendingquestions[] = $slot;
                }
            }
        }

        // If this page has no incomplete questions, redirect to the next page that does.
        if (!$hasincompletequestions) {
            $attemptobj->set_currentpage($page);
            $totalpages = $attemptobj->get_num_pages();
            $nextpage   = null;

            if ($thispage = $this->has_previous_in_session($attemptid)) {
                for ($p = $page - 1; $p >= 0; $p--) {
                    $hasincomplete = $this->is_page_has_incomplete_questions($p, $attemptobj, $quba)[0];
                    if ($hasincomplete) {
                        $nextpage = new \moodle_url('/mod/quiz/attempt.php', [
                            'attempt' => $attemptid,
                            'cmid'    => $this->quizobj->get_cmid(),
                            'page'    => $p,
                        ]);
                        break;
                    }
                    $attemptobj->set_currentpage($p);
                }
            } else {
                for ($p = $page + 1; $p < $totalpages; $p++) {
                    $hasincomplete = $this->is_page_has_incomplete_questions($p, $attemptobj, $quba)[0];
                    if ($hasincomplete) {
                        $nextpage = new \moodle_url('/mod/quiz/attempt.php', [
                            'attempt' => $attemptid,
                            'cmid'    => $this->quizobj->get_cmid(),
                            'page'    => $p,
                        ]);
                        break;
                    }
                    $attemptobj->set_currentpage($p);
                }
            }

            if (is_null($nextpage)) {
                if ($pendingquestions) {
                    $slotpage = $attemptobj->get_question_page(reset($pendingquestions));
                    $attemptobj->set_currentpage($slotpage);
                }
                $nextpage = $attemptobj->summary_url();
            }

            $this->clean_up_session($attemptid);
            redirect($nextpage);
        }

        $uniqueid = $attemptobj->get_attempt()->uniqueid;
        $PAGE->requires->js_call_amd(
            'quizaccess_aigrader/hidecorrect',
            'init',
            [$completed, $uniqueid, $completedquestions]
        );
        $this->generate_dynamic_css($completed, $uniqueid, $completedquestions);
        $this->clean_up_session($attemptid);
    }

    /**
     * Determine whether the given page has any incomplete questions.
     *
     * @param int $page
     * @param quiz_attempt $attemptobj
     * @param question_usage_by_activity $quba
     * @return array [bool $hasincomplete, array $completedslots]
     */
    protected function is_page_has_incomplete_questions($page, $attemptobj, $quba) {
        $slots       = $attemptobj->get_slots($page);
        if (empty($slots)) {
            $slots = $quba->get_slots();
        }
        $completed   = [];
        $hidecorrect = $this->get_effective_hidecorrect();

        foreach ($slots as $slot) {
            $state = $quba->get_question_state($slot, true);
            if ($hidecorrect == self::HIDE_PARTIAL) {
                if (
                    $state == question_state::$gradedright || $state == question_state::$gradedpartial
                        || $state == question_state::$mangrright || $state == question_state::$mangrpartial
                ) {
                    $completed[] = $slot;
                }
            } else {
                if ($state == question_state::$mangrright || $state == question_state::$gradedright) {
                    $completed[] = $slot;
                }
            }
        }

        return [(count($slots) > count($completed)), $completed];
    }

    /**
     * Inject CSS to hide correctly-answered question blocks and nav buttons.
     *
     * @param array  $completed          Slot IDs of correct questions on this page.
     * @param string $uniqueid           Quiz attempt uniqueid.
     * @param array  $completedquestions All correct slot IDs in the entire quiz.
     */
    protected function generate_dynamic_css($completed, $uniqueid, $completedquestions = []) {
        global $CFG;

        // Hide nav buttons for all completed questions.
        if (!empty($completedquestions)) {
            $rules = '.qnbutton#quiznavbutton' .
                implode(', .qnbutton#quiznavbutton', $completedquestions) . ' { display: none; }';
            $style = 'section#mod_quiz_navblock { ' . $rules . ' }';
            $CFG->additionalhtmltopofbody .= \html_writer::tag('style', $style);
        }

        if (empty($completed)) {
            return false;
        }

        // Hide question blocks for completed questions on this page.
        $rule = '';
        foreach ($completed as $questionid) {
            $selector = '#responseform #question-' . $uniqueid . '-' . $questionid;
            $rule .= $selector . ' { display: none; }';
        }
        $CFG->additionalhtmltopofbody .= \html_writer::tag('style', $rule);
    }

    /**
     * Persist the auto-graded marks and recompute the final grade.
     *
     * @param question_usage_by_activity $quba
     * @param quiz_attempt $quizattempt
     */
    protected function process_autograded_actions($quba, $quizattempt) {
        global $DB;

        $transaction = $DB->start_delegated_transaction();
        $timestamp   = time();
        question_engine::save_questions_usage_by_activity($quba);

        $attempt                = $quizattempt->get_attempt();
        $attempt->timemodified  = $timestamp;
        if ($attempt->state == $quizattempt::FINISHED) {
            $attempt->sumgrades = $quba->get_total_mark();
        }
        $DB->update_record('quiz_attempts', $attempt);

        if (!$quizattempt->is_preview() && $attempt->state == $quizattempt::FINISHED) {
            if (method_exists('\mod_quiz\grade_calculator', 'recompute_final_grade')) {
                \mod_quiz\grade_calculator::create($this->quizobj)->recompute_final_grade();
            } else {
                quiz_save_best_grade($this->quiz);
            }
        }

        $transaction->allow_commit();
    }
}
