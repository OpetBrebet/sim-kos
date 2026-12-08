<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
$pdo = get_db();

$idSewa = trim((string) ($_GET['id_sewa'] ?? $_POST['id_sewa'] ?? ''));
$periode = trim((string) ($_GET['periode'] ?? $_POST['periode_tagihan'] ?? ''));

if ($idSewa === '' || $periode === '') {
    flash_set('error', 'Parameter tagihan tidak lengkap.');
    redirect_to('index.php');
}

$stmt = $pdo->prepare('
    SELECT t.*, sk.nomor_kamar, p.nama_lengkap
    FROM tagihan t
    JOIN sewa_kontrak sk ON t.id_sewa = sk.id_sewa
    JOIN penyewa p ON sk.id_penyewa = p.id_penyewa
    WHERE t.id_sewa = :id_sewa AND t.periode_tagihan = :periode
');
$stmt->execute([':id_sewa' => $idSewa, ':periode' => $periode]);
$tagihan = $stmt->fetch();

if (!$tagihan) {
    flash_set('error', 'Tagihan tidak ditemukan.');
    redirect_to('index.php');
}

$error = null;
$form = [
    'jumlah_tagihan' => (string) (float) $tagihan['jumlah_tagihan'],
    'tgl_jatuh_tempo' => (string) $tagihan['tgl_jatuh_tempo'],
    'status_tagihan' => (string) $tagihan['status_tagihan'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Token keamanan tidak valid.';
    } else {
        $form['jumlah_tagihan'] = trim((string) ($_POST['jumlah_tagihan'] ?? ''));
        $form['tgl_jatuh_tempo'] = trim((string) ($_POST['tgl_jatuh_tempo'] ?? ''));
        $form['status_tagihan'] = trim((string) ($_POST['status_tagihan'] ?? ''));

        if (!is_numeric($form['jumlah_tagihan']) || (float) $form['jumlah_tagihan'] <= 0) {
            $error = 'Jumlah tagihan wajib lebih besar dari 0.';
        } elseif ($form['tgl_jatuh_tempo'] === '') {
            $error = 'Tanggal jatuh tempo wajib diisi.';
        } else {
            try {
                $upd = $pdo->prepare('
                    UPDATE tagihan
                    SET jumlah_tagihan = :jumlah, tgl_jatuh_tempo = :jt, status_tagihan = :status
                    WHERE id_sewa = :id_sewa AND periode_tagihan = :periode
                ');
                $upd->execute([
                    ':jumlah' => (float) $form['jumlah_tagihan'],
                    ':jt' => $form['tgl_jatuh_tempo'],
                    ':status' => $form['status_tagihan'],
                    ':id_sewa' => $idSewa,
                    ':periode' => $periode,
                ]);
                flash_set('success', 'Tagihan ' . $idSewa . ' periode ' . $periode . ' berhasil diperbarui.');
                redirect_to('index.php');
            } catch (PDOException $e) {
                $error = pg_friendly_error($e);
            }
        }
    }
}

$pageTitle = 'Edit Tagihan ' . $idSewa . ' (' . $periode . ')';
$activeNav = 'tagihan';
$basePath = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1 class="page-title">Edit Tagihan <?= h($idSewa) ?> (<?= h($periode) ?>)</h1>
  </div>
  <div class="head-actions">
    <a class="btn btn-secondary" href="bayar.php?id_sewa=<?= urlencode($idSewa) ?>&amp;periode=<?= urlencode($periode) ?>">Kelola Pembayaran</a>
    <a class="btn btn-secondary" href="index.php">Kembali</a>
  </div>
</div>

<?php if ($error): ?>
  <div class="alert alert-error" role="alert"><?= h($error) ?></div>
<?php endif; ?>

<section class="panel">
  <div class="panel-body">
    <form method="post" action="edit.php?id_sewa=<?= urlencode($idSewa) ?>&amp;periode=<?= urlencode($periode) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="id_sewa" value="<?= h($idSewa) ?>">
      <input type="hidden" name="periode_tagihan" value="<?= h($periode) ?>">

      <div class="form-grid">
        <div class="field">
          <label for="penyewa_ro">Penyewa</label>
          <input id="penyewa_ro" type="text" value="<?= h($tagihan['nama_lengkap']) ?> (Kamar <?= h(trim($tagihan['nomor_kamar'])) ?>)" readonly>
        </div>

        <div class="field">
          <label for="id_sewa_ro">ID Sewa</label>
          <input id="id_sewa_ro" type="text" value="<?= h($idSewa) ?>" readonly>
        </div>

        <div class="field">
          <label for="periode_ro">Periode Tagihan</label>
          <input id="periode_ro" type="text" value="<?= h($periode) ?>" readonly>
        </div>

        <div class="field">
          <label for="jumlah_tagihan">Jumlah Tagihan (Rp) <span class="req">*</span></label>
          <input id="jumlah_tagihan" name="jumlah_tagihan" type="number" step="any" min="1" required value="<?= h($form['jumlah_tagihan']) ?>">
        </div>

        <div class="field">
          <label for="tgl_jatuh_tempo">Tanggal Jatuh Tempo <span class="req">*</span></label>
          <input id="tgl_jatuh_tempo" name="tgl_jatuh_tempo" type="date" required value="<?= h($form['tgl_jatuh_tempo']) ?>">
        </div>

        <div class="field">
          <label for="status_tagihan">Status Tagihan <span class="req">*</span></label>
          <select id="status_tagihan" name="status_tagihan" required>
            <?php foreach (['Belum Dibayar', 'Sebagian', 'Lunas'] as $st): ?>
              <option value="<?= h($st) ?>"<?= $form['status_tagihan'] === $st ? ' selected' : '' ?>><?= h($st) ?></option>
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

<?php require __DIR__ . '/../layout/footer.php'; ?>
