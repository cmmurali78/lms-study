<?php
defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/behat/lib.php');
require_once($CFG->libdir . '/completionlib.php');

global $DB, $USER, $CFG, $OUTPUT, $SITE;

$addblockbutton = $OUTPUT->addblockbutton();
$blockshtml = $OUTPUT->blocks('side-pre');
$hasblocks = (strpos($blockshtml, 'data-block=') !== false || !empty($addblockbutton));

$bodyattributes = $OUTPUT->body_attributes(['skillcert-dashboard-page']);

// ── Dynamic enrolled courses ──────────────────────────────────────
// Fetch with enablecompletion; sort='ul.timeaccess DESC' is invalid in 4.5 (no join), so sort in PHP.
$enrolledcourses = enrol_get_users_courses($USER->id, true, 'enablecompletion');

// Sort by last access descending using a separate lightweight query.
$lastaccesses = $DB->get_records('user_lastaccess', ['userid' => $USER->id], '', 'courseid, timeaccess');
uasort($enrolledcourses, function ($a, $b) use ($lastaccesses) {
    $ta = isset($lastaccesses[$a->id]) ? (int) $lastaccesses[$a->id]->timeaccess : 0;
    $tb = isset($lastaccesses[$b->id]) ? (int) $lastaccesses[$b->id]->timeaccess : 0;
    return $tb - $ta;
});

$coursesdata   = [];
$categoriesmap = [];
$courseindex   = 0;

foreach ($enrolledcourses as $course) {
    if ($course->id == SITEID) {
        continue;
    }

    // Progress percentage
    $progress    = null;
    $progressint = 0;
    if (!empty($course->enablecompletion)) {
        try {
            $progress    = \core_completion\progress::get_course_progress_percentage($course, $USER->id);
            $progressint = ($progress !== null) ? (int) round($progress) : 0;
        } catch (Exception $e) {
            debugging('Dashboard: progress fetch failed for course ' . $course->id . ': ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    // Activity counts: total visible lessons + completed (completion-tracked)
    $totalcount     = 0;
    $completedcount = 0;
    $hascompletion  = false;
    try {
        $modinfo = get_fast_modinfo($course, $USER->id);
        $cmlist  = $modinfo->get_cms();

        foreach ($cmlist as $cm) {
            if (!$cm->deletioninprogress && $cm->uservisible) {
                $totalcount++;
            }
        }

        if (!empty($course->enablecompletion)) {
            $completion = new completion_info($course);
            if ($completion->is_enabled()) {
                $tracked = 0;
                foreach ($cmlist as $cm) {
                    if ($cm->completion && !$cm->deletioninprogress) {
                        $tracked++;
                        $cdata = $completion->get_data($cm, false, $USER->id);
                        if (in_array($cdata->completionstate, [COMPLETION_COMPLETE, COMPLETION_COMPLETE_PASS])) {
                            $completedcount++;
                        }
                    }
                }
                $hascompletion = ($tracked > 0);
            }
        }
    } catch (Exception $e) {
        debugging('Dashboard: activity count failed for course ' . $course->id . ': ' . $e->getMessage(), DEBUG_DEVELOPER);
    }

    // Category
    $category     = core_course_category::get($course->category, IGNORE_MISSING);
    $categoryname = $category ? $category->get_formatted_name() : '';

    // Course image — same source as My Courses page (cache-backed, falls back to generated SVG pattern)
    $courseimage = \core_course\external\course_summary_exporter::get_course_image($course);
    if (!$courseimage) {
        $courseimage = $OUTPUT->get_generated_image_for_id($course->id);
    }

    if ($category && !isset($categoriesmap[$course->category])) {
        $categoriesmap[$course->category] = $categoryname;
    }

    $coursesdata[] = [
        'index'               => $courseindex++,
        'id'                  => $course->id,
        'fullname'            => format_string($course->fullname),
        'category'            => $categoryname,
        'categoryid'          => (string) $course->category,
        'progress'            => $progressint,
        'imageurl'            => $courseimage,
        'courseurl'           => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
        'completedactivities' => $completedcount,
        'totalactivities'     => $totalcount,
        'hasactivities'       => ($totalcount > 0),
        'hascompletion'       => $hascompletion,
        'timeaccess'          => isset($lastaccesses[$course->id]) ? (int) $lastaccesses[$course->id]->timeaccess : 0,
    ];
}

$categoriesdata = [];
foreach ($categoriesmap as $catid => $catname) {
    $categoriesdata[] = ['id' => (string) $catid, 'name' => $catname];
}
// ─────────────────────────────────────────────────────────────────

$templatecontext = [
    'sitename'       => format_string($SITE->shortname, true, ['context' => context_course::instance(SITEID), 'escape' => false]),
    'output'         => $OUTPUT,
    'bodyattributes' => $bodyattributes,
    'wwwroot'        => $CFG->wwwroot,
    'themeversion'   => filemtime($CFG->dirroot . '/theme/skillcert/style/skillcert-dashboard.css'),
    'fullname'       => fullname($USER),
    'firstname'      => $USER->firstname,
    'userid'         => $USER->id,
    'userinitials'   => core_text::substr($USER->firstname, 0, 1) . core_text::substr($USER->lastname, 0, 1),
    'user_menu'      => $OUTPUT->user_menu(),
    'profile_url'    => new moodle_url('/user/profile.php', ['id' => $USER->id]),
    'grades_url'     => new moodle_url('/grade/report/overview/index.php'),
    'calendar_url'   => new moodle_url('/calendar/view.php'),
    'files_url'      => new moodle_url('/user/files.php'),
    'reports_url'    => new moodle_url('/report/outline/user.php', ['id' => $USER->id, 'course' => SITEID, 'mode' => 'outline']),
    'preferences_url' => new moodle_url('/user/preferences.php'),
    'switchrole_url' => new moodle_url('/course/switchrole.php', ['id' => SITEID]),
    'logout_url'     => new moodle_url('/login/logout.php', ['sesskey' => sesskey()]),
    'today'          => userdate(time(), get_string('strftimedatefullshort')),
    'sidepreblocks'  => $blockshtml,
    'hasblocks'      => $hasblocks,
    'rendersidebarblocks' => false,
    'addblockbutton' => $addblockbutton,
    'navdashboardactive' => true,
    'navcoursesactive'   => false,
    'navsettingsactive'  => false,
    'tenantlogourl'      => !empty($CFG->currenttenantlogo) ? $CFG->currenttenantlogo : '',
    'tenantname'         => !empty($CFG->currenttenant) ? format_string($CFG->currenttenant->name) : '',
    'logourl'            => empty($CFG->currenttenantid) ? $OUTPUT->get_logo_url(null, 80) : '',
    'courses'            => $coursesdata,
    'categories'         => $categoriesdata,
    'hascourses'         => !empty($coursesdata),
    'coursecount'        => count($coursesdata),
];

echo $OUTPUT->render_from_template('theme_skillcert/dashboard', $templatecontext);
