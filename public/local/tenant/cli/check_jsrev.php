<?php
define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');

echo 'jsrev: ' . get_config('core', 'jsrev') . PHP_EOL;

// Also check that our files are physically there
$base = $CFG->dirroot . '/lib/editor/tiny/plugins/colors/amd/build/';
echo 'plugin.min.js: '       . (file_exists($base . 'plugin.min.js')       ? 'EXISTS' : 'MISSING') . PHP_EOL;
echo 'configuration.min.js: ' . (file_exists($base . 'configuration.min.js') ? 'EXISTS' : 'MISSING') . PHP_EOL;

// Force a new jsrev so browser is guaranteed to fetch fresh copies
$newrev = time();
set_config('jsrev', $newrev);
echo 'New jsrev set to: ' . $newrev . PHP_EOL;
