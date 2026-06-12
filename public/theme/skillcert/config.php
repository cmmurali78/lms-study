<?php
defined('MOODLE_INTERNAL') || die();

$THEME->name        = 'skillcert';
$THEME->parents     = ['boost'];
$THEME->sheets      = [];
$THEME->extrascsscallback = 'theme_skillcert_get_extra_scss';
$THEME->layouts     = [
    'login' => [
        'file'    => 'login.php',
        'regions' => [],
    ],
    'mydashboard' => [
        'file'    => 'dashboard.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
    ],
    'mycourses' => [
        'file'    => 'page.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
        'options' => ['nonavbar' => true],
    ],
    'standard' => [
        'file'    => 'page.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
        'options' => ['nonavbar' => true],
    ],
    'admin' => [
        'file'    => 'page.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
        'options' => ['nonavbar' => true],
    ],
    'course' => [
        'file'    => 'page.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
        'options' => ['langmenu' => true],
    ],
    'coursecategory' => [
        'file'    => 'page.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
    ],
    'incourse' => [
        'file'    => 'page.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
    ],
    'report' => [
        'file'    => 'page.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
        'options' => ['nonavbar' => true],
    ],
];
$THEME->enable_dock          = false;
$THEME->yuicssmodules        = [];
$THEME->rendererfactory      = 'theme_overridden_renderer_factory';
$THEME->requiredblocks       = [];
$THEME->addblockposition     = BLOCK_ADDBLOCK_POSITION_DEFAULT;
$THEME->usescourseindex      = true;
$THEME->haseditswitch        = true;
