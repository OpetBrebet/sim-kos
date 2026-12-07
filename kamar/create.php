<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
$pdo = get_db();

$error = null;
$form = [
    'nomor_kamar' => '',
    'tipe_kamar' => 'Standar',
    'harga_bulanan' => '',
    'status_kamar' => 'Tersedia',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Token keamanan tidak valid. Silakan ulangi pengiriman formulir.';
    } else {
        $form['nomor_kamar'] = strtoupper(trim((string) ($_POST['nomor_kamar'] ?? '')));
        $form['tipe_kamar'] = trim((string) ($_POST['tipe_kamar'] ?? ''));
        $form['harga_bulanan'] = trim((string) ($_POST['harga_bulanan'] ?? ''));
        $form['status_kamar'] = trim((string) ($_POST['status_kamar'] ?? ''));

        if ($form['nomor_kamar'] === '' || strlen($form['nomor_kamar']) > 3) {
            $error = 'Nomor kamar wajib diisi maksimal 3 karakter (contoh: A04, C01).';
        } elseif ($form['tipe_kamar'] === '') {
            $error = 'Tipe kamar wajib diisi.';
        } elseif (!is_numeric($form['harga_bulanan']) || (float) $form['harga_bulanan'] <= 0) {
            $error = 'Harga bulanan harus berupa angka lebih besar dari 0.';
        } elseif (!in_array($form['status_kamar'], ['Tersedia', 'Terisi', 'Dalam Perbaikan'], true)) {
            $error = 'Status kamar tidak valid.';
        } else {
            try {
                $stmt = $pdo->prepare('
                    INSERT INTO kamar (nomor_kamar, tipe_kamar, harga_bulanan, status_kamar)
                    VALUES (:nomor, :tipe, :harga, :status)
                ');
                $stmt->execute([
                    ':nomor' => $form['nomor_kamar'],
                    ':tipe' => $form['tipe_kamar'],
                    ':harga' => (float) $form['harga_bulanan'],
                    ':status' => $form['status_kamar'],
                ]);
                flash_set('success', 'Kamar ' . $form['nomor_kamar'] . ' berhasil ditambahkan. Anda dapat langsung menambahkan fasilitas kamarnya.');
                redirect_to('edit.php?id=' . urlencode($form['nomor_kamar']));
            } catch (PDOException $e) {
                $error = pg_friendly_error($e);
            }
        }
    }
}

$pageTitle = 'Tambah Kamar';
$activeNav = 'kamar';
$basePath = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1 class="page-title">Tambah Kamar</h1>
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
          <label for="nomor_kamar">Nomor Kamar <span class="req">*</span></label>
          <input id="nomor_kamar" name="nomor_kamar" type="text" maxlength="3" required placeholder="Contoh: C01" value="<?= h($form['nomor_kamar']) ?>">
          <span class="field-hint">Maksimal 3 karakter, misalnya C01.</span>
        </div>

        <div class="field">
          <label for="tipe_kamar">Tipe Kamar <span class="req">*</span></label>
          <input id="tipe_kamar" name="tipe_kamar" type="text" maxlength="20" required placeholder="Standar, AC, AC VIP" value="<?= h($form['tipe_kamar']) ?>">
        </div>

        <div class="field">
          <label for="harga_bulanan">Harga Bulanan (Rp) <span class="req">*</span></label>
          <input id="harga_bulanan" name="harga_bulanan" type="number" step="any" min="1" required placeholder="Contoh: 1500000" value="<?= h($form['harga_bulanan']) ?>">
          <span class="field-hint">Masukkan nominal lebih dari 0.</span>
        </div>

        <div class="field">
          <label for="status_kamar">Status Kamar <span class="req">*</span></label>
          <select id="status_kamar" name="status_kamar" required>
            <?php foreach (['Tersedia', 'Terisi', 'Dalam Perbaikan'] as $st): ?>
              <option value="<?= h($st) ?>"<?= $form['status_kamar'] === $st ? ' selected' : '' ?>><?= h($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Simpan Kamar</button>
        <a class="btn btn-secondary" href="index.php">Batal</a>
      </div>
    </form>
  </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
