<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_tenant_manage',
        get_string('tenantmanagement', 'local_tenant'),
        new moodle_url('/local/tenant/pages/manage.php'),
        'local/tenant:manage'
    ));
}
