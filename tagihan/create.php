<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
$pdo = get_db();

$sewaOptions = $pdo->query("
    SELECT sk.id_sewa, sk.nomor_kamar, sk.harga_sewa, sk.status_kontrak, p.nama_lengkap
    FROM sewa_kontrak sk
    JOIN penyewa p ON sk.id_penyewa = p.id_penyewa
    ORDER BY sk.status_kontrak ASC, sk.id_sewa ASC
")->fetchAll();

$preSewa = trim((string) ($_GET['id_sewa'] ?? ''));
$defaultNominal = '';
foreach ($sewaOptions as $so) {
    if (trim($so['id_sewa']) === $preSewa) {
        $defaultNominal = (string) (float) $so['harga_sewa'];
        break;
    }
}

$error = null;
$form = [
    'id_sewa' => $preSewa,
    'periode_tagihan' => date('Y-m'),
    'jumlah_tagihan' => $defaultNominal,
    'tgl_jatuh_tempo' => date('Y-m-10'),
    'status_tagihan' => 'Belum Dibayar',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Token keamanan tidak valid.';
    } else {
        foreach ($form as $k => $_) {
            $form[$k] = trim((string) ($_POST[$k] ?? ''));
        }

        if ($form['id_sewa'] === '') {
            $error = 'Kontrak sewa wajib dipilih.';
        } elseif (!preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])$/', $form['periode_tagihan'])) {
            $error = 'Format periode tagihan harus YYYY-MM, misalnya 2026-10.';
        } elseif (!is_numeric($form['jumlah_tagihan']) || (float) $form['jumlah_tagihan'] <= 0) {
            $error = 'Jumlah tagihan wajib lebih besar dari 0.';
        } elseif ($form['tgl_jatuh_tempo'] === '') {
            $error = 'Tanggal jatuh tempo wajib diisi.';
        } else {
            try {
                $stmt = $pdo->prepare('
                    INSERT INTO tagihan (id_sewa, periode_tagihan, jumlah_tagihan, tgl_jatuh_tempo, status_tagihan)
                    VALUES (:id_sewa, :periode, :jumlah, :jatuh_tempo, :status)
                ');
                $stmt->execute([
                    ':id_sewa' => $form['id_sewa'],
                    ':periode' => $form['periode_tagihan'],
                    ':jumlah' => (float) $form['jumlah_tagihan'],
                    ':jatuh_tempo' => $form['tgl_jatuh_tempo'],
                    ':status' => $form['status_tagihan'],
                ]);
                flash_set('success', 'Tagihan kontrak ' . $form['id_sewa'] . ' periode ' . $form['periode_tagihan'] . ' berhasil diterbitkan.');
                redirect_to('index.php');
            } catch (PDOException $e) {
                $error = pg_friendly_error($e);
            }
        }
    }
}

$pageTitle = 'Terbitkan Tagihan';
$activeNav = 'tagihan';
$basePath = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1 class="page-title">Terbitkan Tagihan</h1>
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
        <div class="field field-full">
          <label for="id_sewa">Kontrak Sewa <span class="req">*</span></label>
          <select id="id_sewa" name="id_sewa" data-sewa-harga required>
            <option value="">-- Pilih kontrak sewa --</option>
            <?php foreach ($sewaOptions as $so): ?>
              <?php $sid = trim($so['id_sewa']); ?>
              <option value="<?= h($sid) ?>" data-harga="<?= h((string) (float) $so['harga_sewa']) ?>"<?= $form['id_sewa'] === $sid ? ' selected' : '' ?>>
                <?= h($sid) ?> - <?= h($so['nama_lengkap']) ?> (Kamar <?= h(trim($so['nomor_kamar'])) ?>, <?= rupiah($so['harga_sewa']) ?>, <?= h($so['status_kontrak']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="periode_tagihan">Periode Tagihan (YYYY-MM) <span class="req">*</span></label>
          <input id="periode_tagihan" name="periode_tagihan" type="text" maxlength="7" pattern="[0-9]{4}-(0[1-9]|1[0-2])" required placeholder="Contoh: 2026-10" value="<?= h($form['periode_tagihan']) ?>">
          <span class="field-hint">Format Tahun-Bulan, misalnya 2026-10.</span>
        </div>

        <div class="field">
          <label for="jumlah_tagihan">Jumlah Tagihan (Rp) <span class="req">*</span></label>
          <input id="jumlah_tagihan" name="jumlah_tagihan" type="number" step="any" min="1" data-target-tagihan required value="<?= h($form['jumlah_tagihan']) ?>">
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
        <button type="submit" class="btn btn-primary">Simpan Tagihan</button>
        <a class="btn btn-secondary" href="index.php">Batal</a>
      </div>
    </form>
  </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
