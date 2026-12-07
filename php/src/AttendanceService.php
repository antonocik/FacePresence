<?php
declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use DateTimeInterface;

final class AttendanceService
{
    public const MIN_CHECKOUT_SECONDS = 60;

    public static function computeStatus(DateTimeImmutable $moment, array $settings): string
    {
        [$hour, $minute] = parse_time($settings['work_start'] ?? '08:00');
        $limit = $moment->setTime($hour, $minute)->modify('+' . (int) ($settings['late_tolerance'] ?? 0) . ' minutes');
        return $moment > $limit ? 'terlambat' : 'hadir';
    }

    public static function markAttendance(array $employee, array $settings, string $method = 'face', ?float $confidence = null, ?string $note = null): array
    {
        $now = now_local();
        $today = $now->format('Y-m-d');
        $record = Database::one(
            'SELECT * FROM attendances WHERE employee_id = ? AND date = ?',
            [$employee['id'], $today]
        );

        if ($record !== null && in_array($record['status'], LEAVE_TYPES, true)) {
            return [
                'action' => 'on_leave',
                'record' => $record,
                'message' => 'Anda sedang tercatat ' . status_label($record['status']) . ' hari ini.',
            ];
        }

        if ($record === null) {
            Database::run(
                'INSERT INTO attendances (employee_id, date, check_in, status, method, confidence, note, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$employee['id'], $today, $now->format('Y-m-d H:i:s'), self::computeStatus($now, $settings), $method, $confidence, $note, $now->format('Y-m-d H:i:s')]
            );
            return [
                'action' => 'check_in',
                'record' => self::recordFor((int) $employee['id'], $today),
                'message' => 'Absen masuk berhasil dicatat.',
            ];
        }

        if ($record['check_in'] === null) {
            Database::run(
                'UPDATE attendances SET check_in = ?, status = ?, method = ?, confidence = ? WHERE id = ?',
                [$now->format('Y-m-d H:i:s'), self::computeStatus($now, $settings), $method, $confidence, $record['id']]
            );
            return [
                'action' => 'check_in',
                'record' => self::recordFor((int) $employee['id'], $today),
                'message' => 'Absen masuk berhasil dicatat.',
            ];
        }

        if ($record['check_out'] === null) {
            $checkIn = new DateTimeImmutable((string) $record['check_in'], app_timezone());
            if (($now->getTimestamp() - $checkIn->getTimestamp()) < self::MIN_CHECKOUT_SECONDS) {
                return [
                    'action' => 'too_soon',
                    'record' => $record,
                    'message' => 'Anda baru saja absen masuk. Coba lagi beberapa saat lagi.',
                ];
            }
            Database::run(
                'UPDATE attendances SET check_out = ? WHERE id = ?',
                [$now->format('Y-m-d H:i:s'), $record['id']]
            );
            return [
                'action' => 'check_out',
                'record' => self::recordFor((int) $employee['id'], $today),
                'message' => 'Absen pulang berhasil dicatat.',
            ];
        }

        return [
            'action' => 'already_done',
            'record' => $record,
            'message' => 'Absensi Anda hari ini sudah lengkap (masuk & pulang).',
        ];
    }

    private static function recordFor(int $employeeId, string $date): array
    {
        return Database::one(
            'SELECT * FROM attendances WHERE employee_id = ? AND date = ?',
            [$employeeId, $date]
        ) ?? [];
    }

    public static function applyLeave(array $leave, array $settings): int
    {
        $workDays = parse_work_days($settings['work_days'] ?? '1,2,3,4,5');
        $marker = 'leave:' . $leave['id'];
        $current = new DateTimeImmutable((string) $leave['start_date']);
        $end = new DateTimeImmutable((string) $leave['end_date']);
        $created = 0;

        while ($current <= $end) {
            if (in_array((int) $current->format('N'), $workDays, true)) {
                $date = $current->format('Y-m-d');
                $existing = Database::one(
                    'SELECT * FROM attendances WHERE employee_id = ? AND date = ?',
                    [$leave['employee_id'], $date]
                );
                if ($existing === null) {
                    Database::run(
                        'INSERT INTO attendances (employee_id, date, status, method, note, created_at)
                         VALUES (?, ?, ?, ?, ?, ?)',
                        [$leave['employee_id'], $date, $leave['leave_type'], 'leave', $marker, now_local()->format('Y-m-d H:i:s')]
                    );
                    $created++;
                } elseif ($existing['method'] === 'leave' && str_starts_with((string) $existing['note'], 'leave:')) {
                    Database::run(
                        'UPDATE attendances SET status = ?, note = ? WHERE id = ?',
                        [$leave['leave_type'], $marker, $existing['id']]
                    );
                }
            }
            $current = $current->modify('+1 day');
        }
        return $created;
    }

    public static function removeLeaveAttendance(int $leaveId): int
    {
        $stmt = Database::run(
            'DELETE FROM attendances WHERE method = ? AND note = ?',
            ['leave', 'leave:' . $leaveId]
        );
        return $stmt->rowCount();
    }

