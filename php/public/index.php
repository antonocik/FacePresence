<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Controllers\AttendanceController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\EmployeeController;
use App\Controllers\KioskController;
use App\Controllers\LeaveController;
use App\Controllers\ReportController;
use App\Controllers\SettingsController;
use App\Router;

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = current_path();

if ($method === 'POST' && !str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
    verify_csrf();
}

$router = new Router();

$router->get('/health', static function (): void {
    $db = config('db');
    json_out([
        'status' => 'ok',
        'app' => APP_NAME,
        'version' => '2.0.0',
        'database' => 'mysql',
        'database_host' => $db['host'],
        'database_port' => (int) $db['port'],
        'database_name' => $db['name'],
    ]);
});

$router->get('/login', [new AuthController(), 'showLogin']);
$router->post('/login', [new AuthController(), 'login']);
$router->post('/logout', [new AuthController(), 'logout']);

$router->get('/', [new DashboardController(), 'index']);

$router->get('/employees', [new EmployeeController(), 'index']);
$router->get('/employees/new', [new EmployeeController(), 'createForm']);
$router->post('/employees/new', [new EmployeeController(), 'create']);
$router->get('/employees/{id}', [new EmployeeController(), 'show']);
$router->get('/employees/{id}/edit', [new EmployeeController(), 'editForm']);
$router->post('/employees/{id}/edit', [new EmployeeController(), 'update']);
$router->post('/employees/{id}/toggle', [new EmployeeController(), 'toggle']);
$router->post('/employees/{id}/delete', [new EmployeeController(), 'destroy']);
$router->get('/employees/{id}/photo', [new EmployeeController(), 'photo']);
$router->get('/employees/{id}/face/samples/{index}', [new EmployeeController(), 'sample']);
$router->post('/employees/{id}/face', [new EmployeeController(), 'enroll']);
$router->post('/employees/{id}/face/reset', [new EmployeeController(), 'resetFace']);

$router->get('/kiosk', [new KioskController(), 'page']);
$router->get('/api/kiosk/status', [new KioskController(), 'status']);
$router->post('/api/kiosk/recognize', [new KioskController(), 'recognize']);
$router->get('/media/photos/{label}.jpg', [new KioskController(), 'photo']);

$router->get('/attendance', [new AttendanceController(), 'index']);
$router->post('/attendance/manual', [new AttendanceController(), 'manual']);
$router->post('/attendance/{id}/delete', [new AttendanceController(), 'destroy']);
$router->get('/attendance/export.csv', [new AttendanceController(), 'export']);

$router->get('/leave', [new LeaveController(), 'index']);
$router->post('/leave/new', [new LeaveController(), 'create']);
$router->post('/leave/{id}/approve', [new LeaveController(), 'approve']);
$router->post('/leave/{id}/reject', [new LeaveController(), 'reject']);
$router->post('/leave/{id}/delete', [new LeaveController(), 'destroy']);

$router->get('/reports', [new ReportController(), 'index']);
$router->get('/reports/export.csv', [new ReportController(), 'export']);

$router->get('/settings', [new SettingsController(), 'index']);
$router->post('/settings', [new SettingsController(), 'save']);
$router->post('/settings/password', [new SettingsController(), 'password']);
$router->post('/settings/retrain', [new SettingsController(), 'retrain']);

try {
    $router->dispatch($method, $path);
} catch (Throwable $exception) {
    error_log('[FacePresence] ' . $exception->getMessage() . ' @ ' . $exception->getFile() . ':' . $exception->getLine());
    http_response_code(500);
    render('error', [
        'code' => 500,
        'message' => config('debug') ? $exception->getMessage() : 'Terjadi kesalahan pada server.',
    ], null);
}
