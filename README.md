<p align="center">
  <a href="https://lmshostingservices.com">
    <img src="https://raw.githubusercontent.com/lmshostingservices/lms-labs/main/attached_assets/lms-hosting-logo.png" alt="LMS Hosting Services" height="60">
  </a>
</p>

> **LMS Labs** is the Moodle plugin division of [LMS Hosting Services](https://lmshostingservices.com) — Australia's Moodle™ Certified Partner.

---

# AI Grader Quiz Access Rule

A Moodle quiz access rule plugin that prevents students from starting a new quiz attempt until all essay questions from their previous attempt have been graded.

## Features

- **Block reattempts until graded**: When enabled, students cannot start a new quiz attempt if their previous attempt has essay questions waiting for manual grading.
- **Per-quiz setting**: Enable or disable this feature for individual quizzes.
- **Clear student messaging**: Students see a helpful message explaining why they cannot attempt yet and when their previous attempt was submitted.

## Installation

1. Download or clone this plugin to: `mod/quiz/accessrule/aigrader/`
2. Visit **Site Administration → Notifications** to complete the installation
3. Purge caches: **Site Administration → Development → Purge all caches**

## Usage

1. Edit any quiz settings
2. Scroll to **Extra restrictions on attempts** section
3. Check **Require essay grading before reattempt**
4. Save

When enabled, students who have completed a quiz attempt with essay questions will see a message like:

> "You cannot start a new attempt yet. Your previous attempt (submitted December 2, 2025, 10:30 AM) contains essay questions that are still waiting to be graded. Please wait for your teacher to grade your essays and provide feedback before attempting again."

## How It Works

The plugin uses Moodle's quiz access rule system to intercept new attempt requests. It checks:

1. If the student has a previous finished attempt
2. If that attempt contains questions with state `needsgrading`
3. If so, blocks the new attempt and displays a helpful message

Once all essay questions are graded (marked as `gradedright`, `gradedwrong`, or `gradedpartial`), the student can start a new attempt.

## Compatibility

- **Moodle 4.0+** (requires version 2022041900 or later)
- Works with essay questions and any other manually graded question types

## Pricing

**$50 USD** — one-time purchase per site · lifetime updates · no subscription.

Download at [lms-labs.com/plugins](https://lms-labs.com/plugins).


## ⭐ Why this plugin is unlike anything else available

**Blocks new quiz attempts until the previous attempt's essays are graded**

- Native Moodle quiz access rules restrict attempts by time, date, grade threshold, or number. None of them can check whether the previous attempt's responses have been graded — the concept does not exist in the Moodle quiz access API. Quiz Access Rule fills this gap: a student cannot start attempt N+1 until every essay question in attempt N has a grade recorded.
- Works with both human grading and AI grading. It checks the Moodle gradebook question-level grade record, not the grading tool used. The teacher can grade manually, run AI grader, or use any combination.
- Prevents the most common loophole in essay-based quizzes: students who exhaust their allowed attempts before receiving feedback on their first attempt, depriving them of the learning the feedback was meant to support.

## Support

- **Portal:** [lms-labs.com](https://lms-labs.com)
- **Email:** support@lmshostingservices.com
- **Website:** [lmshostingservices.com](https://lmshostingservices.com)

LMS Labs is the plugin division of LMS Hosting Services, Australia's Moodle™ Certified Partner.

## License

GNU GPL v3 or later - http://www.gnu.org/copyleft/gpl.html

## Credits

Developed by Essay Grader AI (lms-labs.com)
