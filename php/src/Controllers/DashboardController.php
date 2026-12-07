<?php
declare(strict_types=1);

namespace App\Controllers;

use App\AttendanceService;
use App\Auth;

final class DashboardController
{
    public function index(): void
    {
        Auth::requireLogin();
        $settings = settings_all();
        render('dashboard', [
            'pageTitle' => 'Dashboard',
            'data' => AttendanceService::dashboardData($settings),
        ]);
    }
}
