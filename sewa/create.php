<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
$pdo = get_db();

$penyewaOptions = $pdo->query('SELECT id_penyewa, nama_lengkap, jenis_penyewa FROM penyewa ORDER BY id_penyewa')->fetchAll();
$kamarOptions = $pdo->query('SELECT nomor_kamar, tipe_kamar, harga_bulanan, status_kamar FROM kamar ORDER BY nomor_kamar')->fetchAll();

$preKamar = trim((string) ($_GET['kamar'] ?? ''));
$defaultHarga = '';
foreach ($kamarOptions as $ko) {
    if (trim($ko['nomor_kamar']) === $preKamar) {
        $defaultHarga = (string) (float) $ko['harga_bulanan'];
        break;
    }
}

$error = null;
$form = [
    'id_penyewa' => '',
    'nomor_kamar' => $preKamar,
    'tgl_mulai' => date('Y-m-d'),
    'tgl_selesai' => date('Y-m-d', strtotime('+6 months')),
    'harga_sewa' => $defaultHarga,
    'nominal_deposit' => '500000',
    'status_kontrak' => 'Aktif',
    'auto_terisi' => '1',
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
        $form['auto_terisi'] = isset($_POST['auto_terisi']) ? '1' : '0';

        if ($form['id_penyewa'] === '' || $form['nomor_kamar'] === '') {
            $error = 'Penyewa dan kamar wajib dipilih.';
        } elseif ($form['tgl_mulai'] === '' || $form['tgl_selesai'] === '' || $form['tgl_selesai'] <= $form['tgl_mulai']) {
            $error = 'Tanggal selesai kontrak harus lebih besar daripada tanggal mulai.';
        } elseif (!is_numeric($form['harga_sewa']) || (float) $form['harga_sewa'] <= 0) {
            $error = 'Harga sewa harus berupa angka lebih dari 0.';
        } elseif (!is_numeric($form['nominal_deposit']) || (float) $form['nominal_deposit'] < 0) {
            $error = 'Nominal deposit tidak boleh bernilai negatif.';
        } else {
            try {
                $pdo->beginTransaction();
                $newId = next_code($pdo, 'sewa_kontrak', 'id_sewa', 'S', 3);

                $stmt = $pdo->prepare('
                    INSERT INTO sewa_kontrak
                        (id_sewa, id_penyewa, nomor_kamar, tgl_mulai, tgl_selesai, harga_sewa, nominal_deposit, status_kontrak)
                    VALUES
                        (:id_sewa, :id_penyewa, :nomor_kamar, :tgl_mulai, :tgl_selesai, :harga_sewa, :deposit, :status)
                ');
                $stmt->execute([
                    ':id_sewa' => $newId,
                    ':id_penyewa' => $form['id_penyewa'],
                    ':nomor_kamar' => $form['nomor_kamar'],
                    ':tgl_mulai' => $form['tgl_mulai'],
                    ':tgl_selesai' => $form['tgl_selesai'],
                    ':harga_sewa' => (float) $form['harga_sewa'],
                    ':deposit' => (float) $form['nominal_deposit'],
                    ':status' => $form['status_kontrak'],
                ]);

                if ($form['auto_terisi'] === '1' && $form['status_kontrak'] === 'Aktif') {
                    $pdo->prepare("UPDATE kamar SET status_kamar = 'Terisi' WHERE nomor_kamar = :kamar")
                        ->execute([':kamar' => $form['nomor_kamar']]);
                }

                $pdo->commit();
                flash_set('success', 'Kontrak sewa ' . $newId . ' berhasil dibuat.');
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

$pageTitle = 'Buat Kontrak Sewa';
$activeNav = 'sewa';
$basePath = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1 class="page-title">Buat Kontrak Sewa</h1>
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
          <label for="id_penyewa">Penyewa <span class="req">*</span></label>
          <select id="id_penyewa" name="id_penyewa" required>
            <option value="">-- Pilih penyewa --</option>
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
          <select id="nomor_kamar" name="nomor_kamar" data-kamar-harga required>
            <option value="">-- Pilih kamar --</option>
            <?php foreach ($kamarOptions as $ko): ?>
              <?php $kid = trim($ko['nomor_kamar']); ?>
              <option value="<?= h($kid) ?>" data-harga="<?= h((string) (float) $ko['harga_bulanan']) ?>"<?= $form['nomor_kamar'] === $kid ? ' selected' : '' ?>>
                <?= h($kid) ?> - <?= h($ko['tipe_kamar']) ?> | <?= rupiah($ko['harga_bulanan']) ?> (<?= h($ko['status_kamar']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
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
          <label for="tgl_mulai">Tanggal Mulai <span class="req">*</span></label>
          <input id="tgl_mulai" name="tgl_mulai" type="date" required value="<?= h($form['tgl_mulai']) ?>">
        </div>

        <div class="field">
          <label for="tgl_selesai">Tanggal Selesai <span class="req">*</span></label>
          <input id="tgl_selesai" name="tgl_selesai" type="date" required value="<?= h($form['tgl_selesai']) ?>">
        </div>

        <div class="field">
          <label for="harga_sewa">Harga Sewa Bulanan (Rp) <span class="req">*</span></label>
          <input id="harga_sewa" name="harga_sewa" type="number" step="any" min="1" data-target-harga required value="<?= h($form['harga_sewa']) ?>">
        </div>

        <div class="field">
          <label for="nominal_deposit">Nominal Deposit (Rp) <span class="req">*</span></label>
          <input id="nominal_deposit" name="nominal_deposit" type="number" step="any" min="0" required value="<?= h($form['nominal_deposit']) ?>">
        </div>

        <div class="field field-full">
          <label class="check-row">
            <input type="checkbox" name="auto_terisi" value="1"<?= $form['auto_terisi'] === '1' ? ' checked' : '' ?>>
            <span>Otomatis ubah status kamar menjadi <strong>Terisi</strong> bila status kontrak Aktif</span>
          </label>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Simpan Kontrak Sewa</button>
        <a class="btn btn-secondary" href="index.php">Batal</a>
      </div>
    </form>
  </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
