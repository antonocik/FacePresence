<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use App\AttendanceService;
use App\Database;
use App\FaceEngine;

$withDemoFace = in_array('--with-demo-face', $argv ?? [], true);
$dataDir = (string) config('data_dir');
$settings = settings_all();
$now = now_local();
$today = $now->format('Y-m-d');

$employees = [
    ['EMP-001', 'Budi Santoso', 'Teknologi', 'Software Engineer', 'budi@nusantara.co.id', '0812-3456-7801'],
    ['EMP-002', 'Siti Aminah', 'SDM', 'HR Officer', 'siti@nusantara.co.id', '0812-3456-7802'],
    ['EMP-003', 'Agus Wijaya', 'Keuangan', 'Accountant', 'agus@nusantara.co.id', '0812-3456-7803'],
    ['EMP-004', 'Dewi Lestari', 'Pemasaran', 'Marketing Specialist', 'dewi@nusantara.co.id', '0812-3456-7804'],
    ['EMP-005', 'Rizky Pratama', 'Operasional', 'Supervisor', 'rizky@nusantara.co.id', '0812-3456-7805'],
    ['EMP-006', 'Nur Aisyah', 'Teknologi', 'QA Engineer', 'nur@nusantara.co.id', '0812-3456-7806'],
    ['EMP-007', 'Hendra Gunawan', 'Operasional', 'Staff Gudang', 'hendra@nusantara.co.id', '0812-3456-7807'],
    ['EMP-008', 'Maya Putri', 'SDM', 'Recruiter', 'maya@nusantara.co.id', '0812-3456-7808'],
];

if (Database::value('SELECT COUNT(*) FROM admins') === 0) {
    Database::insert('admins', [
        'username' => getenv('ADMIN_USERNAME') ?: 'admin',
        'password_hash' => password_hash(getenv('ADMIN_PASSWORD') ?: 'admin123', PASSWORD_DEFAULT),
        'name' => 'Administrator',
    ]);
    echo "✓ Akun admin dibuat (admin / admin123)\n";
}

$employeeRows = [];
if ((int) Database::value('SELECT COUNT(*) FROM employees') === 0) {
    foreach ($employees as $index => [$code, $name, $department, $position, $email, $phone]) {
        Database::insert('employees', [
            'employee_code' => $code,
            'full_name' => $name,
            'department' => $department,
            'position' => $position,
            'email' => $email,
            'phone' => $phone,
            'face_label' => $index + 1,
            'is_active' => 1,
        ]);
    }
    echo "✓ 8 karyawan contoh dibuat\n";
}
$employeeRows = Database::all('SELECT * FROM employees ORDER BY id');

if ((int) Database::value('SELECT COUNT(*) FROM leave_requests') === 0 && count($employeeRows) >= 6) {
    $approvedId = Database::insert('leave_requests', [
        'employee_id' => $employeeRows[3]['id'],
        'leave_type' => 'sakit',
        'start_date' => $now->modify('-6 days')->format('Y-m-d'),
        'end_date' => $now->modify('-5 days')->format('Y-m-d'),
        'reason' => 'Demam dan sakit tenggorokan, surat dokter terlampir.',
        'status' => 'approved',
        'decided_at' => $now->format('Y-m-d H:i:s'),
    ]);
    Database::insert('leave_requests', [
        'employee_id' => $employeeRows[5]['id'],
        'leave_type' => 'izin',
        'start_date' => $now->modify('+2 days')->format('Y-m-d'),
        'end_date' => $now->modify('+2 days')->format('Y-m-d'),
        'reason' => 'Menghadiri acara keluarga.',
        'status' => 'pending',
    ]);

    $leave = Database::one('SELECT * FROM leave_requests WHERE id = ?', [$approvedId]);
    AttendanceService::applyLeave($leave, $settings);
    echo "✓ 2 pengajuan izin dibuat (1 disetujui)\n";
}

