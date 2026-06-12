<?php
defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        'eventname' => '\core\event\user_created',
        'callback'  => '\local_tenant\event_observers::user_created',
        'internal'  => true,
        'priority'  => 200,
    ],
];
