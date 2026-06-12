<?php
defined('MOODLE_INTERNAL') || die();

$string['pluginname']              = 'Multi-tenancy';
$string['tenantmanagement']        = 'Tenant Management';
$string['tenant']                  = 'Tenant';
$string['tenants']                 = 'Tenants';
$string['addtenant']               = 'Add new tenant';
$string['edittenant']              = 'Edit tenant';
$string['tenantname']              = 'Tenant name';
$string['subdomain']               = 'Subdomain';
$string['subdomainhelp']           = 'The subdomain prefix, e.g. enter "client1" for client1.yourdomain.com';
$string['wwwroot']                 = 'Tenant URL';
$string['wwwroothelp']             = 'Full URL including protocol, e.g. https://client1.yourdomain.com';
$string['theme']                   = 'Theme';
$string['themehelp']               = 'Theme name to apply for this tenant. Leave blank to use the site default.';
$string['adminuser']               = 'Tenant admin user';
$string['adminuserhelp']           = 'Select the user who will be the administrator for this tenant.';
$string['status']                  = 'Status';
$string['active']                  = 'Active';
$string['suspended']               = 'Suspended';
$string['actions']                 = 'Actions';
$string['suspend']                 = 'Suspend';
$string['activate']                = 'Activate';
$string['categoryid']              = 'Root category';
$string['provisiontenant']         = 'Provision tenant';
$string['provisionsuccess']        = 'Tenant "{$a}" has been provisioned successfully.';
$string['suspendconfirm']          = 'Are you sure you want to suspend this tenant? Users will not be able to log in.';
$string['wrongtenant']             = 'Your account does not belong to this organisation. Please use the correct URL to log in.';
$string['notenants']               = 'No tenants have been created yet.';
$string['tenantid']                = 'Tenant ID';
$string['timecreated']             = 'Created';

// Role strings (created in db/install.php).
$string['tenantadminrole']     = 'Tenant Administrator';
$string['tenantadminroledesc'] = 'Manages a single tenant\'s courses, categories, and users. Scoped to course category context only.';

// Capabilities.
$string['local_tenant:manage']     = 'Manage tenants (system admin)';
$string['local_tenant:adminpanel'] = 'Access tenant admin panel';

// User management.
$string['tenantusers']          = 'Tenant users';
$string['manageusers']          = 'Manage users';
$string['addusertotenant']      = 'Add user to tenant';
$string['removefromtenant']     = 'Remove';
$string['removeconfirm']        = 'Remove this user from the tenant? They will no longer be able to log in on this tenant\'s domain.';
$string['useradded']            = 'User added to tenant successfully.';
$string['userremoved']          = 'User removed from tenant successfully.';
$string['usernotintenant']      = 'User was not found in this tenant.';
$string['notenantusersfound']   = 'No users are assigned to this tenant yet.';
$string['nousersavailable']     = 'There are no unassigned users available to add. Create a new user first.';
$string['selectuser']           = 'Select user';
$string['selectuserhelp']       = 'Only users not yet assigned to any tenant are shown.';
$string['createnewuser']        = 'Create new user';
$string['createnewuserhelp']    = 'Create the user first, then return here to assign them to this tenant. If you create a user while browsing the tenant\'s own subdomain, they are assigned automatically.';
$string['backtotenants']        = 'Back to tenant list';
$string['invalidtenant']        = 'The requested tenant does not exist.';

// Privacy.
$string['privacy:metadata']                    = 'The Multi-tenancy plugin stores a tenantid on user records and course categories.';
$string['privacy:metadata:local_tenant']       = 'The tenant registry table.';
$string['privacy:metadata:local_tenant:name']  = 'The display name of the tenant.';
$string['privacy:metadata:local_tenant:subdomain'] = 'The subdomain used to identify the tenant.';
$string['privacy:metadata:user:tenantid']      = 'The ID of the tenant this user belongs to.';
