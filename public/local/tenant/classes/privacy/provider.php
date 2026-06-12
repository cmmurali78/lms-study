<?php
namespace local_tenant\privacy;

defined('MOODLE_INTERNAL') || die();

use core_privacy\local\metadata\collection;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\approved_contextlist;

class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\plugin\provider
{
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_tenant', [
            'name'      => 'privacy:metadata:local_tenant:name',
            'subdomain' => 'privacy:metadata:local_tenant:subdomain',
        ], 'privacy:metadata:local_tenant');

        $collection->add_external_location_link('user', [
            'tenantid' => 'privacy:metadata:user:tenantid',
        ], 'privacy:metadata');

        return $collection;
    }

    public static function get_contexts_for_userid(int $userid): contextlist {
        return new contextlist();
    }

    public static function export_user_data(approved_contextlist $contextlist): void {
    }

    public static function delete_data_for_all_users_in_context(\context $context): void {
    }

    public static function delete_data_for_user(approved_contextlist $contextlist): void {
    }
}
