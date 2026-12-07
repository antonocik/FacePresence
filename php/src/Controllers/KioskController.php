<?php
declare(strict_types=1);

namespace App\Controllers;

use App\AttendanceService;
use App\Database;
use App\FaceEngine;

final class KioskController
{
    private const ERROR_MESSAGES = [
        'no_face' => 'Wajah tidak terdeteksi. Posisikan wajah di tengah kamera.',
        'multiple_faces' => 'Terdeteksi lebih dari satu wajah. Mohon absen satu per satu.',
        'unknown' => 'Wajah belum dikenali. Silakan hubungi admin untuk pendaftaran wajah.',
        'model_empty' => 'Belum ada data wajah yang terdaftar di sistem.',
        'invalid_image' => 'Gambar tidak valid. Silakan coba lagi.',
        'inactive' => 'Karyawan tidak aktif. Silakan hubungi admin.',
    ];

    public function page(): void
    {
        $settings = settings_all();
        $today = today_local();
        render('kiosk', [
            'present_today' => (int) Database::value(
                'SELECT COUNT(*) FROM attendances WHERE date = ? AND status IN (?, ?)',
                [$today, 'hadir', 'terlambat']
            ),
            'total_active' => (int) Database::value('SELECT COUNT(*) FROM employees WHERE is_active = 1'),
            'kiosk_message' => $settings['kiosk_message'] ?? 'Hadapkan wajah Anda ke kamera',
        ], null);
    }

    public function status(): void
    {
        $now = now_local();
        json_out([
            'ok' => true,
            'server_time' => $now->format('Y-m-d\TH:i:s'),
            'present_today' => (int) Database::value(
                'SELECT COUNT(*) FROM attendances WHERE date = ? AND status IN (?, ?)',
                [$now->format('Y-m-d'), 'hadir', 'terlambat']
            ),
            'total_active' => (int) Database::value('SELECT COUNT(*) FROM employees WHERE is_active = 1'),
            'message' => setting('kiosk_message', ''),
            'company_name' => setting('company_name', ''),
        ]);
    }

    public function recognize(): void
    {
        $payload = json_decode((string) file_get_contents('php://input'), true);
        $image = is_array($payload) ? (string) ($payload['image'] ?? '') : '';
        if ($image === '') {
            json_out(['ok' => false, 'error' => 'invalid_image', 'message' => self::ERROR_MESSAGES['invalid_image']], 400);
        }
        if (strlen($image) > 8 * 1024 * 1024) {
            json_out(['ok' => false, 'error' => 'invalid_image', 'message' => 'Gambar terlalu besar.'], 413);
        }

        $settings = settings_all();
        $threshold = (float) ($settings['recognition_threshold'] ?? 60);
        $result = FaceEngine::make()->recognize($image, $threshold, true);

        if (!($result['ok'] ?? false)) {
            $error = (string) ($result['error'] ?? 'unknown');
            json_out([
                'ok' => false,
                'error' => $error,
                'message' => self::ERROR_MESSAGES[$error] ?? 'Absensi gagal diproses.',
                'distance' => $result['distance'] ?? null,
            ]);
        }

        $employee = Database::one('SELECT * FROM employees WHERE face_label = ?', [$result['label']]);
        if ($employee === null) {
            json_out(['ok' => false, 'error' => 'unknown', 'message' => self::ERROR_MESSAGES['unknown']]);
        }
        if (!(int) $employee['is_active']) {
            json_out(['ok' => false, 'error' => 'inactive', 'message' => self::ERROR_MESSAGES['inactive']]);
        }

        $outcome = AttendanceService::markAttendance(
            $employee,
            $settings,
            'face',
            isset($result['score']) ? (float) $result['score'] : null
        );
        $record = $outcome['record'];
        $now = now_local();

        json_out([
            'ok' => true,
            'action' => $outcome['action'],
            'message' => $outcome['message'],
            'status' => $record['status'] ?? null,
            'status_label' => status_label($record['status'] ?? null),
            'confidence' => $result['score'] ?? null,
            'time' => $now->format('H:i:s'),
            'date' => $now->format('Y-m-d'),
            'check_in' => !empty($record['check_in']) ? jam($record['check_in']) : null,
            'check_out' => !empty($record['check_out']) ? jam($record['check_out']) : null,
            'employee' => [
                'id' => (int) $employee['id'],
                'code' => $employee['employee_code'],
                'name' => $employee['full_name'],
                'department' => $employee['department'],
                'position' => $employee['position'],
                'initials' => initials($employee['full_name']),
                'photo_url' => '/media/photos/' . (int) $employee['face_label'] . '.jpg',
            ],
        ]);
    }

    public function photo(array $params): void
    {
        $label = (int) ($params['label'] ?? 0);
        $path = FaceEngine::make()->photoPath($label);
        if ($path === null) {
            http_response_code(404);
            echo 'Foto tidak ditemukan.';
            return;
        }
        header('Content-Type: image/jpeg');
        header('Cache-Control: public, max-age=60');
        readfile($path);
    }
}
