# AI Essay Grading Gate (quizaccess_aigrader)

## Summary

A quiz access rule that makes each new quiz attempt build on graded feedback: learners wait for their essays to be graded, and can skip questions they already answered correctly.

## Description

AI Essay Grading Gate adds three options to each quiz's settings, with site-wide defaults an administrator can set once.

1. **Require essay grading before reattempt.** A learner cannot start a new attempt while essay or short-answer responses from their previous attempt are still waiting to be graded. Instead of being silently blocked, they see when their attempt was submitted and how many questions are still waiting. It works with teacher grading and with the AI Essay Grader (quiz_aigrader).
2. **Hide correct questions on reattempt.** With "Each attempt builds on the last", questions answered correctly (or, optionally, partly correctly) in the previous attempt are hidden in the new attempt, so learners only redo what they got wrong. Marks for hidden questions can be carried over automatically.
3. **Prevent reattempt after a perfect attempt.** Once a learner has answered every question correctly, they cannot start another attempt.

## Features

- Per-quiz settings, each with a "Use site default" option.
- Site-wide defaults under Site administration > Plugins > Activity modules > Quiz > AI Essay Grading Gate.
- Clear messages to learners explaining why a new attempt is not available yet.
- Stores only quiz settings. No personal data is stored and nothing is sent outside Moodle.

## Requirements

- Moodle 4.2 to 5.3.
- The hide-correct option needs the quiz's "Each attempt builds on the last" question behaviour setting.

## Installation

1. Install the ZIP from Site administration > Plugins > Install plugins, or unzip it into mod/quiz/accessrule/aigrader.
2. Visit Site administration > Notifications to complete the installation.
3. Open a quiz's settings and find the options under "Extra restrictions on attempts".

## Support

Report issues at https://github.com/lmshostingservices/moodle-quizaccess_aigrader/issues.

## Licence

GNU GPL v3 or later.
