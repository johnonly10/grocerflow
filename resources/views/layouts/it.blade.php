@use(App\Enums\Permission)
@include('layouts.partials.shell', [
    'area' => 'IT operations',
    'navigation' => [
        ['it.dashboard', 'house', 'Home', null],
        ['it.monitoring.index', 'activity', 'Monitoring', Permission::ViewSystemHealth],
        ['it.support.index', 'life-preserver', 'Support tickets', Permission::ManageSupportTickets],
        ['it.maintenance.index', 'tools', 'Maintenance', Permission::ManageMaintenance],
        ['it.backups.index', 'database-down', 'Backups', Permission::ManageBackups],
        ['it.security.index', 'shield-exclamation', 'Security events', Permission::ViewSecurityEvents],
    ],
])
