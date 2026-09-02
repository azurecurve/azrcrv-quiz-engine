=== Quiz Engine ===

== Description ==

# Description

Upload simple text-file quizzes and make them available to visitors via a shortcode, as standard question/answer quizzes or bidirectional foreign-language vocabulary quizzes.

== Installation ==

# Installation Instructions

 * Download the latest release of the plugin from [GitHub](https://github.com/azurecurve/azrcrv-quiz-engine/releases/latest/).
 * Upload the entire zip file using the Plugins upload function in your ClassicPress admin panel.
 * Activate the plugin.
 * Upload a quiz and configure the default number of questions via the configuration page in the admin control panel (azurecurve menu).

== Frequently Asked Questions ==

# Frequently Asked Questions

### Can I translate this plugin?
Yes, the .pot file is in the plugin's languages folder; if you do translate this plugin, please send the .po and .mo files to translations@azurecurve.co.uk for inclusion in the next version (full credit will be given).

### Is this plugin compatible with both WordPress and ClassicPress?
This plugin is developed for ClassicPress, but will likely work on WordPress.

### Is grading done on the server?
No - to keep the front end simple and dependency-free, attempts are graded entirely in the visitor's browser. This means the correct answers for the questions in an attempt are present in that page's source while the attempt is in progress; this plugin is not intended for anti-cheat or high-stakes assessment use.

== Changelog ==

# Changelog

### [Version 1.3.1](https://github.com/azurecurve/azrcrv-quiz-engine/releases/tag/v1.3.1)
 * Fixed a confusing upload error: a line with exactly one ^ but a blank question or answer on one side of it was rejected with the same message as a line missing its ^ altogether, making the real problem hard to spot by eye. These are now two distinct, clearer messages, and both report the exact line number.
 * Updated the Instructions tab to note that both sides of every line must have content, not just that the ^ must be present.

### [Version 1.3.0](https://github.com/azurecurve/azrcrv-quiz-engine/releases/tag/v1.3.0)
 * Added a New Quiz button after the score, for either quiz type, which reloads the page for a fresh attempt (new random selection and directions).
 * Moved the Try Again button to the end of a Foreign Language Vocabulary quiz's attempt, after the answer review, and it now only appears if at least one answer was wrong.
 * Try Again now restarts with only the questions that were answered incorrectly, rather than the full set, and narrows further on each subsequent attempt.

### [Version 1.2.0](https://github.com/azurecurve/azrcrv-quiz-engine/releases/tag/v1.2.0)
 * The Delete action on the Quizzes tab's list table now looks and behaves like a button.
 * If uploading a quiz fails for any reason, the Name, Quiz Type, and Language fields are now re-populated automatically - only the file itself needs to be re-selected.
 * Renamed "CSV" to "text file" throughout the admin UI and documentation, since the format uses a circumflex separator rather than commas.
 * Added a Try Again button after the score at the end of an attempt (shown before the answer review on Foreign Language Vocabulary quizzes), letting a visitor immediately restart with the same set of questions.
 * Added a border around the quiz area on the front end.

### [Version 1.1.1](https://github.com/azurecurve/azrcrv-quiz-engine/releases/tag/v1.1.1)
 * Fixed a bug where a quiz's question/answer text containing a special character (e.g. ö, ü, ß, and similar) was corrupted on upload, showing mangled text such as "hu00f6ren" instead of "hören". Caused by WordPress's `update_post_meta()` unconditionally unslashing its input, which stripped a backslash out of the internal JSON encoding used for non-ASCII characters; fixed by slashing the value before saving, as WordPress's own API expects.

### [Version 1.1.0](https://github.com/azurecurve/azrcrv-quiz-engine/releases/tag/v1.1.0)
 * Added a Language field when uploading a quiz (either type), chosen from a built-in list of 30 Latin-alphabet languages.
 * When a quiz has a language set, a row of buttons for that language's special characters (accents, umlauts, and similar) is shown below the answer box while the quiz is being taken, for both Standard and Foreign Language Vocabulary quizzes. Clicking a button inserts that character at the current cursor position.
 * Added a Shift toggle to the character row, switching to each character's uppercase form for the next character clicked.
 * Added a Language column to the Quizzes tab's list table.

### [Version 1.0.0](https://github.com/azurecurve/azrcrv-quiz-engine/releases/tag/v1.0.0)
 * Initial release.
 * Upload/delete text-file quizzes (one question/answer pair per line, separated by a circumflex) with a name and quiz type (Standard, Foreign Language Vocabulary).
 * `[azrcrv-qe name="..." questions="..."]` shortcode, with a site-wide default number of questions.
 * Standard quizzes: question in, typed answer, final score only.
 * Foreign Language Vocabulary quizzes: direction randomised per item; final review screen with tick/cross marks, the visitor's answer, and the correct answer for every item asked.
