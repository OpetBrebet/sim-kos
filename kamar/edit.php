<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
$pdo = get_db();

$id = trim((string) ($_GET['id'] ?? $_POST['nomor_kamar'] ?? ''));
if ($id === '') {
    flash_set('error', 'Nomor kamar tidak ditentukan.');
    redirect_to('index.php');
}

$stmt = $pdo->prepare('SELECT * FROM kamar WHERE nomor_kamar = :id');
$stmt->execute([':id' => $id]);
$kamar = $stmt->fetch();

if (!$kamar) {
    flash_set('error', 'Kamar ' . $id . ' tidak ditemukan.');
    redirect_to('index.php');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $tipe = trim((string) ($_POST['tipe_kamar'] ?? ''));
        $harga = trim((string) ($_POST['harga_bulanan'] ?? ''));
        $status = trim((string) ($_POST['status_kamar'] ?? ''));

        if ($tipe === '' || !is_numeric($harga) || (float) $harga <= 0) {
            $error = 'Tipe kamar wajib diisi dan harga bulanan harus lebih dari 0.';
        } else {
            try {
                $upd = $pdo->prepare('
                    UPDATE kamar
                    SET tipe_kamar = :tipe, harga_bulanan = :harga, status_kamar = :status
                    WHERE nomor_kamar = :id
                ');
                $upd->execute([
                    ':tipe' => $tipe,
                    ':harga' => (float) $harga,
                    ':status' => $status,
                    ':id' => $id,
                ]);
                flash_set('success', 'Data kamar ' . $id . ' berhasil diperbarui.');
                redirect_to('index.php');
            } catch (PDOException $e) {
                $error = pg_friendly_error($e);
            }
        }
    }
}

$installed = $pdo->prepare('
    SELECT dfk.id_fasilitas, f.nama_fasilitas, dfk.jumlah, dfk.kondisi
    FROM detail_fasilitas_kamar dfk
    JOIN fasilitas f ON dfk.id_fasilitas = f.id_fasilitas
    WHERE dfk.nomor_kamar = :id
    ORDER BY dfk.id_fasilitas
');
$installed->execute([':id' => $id]);
$installedList = $installed->fetchAll();

$pageTitle = 'Edit Kamar ' . $id;
$activeNav = 'kamar';
$basePath = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1 class="page-title">Edit Kamar <?= h(trim($kamar['nomor_kamar'])) ?></h1>
  </div>
  <div class="head-actions">
    <a class="btn btn-secondary" href="index.php">Kembali ke Daftar Kamar</a>
  </div>
</div>

<?php if ($error): ?>
  <div class="alert alert-error" role="alert"><?= h($error) ?></div>
<?php endif; ?>

<section class="panel">
  <div class="panel-head">
    <h2 class="panel-title">Informasi Kamar</h2>
  </div>
  <div class="panel-body">
    <form method="post" action="edit.php?id=<?= urlencode($id) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="nomor_kamar" value="<?= h(trim($kamar['nomor_kamar'])) ?>">

      <div class="form-grid">
        <div class="field">
          <label for="nomor_kamar_ro">Nomor Kamar</label>
          <input id="nomor_kamar_ro" type="text" value="<?= h(trim($kamar['nomor_kamar'])) ?>" readonly>
        </div>
        <div class="field">
          <label for="tipe_kamar">Tipe Kamar <span class="req">*</span></label>
          <input id="tipe_kamar" name="tipe_kamar" type="text" maxlength="20" required value="<?= h($kamar['tipe_kamar']) ?>">
        </div>
        <div class="field">
          <label for="harga_bulanan">Harga Bulanan (Rp) <span class="req">*</span></label>
          <input id="harga_bulanan" name="harga_bulanan" type="number" step="any" min="1" required value="<?= h((string) (float) $kamar['harga_bulanan']) ?>">
        </div>
        <div class="field">
          <label for="status_kamar">Status Kamar <span class="req">*</span></label>
          <select id="status_kamar" name="status_kamar" required>
            <?php foreach (['Tersedia', 'Terisi', 'Dalam Perbaikan'] as $st): ?>
              <option value="<?= h($st) ?>"<?= $kamar['status_kamar'] === $st ? ' selected' : '' ?>><?= h($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        <a class="btn btn-secondary" href="index.php">Batal</a>
      </div>
    </form>
  </div>
</section>

<?php if ($installedList): ?>
  <section class="panel">
    <div class="panel-head">
      <h2 class="panel-title">Fasilitas Terpasang di Kamar <?= h($id) ?></h2>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID Fasilitas</th>
            <th>Nama Fasilitas</th>
            <th>Jumlah</th>
            <th>Kondisi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($installedList as $inst): ?>
            <tr>
              <td class="num"><?= h(trim($inst['id_fasilitas'])) ?></td>
              <td><strong><?= h($inst['nama_fasilitas']) ?></strong></td>
              <td class="num"><?= (int) $inst['jumlah'] ?></td>
              <td>
                <span class="badge <?= status_badge_class($inst['kondisi']) ?>">
                  <?= h($inst['kondisi']) ?>
                </span>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
