<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
$pdo = get_db();

$error = null;
$form = [
    'nama_lengkap' => '',
    'no_hp' => '',
    'email' => '',
    'kontak_darurat' => '',
    'jenis_penyewa' => 'Mahasiswa',
    'nim' => '',
    'nama_kampus' => '',
    'jurusan' => '',
    'nik' => '',
    'nama_perusahaan' => '',
    'jabatan' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        foreach ($form as $k => $_) {
            $form[$k] = trim((string) ($_POST[$k] ?? ''));
        }

        if ($form['nama_lengkap'] === '' || $form['no_hp'] === '') {
            $error = 'Nama lengkap dan nomor HP wajib diisi.';
        } elseif (!in_array($form['jenis_penyewa'], ['Mahasiswa', 'Pekerja'], true)) {
            $error = 'Jenis penyewa harus Mahasiswa atau Pekerja.';
        } elseif ($form['jenis_penyewa'] === 'Mahasiswa' && ($form['nim'] === '' || $form['nama_kampus'] === '' || $form['jurusan'] === '')) {
            $error = 'Untuk penyewa Mahasiswa, NIM, nama kampus, dan jurusan wajib diisi.';
        } elseif ($form['jenis_penyewa'] === 'Pekerja' && (strlen($form['nik']) !== 16 || $form['nama_perusahaan'] === '' || $form['jabatan'] === '')) {
            $error = 'Untuk penyewa Pekerja, NIK (16 karakter), nama perusahaan, dan jabatan wajib diisi.';
        } else {
            try {
                $pdo->beginTransaction();
                $newId = next_code($pdo, 'penyewa', 'id_penyewa', 'P', 2);

                $stmtParent = $pdo->prepare('
                    INSERT INTO penyewa (id_penyewa, nama_lengkap, no_hp, email, kontak_darurat, jenis_penyewa)
                    VALUES (:id, :nama, :hp, :email, :darurat, :jenis)
                ');
                $stmtParent->execute([
                    ':id' => $newId,
                    ':nama' => $form['nama_lengkap'],
                    ':hp' => $form['no_hp'],
                    ':email' => $form['email'] !== '' ? $form['email'] : null,
                    ':darurat' => $form['kontak_darurat'] !== '' ? $form['kontak_darurat'] : null,
                    ':jenis' => $form['jenis_penyewa'],
                ]);

                if ($form['jenis_penyewa'] === 'Mahasiswa') {
                    $stmtSub = $pdo->prepare('
                        INSERT INTO penyewa_mahasiswa (id_penyewa, nim, nama_kampus, jurusan)
                        VALUES (:id, :nim, :kampus, :jurusan)
                    ');
                    $stmtSub->execute([
                        ':id' => $newId,
                        ':nim' => $form['nim'],
                        ':kampus' => $form['nama_kampus'],
                        ':jurusan' => $form['jurusan'],
                    ]);
                } else {
                    $stmtSub = $pdo->prepare('
                        INSERT INTO penyewa_pekerja (id_penyewa, nik, nama_perusahaan, jabatan)
                        VALUES (:id, :nik, :perusahaan, :jabatan)
                    ');
                    $stmtSub->execute([
                        ':id' => $newId,
                        ':nik' => $form['nik'],
                        ':perusahaan' => $form['nama_perusahaan'],
                        ':jabatan' => $form['jabatan'],
                    ]);
                }

                $pdo->commit();
                flash_set('success', 'Data penyewa ' . $form['nama_lengkap'] . ' (' . $newId . ') berhasil disimpan.');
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

$pageTitle = 'Tambah Penyewa';
$activeNav = 'penyewa';
$basePath = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1 class="page-title">Tambah Penyewa</h1>
  </div>
  <div class="head-actions">
    <a class="btn btn-secondary" href="index.php">Kembali</a>
  </div>
</div>

<?php if ($error): ?>
  <div class="alert alert-error" role="alert"><?= h($error) ?></div>
<?php endif; ?>

<section class="panel">
  <div class="panel-body">
    <form method="post" action="create.php">
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="field">
          <label for="nama_lengkap">Nama Lengkap <span class="req">*</span></label>
          <input id="nama_lengkap" name="nama_lengkap" type="text" maxlength="100" required placeholder="Nama lengkap penyewa" value="<?= h($form['nama_lengkap']) ?>">
        </div>

        <div class="field">
          <label for="jenis_penyewa">Jenis Penyewa <span class="req">*</span></label>
          <select id="jenis_penyewa" name="jenis_penyewa" data-jenis-penyewa required>
            <option value="Mahasiswa"<?= $form['jenis_penyewa'] === 'Mahasiswa' ? ' selected' : '' ?>>Mahasiswa</option>
            <option value="Pekerja"<?= $form['jenis_penyewa'] === 'Pekerja' ? ' selected' : '' ?>>Pekerja</option>
          </select>
        </div>

        <div class="field">
          <label for="no_hp">Nomor HP <span class="req">*</span></label>
          <input id="no_hp" name="no_hp" type="text" maxlength="15" required placeholder="08xxxxxxxxxx" value="<?= h($form['no_hp']) ?>">
        </div>

        <div class="field">
          <label for="email">Email (Opsional, Unik)</label>
          <input id="email" name="email" type="email" maxlength="100" placeholder="nama@email.com" value="<?= h($form['email']) ?>">
        </div>

        <div class="field">
          <label for="kontak_darurat">Kontak Darurat (Opsional)</label>
          <input id="kontak_darurat" name="kontak_darurat" type="text" maxlength="15" placeholder="08xxxxxxxxxx" value="<?= h($form['kontak_darurat']) ?>">
        </div>

        <div class="subform-box" data-subform="Mahasiswa">
          <h2 class="subform-title">Data Mahasiswa</h2>
          <div class="form-grid">
            <div class="field">
              <label for="nim">NIM <span class="req">*</span></label>
              <input id="nim" name="nim" type="text" maxlength="20" placeholder="Contoh: M0403251099" value="<?= h($form['nim']) ?>">
            </div>
            <div class="field">
              <label for="nama_kampus">Nama Kampus <span class="req">*</span></label>
              <input id="nama_kampus" name="nama_kampus" type="text" maxlength="100" placeholder="Contoh: IPB University" value="<?= h($form['nama_kampus']) ?>">
            </div>
            <div class="field field-full">
              <label for="jurusan">Jurusan / Program Studi <span class="req">*</span></label>
              <input id="jurusan" name="jurusan" type="text" maxlength="50" placeholder="Contoh: Ilmu Komputer" value="<?= h($form['jurusan']) ?>">
            </div>
          </div>
        </div>

        <div class="subform-box" data-subform="Pekerja" hidden>
          <h2 class="subform-title">Data Pekerja</h2>
          <div class="form-grid">
            <div class="field">
              <label for="nik">NIK (16 Digit) <span class="req">*</span></label>
              <input id="nik" name="nik" type="text" maxlength="16" minlength="16" placeholder="16 digit NIK KTP" value="<?= h($form['nik']) ?>">
            </div>
            <div class="field">
              <label for="nama_perusahaan">Nama Perusahaan / Instansi <span class="req">*</span></label>
              <input id="nama_perusahaan" name="nama_perusahaan" type="text" maxlength="100" placeholder="Nama perusahaan" value="<?= h($form['nama_perusahaan']) ?>">
            </div>
            <div class="field field-full">
              <label for="jabatan">Jabatan <span class="req">*</span></label>
              <input id="jabatan" name="jabatan" type="text" maxlength="50" placeholder="Jabatan pekerjaan" value="<?= h($form['jabatan']) ?>">
            </div>
          </div>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Simpan Penyewa</button>
        <a class="btn btn-secondary" href="index.php">Batal</a>
      </div>
    </form>
  </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
