<?php
namespace local_tenant;

defined('MOODLE_INTERNAL') || die();

/**
 * Hook callbacks for the multi-tenancy plugin.
 *
 * after_config            — detects tenant from subdomain, overrides theme.
 * after_login_completed   — enforces tenant login isolation.
 */
class hook_callbacks {

    /**
     * Fired at the end of lib/setup.php (after DB, config, and session are ready).
     * Detects the active tenant from the HTTP_HOST subdomain and sets $CFG->theme.
     */
    public static function after_config(\core\hook\after_config $hook): void {
        global $CFG, $DB, $SESSION;

        // Skip non-web and special contexts.
        if (defined('CLI_SCRIPT') && CLI_SCRIPT) {
            return;
        }
        if (during_initial_install()) {
            return;
        }
        if (isset($CFG->upgraderunning)) {
            return;
        }

        $host = isset($_SERVER['HTTP_HOST']) ? strtolower(trim($_SERVER['HTTP_HOST'])) : '';
        if (empty($host)) {
            return;
        }

        // Strip port if present (e.g. client1.domain.com:8080 → client1.domain.com).
        [$host] = explode(':', $host);

        // Extract subdomain (first segment). Ignore bare domains with no subdomain.
        $parts = explode('.', $host);
        if (count($parts) < 2) {
            return;
        }

        $subdomain = $parts[0];
        if (in_array($subdomain, ['www', 'localhost', ''], true)) {
            return;
        }

        // Look up the tenant by subdomain.
        try {
            $tenant = $DB->get_record(
                'local_tenant',
                ['subdomain' => $subdomain, 'status' => 1],
                'id, name, subdomain, wwwroot, theme, categoryid',
                IGNORE_MISSING
            );
        } catch (\Exception $e) {
            // Table not yet created (plugin being installed for the first time).
            return;
        }

        if (!$tenant) {
            return;
        }

        // Store the active tenant globally for this request.
        $CFG->currenttenant   = $tenant;
        $CFG->currenttenantid = (int) $tenant->id;

        // Redirect Moodle's sitewide user-admin pages to the tenant-scoped page
        // so admins on a tenant subdomain only see that tenant's users.
        $requesturi = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
        $requesturiclean = rtrim($requesturi, '/');
        $tenantuserurl = $CFG->wwwroot . '/local/tenant/pages/users.php?tenantid=' . (int) $tenant->id;

        // Pages that list all site users — redirect to tenant user page.
        $useradminpages = [
            '/admin/user.php',
            '/admin/user/user_bulk.php',
            '/admin/usersbulk.php',
        ];
        foreach ($useradminpages as $page) {
            if (str_ends_with($requesturiclean, $page)) {
                header('Location: ' . $tenantuserurl, true, 302);
                exit;
            }
        }

        // For course enrollment AJAX, intercept the response and filter users
        // so only this tenant's users appear in enrollment pickers.
        if (str_ends_with($requesturiclean, '/enrol/ajax.php')) {
            $tenantidfilter = (int) $tenant->id;
            ob_start(function (string $buffer) use ($tenantidfilter): string {
                global $DB;
                if (!$DB instanceof \moodle_database) {
                    return $buffer;
                }
                $data = @json_decode($buffer, true);
                if (!is_array($data) || !isset($data['response']['users'])) {
                    return $buffer;
                }
                try {
                    $tids = array_map('intval', $DB->get_fieldset_select(
                        'user', 'id',
                        'tenantid = :tid AND deleted = 0',
                        ['tid' => $tenantidfilter]
                    ));
                } catch (\Exception $e) {
                    return $buffer;
                }
                $data['response']['users'] = array_values(array_filter(
                    $data['response']['users'],
                    static function (array $u) use ($tids): bool {
                        return in_array((int) ($u['userId'] ?? 0), $tids, true);
                    }
                ));
                return json_encode($data);
            });
        }

        // For the user selector widget (used in group management, role assignment,
        // cohort management, etc.), filter to only show this tenant's users.
        if (str_ends_with($requesturiclean, '/user/selector/search.php')) {
            $tenantidfilter = (int) $tenant->id;
            ob_start(function (string $buffer) use ($tenantidfilter): string {
                global $DB;
                if (!$DB instanceof \moodle_database) {
                    return $buffer;
                }
                $data = @json_decode($buffer, true);
                if (!is_array($data) || !isset($data['users'])) {
                    return $buffer;
                }
                try {
                    $tids = array_map('intval', $DB->get_fieldset_select(
                        'user', 'id',
                        'tenantid = :tid AND deleted = 0',
                        ['tid' => $tenantidfilter]
                    ));
                } catch (\Exception $e) {
                    return $buffer;
                }
                $data['users'] = array_values(array_filter(
                    $data['users'],
                    static function (array $u) use ($tids): bool {
                        return in_array((int) ($u['id'] ?? 0), $tids, true);
                    }
                ));
                $data['totalusers'] = count($data['users']);
                return json_encode($data);
            });
        }

        // For the general AJAX service endpoint, filter user arrays in responses.
        // This covers messaging search, user search widgets, and similar calls that
        // go through /lib/ajax/service.php and return users/contacts arrays.
        if (str_ends_with($requesturiclean, '/lib/ajax/service.php')) {
            $tenantidfilter = (int) $tenant->id;
            ob_start(function (string $buffer) use ($tenantidfilter): string {
                global $DB;
                if (!$DB instanceof \moodle_database) {
                    return $buffer;
                }
                $responses = @json_decode($buffer, true);
                if (!is_array($responses)) {
                    return $buffer;
                }

                // Only hit the DB if at least one response actually contains user arrays.
                $userkeys    = ['users', 'contacts', 'noncontacts'];
                $needsfilter = false;
                foreach ($responses as $resp) {
                    if (empty($resp['data']) || !is_array($resp['data'])) {
                        continue;
                    }
                    foreach ($userkeys as $k) {
                        if (!empty($resp['data'][$k]) && is_array($resp['data'][$k])) {
                            $needsfilter = true;
                            break 2;
                        }
                    }
                }
                if (!$needsfilter) {
                    return $buffer;
                }

                try {
                    $tids = array_map('intval', $DB->get_fieldset_select(
                        'user', 'id',
                        'tenantid = :tid AND deleted = 0',
                        ['tid' => $tenantidfilter]
                    ));
                } catch (\Exception $e) {
                    return $buffer;
                }

                $filterfn = static function (array $u) use ($tids): bool {
                    $uid = (int) ($u['id'] ?? $u['userid'] ?? 0);
                    // uid === 0 means no id field — leave it untouched.
                    return $uid === 0 || in_array($uid, $tids, true);
                };

                foreach ($responses as &$resp) {
                    if (empty($resp['data']) || !is_array($resp['data'])) {
                        continue;
                    }
                    foreach ($userkeys as $k) {
                        if (isset($resp['data'][$k]) && is_array($resp['data'][$k])) {
                            $resp['data'][$k] = array_values(
                                array_filter($resp['data'][$k], $filterfn)
                            );
                        }
                    }
                }
                unset($resp);

                return json_encode($responses);
            });
        }

        // config.php already built $CFG->wwwroot from HTTP_HOST — sync httpswwwroot.
        $CFG->httpswwwroot = $CFG->wwwroot;

        // ---------------------------------------------------------------
        // Theme enforcement
        // ---------------------------------------------------------------
        if (!empty($tenant->theme)) {
            // Override the site-level theme for this request.
            $CFG->theme = $tenant->theme;
        }

        // Allow category-level themes so pages inside the tenant's category
        // also honour the theme set on the root category during provisioning.
        $CFG->allowcategorythemes = 1;

        // Override the default home page to the Dashboard ("My courses") so
        // logged-in tenant users see only their enrolled courses, not the
        // full site course catalogue which would expose other tenants' courses.
        $CFG->defaulthomepage = HOMEPAGE_MY;

        // Clear any session-stored theme so it cannot override the tenant theme.
        // ($SESSION is available here — session started before after_config fires.)
        if (!empty($SESSION->theme)) {
            unset($SESSION->theme);
        }
        // Prevent user/cohort theme preferences from overriding tenant branding.
        // Order: category (tenant root) → site ($CFG->theme). Drop session/user/cohort.
        $CFG->themeorder = ['course', 'category', 'site'];
    }

