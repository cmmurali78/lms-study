<?php
namespace local_tenant;

defined('MOODLE_INTERNAL') || die();

/**
 * Business logic for tenant CRUD and provisioning.
 */
class manager {

    /**
     * Provision a complete new tenant in one transaction:
     *  1. Create a root course category.
     *  2. Insert the mdl_local_tenant record.
     *  3. Stamp tenantid on the category and admin user.
     *  4. Assign the tenantadmin role to the admin user at the category context.
     *
     * @param string $name        Human-readable name, e.g. "Acme Corp"
     * @param string $subdomain   Subdomain prefix, e.g. "client1"
     * @param string $wwwroot     Full tenant URL, e.g. "https://client1.yourdomain.com"
     * @param string $theme       Theme name, or empty to use site default
     * @param int    $adminuserid Moodle user ID to become tenant admin
     * @return int   New tenant record ID
     * @throws \moodle_exception on failure
     */
    public static function provision_tenant(
        string $name,
        string $subdomain,
        string $wwwroot,
        string $theme,
        int    $adminuserid
    ): int {
        global $DB, $CFG;

        require_once($CFG->dirroot . '/course/lib.php');

        // Validate subdomain uniqueness before starting transaction.
        if ($DB->record_exists('local_tenant', ['subdomain' => $subdomain])) {
            throw new \moodle_exception('subdomainexists', 'local_tenant', '', $subdomain);
        }

        // Validate the admin user exists.
        if (!$DB->record_exists('user', ['id' => $adminuserid, 'deleted' => 0])) {
            throw new \moodle_exception('invaliduser', 'error');
        }

        $transaction = $DB->start_delegated_transaction();

        // 1. Create the root course category.
        $catdata = (object)[
            'name'     => $name,
            'parent'   => 0,
            'visible'  => 1,
            'idnumber' => 'tenant_' . $subdomain,
        ];
        if (!empty($theme)) {
            $catdata->theme = $theme;
        }
        $category = \core_course_category::create($catdata);

        // 2. Insert the tenant record.
        $record = (object)[
            'name'         => $name,
            'subdomain'    => $subdomain,
            'wwwroot'      => rtrim($wwwroot, '/'),
            'theme'        => $theme,
            'categoryid'   => $category->id,
            'status'       => 1,
            'timecreated'  => time(),
            'timemodified' => time(),
        ];
        $tenantid = $DB->insert_record('local_tenant', $record);

        // 3. Stamp tenantid on the category and admin user.
        $DB->set_field('course_categories', 'tenantid', $tenantid, ['id' => $category->id]);
        $DB->set_field('user', 'tenantid', $tenantid, ['id' => $adminuserid]);

        // 4. Assign tenantadmin role at the category context.
        $catcontext       = \context_coursecat::instance($category->id);
        $tenantadminroleid = $DB->get_field('role', 'id', ['shortname' => 'tenantadmin'], MUST_EXIST);
        role_assign($tenantadminroleid, $adminuserid, $catcontext->id);

        $transaction->allow_commit();

        // Flush the access permission cache for this context.
        $catcontext->mark_dirty();

        return (int) $tenantid;
    }

    /**
     * Update an existing tenant's name, wwwroot, theme, or status.
     *
     * @param int    $tenantid
     * @param array  $fields  Associative array of fields to update (name, wwwroot, theme, status)
     */
    public static function update_tenant(int $tenantid, array $fields): void {
        global $DB;

        $allowed = ['name', 'wwwroot', 'theme', 'status'];
        $record  = (object)['id' => $tenantid, 'timemodified' => time()];

        foreach ($fields as $key => $value) {
            if (in_array($key, $allowed, true)) {
                $record->$key = $value;
            }
        }

        $DB->update_record('local_tenant', $record);

        // If theme changed, also update the root category theme.
        if (isset($fields['theme'])) {
            $tenant = $DB->get_record('local_tenant', ['id' => $tenantid], 'categoryid');
            if ($tenant) {
                $DB->set_field('course_categories', 'theme', $fields['theme'],
                               ['id' => $tenant->categoryid]);
            }
        }
    }

    /**
     * Suspend a tenant. Users will be blocked from logging in.
     */
    public static function suspend_tenant(int $tenantid): void {
        self::update_tenant($tenantid, ['status' => 0]);
    }

    /**
     * Reactivate a suspended tenant.
     */
    public static function activate_tenant(int $tenantid): void {
        self::update_tenant($tenantid, ['status' => 1]);
    }

    /**
     * Return all tenants ordered by name.
     *
     * @return \stdClass[]
     */
    public static function get_all_tenants(): array {
        global $DB;
        return $DB->get_records('local_tenant', null, 'name ASC');
    }

    /**
     * Return a single tenant by ID.
     */
    public static function get_tenant(int $tenantid): ?\stdClass {
        global $DB;
        return $DB->get_record('local_tenant', ['id' => $tenantid]) ?: null;
    }

    /**
     * Return a single tenant by subdomain (active only).
     */
    public static function get_tenant_by_subdomain(string $subdomain): ?\stdClass {
        global $DB;
        return $DB->get_record('local_tenant',
                               ['subdomain' => $subdomain, 'status' => 1]) ?: null;
    }

    /**
     * Assign an existing Moodle user to a tenant.
     * Sets user.tenantid and grants the tenantadmin role if $makeadmin is true.
     *
     * @param int  $userid
     * @param int  $tenantid
     * @param bool $makeadmin  Also grant tenantadmin role at tenant's root category
     */
    public static function add_user_to_tenant(int $userid, int $tenantid, bool $makeadmin = false): void {
        global $DB;

        $DB->set_field('user', 'tenantid', $tenantid, ['id' => $userid]);

        if ($makeadmin) {
            $tenant = self::get_tenant($tenantid);
            if ($tenant) {
                $catcontext       = \context_coursecat::instance($tenant->categoryid);
                $tenantadminroleid = $DB->get_field('role', 'id',
                                                    ['shortname' => 'tenantadmin'], MUST_EXIST);
                role_assign($tenantadminroleid, $userid, $catcontext->id);
                $catcontext->mark_dirty();
            }
        }
    }

    /**
     * Get all users that belong to a tenant.
     *
     * @param int $tenantid
     * @return \stdClass[]  Lightweight user records (id, firstname, lastname, email)
     */
    public static function get_tenant_users(int $tenantid): array {
        global $DB;
        return $DB->get_records('user',
            ['tenantid' => $tenantid, 'deleted' => 0],
            'lastname ASC',
            'id, firstname, lastname, email, username, suspended'
        );
    }

    /**
     * Remove a user from a tenant (resets their tenantid to 0).
     * Also revokes the tenantadmin role if they held it at the tenant's category.
     *
     * @param int $userid
     * @param int $tenantid
     */
    public static function remove_user_from_tenant(int $userid, int $tenantid): void {
        global $DB;

        $DB->set_field('user', 'tenantid', 0, ['id' => $userid, 'tenantid' => $tenantid]);

        $tenant = self::get_tenant($tenantid);
        if ($tenant) {
            $catcontext       = \context_coursecat::instance($tenant->categoryid);
            $tenantadminroleid = $DB->get_field('role', 'id', ['shortname' => 'tenantadmin']);
            if ($tenantadminroleid) {
                role_unassign($tenantadminroleid, $userid, $catcontext->id);
            }
        }
    }
}
