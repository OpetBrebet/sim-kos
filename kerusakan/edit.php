<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
$pdo = get_db();

$id = trim((string) ($_GET['id'] ?? $_POST['id_laporan'] ?? ''));
if ($id === '') {
    flash_set('error', 'ID laporan tidak ditemukan.');
    redirect_to('index.php');
}

$stmt = $pdo->prepare('
    SELECT lk.*, p.nama_lengkap AS pelapor, f.nama_fasilitas, dfk.kondisi AS kondisi_fasilitas
    FROM laporan_kerusakan lk
    JOIN penyewa p ON lk.id_penyewa = p.id_penyewa
    JOIN fasilitas f ON lk.id_fasilitas = f.id_fasilitas
    JOIN detail_fasilitas_kamar dfk
      ON lk.nomor_kamar = dfk.nomor_kamar AND lk.id_fasilitas = dfk.id_fasilitas
    WHERE lk.id_laporan = :id
');
$stmt->execute([':id' => $id]);
$laporan = $stmt->fetch();

if (!$laporan) {
    flash_set('error', 'Laporan kerusakan ' . $id . ' tidak ditemukan.');
    redirect_to('index.php');
}

$allowedKondisi = ['Baik', 'Rusak Ringan', 'Rusak Berat'];
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Token keamanan tidak valid.';
    } else {
        $action = $_POST['action'] ?? 'update_laporan';
        try {
            if ($action === 'update_laporan') {
                $desc = trim((string) ($_POST['deskripsi_kerusakan'] ?? ''));
                $status = trim((string) ($_POST['status_laporan'] ?? ''));
                $kondisi = trim((string) ($_POST['kondisi_fasilitas'] ?? ''));
                if ($desc === '') {
                    $error = 'Deskripsi kerusakan wajib diisi.';
                } elseif (!in_array($kondisi, $allowedKondisi, true)) {
                    $error = 'Kondisi fasilitas tidak valid.';
                } else {
                    $pdo->beginTransaction();
                    $upd = $pdo->prepare('
                        UPDATE laporan_kerusakan
                        SET deskripsi_kerusakan = :desc, status_laporan = :status
                        WHERE id_laporan = :id
                    ');
                    $upd->execute([':desc' => $desc, ':status' => $status, ':id' => $id]);

                    $updKondisi = $pdo->prepare('
                        UPDATE detail_fasilitas_kamar
                        SET kondisi = :kondisi
                        WHERE nomor_kamar = :kamar AND id_fasilitas = :fas
                    ');
                    $updKondisi->execute([
                        ':kondisi' => $kondisi,
                        ':kamar' => trim($laporan['nomor_kamar']),
                        ':fas' => trim($laporan['id_fasilitas']),
                    ]);
                    $pdo->commit();
                    flash_set('success', 'Laporan kerusakan ' . $id . ' berhasil diperbarui.');
                    redirect_to('edit.php?id=' . urlencode($id));
                }
            } elseif ($action === 'add_penugasan') {
                $idPg = next_code($pdo, 'penugasan_perbaikan', 'id_penugasan', 'PG', 2);
                $idVendor = trim((string) ($_POST['id_vendor'] ?? ''));
                $tglPg = trim((string) ($_POST['tgl_penugasan'] ?? ''));
                $tglSelesai = trim((string) ($_POST['tgl_selesai'] ?? ''));
                $biaya = trim((string) ($_POST['biaya_perbaikan'] ?? '0'));
                $catatan = trim((string) ($_POST['catatan_hasil'] ?? ''));

                if ($idVendor === '' || $tglPg === '') {
                    $error = 'Vendor dan tanggal penugasan wajib diisi.';
                } elseif (!is_numeric($biaya) || (float) $biaya < 0) {
                    $error = 'Biaya perbaikan tidak boleh bernilai negatif.';
                } else {
                    $ins = $pdo->prepare('
                        INSERT INTO penugasan_perbaikan
                            (id_penugasan, id_laporan, id_vendor, tgl_penugasan, tgl_selesai, biaya_perbaikan, catatan_hasil)
                        VALUES
                            (:id_pg, :id_lap, :id_vendor, :tgl_pg, :tgl_selesai, :biaya, :catatan)
                    ');
                    $ins->execute([
                        ':id_pg' => $idPg,
                        ':id_lap' => $id,
                        ':id_vendor' => $idVendor,
                        ':tgl_pg' => $tglPg,
                        ':tgl_selesai' => $tglSelesai !== '' ? $tglSelesai : null,
                        ':biaya' => (float) $biaya,
                        ':catatan' => $catatan !== '' ? $catatan : null,
                    ]);
                    flash_set('success', 'Penugasan vendor ' . $idPg . ' berhasil ditambahkan.');
                    redirect_to('edit.php?id=' . urlencode($id));
                }
            } elseif ($action === 'complete_penugasan') {
                $idPg = trim((string) ($_POST['id_penugasan'] ?? ''));
                $tglSelesai = trim((string) ($_POST['tgl_selesai'] ?? ''));
                $biaya = trim((string) ($_POST['biaya_perbaikan'] ?? ''));
                $catatan = trim((string) ($_POST['catatan_hasil'] ?? ''));

                if (!is_numeric($biaya) || (float) $biaya < 0) {
                    $error = 'Biaya perbaikan harus berupa angka 0 atau lebih.';
                } else {
                    $upd = $pdo->prepare('
                        UPDATE penugasan_perbaikan
                        SET tgl_selesai = :tgl, biaya_perbaikan = :biaya, catatan_hasil = :catatan
                        WHERE id_penugasan = :id_pg AND id_laporan = :id_lap
                    ');
                    $upd->execute([
                        ':tgl' => $tglSelesai !== '' ? $tglSelesai : null,
                        ':biaya' => (float) $biaya,
                        ':catatan' => $catatan !== '' ? $catatan : null,
                        ':id_pg' => $idPg,
                        ':id_lap' => $id,
                    ]);
                    flash_set('success', 'Penugasan ' . $idPg . ' berhasil diperbarui.');
                    redirect_to('edit.php?id=' . urlencode($id));
                }
            } elseif ($action === 'delete_penugasan') {
                $idPg = trim((string) ($_POST['id_penugasan'] ?? ''));
                $pdo->prepare('DELETE FROM penugasan_perbaikan WHERE id_penugasan = :id_pg AND id_laporan = :id_lap')
                    ->execute([':id_pg' => $idPg, ':id_lap' => $id]);
                flash_set('success', 'Penugasan ' . $idPg . ' berhasil dihapus.');
                redirect_to('edit.php?id=' . urlencode($id));
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = pg_friendly_error($e);
        }
    }
}

$vendors = $pdo->query('SELECT id_vendor, nama_vendor, bidang_jasa FROM vendor_perbaikan ORDER BY id_vendor')->fetchAll();
$penugasanStmt = $pdo->prepare('
    SELECT pp.*, vp.nama_vendor, vp.bidang_jasa, vp.no_kontak
    FROM penugasan_perbaikan pp
    JOIN vendor_perbaikan vp ON pp.id_vendor = vp.id_vendor
    WHERE pp.id_laporan = :id
    ORDER BY pp.tgl_penugasan DESC
');
$penugasanStmt->execute([':id' => $id]);
$penugasanList = $penugasanStmt->fetchAll();
$suggestedPg = next_code($pdo, 'penugasan_perbaikan', 'id_penugasan', 'PG', 2);

$pageTitle = 'Detail Laporan ' . $id;
$activeNav = 'kerusakan';
$basePath = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1 class="page-title">Laporan Kerusakan <?= h($id) ?></h1>
  </div>
  <div class="head-actions">
    <a class="btn btn-secondary" href="vendor.php">Master Vendor</a>
    <a class="btn btn-secondary" href="index.php">Kembali ke Daftar Laporan</a>
  </div>
</div>

<?php if ($error): ?>
  <div class="alert alert-error" role="alert"><?= h($error) ?></div>
<?php endif; ?>

<div class="two-col">
  <section class="panel">
    <div class="panel-head">
      <h2 class="panel-title">Detail &amp; Status Laporan</h2>
    </div>
    <div class="panel-body">
      <form method="post" action="edit.php?id=<?= urlencode($id) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_laporan">
        <input type="hidden" name="id_laporan" value="<?= h($id) ?>">

        <div class="form-grid">
          <div class="field">
            <label for="kamar_ro">Kamar</label>
            <input id="kamar_ro" type="text" value="<?= h(trim($laporan['nomor_kamar'])) ?>" readonly>
          </div>
          <div class="field">
            <label for="fasilitas_ro">Fasilitas</label>
            <input id="fasilitas_ro" type="text" value="<?= h($laporan['nama_fasilitas']) ?>" readonly>
          </div>
          <div class="field">
            <label for="pelapor_ro">Pelapor</label>
            <input id="pelapor_ro" type="text" value="<?= h($laporan['pelapor']) ?>" readonly>
          </div>
          <div class="field">
            <label for="tgl_lapor_ro">Tanggal Lapor</label>
            <input id="tgl_lapor_ro" type="text" value="<?= tgl_id($laporan['tgl_lapor']) ?>" readonly>
          </div>
          <div class="field">
            <label for="status_laporan">Status Laporan <span class="req">*</span></label>
            <select id="status_laporan" name="status_laporan" required>
              <?php foreach (['Dilaporkan', 'Diproses', 'Selesai'] as $st): ?>
                <option value="<?= h($st) ?>"<?= $laporan['status_laporan'] === $st ? ' selected' : '' ?>><?= h($st) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="kondisi_fasilitas">Kondisi Fasilitas <span class="req">*</span></label>
            <select id="kondisi_fasilitas" name="kondisi_fasilitas" required>
              <?php foreach ($allowedKondisi as $kd): ?>
                <option value="<?= h($kd) ?>"<?= $laporan['kondisi_fasilitas'] === $kd ? ' selected' : '' ?>><?= h($kd) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field field-full">
            <label for="prev_ro">Laporan Sebelumnya</label>
            <input id="prev_ro" type="text" value="<?= $laporan['id_laporan_sebelumnya'] ? h(trim($laporan['id_laporan_sebelumnya'])) : 'Tidak ada' ?>" readonly>
          </div>
          <div class="field field-full">
            <label for="deskripsi_kerusakan">Deskripsi Kerusakan <span class="req">*</span></label>
            <textarea id="deskripsi_kerusakan" name="deskripsi_kerusakan" required><?= h($laporan['deskripsi_kerusakan']) ?></textarea>
          </div>
        </div>
        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Simpan Perubahan Laporan</button>
        </div>
      </form>
    </div>
  </section>

  <section class="panel">
    <div class="panel-head">
      <h2 class="panel-title">Tugaskan Vendor Perbaikan</h2>
    </div>
    <div class="panel-body">
      <form method="post" action="edit.php?id=<?= urlencode($id) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_penugasan">
        <input type="hidden" name="id_laporan" value="<?= h($id) ?>">

        <div class="form-grid">
          <div class="field field-full">
            <label for="id_vendor">Vendor <span class="req">*</span></label>
            <select id="id_vendor" name="id_vendor" required>
              <option value="">-- Pilih vendor --</option>
              <?php foreach ($vendors as $v): ?>
                <option value="<?= h(trim($v['id_vendor'])) ?>">
                  <?= h(trim($v['id_vendor'])) ?> - <?= h($v['nama_vendor']) ?> (<?= h($v['bidang_jasa']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="tgl_penugasan">Tanggal Penugasan <span class="req">*</span></label>
            <input id="tgl_penugasan" name="tgl_penugasan" type="date" required value="<?= h(date('Y-m-d')) ?>">
          </div>
          <div class="field">
            <label for="tgl_selesai">Tanggal Selesai (Opsional)</label>
            <input id="tgl_selesai" name="tgl_selesai" type="date">
          </div>
          <div class="field">
            <label for="biaya_perbaikan">Biaya Perbaikan (Rp) <span class="req">*</span></label>
            <input id="biaya_perbaikan" name="biaya_perbaikan" type="number" step="any" min="0" required value="0">
          </div>
          <div class="field">
            <label for="catatan_hasil">Catatan Hasil</label>
            <input id="catatan_hasil" name="catatan_hasil" type="text" placeholder="Tindakan perbaikan...">
          </div>
        </div>
        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Simpan Penugasan</button>
        </div>
      </form>
    </div>
  </section>
</div>

<section class="panel">
  <div class="panel-head">
    <h2 class="panel-title">Riwayat Penugasan Perbaikan</h2>
  </div>
  <?php if (!$penugasanList): ?>
    <div class="empty-state">
      <p>Belum ada vendor yang ditugaskan untuk laporan ini. Gunakan formulir di atas untuk menugaskan vendor.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Vendor</th>
            <th>Bidang Jasa</th>
            <th>Kontak</th>
            <th>Tgl Penugasan</th>
            <th>Perbarui Hasil &amp; Biaya</th>
            <th>Hapus</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($penugasanList as $pg): ?>
            <?php $pgId = trim($pg['id_penugasan']); ?>
            <tr>
              <td class="num"><strong><?= h($pgId) ?></strong></td>
              <td><strong><?= h($pg['nama_vendor']) ?></strong></td>
              <td><?= h($pg['bidang_jasa']) ?></td>
              <td class="num"><?= h($pg['no_kontak']) ?></td>
              <td class="num"><?= tgl_id($pg['tgl_penugasan']) ?></td>
              <td>
                <form method="post" action="edit.php?id=<?= urlencode($id) ?>" class="action-group">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="complete_penugasan">
                  <input type="hidden" name="id_laporan" value="<?= h($id) ?>">
                  <input type="hidden" name="id_penugasan" value="<?= h($pgId) ?>">
                  <input type="date" name="tgl_selesai" value="<?= h((string) ($pg['tgl_selesai'] ?? '')) ?>" aria-label="Tanggal selesai <?= h($pgId) ?>" style="min-height:36px;padding:0.25rem 0.5rem;border:1px solid var(--input-border);border-radius:4px;font:inherit;">
                  <input type="number" name="biaya_perbaikan" step="any" min="0" value="<?= h((string) (float) $pg['biaya_perbaikan']) ?>" aria-label="Biaya perbaikan <?= h($pgId) ?>" style="width:120px;min-height:36px;padding:0.25rem 0.5rem;border:1px solid var(--input-border);border-radius:4px;font:inherit;">
                  <input type="text" name="catatan_hasil" value="<?= h((string) ($pg['catatan_hasil'] ?? '')) ?>" placeholder="Catatan hasil" aria-label="Catatan hasil <?= h($pgId) ?>" style="min-height:36px;padding:0.25rem 0.5rem;border:1px solid var(--input-border);border-radius:4px;font:inherit;">
                  <button type="submit" class="btn btn-secondary btn-sm">Simpan</button>
                </form>
              </td>
              <td class="col-actions">
                <form class="inline-form" method="post" action="edit.php?id=<?= urlencode($id) ?>" data-confirm="Hapus penugasan <?= h($pgId) ?>?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_penugasan">
                  <input type="hidden" name="id_laporan" value="<?= h($id) ?>">
                  <input type="hidden" name="id_penugasan" value="<?= h($pgId) ?>">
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
