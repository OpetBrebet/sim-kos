<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
$pdo = get_db();

$statusFilter = $_GET['status'] ?? '';
$allowedStatus = ['Belum Dibayar', 'Sebagian', 'Lunas'];
if (!in_array($statusFilter, $allowedStatus, true)) {
    $statusFilter = '';
}
$periodeFilter = trim((string) ($_GET['periode'] ?? ''));

$sql = "
    SELECT
        t.id_sewa, t.periode_tagihan, t.jumlah_tagihan, t.tgl_jatuh_tempo, t.status_tagihan,
        sk.nomor_kamar, sk.status_kontrak,
        p.nama_lengkap,
        COALESCE(SUM(pb.jumlah_bayar) FILTER (WHERE pb.status_verifikasi = 'Terverifikasi'), 0) AS total_terverifikasi,
        COUNT(pb.no_urut_bayar) AS jumlah_bayar_record,
        COUNT(pb.no_urut_bayar) FILTER (WHERE pb.status_verifikasi = 'Menunggu Verifikasi') AS pending_verif
    FROM tagihan t
    JOIN sewa_kontrak sk ON t.id_sewa = sk.id_sewa
    JOIN penyewa p ON sk.id_penyewa = p.id_penyewa
    LEFT JOIN pembayaran pb ON t.id_sewa = pb.id_sewa AND t.periode_tagihan = pb.periode_tagihan
    WHERE 1=1
";
$params = [];
if ($statusFilter !== '') {
    $sql .= " AND t.status_tagihan = :status";
    $params[':status'] = $statusFilter;
}
if ($periodeFilter !== '') {
    $sql .= " AND t.periode_tagihan = :periode";
    $params[':periode'] = $periodeFilter;
}
$sql .= "
    GROUP BY t.id_sewa, t.periode_tagihan, t.jumlah_tagihan, t.tgl_jatuh_tempo, t.status_tagihan,
             sk.nomor_kamar, sk.status_kontrak, p.nama_lengkap
    ORDER BY t.periode_tagihan DESC, t.id_sewa ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tagihanList = $stmt->fetchAll();

$periodeOptions = $pdo->query('SELECT DISTINCT periode_tagihan FROM tagihan ORDER BY periode_tagihan DESC')->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Tagihan & Pembayaran';
$activeNav = 'tagihan';
$basePath = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1 class="page-title">Tagihan &amp; Pembayaran</h1>
  </div>
  <div class="head-actions">
    <a class="btn btn-primary" href="create.php">Terbitkan Tagihan</a>
  </div>
</div>

<div class="filter-bar">
  <div class="filter-pills" role="navigation" aria-label="Filter status tagihan">
    <a class="filter-pill<?= $statusFilter === '' ? ' is-active' : '' ?>" href="index.php<?= $periodeFilter !== '' ? '?periode=' . urlencode($periodeFilter) : '' ?>">Semua</a>
    <?php foreach ($allowedStatus as $st): ?>
      <a class="filter-pill<?= $statusFilter === $st ? ' is-active' : '' ?>" href="index.php?status=<?= urlencode($st) ?><?= $periodeFilter !== '' ? '&amp;periode=' . urlencode($periodeFilter) : '' ?>">
        <?= h($st) ?>
      </a>
    <?php endforeach; ?>
  </div>
  <form class="search-inline" method="get" action="index.php">
    <?php if ($statusFilter !== ''): ?>
      <input type="hidden" name="status" value="<?= h($statusFilter) ?>">
    <?php endif; ?>
    <select name="periode" aria-label="Filter periode tagihan" style="min-height:38px;padding:0.35rem 0.65rem;border:1px solid var(--input-border);border-radius:4px;font:inherit;background:#fff;">
      <option value="">Semua Periode</option>
      <?php foreach ($periodeOptions as $per): ?>
        <?php $per = trim((string) $per); ?>
        <option value="<?= h($per) ?>"<?= $periodeFilter === $per ? ' selected' : '' ?>><?= h($per) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-secondary btn-sm">Terapkan</button>
    <?php if ($periodeFilter !== ''): ?>
      <a class="btn btn-secondary btn-sm" href="index.php<?= $statusFilter !== '' ? '?status=' . urlencode($statusFilter) : '' ?>">Reset</a>
    <?php endif; ?>
  </form>
</div>

<section class="panel">
  <?php if (!$tagihanList): ?>
    <div class="empty-state">
      <p>Belum ada data tagihan untuk filter yang dipilih. Terbitkan tagihan bulanan baru berdasarkan kontrak sewa yang ada.</p>
      <a class="btn btn-primary btn-sm" href="create.php">Terbitkan Tagihan</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Periode</th>
            <th>ID Sewa</th>
            <th>Penyewa</th>
            <th>Kamar</th>
            <th>Tagihan</th>
            <th>Terverifikasi</th>
            <th>Sisa</th>
            <th>Menunggu Verif</th>
            <th>Jatuh Tempo</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($tagihanList as $t): ?>
            <?php
              $idSewa = trim($t['id_sewa']);
              $periode = trim($t['periode_tagihan']);
              $sisa = max(0, (float) $t['jumlah_tagihan'] - (float) $t['total_terverifikasi']);
            ?>
            <tr>
              <td class="num"><strong><?= h($periode) ?></strong></td>
              <td class="num"><?= h($idSewa) ?></td>
              <td><strong><?= h($t['nama_lengkap']) ?></strong></td>
              <td class="num"><?= h(trim($t['nomor_kamar'])) ?></td>
              <td class="num"><?= rupiah($t['jumlah_tagihan']) ?></td>
              <td class="num"><?= rupiah($t['total_terverifikasi']) ?></td>
              <td class="num"><?= rupiah($sisa) ?></td>
              <td class="num">
                <?php if ((int) $t['pending_verif'] > 0): ?>
                  <span class="badge badge-warn"><?= (int) $t['pending_verif'] ?></span>
                <?php else: ?>
                  0
                <?php endif; ?>
              </td>
              <td class="num"><?= tgl_id($t['tgl_jatuh_tempo']) ?></td>
              <td>
                <span class="badge <?= status_badge_class($t['status_tagihan']) ?>">
                  <?= h($t['status_tagihan']) ?>
                </span>
              </td>
              <td class="col-actions">
                <div class="action-group">
                  <a class="btn btn-primary btn-sm" href="bayar.php?id_sewa=<?= urlencode($idSewa) ?>&amp;periode=<?= urlencode($periode) ?>">
                    Pembayaran
                  </a>
                  <a class="btn btn-secondary btn-sm" href="edit.php?id_sewa=<?= urlencode($idSewa) ?>&amp;periode=<?= urlencode($periode) ?>">
                    Edit
                  </a>
                  <form class="inline-form" method="post" action="delete.php" data-confirm="Hapus tagihan <?= h($idSewa) ?> periode <?= h($periode) ?>?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_sewa" value="<?= h($idSewa) ?>">
                    <input type="hidden" name="periode_tagihan" value="<?= h($periode) ?>">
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

<?php require __DIR__ . '/../layout/footer.php'; ?>
