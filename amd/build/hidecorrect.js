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
 * AMD module for quizaccess_aigrader hide-correct feature.
 *
 * Marks completed nav buttons and shows an info message when all questions
 * on the current page were already answered correctly in a previous attempt.
 *
 * Adapted from quizaccess_hidecorrect by LMSACE Dev Team.
 *
 * @module     quizaccess_aigrader/hidecorrect
 * @copyright  2026 EssayGradeAI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define(['core/str'], function(Str) {

    /**
     * Show an info message and style nav buttons for completed slots.
     *
     * @param {Array}  slots    Slot numbers completed on this page.
     * @param {string} uniqueid Quiz attempt unique ID.
     */
    const hideSlots = (slots, uniqueid) => {
        const responseForm = document.querySelector('form#responseform');
        const ques = document.querySelectorAll('#responseform .que');
        if (!ques || !responseForm) {
            return;
        }

        // Count how many questions on this page are in the completed list.
        let count = 0;
        slots.forEach(slot => {
            const selector = '#question-' + uniqueid + '-' + slot;
            const question = document.querySelector('#responseform ' + selector);
            if (question !== null) {
                count++;
            }
        });

        // If every question on this page was already answered correctly, show a message.
        if (ques.length === count) {
            Str.get_string('pagequestioncompletes', 'quizaccess_aigrader').then((str) => {
                const wrapper = document.createElement('div');
                wrapper.classList.add('hc-completed-wrapper', 'alert', 'alert-info');
                wrapper.textContent = str;
                responseForm.parentNode.insertBefore(wrapper, responseForm);
                return;
            }).catch(() => {
                // Silent fail  -  string not critical.
            });
        }
    };

    return {
        /**
         * Entry point called by setup_attempt_page().
         *
         * @param {Array}  slots             Completed slots on the current page.
         * @param {string} uniqueid          Attempt unique ID.
         * @param {Array}  completedquestions All completed slots in the quiz.
         */
        init: (slots, uniqueid, completedquestions) => {
            hideSlots(slots, uniqueid);

            // Update nav button appearance for all completed questions.
            if (completedquestions && completedquestions.length > 0) {
                const qnBlock = document.querySelector('#mod_quiz_navblock');
                if (qnBlock) {
                    completedquestions.forEach((id) => {
                        const qnButton = qnBlock.querySelector('#quiznavbutton' + id);
                        if (qnButton !== null) {
                            qnButton.classList.remove('answersaved');
                            qnButton.classList.add('correct');
                        }
                    });
                }
            }
        }
    };
});
