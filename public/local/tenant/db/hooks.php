<?php
defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook'     => \core\hook\after_config::class,
        'callback' => [\local_tenant\hook_callbacks::class, 'after_config'],
        'priority' => 500,
    ],
    [
        'hook'     => \core_user\hook\after_login_completed::class,
        'callback' => [\local_tenant\hook_callbacks::class, 'after_login_completed'],
        'priority' => 500,
    ],
];