mt_srand(20241207);
$workDays = parse_work_days($settings['work_days'] ?? '1,2,3,4,5');
[$startHour, $startMinute] = parse_time($settings['work_start'] ?? '08:00');
[$endHour, $endMinute] = parse_time($settings['work_end'] ?? '17:00');
$tolerance = (int) ($settings['late_tolerance'] ?? 10);
$workMinutes = ($endHour * 60 + $endMinute) - ($startHour * 60 + $startMinute);
$limit = sprintf('%02d:%02d', $startHour, $startMinute + $tolerance);
$created = 0;

for ($offset = 30; $offset >= 0; $offset--) {
    $day = $now->modify('-' . $offset . ' days')->format('Y-m-d');
    if (!in_array((int) date('N', strtotime($day)), $workDays, true)) {
        continue;
    }
    foreach ($employeeRows as $employee) {
        $exists = Database::one('SELECT id FROM attendances WHERE employee_id = ? AND date = ?', [$employee['id'], $day]);
        if ($exists !== null) {
            continue;
        }
        $roll = mt_rand() / mt_getrandmax();
        if ($roll < 0.11) {
            continue;
        }

        $late = (mt_rand() / mt_getrandmax()) < 0.18;
        $checkInMinutes = $late
            ? $startHour * 60 + $startMinute + mt_rand(11, 55)
            : $startHour * 60 + $startMinute + mt_rand(-30, 9);
        $checkIn = new DateTimeImmutable(sprintf('%s %02d:%02d:00', $day, intdiv($checkInMinutes, 60), $checkInMinutes % 60), app_timezone());
        if ($checkIn > $now) {
            continue;
        }

        $checkOut = null;
        if (!($day === $today && (mt_rand() / mt_getrandmax()) < 0.45)) {
            $candidate = $checkIn->modify('+' . ($workMinutes + mt_rand(-15, 40)) . ' minutes');
            if ($candidate <= $now) {
                $checkOut = $candidate;
            }
        }

        $status = $checkIn->format('H:i') > $limit ? 'terlambat' : 'hadir';
        Database::run(
            'INSERT IGNORE INTO attendances (employee_id, date, check_in, check_out, status, method, confidence, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $employee['id'],
                $day,
                $checkIn->format('Y-m-d H:i:s'),
                $checkOut?->format('Y-m-d H:i:s'),
                $status,
                'face',
                round(mt_rand(820, 970) / 10, 1),
                $now->format('Y-m-d H:i:s'),
            ]
        );
        $created++;
    }
}
echo "✓ {$created} catatan absensi historis dibuat\n";

if ($withDemoFace) {
    $budi = Database::one('SELECT * FROM employees WHERE employee_code = ?', ['EMP-001']);
    if ($budi !== null && $budi['face_label'] !== null) {
        $imagePath = $dataDir . '/lena.jpg';
        if (!is_file($imagePath) && is_file('/tmp/lena.jpg')) {
            copy('/tmp/lena.jpg', $imagePath);
        }
        if (!is_file($imagePath)) {
            $download = @file_get_contents('https://raw.githubusercontent.com/opencv/opencv/4.x/samples/data/lena.jpg');
            if ($download !== false) {
                file_put_contents($imagePath, $download);
            }
        }
        if (is_file($imagePath)) {
            $dataUrl = 'data:image/jpeg;base64,' . base64_encode((string) file_get_contents($imagePath));
            $result = FaceEngine::make()->enroll((int) $budi['face_label'], [$dataUrl]);
            if ((int) ($result['saved'] ?? 0) > 0) {
                echo "✓ Wajah demo terdaftar untuk Budi Santoso (label {$budi['face_label']})\n";
            } else {
                echo "! Gagal mendaftarkan wajah demo: " . ($result['message'] ?? 'wajah tidak terdeteksi') . "\n";
            }
        } else {
            echo "! Foto demo tidak tersedia (butuh internet). Lewati pendaftaran wajah.\n";
        }
    }
}

echo "Selesai. Login: admin / admin123\n";
