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
        $action = $_POST['action'] ?? 'update_kamar';
        try {
            if ($action === 'update_kamar') {
                $tipe = trim((string) ($_POST['tipe_kamar'] ?? ''));
                $harga = trim((string) ($_POST['harga_bulanan'] ?? ''));
                $status = trim((string) ($_POST['status_kamar'] ?? ''));

                if ($tipe === '' || !is_numeric($harga) || (float) $harga <= 0) {
                    $error = 'Tipe kamar wajib diisi dan harga bulanan harus lebih dari 0.';
                } else {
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
                    redirect_to('edit.php?id=' . urlencode($id));
                }
            } elseif ($action === 'save_fasilitas') {
                $idFas = trim((string) ($_POST['id_fasilitas'] ?? ''));
                $jumlah = (int) ($_POST['jumlah'] ?? 0);
                $kondisi = trim((string) ($_POST['kondisi'] ?? 'Baik'));

                if ($idFas === '' || $jumlah < 1) {
                    $error = 'Pilih fasilitas dan pastikan jumlah minimal 1.';
                } else {
                    $upsert = $pdo->prepare('
                        INSERT INTO detail_fasilitas_kamar (nomor_kamar, id_fasilitas, jumlah, kondisi)
                        VALUES (:kamar, :fas, :jml, :kondisi)
                        ON CONFLICT (nomor_kamar, id_fasilitas)
                        DO UPDATE SET jumlah = EXCLUDED.jumlah, kondisi = EXCLUDED.kondisi
                    ');
                    $upsert->execute([
                        ':kamar' => $id,
                        ':fas' => $idFas,
                        ':jml' => $jumlah,
                        ':kondisi' => $kondisi,
                    ]);
                    flash_set('success', 'Inventaris fasilitas kamar ' . $id . ' berhasil disimpan.');
                    redirect_to('edit.php?id=' . urlencode($id));
                }
            } elseif ($action === 'delete_fasilitas') {
                $idFas = trim((string) ($_POST['id_fasilitas'] ?? ''));
                $del = $pdo->prepare('
                    DELETE FROM detail_fasilitas_kamar
                    WHERE nomor_kamar = :kamar AND id_fasilitas = :fas
                ');
                $del->execute([':kamar' => $id, ':fas' => $idFas]);
                flash_set('success', 'Fasilitas ' . $idFas . ' berhasil dilepas dari kamar ' . $id . '.');
                redirect_to('edit.php?id=' . urlencode($id));
            }
        } catch (PDOException $e) {
            $error = pg_friendly_error($e);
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

$masterFasilitas = $pdo->query('SELECT id_fasilitas, nama_fasilitas FROM fasilitas ORDER BY id_fasilitas')->fetchAll();

$pageTitle = 'Edit Kamar ' . $id;
$activeNav = 'kamar';
$basePath = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1 class="page-title">Edit Kamar <?= h(trim($kamar['nomor_kamar'])) ?></h1>
    <p class="page-desc">Perbarui informasi kamar dan daftar fasilitas yang terpasang.</p>
  </div>
  <div class="head-actions">
    <a class="btn btn-secondary" href="index.php">Kembali ke Daftar Kamar</a>
  </div>
</div>

<?php if ($error): ?>
  <div class="alert alert-error" role="alert"><?= h($error) ?></div>
<?php endif; ?>

<div class="two-col">
  <section class="panel">
    <div class="panel-head">
      <h2 class="panel-title">Informasi Kamar</h2>
    </div>
    <div class="panel-body">
      <form method="post" action="edit.php?id=<?= urlencode($id) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_kamar">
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
        </div>
      </form>
    </div>
  </section>

  <section class="panel">
    <div class="panel-head">
      <h2 class="panel-title">Tambah / Perbarui Fasilitas Kamar</h2>
      <a class="btn btn-secondary btn-sm" href="fasilitas.php">Master Fasilitas</a>
    </div>
    <div class="panel-body">
      <form method="post" action="edit.php?id=<?= urlencode($id) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_fasilitas">
        <input type="hidden" name="nomor_kamar" value="<?= h(trim($kamar['nomor_kamar'])) ?>">

        <div class="form-grid">
          <div class="field field-full">
            <label for="id_fasilitas">Fasilitas <span class="req">*</span></label>
            <select id="id_fasilitas" name="id_fasilitas" required>
              <option value="">-- Pilih fasilitas --</option>
              <?php foreach ($masterFasilitas as $mf): ?>
                <option value="<?= h(trim($mf['id_fasilitas'])) ?>">
                  <?= h(trim($mf['id_fasilitas'])) ?> - <?= h($mf['nama_fasilitas']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="jumlah">Jumlah <span class="req">*</span></label>
            <input id="jumlah" name="jumlah" type="number" min="1" value="1" required>
          </div>
          <div class="field">
            <label for="kondisi">Kondisi <span class="req">*</span></label>
            <select id="kondisi" name="kondisi" required>
              <?php foreach (['Baik', 'Rusak Ringan', 'Rusak Berat'] as $kd): ?>
                <option value="<?= h($kd) ?>"><?= h($kd) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Simpan Fasilitas Kamar</button>
        </div>
      </form>
    </div>
  </section>
</div>

<section class="panel">
  <div class="panel-head">
    <h2 class="panel-title">Daftar Fasilitas Terpasang di Kamar <?= h($id) ?></h2>
  </div>
  <?php if (!$installedList): ?>
    <div class="empty-state">
      <p>Kamar ini belum memiliki catatan fasilitas. Gunakan formulir di atas untuk menambahkan fasilitas terpasang.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID Fasilitas</th>
            <th>Nama Fasilitas</th>
            <th>Jumlah</th>
            <th>Kondisi</th>
            <th>Aksi</th>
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
              <td class="col-actions">
                <form class="inline-form" method="post" action="edit.php?id=<?= urlencode($id) ?>" data-confirm="Lepas fasilitas <?= h($inst['nama_fasilitas']) ?> dari kamar <?= h($id) ?>?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_fasilitas">
                  <input type="hidden" name="nomor_kamar" value="<?= h($id) ?>">
                  <input type="hidden" name="id_fasilitas" value="<?= h(trim($inst['id_fasilitas'])) ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
