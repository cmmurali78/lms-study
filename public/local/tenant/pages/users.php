<?php
/**
 * Tenant user management: list, add, and remove users from a specific tenant.
 *
 * Access: requires local/tenant:manage at CONTEXT_SYSTEM.
 */

require_once('../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

require_login();

$syscontext = context_system::instance();
require_capability('local/tenant:manage', $syscontext);

$tenantid = required_param('tenantid', PARAM_INT);
$action   = optional_param('action',   '',  PARAM_ALPHA);
$userid   = optional_param('userid',   0,   PARAM_INT);

$tenant = \local_tenant\manager::get_tenant($tenantid);
if (!$tenant) {
    throw new \moodle_exception('invalidtenant', 'local_tenant');
}

$pageurl = new moodle_url('/local/tenant/pages/users.php', ['tenantid' => $tenantid]);

$PAGE->set_url($pageurl);
$PAGE->set_context($syscontext);
$PAGE->set_title(get_string('tenantusers', 'local_tenant') . ': ' . format_string($tenant->name));
$PAGE->set_heading(get_string('tenantusers', 'local_tenant') . ': ' . format_string($tenant->name));
$PAGE->set_pagelayout('admin');

// -----------------------------------------------------------------------
// Handle POST actions
// -----------------------------------------------------------------------
if ($action === 'remove' && $userid > 0) {
    require_sesskey();
    $removed = $DB->set_field('user', 'tenantid', 0,
        ['id' => $userid, 'tenantid' => $tenantid]);
    $msg = $removed
        ? get_string('userremoved', 'local_tenant')
        : get_string('usernotintenant', 'local_tenant');
    $level = $removed
        ? \core\output\notification::NOTIFY_SUCCESS
        : \core\output\notification::NOTIFY_WARNING;
    redirect($pageurl, $msg, null, $level);
}

if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();
    $adduserid = required_param('adduserid', PARAM_INT);
    if ($adduserid > 0) {
        \local_tenant\manager::add_user_to_tenant($adduserid, $tenantid);
        redirect($pageurl, get_string('useradded', 'local_tenant'), null,
                 \core\output\notification::NOTIFY_SUCCESS);
    }
}

// -----------------------------------------------------------------------
// Render
// -----------------------------------------------------------------------
echo $OUTPUT->header();

// Back link.
echo html_writer::div(
    html_writer::link(
        new moodle_url('/local/tenant/pages/manage.php'),
        '&larr; ' . get_string('backtotenants', 'local_tenant'),
        ['class' => 'btn btn-link px-0 mb-3']
    )
);

echo $OUTPUT->heading(
    get_string('tenantusers', 'local_tenant') . ': ' . format_string($tenant->name)
);

// -----------------------------------------------------------------------
// Current tenant users table
// -----------------------------------------------------------------------
$users = \local_tenant\manager::get_tenant_users($tenantid);

if (empty($users)) {
    echo $OUTPUT->notification(get_string('notenantusersfound', 'local_tenant'), 'info');
} else {
    $table             = new html_table();
    $table->head       = [
        get_string('fullname'),
        get_string('username'),
        get_string('email'),
        get_string('actions', 'local_tenant'),
    ];
    $table->attributes = ['class' => 'admintable generaltable'];

    foreach ($users as $u) {
        $removeurl = new moodle_url($pageurl, [
            'action'  => 'remove',
            'userid'  => $u->id,
            'sesskey' => sesskey(),
        ]);
        $table->data[] = [
            html_writer::link(
                new moodle_url('/user/profile.php', ['id' => $u->id]),
                fullname($u)
            ),
            s($u->username),
            s($u->email),
            html_writer::link(
                $removeurl,
                get_string('removefromtenant', 'local_tenant'),
                [
                    'class'   => 'btn btn-sm btn-danger',
                    'onclick' => "return confirm(" . json_encode(
                        get_string('removeconfirm', 'local_tenant')) . ");",
                ]
            ),
        ];
    }
    echo html_writer::table($table);
}

// -----------------------------------------------------------------------
// Add existing (unassigned) user form — only shown on the BASE domain.
// On a tenant subdomain, admins must create new users (auto-assigned via
// event observer) to keep tenant user lists isolated from base-domain users.
// -----------------------------------------------------------------------
$ontenant = !empty($CFG->currenttenantid) && (int)$CFG->currenttenantid > 0;

if (!$ontenant) {
    echo $OUTPUT->heading(get_string('addusertotenant', 'local_tenant'), 3);

    // Show only users with tenantid = 0 (not yet assigned to any tenant).
    $availableusers = $DB->get_records_select(
        'user',
        'deleted = 0 AND suspended = 0 AND id != :guestid AND tenantid = 0',
        ['guestid' => (int) $CFG->siteguest],
        'lastname ASC',
        'id, firstname, lastname, email',
        0, 500
    );

    if (!empty($availableusers)) {
        $useroptions = [];
        foreach ($availableusers as $u) {
            $useroptions[$u->id] = fullname($u) . ' (' . s($u->email) . ')';
        }

        $formaction = new moodle_url($pageurl, ['action' => 'add']);

        echo html_writer::start_tag('form', [
            'method' => 'post',
            'action' => $formaction->out(false),
            'class'  => 'mform',
        ]);
        echo html_writer::empty_tag('input', [
            'type'  => 'hidden',
            'name'  => 'sesskey',
            'value' => sesskey(),
        ]);

        echo html_writer::start_div('', ['style' => 'max-width:600px']);

        echo html_writer::start_div('form-group row');
        echo html_writer::tag('label', get_string('selectuser', 'local_tenant'),
             ['for' => 'adduserid', 'class' => 'col-sm-4 col-form-label']);
        echo html_writer::start_div('col-sm-8');
        echo html_writer::select(
            $useroptions, 'adduserid', '',
            ['' => get_string('choosedots')],
            ['id' => 'adduserid', 'class' => 'form-control', 'required' => 'required']
        );
        echo html_writer::tag('small',
             get_string('selectuserhelp', 'local_tenant'),
             ['class' => 'form-text text-muted']);
        echo html_writer::end_div();
        echo html_writer::end_div();

        echo html_writer::start_div('form-group row');
        echo html_writer::start_div('col-sm-8 offset-sm-4');
        echo html_writer::empty_tag('input', [
            'type'  => 'submit',
            'value' => get_string('addusertotenant', 'local_tenant'),
            'class' => 'btn btn-primary',
        ]);
        echo html_writer::end_div();
        echo html_writer::end_div();

        echo html_writer::end_div();
        echo html_writer::end_tag('form');
    } else {
        echo $OUTPUT->notification(get_string('nousersavailable', 'local_tenant'), 'info');
    }
}

// -----------------------------------------------------------------------
// Link to create a brand-new user (will auto-assign via event observer
// if accessed from a tenant domain, OR admin must come back here to add).
// -----------------------------------------------------------------------
echo html_writer::div(
    html_writer::tag('p', get_string('createnewuserhelp', 'local_tenant'), ['class' => 'text-muted']) .
    html_writer::link(
        new moodle_url('/user/editadvanced.php', ['id' => -1]),
        get_string('createnewuser', 'local_tenant'),
        ['class' => 'btn btn-secondary']
    ),
    'mt-3'
);

echo $OUTPUT->footer();
