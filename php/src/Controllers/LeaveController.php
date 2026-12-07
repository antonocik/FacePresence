<?php
declare(strict_types=1);

namespace App\Controllers;

use App\AttendanceService;
use App\Auth;
use App\Database;
use DateTimeImmutable;

final class LeaveController
{
    public function index(): void
    {
        Auth::requireLogin();
        $status = (string) ($_GET['status'] ?? '');
        $where = '';
        $params = [];
        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $where = 'WHERE l.status = ?';
            $params[] = $status;
        }

        $requests = Database::all(
            'SELECT l.*, e.full_name, e.employee_code, e.department, e.face_label
             FROM leave_requests l JOIN employees e ON e.id = l.employee_id
             ' . $where . ' ORDER BY l.created_at DESC LIMIT 500',
            $params
        );

        $summary = [
            'pending' => (int) Database::value('SELECT COUNT(*) FROM leave_requests WHERE status = ?', ['pending']),
            'approved' => (int) Database::value('SELECT COUNT(*) FROM leave_requests WHERE status = ?', ['approved']),
            'rejected' => (int) Database::value('SELECT COUNT(*) FROM leave_requests WHERE status = ?', ['rejected']),
        ];

        render('leave/list', [
            'pageTitle' => 'Izin & Cuti',
            'requests' => $requests,
            'employees' => Database::all('SELECT * FROM employees WHERE is_active = 1 ORDER BY full_name'),
            'status' => $status,
            'summary' => $summary,
            'today' => today_local(),
        ]);
    }

    public function create(): void
    {
        Auth::requireLogin();
        $employee = Database::one('SELECT * FROM employees WHERE id = ?', [(int) ($_POST['employee_id'] ?? 0)]);
        if ($employee === null) {
            flash('Karyawan tidak ditemukan.', 'danger');
            redirect('/leave');
        }

        $type = (string) ($_POST['leave_type'] ?? '');
        if (!in_array($type, LEAVE_TYPES, true)) {
            flash('Jenis izin tidak valid.', 'danger');
            redirect('/leave');
        }

        $start = $this->validDate((string) ($_POST['start_date'] ?? ''));
        $end = $this->validDate((string) ($_POST['end_date'] ?? ''));
        if ($start === null || $end === null) {
            flash('Tanggal tidak valid.', 'danger');
            redirect('/leave');
        }
        if ($end < $start) {
            flash('Tanggal selesai tidak boleh sebelum tanggal mulai.', 'danger');
            redirect('/leave');
        }

        Database::insert('leave_requests', [
            'employee_id' => $employee['id'],
            'leave_type' => $type,
            'start_date' => $start,
            'end_date' => $end,
            'reason' => trim((string) ($_POST['reason'] ?? '')) !== '' ? trim((string) $_POST['reason']) : null,
            'status' => 'pending',
        ]);

        flash('Pengajuan ' . $type . ' untuk ' . $employee['full_name'] . ' dibuat dan menunggu persetujuan.');
        redirect('/leave');
    }

    public function approve(array $params): void
    {
        Auth::requireLogin();
        $leave = $this->find((int) $params['id']);
        Database::run(
            'UPDATE leave_requests SET status = ?, decided_at = ? WHERE id = ?',
            ['approved', now_local()->format('Y-m-d H:i:s'), $leave['id']]
        );
        $leave['status'] = 'approved';
        $created = AttendanceService::applyLeave($leave, settings_all());
        flash('Pengajuan disetujui. ' . $created . ' hari kerja ditandai sebagai ' . $leave['leave_type'] . '.');
        redirect('/leave');
    }

    public function reject(array $params): void
    {
        Auth::requireLogin();
        $leave = $this->find((int) $params['id']);
        Database::run(
            'UPDATE leave_requests SET status = ?, decided_at = ? WHERE id = ?',
            ['rejected', now_local()->format('Y-m-d H:i:s'), $leave['id']]
        );
        AttendanceService::removeLeaveAttendance((int) $leave['id']);
        flash('Pengajuan ditolak.');
        redirect('/leave');
    }

    public function destroy(array $params): void
    {
        Auth::requireLogin();
        $leave = $this->find((int) $params['id']);
        AttendanceService::removeLeaveAttendance((int) $leave['id']);
        Database::run('DELETE FROM leave_requests WHERE id = ?', [$leave['id']]);
        flash('Pengajuan dihapus.');
        redirect('/leave');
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

    private function find(int $id): array
    {
        $leave = Database::one('SELECT * FROM leave_requests WHERE id = ?', [$id]);
        if ($leave === null) {
            http_response_code(404);
            render('error', ['code' => 404, 'message' => 'Pengajuan tidak ditemukan.'], null);
            exit;
        }
        return $leave;
    }
}
