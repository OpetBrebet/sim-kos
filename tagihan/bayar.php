<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
$pdo = get_db();

$idSewa = trim((string) ($_GET['id_sewa'] ?? $_POST['id_sewa'] ?? ''));
$periode = trim((string) ($_GET['periode'] ?? $_POST['periode_tagihan'] ?? ''));

if ($idSewa === '' || $periode === '') {
    flash_set('error', 'Pilih tagihan terlebih dahulu untuk mengelola pembayaran.');
    redirect_to('index.php');
}

$stmtTagihan = $pdo->prepare('
    SELECT t.*, sk.nomor_kamar, p.nama_lengkap, p.no_hp
    FROM tagihan t
    JOIN sewa_kontrak sk ON t.id_sewa = sk.id_sewa
    JOIN penyewa p ON sk.id_penyewa = p.id_penyewa
    WHERE t.id_sewa = :id_sewa AND t.periode_tagihan = :periode
');
$stmtTagihan->execute([':id_sewa' => $idSewa, ':periode' => $periode]);
$tagihan = $stmtTagihan->fetch();

if (!$tagihan) {
    flash_set('error', 'Tagihan tidak ditemukan.');
    redirect_to('index.php');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Token keamanan tidak valid.';
    } else {
        $action = $_POST['action'] ?? '';
        try {
            if ($action === 'create_bayar') {
                $tglBayar = trim((string) ($_POST['tgl_bayar'] ?? ''));
                $jumlah = trim((string) ($_POST['jumlah_bayar'] ?? ''));
                $metode = trim((string) ($_POST['metode_pembayaran'] ?? 'Transfer'));
                $bukti = trim((string) ($_POST['bukti_pembayaran'] ?? ''));
                $statusVerif = trim((string) ($_POST['status_verifikasi'] ?? 'Menunggu Verifikasi'));
                $tglVerif = trim((string) ($_POST['tgl_verifikasi'] ?? ''));

                if ($tglBayar === '' || !is_numeric($jumlah) || (float) $jumlah <= 0 || $bukti === '') {
                    $error = 'Tanggal bayar, jumlah bayar (> 0), dan nama/referensi bukti pembayaran wajib diisi.';
                } else {
                    // Patuhi constraint chk_bayar_tgl_verifikasi
                    $tglVerifParam = $statusVerif === 'Menunggu Verifikasi'
                        ? null
                        : ($tglVerif !== '' ? $tglVerif : date('Y-m-d'));

                    $pdo->beginTransaction();
                    $stmtNext = $pdo->prepare('
                        SELECT COALESCE(MAX(no_urut_bayar), 0) + 1
                        FROM pembayaran
                        WHERE id_sewa = :id_sewa AND periode_tagihan = :periode
                    ');
                    $stmtNext->execute([':id_sewa' => $idSewa, ':periode' => $periode]);
                    $nextUrut = (int) $stmtNext->fetchColumn();

                    $ins = $pdo->prepare('
                        INSERT INTO pembayaran
                            (id_sewa, periode_tagihan, no_urut_bayar, tgl_bayar, jumlah_bayar, metode_pembayaran, bukti_pembayaran, status_verifikasi, tgl_verifikasi)
                        VALUES
                            (:id_sewa, :periode, :urut, :tgl_bayar, :jumlah, :metode, :bukti, :status, :tgl_verif)
                    ');
                    $ins->execute([
                        ':id_sewa' => $idSewa,
                        ':periode' => $periode,
                        ':urut' => $nextUrut,
                        ':tgl_bayar' => $tglBayar,
                        ':jumlah' => (float) $jumlah,
                        ':metode' => $metode,
                        ':bukti' => $bukti,
                        ':status' => $statusVerif,
                        ':tgl_verif' => $tglVerifParam,
                    ]);

                    sync_tagihan_status($pdo, $idSewa, $periode);
                    $pdo->commit();

                    flash_set('success', 'Pembayaran ke-' . $nextUrut . ' berhasil dicatat dan status tagihan diselaraskan.');
                    redirect_to('bayar.php?id_sewa=' . urlencode($idSewa) . '&periode=' . urlencode($periode));
                }
            } elseif ($action === 'verify_bayar') {
                $urut = (int) ($_POST['no_urut_bayar'] ?? 0);
                $newStatus = trim((string) ($_POST['status_verifikasi'] ?? ''));
                if ($urut <= 0 || !in_array($newStatus, ['Menunggu Verifikasi', 'Terverifikasi', 'Ditolak'], true)) {
                    $error = 'Data verifikasi pembayaran tidak valid.';
                } else {
                    $tglVerifParam = $newStatus === 'Menunggu Verifikasi' ? null : date('Y-m-d');
                    $pdo->beginTransaction();
                    $upd = $pdo->prepare('
                        UPDATE pembayaran
                        SET status_verifikasi = :status, tgl_verifikasi = :tgl_verif
                        WHERE id_sewa = :id_sewa AND periode_tagihan = :periode AND no_urut_bayar = :urut
                    ');
                    $upd->execute([
                        ':status' => $newStatus,
                        ':tgl_verif' => $tglVerifParam,
                        ':id_sewa' => $idSewa,
                        ':periode' => $periode,
                        ':urut' => $urut,
                    ]);
                    sync_tagihan_status($pdo, $idSewa, $periode);
                    $pdo->commit();

                    flash_set('success', 'Status pembayaran ke-' . $urut . ' diubah menjadi "' . $newStatus . '" dan status tagihan otomatis diperbarui.');
                    redirect_to('bayar.php?id_sewa=' . urlencode($idSewa) . '&periode=' . urlencode($periode));
                }
            } elseif ($action === 'delete_bayar') {
                $urut = (int) ($_POST['no_urut_bayar'] ?? 0);
                $pdo->beginTransaction();
                $del = $pdo->prepare('
                    DELETE FROM pembayaran
                    WHERE id_sewa = :id_sewa AND periode_tagihan = :periode AND no_urut_bayar = :urut
                ');
                $del->execute([':id_sewa' => $idSewa, ':periode' => $periode, ':urut' => $urut]);
                sync_tagihan_status($pdo, $idSewa, $periode);
                $pdo->commit();

                flash_set('success', 'Catatan pembayaran ke-' . $urut . ' berhasil dihapus dan status tagihan diselaraskan.');
                redirect_to('bayar.php?id_sewa=' . urlencode($idSewa) . '&periode=' . urlencode($periode));
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = pg_friendly_error($e);
        }
    }
}

$stmtList = $pdo->prepare('
    SELECT * FROM pembayaran
    WHERE id_sewa = :id_sewa AND periode_tagihan = :periode
    ORDER BY no_urut_bayar ASC
');
$stmtList->execute([':id_sewa' => $idSewa, ':periode' => $periode]);
$payments = $stmtList->fetchAll();

$totalTerverifikasi = 0.0;
foreach ($payments as $pay) {
    if ($pay['status_verifikasi'] === 'Terverifikasi') {
        $totalTerverifikasi += (float) $pay['jumlah_bayar'];
    }
}
$sisaTagihan = max(0.0, (float) $tagihan['jumlah_tagihan'] - $totalTerverifikasi);

$pageTitle = 'Pembayaran Tagihan ' . $idSewa . ' (' . $periode . ')';
$activeNav = 'tagihan';
$basePath = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1 class="page-title">Pembayaran &amp; Verifikasi | <?= h($idSewa) ?> (<?= h($periode) ?>)</h1>
    <p class="page-desc">
      Penyewa: <strong><?= h($tagihan['nama_lengkap']) ?></strong> (Kamar <?= h(trim($tagihan['nomor_kamar'])) ?>, HP: <?= h($tagihan['no_hp']) ?>).
      Status tagihan akan diperbarui otomatis setelah pembayaran diverifikasi.
    </p>
  </div>
  <div class="head-actions">
    <a class="btn btn-secondary" href="index.php">Kembali ke Daftar Tagihan</a>
  </div>
</div>

<?php if ($error): ?>
  <div class="alert alert-error" role="alert"><?= h($error) ?></div>
<?php endif; ?>

<section class="summary-strip" aria-label="Ringkasan tagihan">
  <div class="metric-box">
    <div class="metric-label">Jumlah Tagihan</div>
    <div class="metric-value"><?= rupiah($tagihan['jumlah_tagihan']) ?></div>
    <div class="metric-note">Jatuh tempo: <?= tgl_id($tagihan['tgl_jatuh_tempo']) ?></div>
  </div>
  <div class="metric-box">
    <div class="metric-label">Total Terverifikasi</div>
    <div class="metric-value"><?= rupiah($totalTerverifikasi) ?></div>
    <div class="metric-note"><?= count($payments) ?> riwayat transaksi pembayaran</div>
  </div>
  <div class="metric-box">
    <div class="metric-label">Sisa Tagihan</div>
    <div class="metric-value"><?= rupiah($sisaTagihan) ?></div>
    <div class="metric-note">
      Status: <span class="badge <?= status_badge_class($tagihan['status_tagihan']) ?>"><?= h($tagihan['status_tagihan']) ?></span>
    </div>
  </div>
</section>

<section class="panel">
  <div class="panel-head">
    <h2 class="panel-title">Riwayat Pembayaran</h2>
  </div>
  <?php if (!$payments): ?>
    <div class="empty-state">
      <p>Belum ada pembayaran yang tercatat untuk tagihan ini. Catat pembayaran baru menggunakan formulir di bawah.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Urut</th>
            <th>Tgl Bayar</th>
            <th>Metode</th>
            <th>Nominal</th>
            <th>Bukti</th>
            <th>Status</th>
            <th>Tgl Verifikasi</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($payments as $pb): ?>
            <tr>
              <td class="num"><strong>#<?= (int) $pb['no_urut_bayar'] ?></strong></td>
              <td class="num"><?= tgl_id($pb['tgl_bayar']) ?></td>
              <td><?= h($pb['metode_pembayaran']) ?></td>
              <td class="num"><strong><?= rupiah($pb['jumlah_bayar']) ?></strong></td>
              <td><?= h($pb['bukti_pembayaran']) ?></td>
              <td>
                <span class="badge <?= status_badge_class($pb['status_verifikasi']) ?>">
                  <?= h($pb['status_verifikasi']) ?>
                </span>
              </td>
              <td class="num"><?= $pb['tgl_verifikasi'] ? tgl_id($pb['tgl_verifikasi']) : '-' ?></td>
              <td class="col-actions">
                <div class="action-group">
                  <?php if ($pb['status_verifikasi'] !== 'Terverifikasi'): ?>
                    <form class="inline-form" method="post" action="bayar.php?id_sewa=<?= urlencode($idSewa) ?>&amp;periode=<?= urlencode($periode) ?>">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="verify_bayar">
                      <input type="hidden" name="id_sewa" value="<?= h($idSewa) ?>">
                      <input type="hidden" name="periode_tagihan" value="<?= h($periode) ?>">
                      <input type="hidden" name="no_urut_bayar" value="<?= (int) $pb['no_urut_bayar'] ?>">
                      <input type="hidden" name="status_verifikasi" value="Terverifikasi">
                      <button type="submit" class="btn btn-ok btn-sm">Verifikasi</button>
                    </form>
                  <?php endif; ?>

                  <?php if ($pb['status_verifikasi'] !== 'Ditolak'): ?>
                    <form class="inline-form" method="post" action="bayar.php?id_sewa=<?= urlencode($idSewa) ?>&amp;periode=<?= urlencode($periode) ?>">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="verify_bayar">
                      <input type="hidden" name="id_sewa" value="<?= h($idSewa) ?>">
                      <input type="hidden" name="periode_tagihan" value="<?= h($periode) ?>">
                      <input type="hidden" name="no_urut_bayar" value="<?= (int) $pb['no_urut_bayar'] ?>">
                      <input type="hidden" name="status_verifikasi" value="Ditolak">
                      <button type="submit" class="btn btn-secondary btn-sm">Tolak</button>
                    </form>
                  <?php endif; ?>

                  <form class="inline-form" method="post" action="bayar.php?id_sewa=<?= urlencode($idSewa) ?>&amp;periode=<?= urlencode($periode) ?>" data-confirm="Hapus catatan pembayaran #<?= (int) $pb['no_urut_bayar'] ?>?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_bayar">
                    <input type="hidden" name="id_sewa" value="<?= h($idSewa) ?>">
                    <input type="hidden" name="periode_tagihan" value="<?= h($periode) ?>">
                    <input type="hidden" name="no_urut_bayar" value="<?= (int) $pb['no_urut_bayar'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<section class="panel">
  <div class="panel-head">
    <h2 class="panel-title">Catat Pembayaran Baru</h2>
  </div>
  <div class="panel-body">
    <form method="post" action="bayar.php?id_sewa=<?= urlencode($idSewa) ?>&amp;periode=<?= urlencode($periode) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_bayar">
      <input type="hidden" name="id_sewa" value="<?= h($idSewa) ?>">
      <input type="hidden" name="periode_tagihan" value="<?= h($periode) ?>">

      <div class="form-grid">
        <div class="field">
          <label for="tgl_bayar">Tanggal Bayar <span class="req">*</span></label>
          <input id="tgl_bayar" name="tgl_bayar" type="date" required value="<?= h(date('Y-m-d')) ?>">
        </div>

        <div class="field">
          <label for="jumlah_bayar">Jumlah Bayar (Rp) <span class="req">*</span></label>
          <input id="jumlah_bayar" name="jumlah_bayar" type="number" step="any" min="1" required value="<?= h((string) ($sisaTagihan > 0 ? $sisaTagihan : (float) $tagihan['jumlah_tagihan'])) ?>">
        </div>

        <div class="field">
          <label for="metode_pembayaran">Metode Pembayaran <span class="req">*</span></label>
          <select id="metode_pembayaran" name="metode_pembayaran" required>
            <option value="Transfer">Transfer</option>
            <option value="Tunai">Tunai</option>
            <option value="E-Wallet">E-Wallet</option>
          </select>
        </div>

        <div class="field">
          <label for="bukti_pembayaran">Referensi / File Bukti <span class="req">*</span></label>
          <input id="bukti_pembayaran" name="bukti_pembayaran" type="text" maxlength="255" required placeholder="Contoh: bukti_transfer_okt.jpg">
        </div>

        <div class="field">
          <label for="status_verifikasi">Status Verifikasi <span class="req">*</span></label>
          <select id="status_verifikasi" name="status_verifikasi" data-status-verif required>
            <option value="Menunggu Verifikasi">Menunggu Verifikasi</option>
            <option value="Terverifikasi">Terverifikasi</option>
            <option value="Ditolak">Ditolak</option>
          </select>
        </div>

        <div class="field">
          <label for="tgl_verifikasi">Tanggal Verifikasi</label>
          <input id="tgl_verifikasi" name="tgl_verifikasi" type="date" data-tgl-verif>
          <span class="field-hint">Otomatis kosong saat status Menunggu Verifikasi.</span>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Simpan Pembayaran</button>
      </div>
    </form>
  </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
