<?php
declare(strict_types=1);

namespace App\Controllers;

use App\AttendanceService;
use App\Auth;
use App\Database;
use DateTimeImmutable;

final class AttendanceController
{
    public function index(): void
    {
        Auth::requireLogin();
        $settings = settings_all();
        $today = today_local();
        $start = $this->validDate($_GET['start'] ?? '') ?? substr($today, 0, 8) . '01';
        $end = $this->validDate($_GET['end'] ?? '') ?? $today;
        $employeeId = (string) ($_GET['employee_id'] ?? '');
        $status = (string) ($_GET['status'] ?? '');

        [$where, $params] = $this->filters($start, $end, $employeeId, $status);
        $records = Database::all(
            'SELECT a.*, e.full_name, e.employee_code, e.department, e.face_label
             FROM attendances a JOIN employees e ON e.id = a.employee_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY a.date DESC, a.check_in DESC LIMIT 1000',
            $params
        );

        $summary = ['total' => count($records), 'present' => 0, 'late' => 0, 'leave' => 0];
        foreach ($records as $record) {
            $summary['present'] += $record['status'] === 'hadir' ? 1 : 0;
            $summary['late'] += $record['status'] === 'terlambat' ? 1 : 0;
            $summary['leave'] += in_array($record['status'], LEAVE_TYPES, true) ? 1 : 0;
        }

        render('attendance/list', [
            'pageTitle' => 'Riwayat Absensi',
            'records' => $records,
            'employees' => Database::all('SELECT * FROM employees ORDER BY full_name'),
            'start' => $start,
            'end' => $end,
            'employee_id' => $employeeId,
            'status' => $status,
            'summary' => $summary,
            'today' => $today,
        ]);
    }

    public function manual(): void
    {
        Auth::requireLogin();
        $employee = Database::one('SELECT * FROM employees WHERE id = ?', [(int) ($_POST['employee_id'] ?? 0)]);
        if ($employee === null) {
            flash('Karyawan tidak ditemukan.', 'danger');
            redirect('/attendance');
        }

        $day = (string) ($_POST['date'] ?? '');
        $date = $this->validDate($day);
        if ($date === null) {
            flash('Tanggal tidak valid.', 'danger');
            redirect('/attendance');
        }

        $checkIn = trim((string) ($_POST['check_in'] ?? ''));
        $checkOut = trim((string) ($_POST['check_out'] ?? ''));
        $status = (string) ($_POST['status'] ?? 'hadir');
        $note = trim((string) ($_POST['note'] ?? ''));

        if (!isset(STATUS_LABELS[$status])) {
            flash('Status absensi tidak valid.', 'danger');
            redirect('/attendance');
        }
        if ($checkIn !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $checkIn)) {
            flash('Format jam masuk tidak valid.', 'danger');
            redirect('/attendance');
        }
        if ($checkOut !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $checkOut)) {
            flash('Format jam pulang tidak valid.', 'danger');
            redirect('/attendance');
        }
        if ($checkIn !== '' && $checkOut !== '' && $checkOut < $checkIn) {
            flash('Jam pulang tidak boleh lebih awal dari jam masuk.', 'danger');
            redirect('/attendance');
        }
        if (in_array($status, ['hadir', 'terlambat'], true) && $checkIn === '') {
            flash('Jam masuk wajib diisi untuk status hadir/terlambat.', 'danger');
            redirect('/attendance');
        }

        $checkInAt = $checkIn !== '' ? $day . ' ' . $checkIn . ':00' : null;
        $checkOutAt = $checkOut !== '' ? $day . ' ' . $checkOut . ':00' : null;
        if ($status === 'hadir' && $checkInAt !== null) {
            $status = AttendanceService::computeStatus(new DateTimeImmutable($checkInAt, app_timezone()), settings_all());
        }

        $existing = Database::one(
            'SELECT * FROM attendances WHERE employee_id = ? AND date = ?',
            [$employee['id'], $day]
        );
        if ($existing === null) {
            Database::run(
                'INSERT INTO attendances (employee_id, date, check_in, check_out, status, method, note, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$employee['id'], $day, $checkInAt, $checkOutAt, $status, 'manual', $note !== '' ? $note : null, now_local()->format('Y-m-d H:i:s')]
            );
        } else {
            Database::run(
                'UPDATE attendances SET check_in = ?, check_out = ?, status = ?, method = ?, note = ? WHERE id = ?',
                [$checkInAt, $checkOutAt, $status, 'manual', $note !== '' ? $note : null, $existing['id']]
            );
        }

        flash('Absensi ' . $employee['full_name'] . ' pada ' . tanggal_singkat($day) . ' disimpan.');
        redirect('/attendance');
    }

    public function destroy(array $params): void
    {
        Auth::requireLogin();
        Database::run('DELETE FROM attendances WHERE id = ?', [(int) $params['id']]);
        flash('Data absensi dihapus.');
        redirect($_SERVER['HTTP_REFERER'] ?? '/attendance');
    }

    public function export(): void
    {
        Auth::requireLogin();
        $today = today_local();
        $start = $this->validDate($_GET['start'] ?? '') ?? substr($today, 0, 8) . '01';
        $end = $this->validDate($_GET['end'] ?? '') ?? $today;
        $employeeId = (string) ($_GET['employee_id'] ?? '');
        $status = (string) ($_GET['status'] ?? '');

        [$where, $params] = $this->filters($start, $end, $employeeId, $status);
        $records = Database::all(
            'SELECT a.*, e.full_name, e.employee_code, e.department, e.position, e.face_label
             FROM attendances a JOIN employees e ON e.id = a.employee_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY a.date DESC, a.check_in DESC',
            $params
        );

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="absensi_' . $start . '_' . $end . '.csv"');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Tanggal', 'Kode Karyawan', 'Nama', 'Departemen', 'Jabatan', 'Jam Masuk', 'Jam Pulang', 'Status', 'Metode', 'Keyakinan (%)', 'Catatan'], ';');
        foreach ($records as $record) {
            $seconds = 0;
            if ($record['check_in'] && $record['check_out']) {
                $seconds = max(0, strtotime((string) $record['check_out']) - strtotime((string) $record['check_in']));
            }
            fputcsv($out, [
                date('d/m/Y', strtotime((string) $record['date'])),
                $record['employee_code'],
                $record['full_name'],
                $record['department'],
                $record['position'],
                jam($record['check_in']),
                jam($record['check_out']),
                status_label($record['status']),
                method_label($record['method']),
                $record['confidence'] !== null ? number_format((float) $record['confidence'], 1) : '',
                $record['note'] ?? '',
            ], ';');
        }
        fclose($out);
        exit;
    }

    private function filters(string $start, string $end, string $employeeId, string $status): array
    {
        $where = ['a.date BETWEEN ? AND ?'];
        $params = [$start, $end];
        if ($employeeId !== '' && ctype_digit($employeeId)) {
            $where[] = 'a.employee_id = ?';
            $params[] = (int) $employeeId;
        }
        if (isset(STATUS_LABELS[$status])) {
            $where[] = 'a.status = ?';
            $params[] = $status;
        }
        return [$where, $params];
    }

    private function validDate(string $value): ?string
    {
        $value = trim($value);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }
}
