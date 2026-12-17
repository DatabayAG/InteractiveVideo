## Changes in version 3.11.13
1. SVG markers are sanitized with an allowlist of elements and attributes. `xvidUtils::secureSvg()` no longer depends on a file path or an external sanitizer library and returns an empty string if the markup is not allowed.

## Changes in version 3.11.10
1. Scored single and multiple choice questions can only be saved after a correct answer is marked. The warning dialog no longer offers saving without that change.

## Changes in version 3.11.8
1. Align PHP constraint with ILIAS 11 (`>=8.3 <8.5`)
2. Resolve plugin asset/icon paths via `getRelativeDirectory()` / `getDirectory()`

## Changes in version 3.11.6
1. ILIAS 11 compatibility fixes: WAC secure-path registration, legacy table migration
2. Migrated remaining result tables to KS/UI Data Table API

## Changes in version 3.11.5
1. Compatibility with ILIAS 11.0

## Changes in version 3.10.5
1. Compatibility with ILIAS 10.0

# 3.9.5
1. Compatibility with ILIAS 9.0
2. Refactored results tables and usage of the new table ui structure

# 3.0.0
1. SVG marker for videos
2. Reply to comments
3. Changed video library to [plyr](https://github.com/sampotts/plyr)

# 2.5.1
1. Compulsory questions
2. Table of contents
3. Automatic scrolling if show all comments is active
4. New Learning Progress mode

# 2.0.25
1. Disable toolbar setting

# 2.0.24
1. Compatibility to ILIAS 5.4

# 2.0.23
1. It is now possible with the use of the [COPage Plugin](https://github.com/DatabayAG/InteractiveVideoReference) to include interactive videos in learning modules

# 2.0.20
1. Auto resume if re-entering the video
2. Support for subtitles

# 2.0.18
1. Block modal closing by clicking on the background
   * If enabled, a modal dialogue won't be closed if a user clicks on the background.
2. Autoresume after question modal is closed
   * If enabled, the video will be automatically resumed after closing a the modal question dialogue. 
    
# 2.0.12
1. Display task above videos
2. Possibility to create a comment (private/public) on reflection question
3. Repository object as feedback for a question
4. Neutral question (without scoring) creation is now possible
5. CKEditor is now usable for comments and questions
6. Support for Latex (Mathjax) in question and comments
7. COPage-Plugin to create links to Interactive Videos
8. Possibility to create plugins for other video sources
9. Export of the comment stream
10. Images for the question text
11. Extract images for the question text from a file based video source
12. Youtube as video source
13. Video URL as source
14. Video platform FAU as media source via plugin
15. Video platform Vimeo as media source via plugin
16. Compatibility with PHP 7 and Ilias 5.2.x
17. Export/Import
18. Learning Progress
19. Setting to deactivate user comments