    public static function dashboardData(array $settings): array
    {
        $now = now_local();
        $today = $now->format('Y-m-d');
        $totalEmployees = (int) Database::value('SELECT COUNT(*) FROM employees WHERE is_active = 1');

        $records = Database::all(
            'SELECT a.*, e.full_name, e.employee_code, e.department, e.face_label
             FROM attendances a JOIN employees e ON e.id = a.employee_id
             WHERE a.date = ?',
            [$today]
        );

        $present = [];
        $late = 0;
        $onLeave = [];
        $checkedInNow = 0;
        foreach ($records as $record) {
            if (in_array($record['status'], ['hadir', 'terlambat'], true) && $record['check_in']) {
                $present[] = $record;
                if ($record['status'] === 'terlambat') {
                    $late++;
                }
                if ($record['check_out'] === null) {
                    $checkedInNow++;
                }
            }
            if (in_array($record['status'], LEAVE_TYPES, true)) {
                $onLeave[] = $record;
            }
        }

        $series = [];
        for ($offset = 6; $offset >= 0; $offset--) {
            $day = $now->modify('-' . $offset . ' days')->format('Y-m-d');
            $counts = [];
            foreach (Database::all('SELECT status, COUNT(*) AS c FROM attendances WHERE date = ? GROUP BY status', [$day]) as $row) {
                $counts[$row['status']] = (int) $row['c'];
            }
            $series[] = [
                'date' => $day,
                'present' => ($counts['hadir'] ?? 0) + ($counts['terlambat'] ?? 0),
                'late' => $counts['terlambat'] ?? 0,
            ];
        }

        $recent = Database::all(
            'SELECT a.*, e.full_name, e.employee_code, e.department, e.face_label
             FROM attendances a JOIN employees e ON e.id = a.employee_id
             ORDER BY a.date DESC, a.check_in DESC LIMIT 8'
        );

        $departments = [];
        foreach (Database::all('SELECT department, COUNT(*) AS c FROM employees WHERE is_active = 1 GROUP BY department ORDER BY c DESC') as $row) {
            $departments[] = [$row['department'] !== '' ? $row['department'] : 'Tanpa Departemen', (int) $row['c']];
        }

        return [
            'total_employees' => $totalEmployees,
            'present' => count($present),
            'late' => $late,
            'on_leave' => count($onLeave),
            'absent' => max(0, $totalEmployees - count($present) - count($onLeave)),
            'checked_in_now' => $checkedInNow,
            'attendance_rate' => $totalEmployees > 0 ? (int) round(count($present) / $totalEmployees * 100) : 0,
            'series' => $series,
            'recent' => $recent,
            'departments' => $departments,
            'today' => $today,
            'now' => $now,
        ];
    }

    public static function monthlyReport(int $year, int $month, array $settings): array
    {
        $first = sprintf('%04d-%02d-01', $year, $month);
        $last = (new DateTimeImmutable($first))->modify('last day of this month')->format('Y-m-d');
        $today = today_local();
        $workDays = parse_work_days($settings['work_days'] ?? '1,2,3,4,5');
        $effectiveEnd = min($last, $today);

        $workdayCount = 0;
        for ($cursor = new DateTimeImmutable($first); $cursor->format('Y-m-d') <= $effectiveEnd; $cursor = $cursor->modify('+1 day')) {
            if (in_array((int) $cursor->format('N'), $workDays, true)) {
                $workdayCount++;
            }
        }

        $employees = Database::all('SELECT * FROM employees WHERE is_active = 1 ORDER BY full_name');
        $records = Database::all('SELECT * FROM attendances WHERE date BETWEEN ? AND ?', [$first, $last]);

        $byEmployee = [];
        foreach ($records as $record) {
            $byEmployee[(int) $record['employee_id']][] = $record;
        }

        $rows = [];
        $totals = ['present' => 0, 'late' => 0, 'izin' => 0, 'sakit' => 0, 'cuti' => 0, 'alpha' => 0, 'hours' => 0.0];

        foreach ($employees as $employee) {
            $own = $byEmployee[(int) $employee['id']] ?? [];
            $present = 0;
            $late = 0;
            $izin = 0;
            $sakit = 0;
            $cuti = 0;
            $seconds = 0;

            foreach ($own as $record) {
                if (in_array($record['status'], ['hadir', 'terlambat'], true) && $record['check_in']) {
                    $present++;
                }
                if ($record['status'] === 'terlambat') {
                    $late++;
                }
                $izin += $record['status'] === 'izin' ? 1 : 0;
                $sakit += $record['status'] === 'sakit' ? 1 : 0;
                $cuti += $record['status'] === 'cuti' ? 1 : 0;
                if ($record['check_in'] && $record['check_out']) {
                    $seconds += max(0, strtotime((string) $record['check_out']) - strtotime((string) $record['check_in']));
                }
            }

            $hours = round($seconds / 3600, 1);
            $alpha = max(0, $workdayCount - $present - $izin - $sakit - $cuti);
            $rate = $workdayCount > 0 ? (int) round($present / $workdayCount * 100) : 0;

            $rows[] = [
                'employee' => $employee,
                'present' => $present,
                'late' => $late,
                'izin' => $izin,
                'sakit' => $sakit,
                'cuti' => $cuti,
                'alpha' => $alpha,
                'hours' => $hours,
                'rate' => $rate,
            ];

            $totals['present'] += $present;
            $totals['late'] += $late;
            $totals['izin'] += $izin;
            $totals['sakit'] += $sakit;
            $totals['cuti'] += $cuti;
            $totals['alpha'] += $alpha;
            $totals['hours'] += $hours;
        }

        $totals['hours'] = round($totals['hours'], 1);

        return [
            'rows' => $rows,
            'totals' => $totals,
            'workday_count' => $workdayCount,
            'first' => $first,
            'last' => $last,
            'year' => $year,
            'month' => $month,
        ];
    }
}
