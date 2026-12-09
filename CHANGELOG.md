## [v1.9.16] - 2026-12-09

### Changed
- Removed the unused Site ID and API key settings (the rule never used them); the upgrade clears any saved values.
- The declared supported range now starts at Moodle 4.2, the oldest version the rule works on.
- README rewritten to describe all three options. Nothing to do after upgrading.

## [v1.9.15] - 2026-12-07

### Changed
- Supports Moodle 5.3. The declared supported range now runs to Moodle 5.3 (tested on 5.3.2), so the plugins overview no longer warns that this plugin does not support the site's Moodle version. Also tidies the code so it passes Moodle's own plugin checks (code style, documentation and build files only; no change to how it works). Nothing to do after upgrading.

## [v1.9.14] - 2026-08-29

### Changed
- RELEASE RECOVERY: Republished the reviewed authoritative source under a new immutable tag because the historical tag contained a different source tree. No functional changes.

# Changelog - Quiz Access AI Grader Plugin

All notable changes to this plugin will be documented in this file.

## [1.9.3] - 2026-03-27

### Fixed
- **BUG FIX (complete) — MySQL ambiguous column error on quiz attempt**: `get_settings_sql()` now
  returns an empty JOIN so `{quizaccess_aigrader}` is **not included** in Moodle's combined
  `access_manager` SELECT at all.
  Root cause: both `{quizaccess_aigrader}` and LMSACE's `{quizaccess_hidecorrect}` table have a
  column named `hidecorrect`. When both plugins are active, Moodle concatenates their SQL fragments
  into one SELECT. LMSACE injects a bare `hidecorrect` reference (no table prefix); with two joined
  tables owning that column MySQL cannot resolve it, throwing
  `Column 'hidecorrect' in SELECT is ambiguous` on every quiz view/attempt page.
  Renaming our alias (v1.9.2) was not sufficient — the ambiguity is in LMSACE's bare reference, not
  our alias.  Removing our table from the JOIN is the only solution without modifying the third-party
  plugin or renaming our own DB column.
  Settings are now fetched via `get_aigrader_settings()` — a private lazy DB load that is
  pre-populated from the `$settings` row already retrieved inside `make()`, so no extra queries
  occur in the normal code path.  No DB schema changes. version.php → 2026032700604.

## [1.9.2] - 2026-03-27

### Fixed
- Partial fix: renamed `get_settings_sql()` SELECT aliases to `aigrader_hidecorrect` prefix.
  This was insufficient — the JOIN was still present. See v1.9.3 for the complete fix.

## [1.9.1] - 2026-03-27

### Changed
- Updated documentation page on lms-labs.com with full coverage of both features: essay grading gate and hide-correct-on-reattempt
- Fixed PluginChangelog component reference in docs page (pluginId corrected to "quizaccess")
- No plugin code or DB schema changes in this release

## [1.9.0] - 2026-03-27

### Added
- **Hide Correct Questions on Reattempt** (integrated from quizaccess_hidecorrect): When "Each attempt builds on the last" is enabled, students only see the questions they answered incorrectly in their previous attempt — correctly answered questions are hidden automatically.
- **Site-wide admin defaults**: A new admin settings page lets RTOs turn on the hide-correct feature for all eligible quizzes without per-quiz configuration. Existing quizzes can override the site default.
- **Auto-grade hidden questions**: Optionally carry over marks from a previous attempt to hidden questions automatically, so teachers don't need to re-grade correct answers.
- **Prevent re-attempt when all correct**: Optionally block a new attempt once the student has answered all questions correctly.
- Three new DB columns on `quizaccess_aigrader` table: `hidecorrect`, `hidecorrect_autograde`, `hidecorrect_prevent_reattempt` (NULL = use site default).
- New `db/upgrade.php` to safely add columns to existing installations.
- AMD JavaScript module `quizaccess_aigrader/hidecorrect` for client-side question hiding and nav button state.
- New lang strings for all hide-correct features.

## [1.8.8] - 2026-01-17

### Added
- Hardened 15-step release checklist alignment
- Version bump for platform release pipeline

## [1.8.3] - 2025-12-22

### Changed
- Added official Moodle 5.x compatibility declaration (`$plugin->supported = [400, 500]`)



## [1.8.2] - 2025-12-20

### Changed
- Migrated to centralized download architecture
- Updated versioned ZIP filename

## [1.8.0] - 2025-12-01

### Added
- Enhanced quiz access rules
- AI-powered proctoring options
- Integration with quiz_aigrader

## [1.0.0] - 2025-06-01

### Added
- Initial release
- Quiz access rule for AI Grader
- Moodle 4.0+ compatibility
