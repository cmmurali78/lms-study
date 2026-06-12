<?php
namespace local_tenant;

defined('MOODLE_INTERNAL') || die();

/**
 * Event observers for multi-tenancy.
 */
class event_observers {

    /**
     * When a user is created on a tenant domain, auto-assign them to that tenant.
     *
     * This fires synchronously after the user row is committed, before the
     * request ends, so $CFG->currenttenantid (set in after_config) is still live.
     */
    public static function user_created(\core\event\user_created $event): void {
        global $CFG, $DB;

        if (defined('CLI_SCRIPT') && CLI_SCRIPT) {
            return;
        }

        $currenttenantid = (int) ($CFG->currenttenantid ?? 0);
        if ($currenttenantid <= 0) {
            return;
        }

        $userid = (int) $event->objectid;

        // Only stamp if the user hasn't been assigned already (e.g. by the provision form).
        $existing = (int) $DB->get_field('user', 'tenantid', ['id' => $userid]);
        if ($existing === 0) {
            $DB->set_field('user', 'tenantid', $currenttenantid, ['id' => $userid]);
        }
    }
}
