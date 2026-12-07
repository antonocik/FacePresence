<?php
declare(strict_types=1);

namespace App\Controllers;

use App\AttendanceService;
use App\Auth;

final class ReportController
{
    public function index(): void
    {
        Auth::requireLogin();
        [$year, $month] = $this->parseMonth((string) ($_GET['month'] ?? ''));
        $report = AttendanceService::monthlyReport($year, $month, settings_all());

        render('reports/index', [
            'pageTitle' => 'Laporan',
            'report' => $report,
            'selected' => sprintf('%04d-%02d', $year, $month),
            'month_options' => $this->monthOptions(),
        ]);
    }

    public function export(): void
    {
        Auth::requireLogin();
        [$year, $month] = $this->parseMonth((string) ($_GET['month'] ?? ''));
        $report = AttendanceService::monthlyReport($year, $month, settings_all());

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="rekap_absensi_' . sprintf('%04d-%02d', $year, $month) . '.csv"');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Kode Karyawan', 'Nama', 'Departemen', 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Cuti', 'Alpha', 'Total Jam Kerja', 'Kehadiran (%)'], ';');
        foreach ($report['rows'] as $row) {
            fputcsv($out, [
                $row['employee']['employee_code'],
                $row['employee']['full_name'],
                $row['employee']['department'],
                $row['present'],
                $row['late'],
                $row['izin'],
                $row['sakit'],
                $row['cuti'],
                $row['alpha'],
                $row['hours'],
                $row['rate'],
            ], ';');
        }
        $totals = $report['totals'];
        fputcsv($out, ['TOTAL', '', '', $totals['present'], $totals['late'], $totals['izin'], $totals['sakit'], $totals['cuti'], $totals['alpha'], $totals['hours'], ''], ';');
        fclose($out);
        exit;
    }

    private function parseMonth(string $value): array
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', $value, $m)) {
            $year = (int) $m[1];
            $month = (int) $m[2];
            if ($year >= 2000 && $year <= 2100 && $month >= 1 && $month <= 12) {
                return [$year, $month];
            }
        }
        $now = now_local();
        return [(int) $now->format('Y'), (int) $now->format('n')];
    }

    private function monthOptions(): array
    {
        $cursor = now_local()->modify('first day of this month');
        $options = [];
        for ($i = 0; $i < 12; $i++) {
            $options[] = [
                'value' => $cursor->format('Y-m'),
                'label' => BULAN[(int) $cursor->format('n') - 1] . ' ' . $cursor->format('Y'),
            ];
            $cursor = $cursor->modify('-1 month');
        }
        return $options;
    }
}
