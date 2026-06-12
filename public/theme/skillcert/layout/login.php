<?php
defined('MOODLE_INTERNAL') || die();

$bodyattributes = $OUTPUT->body_attributes();

$templatecontext = [
    'sitename'       => format_string($SITE->shortname, true, ['context' => context_course::instance(SITEID), 'escape' => false]),
    'output'         => $OUTPUT,
    'bodyattributes' => $bodyattributes,
    'logourl'        => empty($CFG->currenttenantid) ? $OUTPUT->get_logo_url(null, 150) : '',
    'wwwroot'        => $CFG->wwwroot,
    'tenantlogourl'  => !empty($CFG->currenttenantlogo) ? $CFG->currenttenantlogo : '',
    'tenantname'     => !empty($CFG->currenttenant) ? format_string($CFG->currenttenant->name) : '',
];

echo $OUTPUT->render_from_template('theme_skillcert/login', $templatecontext);
