<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Database;
use App\FaceEngine;

final class SettingsController
{
    private const TIMEZONES = ['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura', 'Asia/Singapore', 'UTC'];

    public function index(): void
    {
        Auth::requireLogin();
        $settings = settings_all();
        render('settings', [
            'pageTitle' => 'Pengaturan',
            'settings' => $settings,
            'timezones' => self::TIMEZONES,
            'work_day_set' => parse_work_days($settings['work_days'] ?? '1,2,3,4,5'),
        ]);
    }

    public function save(): void
    {
        Auth::requireLogin();
        $company = trim((string) ($_POST['company_name'] ?? ''));
        $workStart = trim((string) ($_POST['work_start'] ?? ''));
        $workEnd = trim((string) ($_POST['work_end'] ?? ''));
        $tolerance = (int) ($_POST['late_tolerance'] ?? 0);
        $threshold = (int) ($_POST['recognition_threshold'] ?? 60);
        $timezone = (string) ($_POST['timezone'] ?? '');
        $kioskMessage = trim((string) ($_POST['kiosk_message'] ?? ''));
        $workDays = array_values(array_unique(array_filter(
            array_map('intval', (array) ($_POST['work_days'] ?? [])),
            static fn (int $day): bool => $day >= 1 && $day <= 7
        )));
        sort($workDays);

        $errors = [];
        if ($company === '') {
            $errors[] = 'Nama perusahaan wajib diisi.';
        }
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $workStart) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $workEnd)) {
            $errors[] = 'Format jam harus HH:MM (contoh 08:00).';
        }
        if ($tolerance < 0 || $tolerance > 180) {
            $errors[] = 'Toleransi keterlambatan harus antara 0-180 menit.';
        }
        if ($threshold < 30 || $threshold > 95) {
            $errors[] = 'Ambang pengenalan wajah harus antara 30-95.';
        }
        if (!in_array($timezone, self::TIMEZONES, true)) {
            $errors[] = 'Zona waktu tidak valid.';
        }
        if ($workDays === []) {
            $errors[] = 'Pilih minimal satu hari kerja.';
        }

        if ($errors !== []) {
            foreach ($errors as $message) {
                flash($message, 'danger');
            }
            redirect('/settings');
        }

        save_settings([
            'company_name' => $company,
            'work_start' => $workStart,
            'work_end' => $workEnd,
            'late_tolerance' => (string) $tolerance,
            'recognition_threshold' => (string) $threshold,
            'timezone' => $timezone,
            'kiosk_message' => $kioskMessage,
            'work_days' => implode(',', $workDays),
        ]);

        flash('Pengaturan berhasil disimpan.');
        redirect('/settings');
    }

    public function password(): void
    {
        Auth::requireLogin();
        $admin = Auth::user();
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if (!password_verify($current, (string) $admin['password_hash'])) {
            flash('Password saat ini tidak sesuai.', 'danger');
        } elseif (strlen($new) < 6) {
            flash('Password baru minimal 6 karakter.', 'danger');
        } elseif ($new !== $confirm) {
            flash('Konfirmasi password tidak sama.', 'danger');
        } else {
            Database::run(
                'UPDATE admins SET password_hash = ? WHERE id = ?',
                [password_hash($new, PASSWORD_DEFAULT), $admin['id']]
            );
            flash('Password berhasil diubah.');
        }
        redirect('/settings');
    }

    public function retrain(): void
    {
        Auth::requireLogin();
        $result = FaceEngine::make()->train();
        if ((int) ($result['samples'] ?? 0) > 0) {
            flash('Model wajah dilatih ulang: ' . (int) $result['employees'] . ' karyawan, ' . (int) $result['samples'] . ' sampel.');
        } else {
            flash('Belum ada sampel wajah untuk dilatih.', 'danger');
        }
        redirect('/settings');
    }
}
