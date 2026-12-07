<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Database;
use App\FaceEngine;

final class EmployeeController
{
    private FaceEngine $engine;

    public function __construct()
    {
        $this->engine = FaceEngine::make();
    }

    public function index(): void
    {
        Auth::requireLogin();
        $q = trim((string) ($_GET['q'] ?? ''));
        $department = trim((string) ($_GET['department'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? ''));

        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = '(full_name LIKE ? OR employee_code LIKE ? OR position LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like);
        }
        if ($department !== '') {
            $where[] = 'department = ?';
            $params[] = $department;
        }
        if ($status === 'active') {
            $where[] = 'is_active = 1';
        } elseif ($status === 'inactive') {
            $where[] = 'is_active = 0';
        }

        $sql = 'SELECT * FROM employees';
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY full_name';

        render('employees/list', [
            'pageTitle' => 'Karyawan',
            'employees' => Database::all($sql, $params),
            'departments' => array_column(
                Database::all("SELECT DISTINCT department FROM employees WHERE department <> '' ORDER BY department"),
                'department'
            ),
            'q' => $q,
            'department' => $department,
            'status' => $status,
            'face_labels' => $this->engine->labelsWithSamples(),
        ]);
    }

    public function createForm(): void
    {
        Auth::requireLogin();
        render('employees/form', [
            'pageTitle' => 'Tambah Karyawan',
            'values' => [],
            'mode' => 'new',
        ]);
    }

    public function create(): void
    {
        Auth::requireLogin();
        $values = $this->formValues();

        if ($values['employee_code'] === '' || $values['full_name'] === '') {
            http_response_code(422);
            render('employees/form', [
                'pageTitle' => 'Tambah Karyawan',
                'values' => $values,
                'mode' => 'new',
                'error' => 'Kode dan nama karyawan wajib diisi.',
            ]);
            return;
        }
        if (Database::one('SELECT id FROM employees WHERE employee_code = ?', [$values['employee_code']])) {
            http_response_code(422);
            render('employees/form', [
                'pageTitle' => 'Tambah Karyawan',
                'values' => $values,
                'mode' => 'new',
                'error' => 'Kode karyawan sudah digunakan.',
            ]);
            return;
        }

        $id = Database::insert('employees', [
            'employee_code' => $values['employee_code'],
            'full_name' => $values['full_name'],
            'department' => $values['department'],
            'position' => $values['position'],
            'email' => $values['email'] !== '' ? $values['email'] : null,
            'phone' => $values['phone'] !== '' ? $values['phone'] : null,
            'face_label' => $this->nextLabel(),
            'is_active' => $values['is_active'] ? 1 : 0,
        ]);

        flash('Karyawan ' . $values['full_name'] . ' berhasil ditambahkan. Lanjutkan pendaftaran wajah.');
        redirect('/employees/' . $id);
    }

    public function show(array $params): void
    {
        Auth::requireLogin();
        $employee = $this->find((int) $params['id']);
        $attendances = Database::all(
            'SELECT * FROM attendances WHERE employee_id = ? ORDER BY date DESC LIMIT 30',
            [$employee['id']]
        );
        render('employees/detail', [
            'pageTitle' => 'Detail Karyawan',
            'employee' => $employee,
            'attendances' => $attendances,
            'samples' => $employee['face_label'] ? $this->engine->sampleCount((int) $employee['face_label']) : 0,
        ]);
    }

    public function editForm(array $params): void
    {
        Auth::requireLogin();
        $employee = $this->find((int) $params['id']);
        render('employees/form', [
            'pageTitle' => 'Ubah Karyawan',
            'values' => [
                'employee_code' => $employee['employee_code'],
                'full_name' => $employee['full_name'],
                'department' => $employee['department'],
                'position' => $employee['position'],
                'email' => $employee['email'] ?? '',
                'phone' => $employee['phone'] ?? '',
                'is_active' => (bool) $employee['is_active'],
            ],
            'mode' => 'edit',
            'employee' => $employee,
        ]);
    }

    public function update(array $params): void
    {
        Auth::requireLogin();
        $employee = $this->find((int) $params['id']);
        $values = $this->formValues();

        if ($values['employee_code'] === '' || $values['full_name'] === '') {
            http_response_code(422);
            render('employees/form', [
                'pageTitle' => 'Ubah Karyawan',
                'values' => $values,
                'mode' => 'edit',
                'employee' => $employee,
                'error' => 'Kode dan nama karyawan wajib diisi.',
            ]);
            return;
        }
        $duplicate = Database::one(
            'SELECT id FROM employees WHERE employee_code = ? AND id <> ?',
            [$values['employee_code'], $employee['id']]
        );
        if ($duplicate) {
            http_response_code(422);
            render('employees/form', [
                'pageTitle' => 'Ubah Karyawan',
                'values' => $values,
                'mode' => 'edit',
                'employee' => $employee,
                'error' => 'Kode karyawan sudah digunakan.',
            ]);
            return;
        }

        Database::run(
            'UPDATE employees SET employee_code = ?, full_name = ?, department = ?, position = ?, email = ?, phone = ?, is_active = ? WHERE id = ?',
            [
                $values['employee_code'],
                $values['full_name'],
                $values['department'],
                $values['position'],
                $values['email'] !== '' ? $values['email'] : null,
                $values['phone'] !== '' ? $values['phone'] : null,
                $values['is_active'] ? 1 : 0,
                $employee['id'],
            ]
        );
        flash('Data karyawan diperbarui.');
        redirect('/employees/' . $employee['id']);
    }

