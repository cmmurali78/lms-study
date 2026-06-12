<?php
defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/behat/lib.php');

$addblockbutton = $OUTPUT->addblockbutton();
$blockshtml = $OUTPUT->blocks('side-pre');
$hasblocks = (strpos($blockshtml, 'data-block=') !== false || !empty($addblockbutton));
$bodyattributes = $OUTPUT->body_attributes(['skillcert-dashboard-page']);

$navdashboardactive = $PAGE->pagelayout === 'mydashboard';
$navcoursesactive = in_array($PAGE->pagelayout, ['mycourses', 'course', 'coursecategory', 'incourse'], true);
$navsettingsactive = strpos($PAGE->url->out_as_local_url(false), '/admin/') === 0;
$fullheader = $OUTPUT->full_header();
$pageheading = $OUTPUT->page_heading();
$showpageheadingfallback = trim(strip_tags($fullheader)) === '' && trim(strip_tags($pageheading)) !== '';
$secondarynavigation = false;
$overflow = '';

if ($PAGE->has_secondary_navigation()) {
    $tablistnav = $PAGE->has_tablist_secondary_navigation();
    $moremenu = new \core\navigation\output\more_menu($PAGE->secondarynav, 'nav-tabs', true, $tablistnav);
    $secondarynavigation = $moremenu->export_for_template($OUTPUT);
    $overflowdata = $PAGE->secondarynav->get_overflow_menu_data();
    if (!is_null($overflowdata)) {
        $overflow = $overflowdata->export_for_template($OUTPUT);
    }
}

// Chapter + topic navigation list for the sidebar.
// Shows ALL sections as collapsible chapters; the active section is expanded
// and the current activity is highlighted.
$coursesectionnav = false;
if ($PAGE->course->id > SITEID) {
    try {
        require_once($CFG->dirroot . '/course/lib.php');
        $courseid       = $PAGE->course->id;
        $coursecontext  = context_course::instance($courseid);
        $modinfo        = get_fast_modinfo($PAGE->course);
        $canseeall      = has_capability('moodle/course:viewhiddensections', $coursecontext);
        $urlpath        = $PAGE->url->get_path();
        $currentsection = -1;
        $currentcmid    = 0;

        // Detect which section / activity is currently active.
        if (strpos($urlpath, '/course/view.php') !== false) {
            $currentsection = optional_param('section', 0, PARAM_INT);
        } elseif (strpos($urlpath, '/course/section.php') !== false) {
            $sectionid = optional_param('id', 0, PARAM_INT);
            if ($sectionid > 0) {
                foreach ($modinfo->get_section_info_all() as $s) {
                    if ((int)$s->id === $sectionid) {
                        $currentsection = (int)$s->section;
                        break;
                    }
                }
            }
        } elseif ($PAGE->context->contextlevel === CONTEXT_MODULE) {
            $cm             = $modinfo->get_cm($PAGE->context->instanceid);
            $currentsection = (int)$cm->sectionnum;
            $currentcmid    = (int)$cm->id;
        }

        // Build the chapter/topic tree across ALL visible sections.
        $chapters = [];
        foreach ($modinfo->get_section_info_all() as $s) {
            if (!$s->visible && !$canseeall) {
                continue;
            }

            $sectionnum  = (int)$s->section;
            $issection   = ($sectionnum === $currentsection);

            // Build the topic list for this section.
            $topics = [];
            $sequence = $s->sequence ? explode(',', $s->sequence) : [];
            foreach ($sequence as $cmid) {
                $cmid = (int)$cmid;
                if (!isset($modinfo->cms[$cmid])) {
                    continue;
                }
                $cm = $modinfo->cms[$cmid];
                if (!$cm->uservisible && !$canseeall) {
                    continue;
                }
                $topics[] = [
                    'name'     => format_string($cm->name, true, ['context' => $coursecontext]),
                    'url'      => $cm->url ? $cm->url->out(false) : '#',
                    'isactive' => ($cmid === $currentcmid),
                ];
            }

            $chapters[] = [
                'name'       => format_string(
                    get_section_name($PAGE->course, $s),
                    true,
                    ['context' => $coursecontext]
                ),
                'url'        => (new moodle_url('/course/view.php', [
                    'id'      => $courseid,
                    'section' => $sectionnum,
                ]))->out(false),
                'isactive'   => $issection,
                'isopen'     => $issection,   // open = expanded in <details>
                'havetopics' => !empty($topics),
                'topics'     => $topics,
            ];
        }

        if (!empty($chapters)) {
            $coursesectionnav = [
                'coursename' => format_string($PAGE->course->fullname, true, ['context' => $coursecontext]),
                'courseurl'  => (new moodle_url('/course/view.php', ['id' => $courseid]))->out(false),
                'chapters'   => $chapters,
            ];
        }
    } catch (\Throwable $e) {
        // Silently skip if modinfo is unavailable (e.g. during install).
    }
}

$templatecontext = [
    'sitename'           => format_string($SITE->shortname, true, ['context' => context_course::instance(SITEID), 'escape' => false]),
    'output'             => $OUTPUT,
    'bodyattributes'     => $bodyattributes,
    'wwwroot'            => $CFG->wwwroot,
    'themeversion'       => filemtime($CFG->dirroot . '/theme/skillcert/style/skillcert-dashboard.css'),
    'fullheader'         => $fullheader,
    'pageheading'        => $pageheading,
    'showpageheadingfallback' => $showpageheadingfallback,
    'secondarymoremenu'  => $secondarynavigation ?: false,
    'overflow'           => $overflow,
    'fullname'           => fullname($USER),
    'firstname'          => $USER->firstname,
    'userid'             => $USER->id,
    'userinitials'       => core_text::substr($USER->firstname, 0, 1) . core_text::substr($USER->lastname, 0, 1),
    'profile_url'        => new moodle_url('/user/profile.php', ['id' => $USER->id]),
    'grades_url'         => new moodle_url('/grade/report/overview/index.php'),
    'calendar_url'       => new moodle_url('/calendar/view.php'),
    'files_url'          => new moodle_url('/user/files.php'),
    'reports_url'        => new moodle_url('/report/outline/user.php', ['id' => $USER->id, 'course' => SITEID, 'mode' => 'outline']),
    'preferences_url'    => new moodle_url('/user/preferences.php'),
    'switchrole_url'     => new moodle_url('/course/switchrole.php', ['id' => SITEID]),
    'logout_url'         => new moodle_url('/login/logout.php', ['sesskey' => sesskey()]),
    'editswitch'         => $OUTPUT->edit_switch(),
    'sidepreblocks'      => $blockshtml,
    'hasblocks'          => $hasblocks,
    'rendersidebarblocks' => $hasblocks,
    'addblockbutton'     => $addblockbutton,
    'navdashboardactive' => $navdashboardactive,
    'navcoursesactive'   => $navcoursesactive,
    'navsettingsactive'  => $navsettingsactive,
    'coursesectionnav'   => $coursesectionnav,
    'tenantlogourl'      => !empty($CFG->currenttenantlogo) ? $CFG->currenttenantlogo : '',
    'tenantname'         => !empty($CFG->currenttenant) ? format_string($CFG->currenttenant->name) : '',
    'logourl'            => empty($CFG->currenttenantid) ? $OUTPUT->get_logo_url(null, 80) : '',
];

if (empty($PAGE->layout_options['noactivityheader'])) {
    $header = $PAGE->activityheader;
    $renderer = $PAGE->get_renderer('core');
    $templatecontext['headercontent'] = $header->export_for_template($renderer);
}

echo $OUTPUT->render_from_template('theme_skillcert/page', $templatecontext);
