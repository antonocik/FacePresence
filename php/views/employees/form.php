<?php
$isNew = $mode === 'new';
$action = $isNew ? '/employees/new' : '/employees/' . (int) $employee['id'] . '/edit';
$active = !isset($values['is_active']) || $values['is_active'];
?>
<div class="page-head">
  <div>
    <h1><?= $isNew ? 'Tambah Karyawan' : 'Edit Karyawan' ?></h1>
    <p class="sub"><?= $isNew ? 'Lengkapi data karyawan, lalu daftarkan wajahnya.' : 'Perbarui informasi karyawan.' ?></p>
  </div>
  <div class="page-actions">
    <a class="btn" href="<?= $isNew ? '/employees' : '/employees/' . (int) $employee['id'] ?>">Kembali</a>
  </div>
</div>

<?php if (!empty($error)): ?>
<div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="card card-pad">
  <form method="post" action="<?= $action ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field">
        <label for="employee_code">Kode Karyawan <span style="color:#dc2626">*</span></label>
        <input class="input" id="employee_code" name="employee_code" value="<?= e($values['employee_code'] ?? '') ?>" placeholder="Contoh: EMP-001" required>
      </div>
      <div class="field">
        <label for="full_name">Nama Lengkap <span style="color:#dc2626">*</span></label>
        <input class="input" id="full_name" name="full_name" value="<?= e($values['full_name'] ?? '') ?>" placeholder="Nama lengkap karyawan" required>
      </div>
      <div class="field">
        <label for="department">Departemen</label>
        <input class="input" id="department" name="department" value="<?= e($values['department'] ?? '') ?>" placeholder="Contoh: Operasional" list="department-list">
        <datalist id="department-list">
          <option value="Manajemen"><option value="SDM"><option value="Keuangan">
          <option value="Operasional"><option value="Pemasaran"><option value="Teknologi">
        </datalist>
      </div>
      <div class="field">
        <label for="position">Jabatan</label>
        <input class="input" id="position" name="position" value="<?= e($values['position'] ?? '') ?>" placeholder="Contoh: Staff Admin">
      </div>
      <div class="field">
        <label for="email">Email</label>
        <input class="input" type="email" id="email" name="email" value="<?= e($values['email'] ?? '') ?>" placeholder="nama@perusahaan.com">
      </div>
      <div class="field">
        <label for="phone">Nomor Telepon</label>
        <input class="input" id="phone" name="phone" value="<?= e($values['phone'] ?? '') ?>" placeholder="08xxxxxxxxxx">
      </div>
      <div class="field full">
        <label class="check">
          <input type="checkbox" name="is_active" value="1" <?= $active ? 'checked' : '' ?>>
          Karyawan aktif (dapat melakukan absensi)
        </label>
      </div>
    </div>
    <div class="form-actions">
      <a class="btn btn-ghost" href="/employees">Batal</a>
      <button class="btn btn-primary" type="submit"><?= $isNew ? 'Simpan & Lanjut Daftarkan Wajah' : 'Simpan Perubahan' ?></button>
    </div>
  </form>
</div>

<?php if ($isNew): ?>
<div class="hint-box mt-18">
  <strong>Langkah berikutnya:</strong> setelah data tersimpan, Anda akan diarahkan ke halaman detail untuk mengambil 5 sampel wajah melalui kamera. Sampel inilah yang dipakai kiosk untuk mengenali karyawan.
</div>
<?php endif; ?>
