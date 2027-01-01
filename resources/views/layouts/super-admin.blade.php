@use(App\Enums\Permission)
@include('layouts.partials.shell', [
    'area' => 'System administration',
    'navigation' => [
        ['super-admin.dashboard', 'house', 'Home', null],
        ['super-admin.users.index', 'people', 'Users', Permission::ViewUsers],
        ['super-admin.permissions.edit', 'shield-lock', 'Permissions', Permission::ManagePermissions],
        ['super-admin.reports.index', 'bar-chart', 'Reports', Permission::ViewSalesReports],
        ['super-admin.audit-logs.index', 'journal-text', 'Audit log', Permission::ViewAuditLogs],
        ['super-admin.settings.edit', 'gear', 'Settings', Permission::ManageSystemSettings],
    ],
])
