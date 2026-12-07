<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
$pdo = get_db();

$id = trim((string) ($_GET['id'] ?? $_POST['id_penyewa'] ?? ''));
if ($id === '') {
    flash_set('error', 'ID penyewa tidak ditemukan.');
    redirect_to('index.php');
}

$stmt = $pdo->prepare('
    SELECT p.*, pm.nim, pm.nama_kampus, pm.jurusan, pp.nik, pp.nama_perusahaan, pp.jabatan
    FROM penyewa p
    LEFT JOIN penyewa_mahasiswa pm ON p.id_penyewa = pm.id_penyewa
    LEFT JOIN penyewa_pekerja pp ON p.id_penyewa = pp.id_penyewa
    WHERE p.id_penyewa = :id
');
$stmt->execute([':id' => $id]);
$row = $stmt->fetch();

if (!$row) {
    flash_set('error', 'Penyewa ' . $id . ' tidak ditemukan.');
    redirect_to('index.php');
}

$error = null;
$form = [
    'nama_lengkap' => (string) $row['nama_lengkap'],
    'no_hp' => (string) $row['no_hp'],
    'email' => (string) ($row['email'] ?? ''),
    'kontak_darurat' => (string) ($row['kontak_darurat'] ?? ''),
    'jenis_penyewa' => (string) $row['jenis_penyewa'],
    'nim' => (string) ($row['nim'] ?? ''),
    'nama_kampus' => (string) ($row['nama_kampus'] ?? ''),
    'jurusan' => (string) ($row['jurusan'] ?? ''),
    'nik' => trim((string) ($row['nik'] ?? '')),
    'nama_perusahaan' => (string) ($row['nama_perusahaan'] ?? ''),
    'jabatan' => (string) ($row['jabatan'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Token keamanan tidak valid.';
    } else {
        foreach ($form as $k => $_) {
            $form[$k] = trim((string) ($_POST[$k] ?? ''));
        }

        if ($form['nama_lengkap'] === '' || $form['no_hp'] === '') {
            $error = 'Nama lengkap dan nomor HP wajib diisi.';
        } elseif ($form['jenis_penyewa'] === 'Mahasiswa' && ($form['nim'] === '' || $form['nama_kampus'] === '' || $form['jurusan'] === '')) {
            $error = 'NIM, nama kampus, dan jurusan wajib diisi untuk Mahasiswa.';
        } elseif ($form['jenis_penyewa'] === 'Pekerja' && (strlen($form['nik']) !== 16 || $form['nama_perusahaan'] === '' || $form['jabatan'] === '')) {
            $error = 'NIK (16 karakter), nama perusahaan, dan jabatan wajib diisi untuk Pekerja.';
        } else {
            try {
                $pdo->beginTransaction();

                $upd = $pdo->prepare('
                    UPDATE penyewa
                    SET nama_lengkap = :nama, no_hp = :hp, email = :email,
                        kontak_darurat = :darurat, jenis_penyewa = :jenis
                    WHERE id_penyewa = :id
                ');
                $upd->execute([
                    ':nama' => $form['nama_lengkap'],
                    ':hp' => $form['no_hp'],
                    ':email' => $form['email'] !== '' ? $form['email'] : null,
                    ':darurat' => $form['kontak_darurat'] !== '' ? $form['kontak_darurat'] : null,
                    ':jenis' => $form['jenis_penyewa'],
                    ':id' => $id,
                ]);

                if ($form['jenis_penyewa'] === 'Mahasiswa') {
                    $pdo->prepare('DELETE FROM penyewa_pekerja WHERE id_penyewa = :id')->execute([':id' => $id]);
                    $pdo->prepare('
                        INSERT INTO penyewa_mahasiswa (id_penyewa, nim, nama_kampus, jurusan)
                        VALUES (:id, :nim, :kampus, :jurusan)
                        ON CONFLICT (id_penyewa) DO UPDATE
                        SET nim = EXCLUDED.nim, nama_kampus = EXCLUDED.nama_kampus, jurusan = EXCLUDED.jurusan
                    ')->execute([
                        ':id' => $id,
                        ':nim' => $form['nim'],
                        ':kampus' => $form['nama_kampus'],
                        ':jurusan' => $form['jurusan'],
                    ]);
                } else {
                    $pdo->prepare('DELETE FROM penyewa_mahasiswa WHERE id_penyewa = :id')->execute([':id' => $id]);
                    $pdo->prepare('
                        INSERT INTO penyewa_pekerja (id_penyewa, nik, nama_perusahaan, jabatan)
                        VALUES (:id, :nik, :perusahaan, :jabatan)
                        ON CONFLICT (id_penyewa) DO UPDATE
                        SET nik = EXCLUDED.nik, nama_perusahaan = EXCLUDED.nama_perusahaan, jabatan = EXCLUDED.jabatan
                    ')->execute([
                        ':id' => $id,
                        ':nik' => $form['nik'],
                        ':perusahaan' => $form['nama_perusahaan'],
                        ':jabatan' => $form['jabatan'],
                    ]);
                }

                $pdo->commit();
                flash_set('success', 'Profil penyewa ' . $form['nama_lengkap'] . ' (' . $id . ') berhasil diperbarui.');
                redirect_to('index.php');
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = pg_friendly_error($e);
            }
        }
    }
}

$pageTitle = 'Edit Penyewa ' . $id;
$activeNav = 'penyewa';
$basePath = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1 class="page-title">Edit Penyewa <?= h($id) ?></h1>
    <p class="page-desc">Perbarui data profil dan identitas penyewa.</p>
  </div>
  <div class="head-actions">
    <a class="btn btn-secondary" href="index.php">Kembali ke Daftar Penyewa</a>
  </div>
</div>

<?php if ($error): ?>
  <div class="alert alert-error" role="alert"><?= h($error) ?></div>
<?php endif; ?>

<section class="panel">
  <div class="panel-body">
    <form method="post" action="edit.php?id=<?= urlencode($id) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="id_penyewa" value="<?= h($id) ?>">

      <div class="form-grid">
        <div class="field">
          <label for="id_ro">ID Penyewa</label>
          <input id="id_ro" type="text" value="<?= h($id) ?>" readonly>
        </div>

        <div class="field">
          <label for="jenis_penyewa">Jenis Penyewa <span class="req">*</span></label>
          <select id="jenis_penyewa" name="jenis_penyewa" data-jenis-penyewa required>
            <option value="Mahasiswa"<?= $form['jenis_penyewa'] === 'Mahasiswa' ? ' selected' : '' ?>>Mahasiswa</option>
            <option value="Pekerja"<?= $form['jenis_penyewa'] === 'Pekerja' ? ' selected' : '' ?>>Pekerja</option>
          </select>
        </div>

        <div class="field">
          <label for="nama_lengkap">Nama Lengkap <span class="req">*</span></label>
          <input id="nama_lengkap" name="nama_lengkap" type="text" maxlength="100" required value="<?= h($form['nama_lengkap']) ?>">
        </div>

        <div class="field">
          <label for="no_hp">Nomor HP <span class="req">*</span></label>
          <input id="no_hp" name="no_hp" type="text" maxlength="15" required value="<?= h($form['no_hp']) ?>">
        </div>

        <div class="field">
          <label for="email">Email (Opsional)</label>
          <input id="email" name="email" type="email" maxlength="100" value="<?= h($form['email']) ?>">
        </div>

        <div class="field">
          <label for="kontak_darurat">Kontak Darurat (Opsional)</label>
          <input id="kontak_darurat" name="kontak_darurat" type="text" maxlength="15" value="<?= h($form['kontak_darurat']) ?>">
        </div>

        <div class="subform-box" data-subform="Mahasiswa">
          <h2 class="subform-title">Data Mahasiswa</h2>
          <div class="form-grid">
            <div class="field">
              <label for="nim">NIM <span class="req">*</span></label>
              <input id="nim" name="nim" type="text" maxlength="20" value="<?= h($form['nim']) ?>">
            </div>
            <div class="field">
              <label for="nama_kampus">Nama Kampus <span class="req">*</span></label>
              <input id="nama_kampus" name="nama_kampus" type="text" maxlength="100" value="<?= h($form['nama_kampus']) ?>">
            </div>
            <div class="field field-full">
              <label for="jurusan">Jurusan <span class="req">*</span></label>
              <input id="jurusan" name="jurusan" type="text" maxlength="50" value="<?= h($form['jurusan']) ?>">
            </div>
          </div>
        </div>

        <div class="subform-box" data-subform="Pekerja" hidden>
          <h2 class="subform-title">Data Pekerja</h2>
          <div class="form-grid">
            <div class="field">
              <label for="nik">NIK (16 Digit) <span class="req">*</span></label>
              <input id="nik" name="nik" type="text" maxlength="16" minlength="16" value="<?= h($form['nik']) ?>">
            </div>
            <div class="field">
              <label for="nama_perusahaan">Nama Perusahaan <span class="req">*</span></label>
              <input id="nama_perusahaan" name="nama_perusahaan" type="text" maxlength="100" value="<?= h($form['nama_perusahaan']) ?>">
            </div>
            <div class="field field-full">
              <label for="jabatan">Jabatan <span class="req">*</span></label>
              <input id="jabatan" name="jabatan" type="text" maxlength="50" value="<?= h($form['jabatan']) ?>">
            </div>
          </div>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        <a class="btn btn-secondary" href="index.php">Batal</a>
      </div>
    </form>
  </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
