<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

service('auth')->routes($routes);

$routes->get('cuti/masuk', 'Cuti\AuthController::loginForm');
$routes->post('cuti/masuk', 'Cuti\AuthController::login', ['filter' => 'csrf']);

$routes->group('', ['filter' => 'session'], static function ($routes) {
    $routes->get('dashboard', 'DashboardController::index');
    $routes->post('dashboard/update-status', 'DashboardController::updateStatus');
    $routes->post('dashboard/quick-create', 'DashboardController::quickCreate');
    $routes->post('comments/upload-image', 'CommentUploadController::upload');

    $routes->group('cuti', static function ($routes) {
        $routes->get('/', 'Cuti\PortalController::index');
        $routes->get('ajukan', 'Cuti\PengajuanController::create');
        $routes->post('ajukan', 'Cuti\PengajuanController::store', ['filter' => 'csrf']);
        $routes->get('riwayat', 'Cuti\PortalController::history');
        $routes->get('riwayat/(:num)', 'Cuti\PortalController::detail/$1');
        $routes->post('riwayat/(:num)/batal', 'Cuti\PengajuanController::cancel/$1', ['filter' => 'csrf']);
        $routes->get('lampiran/(:num)', 'Cuti\AttachmentController::show/$1');
        $routes->get('profil', 'Cuti\PortalController::profile');
        $routes->get('notifikasi', 'Cuti\PortalController::notifications');
        $routes->post('notifikasi/(:num)/baca', 'Cuti\PortalController::readNotification/$1', ['filter' => 'csrf']);
        $routes->post('notifikasi/baca-semua', 'Cuti\PortalController::readAllNotifications', ['filter' => 'csrf']);
        $routes->post('push/subscribe', 'Cuti\PushController::subscribe', ['filter' => 'csrf']);
        $routes->post('push/unsubscribe', 'Cuti\PushController::unsubscribe', ['filter' => 'csrf']);
        $routes->group('persetujuan', ['filter' => 'staffaccess'], static function ($routes) {
            $routes->get('/', 'PersetujuanController::pwaIndex');
            $routes->get('(:num)', 'PersetujuanController::pwaDetail/$1');
            $routes->post('(:num)/setujui', 'PersetujuanController::pwaApprove/$1', ['filter' => 'csrf']);
            $routes->post('(:num)/tolak', 'PersetujuanController::pwaReject/$1', ['filter' => 'csrf']);
        });
        $routes->post('keluar', 'Cuti\AuthController::logout', ['filter' => 'csrf']);
    });

    $routes->group('audit-mc', ['namespace' => 'App\Controllers\AuditMc'], static function ($routes) {
        $routes->get('/', 'AuditController::index');
        $routes->post('buka', 'AuditController::openSession', ['filter' => 'csrf']);
        $routes->get('sesi/(:num)', 'AuditController::session/$1');
        $routes->post('sesi/(:num)/catatan', 'AuditController::saveNotes/$1', ['filter' => 'csrf']);
        $routes->post('sesi/(:num)/submit', 'AuditController::submit/$1', ['filter' => 'csrf']);
        $routes->get('sesi/(:num)/mesin', 'AuditController::machineForm/$1');
        $routes->post('sesi/(:num)/mesin/simpan', 'AuditController::saveMachine/$1', ['filter' => 'csrf']);
        $routes->get('sesi/(:num)/mesin/(:num)', 'AuditController::machineForm/$1/$2');
        $routes->post('sesi/(:num)/mesin/(:num)/update', 'AuditController::updateMachine/$1/$2', ['filter' => 'csrf']);
        $routes->post('sesi/(:num)/mesin/(:num)/hapus', 'AuditController::deleteMachine/$1/$2', ['filter' => 'csrf']);
        $routes->get('riwayat', 'AuditController::history');
        $routes->get('lampiran/(:num)', 'AuditController::attachment/$1');
        $routes->get('sesi/(:num)/export', 'AuditController::exportSession/$1');
        $routes->get('export', 'AuditController::exportDate');
        $routes->get('summary-export', 'AuditController::exportSummary');

        $routes->group('admin', ['filter' => 'auditadmin'], static function ($routes) {
            $routes->get('/', 'AdminAuditController::index');
            $routes->post('sesi/(:num)/reopen', 'AdminAuditController::reopen/$1', ['filter' => 'csrf']);
            $routes->get('config', 'AdminAuditController::config');
            $routes->post('items/store', 'AdminAuditController::storeItem', ['filter' => 'csrf']);
            $routes->post('config/save', 'AdminAuditController::saveAreaConfig', ['filter' => 'csrf']);
            $routes->get('summary-export', 'AdminAuditController::exportSummary');
        });
    });

    $routes->group('persetujuan/cuti', ['filter' => ['session', 'staffaccess']], static function ($routes) {
        $routes->get('/', 'PersetujuanController::index');
        $routes->get('(:num)', 'PersetujuanController::detail/$1');
        $routes->post('(:num)/setujui', 'PersetujuanController::approve/$1', ['filter' => 'csrf']);
        $routes->post('(:num)/tolak', 'PersetujuanController::reject/$1', ['filter' => 'csrf']);
    });

    $routes->group('projects', static function ($routes) {
        $routes->get('/', 'ProjectController::index');
        $routes->get('create', 'ProjectController::create');
        $routes->post('store', 'ProjectController::store');
        $routes->get('(:num)', 'ProjectController::detail/$1');
        $routes->get('(:num)/edit', 'ProjectController::edit/$1');
        $routes->post('(:num)/update', 'ProjectController::update/$1');
        $routes->post('(:num)/delete', 'ProjectController::delete/$1');
        $routes->post('(:num)/member/add', 'ProjectController::addMember/$1');
        $routes->post('(:num)/member/(:num)/remove', 'ProjectController::removeMember/$1/$2');
        $routes->post('(:num)/comment', 'ProjectController::storeComment/$1');
        $routes->post('(:num)/milestone/add', 'ProjectController::addMilestone/$1');
        $routes->post('(:num)/milestone/(:num)/toggle', 'ProjectController::toggleMilestone/$1/$2');
        $routes->post('(:num)/milestone/(:num)/delete', 'ProjectController::deleteMilestone/$1/$2');
        $routes->get('(:num)/timeline', 'ProjectController::timeline/$1');
        $routes->get('(:num)/export-pdf', 'ProjectController::exportPdf/$1');
    });
    $routes->group('tasks', static function ($routes) {
        $routes->get('/', 'TaskController::index');
        $routes->get('project/(:num)', 'TaskController::project/$1');
        $routes->post('project/(:num)/store', 'TaskController::store/$1');
        $routes->post('(:num)/toggle', 'TaskController::toggle/$1');
        $routes->post('(:num)/delete', 'TaskController::delete/$1');
        $routes->get('(:num)/detail', 'TaskController::detail/$1');
        $routes->post('(:num)/comment', 'TaskController::storeComment/$1');
        $routes->post('(:num)/evidence', 'TaskController::storeEvidence/$1');
        $routes->get('daily', 'DailyTaskController::index');
        $routes->post('daily/(:num)/toggle', 'DailyTaskController::toggle/$1');
        $routes->get('daily/templates', 'DailyTaskController::templates');
        $routes->post('daily/templates/store', 'DailyTaskController::templateStore');
        $routes->post('daily/templates/(:num)/toggle', 'DailyTaskController::templateToggle/$1');
        $routes->post('daily/templates/(:num)/delete', 'DailyTaskController::templateDelete/$1');
        $routes->get('daily/(:num)/detail', 'DailyTaskController::detail/$1');
        $routes->post('daily/(:num)/comment', 'DailyTaskController::storeComment/$1');
        $routes->post('daily/(:num)/evidence', 'DailyTaskController::storeEvidence/$1');
        $routes->get('daily/history', 'DailyTaskController::history');
        $routes->get('daily/export-pdf', 'DailyTaskController::exportPdf');
    });

    // Menu di bawah ini cuma bisa diakses tim IE (super akses)
    $routes->group('planning', ['filter' => 'teamaccess'], static function ($routes) {
        $routes->get('/', 'PlanningController::index');
    });

    $routes->group('evidence', ['filter' => 'teamaccess'], static function ($routes) {
        $routes->get('/', 'EvidenceController::index');
        $routes->post('(:num)/delete', 'EvidenceController::delete/$1');
    });
    $routes->group('master', ['filter' => 'teamaccess'], static function ($routes) {
        $routes->get('/', 'MasterDataController::index');
        $routes->get('employees/data', 'EmployeeController::data');
        $routes->get('employees/bulk', 'EmployeeController::bulk');
        $routes->post('employees/bulk', 'EmployeeController::bulkStore');
        $routes->post('holidays/sync', 'MasterDataController::syncHolidays', ['filter' => 'csrf']);
        $routes->get('(:segment)', 'MasterDataController::index/$1');
        $routes->get('(:segment)/create', 'MasterDataController::create/$1');
        $routes->post('(:segment)/store', 'MasterDataController::store/$1');
        $routes->get('(:segment)/(:num)/edit', 'MasterDataController::edit/$1/$2');
        $routes->post('(:segment)/(:num)/update', 'MasterDataController::update/$1/$2');
        $routes->post('(:segment)/(:num)/delete', 'MasterDataController::delete/$1/$2');
    });

    $routes->group('users', ['filter' => 'teamaccess'], static function ($routes) {
        $routes->get('/', 'UserManagementController::index');
        $routes->get('(:num)/edit', 'UserManagementController::edit/$1');
        $routes->post('(:num)/update', 'UserManagementController::update/$1');
    });

    $routes->group('activity-logs', ['filter' => 'teamaccess'], static function ($routes) {
        $routes->get('/', 'ActivityLogController::index');
    });
    $routes->group('meetings', static function ($routes) {
        $routes->get('/', 'MeetingController::index');
        $routes->get('create', 'MeetingController::create');
        $routes->post('store', 'MeetingController::store');
        $routes->get('(:num)', 'MeetingController::detail/$1');
        $routes->get('(:num)/edit', 'MeetingController::edit/$1');
        $routes->post('(:num)/update', 'MeetingController::update/$1');
        $routes->post('(:num)/delete', 'MeetingController::delete/$1');
        $routes->post('(:num)/attachment', 'MeetingController::storeAttachment/$1');
        $routes->get('(:num)/export-pdf', 'MeetingController::exportPdf/$1');
    });
    $routes->group('leaves', ['filter' => 'teamaccess'], static function ($routes) {
        $routes->get('/', 'LeaveController::index');
        $routes->get('calendar', 'LeaveController::calendar');
        $routes->get('create', 'LeaveController::create');
        $routes->post('store', 'LeaveController::store', ['filter' => 'csrf']);
        $routes->get('kuota', 'LeaveQuotaController::index');
        $routes->post('kuota', 'LeaveQuotaController::update', ['filter' => 'csrf']);
        $routes->get('(:num)', 'LeaveController::detail/$1');
        $routes->post('(:num)/approve', 'LeaveController::approve/$1', ['filter' => 'csrf']);
        $routes->post('(:num)/reject', 'LeaveController::reject/$1', ['filter' => 'csrf']);
        $routes->post('(:num)/cancel', 'LeaveController::cancel/$1', ['filter' => 'csrf']);
        $routes->get('off-days', 'LeaveController::offDays');
    });
});
