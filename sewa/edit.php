<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
$pdo = get_db();

$id = trim((string) ($_GET['id'] ?? $_POST['id_sewa'] ?? ''));
if ($id === '') {
    flash_set('error', 'ID sewa tidak ditemukan.');
    redirect_to('index.php');
}

$stmt = $pdo->prepare('SELECT * FROM sewa_kontrak WHERE id_sewa = :id');
$stmt->execute([':id' => $id]);
$sewa = $stmt->fetch();

if (!$sewa) {
    flash_set('error', 'Kontrak sewa ' . $id . ' tidak ditemukan.');
    redirect_to('index.php');
}

$penyewaOptions = $pdo->query('SELECT id_penyewa, nama_lengkap, jenis_penyewa FROM penyewa ORDER BY id_penyewa')->fetchAll();
$kamarOptions = $pdo->query('SELECT nomor_kamar, tipe_kamar, harga_bulanan, status_kamar FROM kamar ORDER BY nomor_kamar')->fetchAll();

$error = null;
$form = [
    'id_penyewa' => trim((string) $sewa['id_penyewa']),
    'nomor_kamar' => trim((string) $sewa['nomor_kamar']),
    'tgl_mulai' => (string) $sewa['tgl_mulai'],
    'tgl_selesai' => (string) $sewa['tgl_selesai'],
    'harga_sewa' => (string) (float) $sewa['harga_sewa'],
    'nominal_deposit' => (string) (float) $sewa['nominal_deposit'],
    'status_kontrak' => (string) $sewa['status_kontrak'],
    'sync_kamar' => '0',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Token keamanan tidak valid.';
    } else {
        $form['id_penyewa'] = trim((string) ($_POST['id_penyewa'] ?? ''));
        $form['nomor_kamar'] = trim((string) ($_POST['nomor_kamar'] ?? ''));
        $form['tgl_mulai'] = trim((string) ($_POST['tgl_mulai'] ?? ''));
        $form['tgl_selesai'] = trim((string) ($_POST['tgl_selesai'] ?? ''));
        $form['harga_sewa'] = trim((string) ($_POST['harga_sewa'] ?? ''));
        $form['nominal_deposit'] = trim((string) ($_POST['nominal_deposit'] ?? '0'));
        $form['status_kontrak'] = trim((string) ($_POST['status_kontrak'] ?? 'Aktif'));
        $form['sync_kamar'] = isset($_POST['sync_kamar']) ? '1' : '0';

        if ($form['tgl_selesai'] <= $form['tgl_mulai']) {
            $error = 'Tanggal selesai harus lebih besar daripada tanggal mulai.';
        } elseif (!is_numeric($form['harga_sewa']) || (float) $form['harga_sewa'] <= 0) {
            $error = 'Harga sewa harus lebih besar dari 0.';
        } elseif (!is_numeric($form['nominal_deposit']) || (float) $form['nominal_deposit'] < 0) {
            $error = 'Nominal deposit tidak boleh negatif.';
        } else {
            try {
                $pdo->beginTransaction();

                $upd = $pdo->prepare('
                    UPDATE sewa_kontrak
                    SET id_penyewa = :id_penyewa,
                        nomor_kamar = :nomor_kamar,
                        tgl_mulai = :tgl_mulai,
                        tgl_selesai = :tgl_selesai,
                        harga_sewa = :harga_sewa,
                        nominal_deposit = :deposit,
                        status_kontrak = :status
                    WHERE id_sewa = :id
                ');
                $upd->execute([
                    ':id_penyewa' => $form['id_penyewa'],
                    ':nomor_kamar' => $form['nomor_kamar'],
                    ':tgl_mulai' => $form['tgl_mulai'],
                    ':tgl_selesai' => $form['tgl_selesai'],
                    ':harga_sewa' => (float) $form['harga_sewa'],
                    ':deposit' => (float) $form['nominal_deposit'],
                    ':status' => $form['status_kontrak'],
                    ':id' => $id,
                ]);

                if ($form['sync_kamar'] === '1') {
                    $newStatusKamar = $form['status_kontrak'] === 'Aktif' ? 'Terisi' : 'Tersedia';
                    $pdo->prepare('UPDATE kamar SET status_kamar = :st WHERE nomor_kamar = :kamar')
                        ->execute([':st' => $newStatusKamar, ':kamar' => $form['nomor_kamar']]);
                }

                $pdo->commit();
                flash_set('success', 'Kontrak sewa ' . $id . ' berhasil diperbarui.');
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

$pageTitle = 'Edit Kontrak ' . $id;
$activeNav = 'sewa';
$basePath = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1 class="page-title">Edit Kontrak Sewa <?= h($id) ?></h1>
    <p class="page-desc">Ubah periode, harga, deposit, atau status kontrak sewa.</p>
  </div>
  <div class="head-actions">
    <a class="btn btn-secondary" href="index.php">Kembali ke Daftar Kontrak</a>
  </div>
</div>

<?php if ($error): ?>
  <div class="alert alert-error" role="alert"><?= h($error) ?></div>
<?php endif; ?>

<section class="panel">
  <div class="panel-body">
    <form method="post" action="edit.php?id=<?= urlencode($id) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="id_sewa" value="<?= h($id) ?>">

      <div class="form-grid">
        <div class="field">
          <label for="id_ro">ID Sewa</label>
          <input id="id_ro" type="text" value="<?= h($id) ?>" readonly>
        </div>

        <div class="field">
          <label for="status_kontrak">Status Kontrak <span class="req">*</span></label>
          <select id="status_kontrak" name="status_kontrak" required>
            <?php foreach (['Aktif', 'Selesai', 'Dibatalkan'] as $st): ?>
              <option value="<?= h($st) ?>"<?= $form['status_kontrak'] === $st ? ' selected' : '' ?>><?= h($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="id_penyewa">Penyewa <span class="req">*</span></label>
          <select id="id_penyewa" name="id_penyewa" required>
            <?php foreach ($penyewaOptions as $po): ?>
              <?php $pid = trim($po['id_penyewa']); ?>
              <option value="<?= h($pid) ?>"<?= $form['id_penyewa'] === $pid ? ' selected' : '' ?>>
                <?= h($pid) ?> - <?= h($po['nama_lengkap']) ?> (<?= h($po['jenis_penyewa']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="nomor_kamar">Kamar <span class="req">*</span></label>
          <select id="nomor_kamar" name="nomor_kamar" required>
            <?php foreach ($kamarOptions as $ko): ?>
              <?php $kid = trim($ko['nomor_kamar']); ?>
              <option value="<?= h($kid) ?>"<?= $form['nomor_kamar'] === $kid ? ' selected' : '' ?>>
                <?= h($kid) ?> - <?= h($ko['tipe_kamar']) ?> (<?= h($ko['status_kamar']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="tgl_mulai">Tanggal Mulai <span class="req">*</span></label>
          <input id="tgl_mulai" name="tgl_mulai" type="date" required value="<?= h($form['tgl_mulai']) ?>">
        </div>

        <div class="field">
          <label for="tgl_selesai">Tanggal Selesai <span class="req">*</span></label>
          <input id="tgl_selesai" name="tgl_selesai" type="date" required value="<?= h($form['tgl_selesai']) ?>">
        </div>

        <div class="field">
          <label for="harga_sewa">Harga Sewa Bulanan (Rp) <span class="req">*</span></label>
          <input id="harga_sewa" name="harga_sewa" type="number" step="any" min="1" required value="<?= h($form['harga_sewa']) ?>">
        </div>

        <div class="field">
          <label for="nominal_deposit">Nominal Deposit (Rp) <span class="req">*</span></label>
          <input id="nominal_deposit" name="nominal_deposit" type="number" step="any" min="0" required value="<?= h($form['nominal_deposit']) ?>">
        </div>

        <div class="field field-full">
          <label class="check-row">
            <input type="checkbox" name="sync_kamar" value="1"<?= $form['sync_kamar'] === '1' ? ' checked' : '' ?>>
            <span>Selaraskan status kamar otomatis (Terisi jika Aktif, Tersedia jika Selesai/Dibatalkan)</span>
          </label>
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