    public function toggle(array $params): void
    {
        Auth::requireLogin();
        $employee = $this->find((int) $params['id']);
        Database::run('UPDATE employees SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?', [$employee['id']]);
        $now = Database::one('SELECT is_active FROM employees WHERE id = ?', [$employee['id']]);
        flash($employee['full_name'] . ((int) $now['is_active'] === 1 ? ' diaktifkan.' : ' dinonaktifkan.'));
        redirect($_SERVER['HTTP_REFERER'] ?? '/employees');
    }

    public function destroy(array $params): void
    {
        Auth::requireLogin();
        $employee = $this->find((int) $params['id']);
        $label = $employee['face_label'] !== null ? (int) $employee['face_label'] : null;
        Database::run('DELETE FROM employees WHERE id = ?', [$employee['id']]);
        if ($label !== null) {
            $this->engine->remove($label);
        }
        flash('Karyawan ' . $employee['full_name'] . ' dihapus.');
        redirect('/employees');
    }

    public function photo(array $params): void
    {
        Auth::requireLogin();
        $employee = $this->find((int) $params['id']);
        $path = $employee['face_label'] !== null ? $this->engine->photoPath((int) $employee['face_label']) : null;
        if ($path === null) {
            http_response_code(404);
            echo 'Foto belum tersedia.';
            return;
        }
        header('Content-Type: image/jpeg');
        readfile($path);
    }

    public function sample(array $params): void
    {
        Auth::requireLogin();
        $employee = $this->find((int) $params['id']);
        if ($employee['face_label'] === null) {
            http_response_code(404);
            echo 'Sampel tidak ditemukan.';
            return;
        }
        $files = glob(config('data_dir') . '/faces/' . (int) $employee['face_label'] . '/*.png') ?: [];
        sort($files);
        $index = (int) $params['index'];
        if (!isset($files[$index])) {
            http_response_code(404);
            echo 'Sampel tidak ditemukan.';
            return;
        }
        header('Content-Type: image/png');
        readfile($files[$index]);
    }

    public function enroll(array $params): void
    {
        Auth::requireLogin();
        $employee = Database::one('SELECT * FROM employees WHERE id = ?', [(int) $params['id']]);
        if ($employee === null) {
            json_out(['ok' => false, 'message' => 'Karyawan tidak ditemukan.'], 404);
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        $images = is_array($payload) ? ($payload['images'] ?? []) : [];
        $images = array_values(array_filter(array_slice((array) $images, 0, 8), 'is_string'));
        if ($images === []) {
            json_out(['ok' => false, 'message' => 'Tidak ada gambar yang dikirim.'], 400);
        }

        $label = $employee['face_label'] !== null ? (int) $employee['face_label'] : $this->nextLabel();
        if ($employee['face_label'] === null) {
            Database::run('UPDATE employees SET face_label = ? WHERE id = ?', [$label, $employee['id']]);
        }

        $result = $this->engine->enroll($label, $images);
        if ((int) ($result['saved'] ?? 0) === 0) {
            json_out([
                'ok' => false,
                'message' => 'Wajah tidak terdeteksi pada gambar. Pastikan pencahayaan cukup dan wajah terlihat jelas.',
                'saved' => 0,
                'rejected' => $result['rejected'] ?? count($images),
            ], 422);
        }

        json_out([
            'ok' => true,
            'message' => (int) $result['saved'] . ' sampel wajah tersimpan. Total ' . (int) $result['total_samples'] . ' sampel.',
            'saved' => (int) $result['saved'],
            'total_samples' => (int) $result['total_samples'],
            'samples' => $this->engine->sampleCount($label),
        ]);
    }

    public function resetFace(array $params): void
    {
        Auth::requireLogin();
        $employee = $this->find((int) $params['id']);
        if ($employee['face_label'] !== null) {
            $this->engine->remove((int) $employee['face_label']);
        }
        flash('Data wajah ' . $employee['full_name'] . ' dihapus. Silakan daftarkan ulang.');
        redirect('/employees/' . $employee['id']);
    }

    private function formValues(): array
    {
        return [
            'employee_code' => mb_strtoupper(trim((string) ($_POST['employee_code'] ?? ''))),
            'full_name' => trim((string) ($_POST['full_name'] ?? '')),
            'department' => trim((string) ($_POST['department'] ?? '')),
            'position' => trim((string) ($_POST['position'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'is_active' => isset($_POST['is_active']),
        ];
    }

    private function nextLabel(): int
    {
        return (int) Database::value('SELECT COALESCE(MAX(face_label), 0) FROM employees') + 1;
    }

    private function find(int $id): array
    {
        $employee = Database::one('SELECT * FROM employees WHERE id = ?', [$id]);
        if ($employee === null) {
            http_response_code(404);
            render('error', ['code' => 404, 'message' => 'Karyawan tidak ditemukan.'], null);
            exit;
        }
        return $employee;
    }
}
