<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
$pdo = get_db();

$penyewaOptions = $pdo->query('SELECT id_penyewa, nama_lengkap FROM penyewa ORDER BY id_penyewa')->fetchAll();
$dfkOptions = $pdo->query('
    SELECT dfk.nomor_kamar, dfk.id_fasilitas, f.nama_fasilitas, dfk.kondisi
    FROM detail_fasilitas_kamar dfk
    JOIN fasilitas f ON dfk.id_fasilitas = f.id_fasilitas
    ORDER BY dfk.nomor_kamar, dfk.id_fasilitas
')->fetchAll();
$prevOptions = $pdo->query('
    SELECT id_laporan, nomor_kamar, deskripsi_kerusakan
    FROM laporan_kerusakan
    ORDER BY id_laporan DESC
')->fetchAll();

$allowedKondisi = ['Rusak Ringan', 'Rusak Berat', 'Baik'];

$error = null;
$form = [
    'id_penyewa' => '',
    'kamar_fasilitas' => '',
    'kondisi_fasilitas' => 'Rusak Ringan',
    'id_laporan_sebelumnya' => '',
    'tgl_lapor' => date('Y-m-d'),
    'deskripsi_kerusakan' => '',
    'status_laporan' => 'Dilaporkan',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Token keamanan tidak valid.';
    } else {
        foreach ($form as $k => $_) {
            $form[$k] = trim((string) ($_POST[$k] ?? ''));
        }

        $parts = explode('|', $form['kamar_fasilitas']);
        $nomorKamar = trim($parts[0] ?? '');
        $idFasilitas = trim($parts[1] ?? '');

        if ($form['id_penyewa'] === '' || $nomorKamar === '' || $idFasilitas === '') {
            $error = 'Pelapor dan fasilitas kamar wajib dipilih.';
        } elseif (!in_array($form['kondisi_fasilitas'], $allowedKondisi, true)) {
            $error = 'Kondisi fasilitas tidak valid.';
        } elseif ($form['tgl_lapor'] === '' || $form['deskripsi_kerusakan'] === '') {
            $error = 'Tanggal lapor dan deskripsi kerusakan wajib diisi.';
        } else {
            try {
                $pdo->beginTransaction();
                $newId = next_code($pdo, 'laporan_kerusakan', 'id_laporan', 'L', 3);
                $stmt = $pdo->prepare('
                    INSERT INTO laporan_kerusakan
                        (id_laporan, id_penyewa, nomor_kamar, id_fasilitas, id_laporan_sebelumnya, tgl_lapor, deskripsi_kerusakan, status_laporan)
                    VALUES
                        (:id, :penyewa, :kamar, :fas, :prev, :tgl, :desc, :status)
                ');
                $stmt->execute([
                    ':id' => $newId,
                    ':penyewa' => $form['id_penyewa'],
                    ':kamar' => $nomorKamar,
                    ':fas' => $idFasilitas,
                    ':prev' => $form['id_laporan_sebelumnya'] !== '' ? $form['id_laporan_sebelumnya'] : null,
                    ':tgl' => $form['tgl_lapor'],
                    ':desc' => $form['deskripsi_kerusakan'],
                    ':status' => $form['status_laporan'],
                ]);

                $updKondisi = $pdo->prepare('
                    UPDATE detail_fasilitas_kamar
                    SET kondisi = :kondisi
                    WHERE nomor_kamar = :kamar AND id_fasilitas = :fas
                ');
                $updKondisi->execute([
                    ':kondisi' => $form['kondisi_fasilitas'],
                    ':kamar' => $nomorKamar,
                    ':fas' => $idFasilitas,
                ]);

                $pdo->commit();
                flash_set('success', 'Laporan kerusakan ' . $newId . ' berhasil dicatat.');
                redirect_to('edit.php?id=' . urlencode($newId));
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = pg_friendly_error($e);
            }
        }
    }
}

$pageTitle = 'Catat Laporan Kerusakan';
$activeNav = 'kerusakan';
$basePath = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1 class="page-title">Catat Laporan Kerusakan</h1>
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
          <label for="tgl_lapor">Tanggal Lapor <span class="req">*</span></label>
          <input id="tgl_lapor" name="tgl_lapor" type="date" required value="<?= h($form['tgl_lapor']) ?>">
        </div>

        <div class="field">
          <label for="status_laporan">Status Laporan <span class="req">*</span></label>
          <select id="status_laporan" name="status_laporan" required>
            <?php foreach (['Dilaporkan', 'Diproses', 'Selesai'] as $st): ?>
              <option value="<?= h($st) ?>"<?= $form['status_laporan'] === $st ? ' selected' : '' ?>><?= h($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="id_penyewa">Penyewa Pelapor <span class="req">*</span></label>
          <select id="id_penyewa" name="id_penyewa" required>
            <option value="">-- Pilih penyewa --</option>
            <?php foreach ($penyewaOptions as $po): ?>
              <?php $pid = trim($po['id_penyewa']); ?>
              <option value="<?= h($pid) ?>"<?= $form['id_penyewa'] === $pid ? ' selected' : '' ?>>
                <?= h($pid) ?> - <?= h($po['nama_lengkap']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="kamar_fasilitas">Kamar &amp; Fasilitas Terpasang <span class="req">*</span></label>
          <select id="kamar_fasilitas" name="kamar_fasilitas" required>
            <option value="">-- Pilih fasilitas kamar --</option>
            <?php foreach ($dfkOptions as $dfk): ?>
              <?php $val = trim($dfk['nomor_kamar']) . '|' . trim($dfk['id_fasilitas']); ?>
              <option value="<?= h($val) ?>"<?= $form['kamar_fasilitas'] === $val ? ' selected' : '' ?>>
                Kamar <?= h(trim($dfk['nomor_kamar'])) ?> - <?= h($dfk['nama_fasilitas']) ?> (Kondisi: <?= h($dfk['kondisi']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="kondisi_fasilitas">Kondisi Fasilitas <span class="req">*</span></label>
          <select id="kondisi_fasilitas" name="kondisi_fasilitas" required>
            <?php foreach ($allowedKondisi as $kd): ?>
              <option value="<?= h($kd) ?>"<?= $form['kondisi_fasilitas'] === $kd ? ' selected' : '' ?>><?= h($kd) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="id_laporan_sebelumnya">Laporan Terkait Sebelumnya (Opsional)</label>
          <select id="id_laporan_sebelumnya" name="id_laporan_sebelumnya">
            <option value="">-- Tidak ada (laporan baru) --</option>
            <?php foreach ($prevOptions as $pr): ?>
              <?php $lid = trim($pr['id_laporan']); ?>
              <option value="<?= h($lid) ?>"<?= $form['id_laporan_sebelumnya'] === $lid ? ' selected' : '' ?>>
                <?= h($lid) ?> (Kamar <?= h(trim($pr['nomor_kamar'])) ?>) - <?= h(mb_strimwidth($pr['deskripsi_kerusakan'], 0, 45, '...')) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field field-full">
          <label for="deskripsi_kerusakan">Deskripsi Kerusakan <span class="req">*</span></label>
          <textarea id="deskripsi_kerusakan" name="deskripsi_kerusakan" required placeholder="Jelaskan kondisi kerusakan fasilitas..."><?= h($form['deskripsi_kerusakan']) ?></textarea>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Simpan Laporan</button>
        <a class="btn btn-secondary" href="index.php">Batal</a>
      </div>
    </form>
  </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
