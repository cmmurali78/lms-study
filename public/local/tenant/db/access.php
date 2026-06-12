<?php
defined('MOODLE_INTERNAL') || die();

$capabilities = [

    // Allows system admins to create, edit, suspend and delete tenants.
    'local/tenant:manage' => [
        'riskbitmask'  => RISK_CONFIG | RISK_DATALOSS,
        'captype'      => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes'   => [
            'manager' => CAP_ALLOW,
        ],
    ],

    // Allows tenant admins to access the tenant admin panel link in the navigation.
    'local/tenant:adminpanel' => [
        'captype'      => 'read',
        'contextlevel' => CONTEXT_COURSECAT,
        'archetypes'   => [
            'manager' => CAP_ALLOW,
        ],
    ],

];