    /**
     * Fired immediately after a user successfully authenticates.
     *
     * Two cases are enforced:
     *  A) On a TENANT subdomain  — block users whose tenantid doesn't match this tenant.
     *  B) On the MAIN domain     — block tenant users (tenantid > 0) and redirect them
     *                              to their own subdomain login page.
     */
    public static function after_login_completed(
        \core_user\hook\after_login_completed $hook
    ): void {
        global $CFG, $DB, $USER;

        // Site admins may log in anywhere.
        if (is_siteadmin($USER->id)) {
            return;
        }

        // Guest users are unrestricted.
        if (isguestuser()) {
            return;
        }

        $usertenantid  = (int) $DB->get_field('user', 'tenantid', ['id' => $USER->id]);
        $currenttenant = (int) ($CFG->currenttenantid ?? 0);

        // ---------------------------------------------------------------
        // Case A: On a tenant subdomain — verify user belongs here.
        // ---------------------------------------------------------------
        if ($currenttenant > 0) {
            if ($usertenantid !== $currenttenant) {
                require_logout();
                redirect(
                    new \moodle_url('/login/index.php'),
                    get_string('wrongtenant', 'local_tenant'),
                    null,
                    \core\output\notification::NOTIFY_ERROR
                );
            }
            return;
        }

        // ---------------------------------------------------------------
        // Case B: On the main domain — block tenant-specific users.
        // ---------------------------------------------------------------
        if ($usertenantid > 0) {
            $tenant = $DB->get_record('local_tenant',
                ['id' => $usertenantid, 'status' => 1],
                'wwwroot', IGNORE_MISSING);

            require_logout();

            $loginurl = $tenant
                ? new \moodle_url(rtrim($tenant->wwwroot, '/') . '/login/index.php')
                : new \moodle_url('/login/index.php');

            redirect(
                $loginurl,
                get_string('wrongtenant', 'local_tenant'),
                null,
                \core\output\notification::NOTIFY_ERROR
            );
        }
    }
}
