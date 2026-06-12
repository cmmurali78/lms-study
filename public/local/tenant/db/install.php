<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Runs once on first plugin install.
 * Creates the 'tenantadmin' role scoped to CONTEXT_COURSECAT.
 */
function xmldb_local_tenant_install() {
    global $DB;

    if ($DB->record_exists('role', ['shortname' => 'tenantadmin'])) {
        return;
    }

    $roleid = create_role(
        get_string('tenantadminrole', 'local_tenant'),
        'tenantadmin',
        get_string('tenantadminroledesc', 'local_tenant'),
        'manager'
    );

    // Restrict this role to course category context only.
    set_role_contextlevels($roleid, [CONTEXT_COURSECAT]);

    // Allow site managers to assign this role.
    $managerroleid = $DB->get_field('role', 'id', ['shortname' => 'manager']);
    if ($managerroleid) {
        core_role_set_assign_allowed($managerroleid, $roleid);
    }
}
