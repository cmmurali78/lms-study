<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Adds SkillCert theme CSS to Boost's compiled stylesheet.
 *
 * @return string
 */
function theme_skillcert_get_extra_scss(): string {
    $themebase = __DIR__;

    return file_get_contents($themebase . '/style/skillcert-login.css') .
        "\n" .
        file_get_contents($themebase . '/style/skillcert-dashboard.css');
}
