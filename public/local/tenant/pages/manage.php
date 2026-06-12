<?php
/**
 * System admin page: list, provision, suspend, and activate tenants.
 *
 * Access: requires local/tenant:manage at CONTEXT_SYSTEM.
 */

require_once('../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

require_login();

$syscontext = context_system::instance();
require_capability('local/tenant:manage', $syscontext);

// Page parameters.
$action   = optional_param('action', '',  PARAM_ALPHA);
$tenantid = optional_param('id',     0,   PARAM_INT);

$PAGE->set_url(new moodle_url('/local/tenant/pages/manage.php'));
$PAGE->set_context($syscontext);
$PAGE->set_title(get_string('tenantmanagement', 'local_tenant'));
$PAGE->set_heading(get_string('tenantmanagement', 'local_tenant'));
$PAGE->set_pagelayout('admin');

// -----------------------------------------------------------------------
// Handle POST actions
// -----------------------------------------------------------------------
if ($action === 'provision' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();

    $name        = required_param('name',        PARAM_TEXT);
    $subdomain   = required_param('subdomain',   PARAM_ALPHANUMEXT);
    $wwwroot     = required_param('wwwroot',     PARAM_URL);
    $theme       = optional_param('theme',       '', PARAM_PLUGIN);
    $adminuserid = required_param('adminuserid', PARAM_INT);

    try {
        \local_tenant\manager::provision_tenant($name, $subdomain, $wwwroot, $theme, $adminuserid);
        redirect(
            $PAGE->url,
            get_string('provisionsuccess', 'local_tenant', $name),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    } catch (\moodle_exception $e) {
        \core\notification::error($e->getMessage());
    }
}

if ($action === 'suspend' && $tenantid > 0) {
    require_sesskey();
    \local_tenant\manager::suspend_tenant($tenantid);
    redirect($PAGE->url, get_string('suspended', 'local_tenant'), null,
             \core\output\notification::NOTIFY_WARNING);
}

if ($action === 'activate' && $tenantid > 0) {
    require_sesskey();
    \local_tenant\manager::activate_tenant($tenantid);
    redirect($PAGE->url, get_string('active', 'local_tenant'), null,
             \core\output\notification::NOTIFY_SUCCESS);
}

// -----------------------------------------------------------------------
// Render page
// -----------------------------------------------------------------------
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('tenants', 'local_tenant'));

$tenants = \local_tenant\manager::get_all_tenants();

if (empty($tenants)) {
    echo $OUTPUT->notification(get_string('notenants', 'local_tenant'), 'info');
} else {
    $table            = new html_table();
    $table->head      = [
        get_string('tenantid',   'local_tenant'),
        get_string('tenantname', 'local_tenant'),
        get_string('subdomain',  'local_tenant'),
        get_string('wwwroot',    'local_tenant'),
        get_string('theme',      'local_tenant'),
        get_string('status',     'local_tenant'),
        get_string('timecreated','local_tenant'),
        get_string('actions',    'local_tenant'),
    ];
    $table->attributes = ['class' => 'admintable generaltable'];

    foreach ($tenants as $t) {
        $statuslabel = $t->status
            ? html_writer::span(get_string('active',    'local_tenant'), 'badge badge-success')
            : html_writer::span(get_string('suspended', 'local_tenant'), 'badge badge-warning');

        if ($t->status) {
            $toggleurl  = new moodle_url($PAGE->url,
                              ['action' => 'suspend', 'id' => $t->id, 'sesskey' => sesskey()]);
            $togglelabel = get_string('suspend', 'local_tenant');
        } else {
            $toggleurl  = new moodle_url($PAGE->url,
                              ['action' => 'activate', 'id' => $t->id, 'sesskey' => sesskey()]);
            $togglelabel = get_string('activate', 'local_tenant');
        }

        $usersurl = new moodle_url('/local/tenant/pages/users.php', ['tenantid' => $t->id]);

        $table->data[] = [
            $t->id,
            format_string($t->name),
            s($t->subdomain),
            html_writer::link($t->wwwroot, s($t->wwwroot), ['target' => '_blank']),
            s($t->theme ?: '—'),
            $statuslabel,
            userdate($t->timecreated),
            html_writer::link($usersurl, get_string('manageusers', 'local_tenant'),
                ['class' => 'btn btn-sm btn-info mr-1']) .
            html_writer::link($toggleurl, $togglelabel, ['class' => 'btn btn-sm btn-secondary']),
        ];
    }

    echo html_writer::table($table);
}

// -----------------------------------------------------------------------
// Provision form
// -----------------------------------------------------------------------
echo $OUTPUT->heading(get_string('addtenant', 'local_tenant'), 3);

// Build user options for the admin user selector — only unassigned (tenantid = 0) users.
$users = $DB->get_records_select(
    'user',
    'deleted = 0 AND id != :guestid AND tenantid = 0',
    ['guestid' => $CFG->siteguest],
    'lastname ASC',
    'id, firstname, lastname, email',
    0, 200
);
$useroptions = [];
foreach ($users as $u) {
    $useroptions[$u->id] = fullname($u) . ' (' . $u->email . ')';
}

// Build installed theme options.
$themeoptions = ['' => get_string('sitedefault', 'admin')];
$themes = \core\component::get_plugin_list('theme');
foreach (array_keys($themes) as $themename) {
    $themeoptions[$themename] = $themename;
}

$formaction = new moodle_url('/local/tenant/pages/manage.php', ['action' => 'provision']);

echo html_writer::start_tag('form', [
    'method' => 'post',
    'action' => $formaction->out(false),
    'class'  => 'mform',
]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);

$fields = [
    ['name',        get_string('tenantname', 'local_tenant'), 'text',   '',           get_string('tenantname',   'local_tenant')],
    ['subdomain',   get_string('subdomain',  'local_tenant'), 'text',   '',           get_string('subdomainhelp','local_tenant')],
    ['wwwroot',     get_string('wwwroot',    'local_tenant'), 'url',    'https://',   get_string('wwwroothelp',  'local_tenant')],
];

echo html_writer::start_div('', ['style' => 'max-width:600px']);

foreach ($fields as [$fname, $flabel, $ftype, $fvalue, $fhelp]) {
    echo html_writer::start_div('form-group row');
    echo html_writer::tag('label', $flabel,
         ['for' => $fname, 'class' => 'col-sm-4 col-form-label']);
    echo html_writer::start_div('col-sm-8');
    echo html_writer::empty_tag('input', [
        'type'  => $ftype,
        'name'  => $fname,
        'id'    => $fname,
        'value' => $fvalue,
        'class' => 'form-control',
        'required' => 'required',
    ]);
    echo html_writer::tag('small', $fhelp, ['class' => 'form-text text-muted']);
    echo html_writer::end_div();
    echo html_writer::end_div();
}

// Theme select.
echo html_writer::start_div('form-group row');
echo html_writer::tag('label', get_string('theme', 'local_tenant'),
     ['for' => 'theme', 'class' => 'col-sm-4 col-form-label']);
echo html_writer::start_div('col-sm-8');
echo html_writer::select($themeoptions, 'theme', '', false, ['id' => 'theme', 'class' => 'form-control']);
echo html_writer::tag('small', get_string('themehelp', 'local_tenant'), ['class' => 'form-text text-muted']);
echo html_writer::end_div();
echo html_writer::end_div();

// Admin user select.
echo html_writer::start_div('form-group row');
echo html_writer::tag('label', get_string('adminuser', 'local_tenant'),
     ['for' => 'adminuserid', 'class' => 'col-sm-4 col-form-label']);
echo html_writer::start_div('col-sm-8');
echo html_writer::select($useroptions, 'adminuserid', '', ['' => get_string('choosedots')],
     ['id' => 'adminuserid', 'class' => 'form-control', 'required' => 'required']);
echo html_writer::tag('small', get_string('adminuserhelp', 'local_tenant'), ['class' => 'form-text text-muted']);
echo html_writer::end_div();
echo html_writer::end_div();

// Submit.
echo html_writer::start_div('form-group row');
echo html_writer::start_div('col-sm-8 offset-sm-4');
echo html_writer::empty_tag('input', [
    'type'  => 'submit',
    'value' => get_string('provisiontenant', 'local_tenant'),
    'class' => 'btn btn-primary',
]);
echo html_writer::end_div();
echo html_writer::end_div();

echo html_writer::end_div();
echo html_writer::end_tag('form');

echo $OUTPUT->footer();
