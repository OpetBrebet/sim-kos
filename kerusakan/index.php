<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
$pdo = get_db();

$statusFilter = $_GET['status'] ?? '';
$allowedStatus = ['Dilaporkan', 'Diproses', 'Selesai'];
if (!in_array($statusFilter, $allowedStatus, true)) {
    $statusFilter = '';
}

$sql = "
    SELECT
        lk.id_laporan, lk.id_laporan_sebelumnya, lk.nomor_kamar, lk.id_fasilitas,
        lk.tgl_lapor, lk.deskripsi_kerusakan, lk.status_laporan,
        p.nama_lengkap AS pelapor,
        f.nama_fasilitas,
        pp.id_penugasan, pp.tgl_penugasan, pp.tgl_selesai, pp.biaya_perbaikan,
        vp.nama_vendor
    FROM laporan_kerusakan lk
    JOIN penyewa p ON lk.id_penyewa = p.id_penyewa
    JOIN fasilitas f ON lk.id_fasilitas = f.id_fasilitas
    LEFT JOIN penugasan_perbaikan pp ON lk.id_laporan = pp.id_laporan
    LEFT JOIN vendor_perbaikan vp ON pp.id_vendor = vp.id_vendor
";
$params = [];
if ($statusFilter !== '') {
    $sql .= " WHERE lk.status_laporan = :status";
    $params[':status'] = $statusFilter;
}
$sql .= " ORDER BY lk.tgl_lapor DESC, lk.id_laporan DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$list = $stmt->fetchAll();

$pageTitle = 'Laporan Kerusakan & Perbaikan';
$activeNav = 'kerusakan';
$basePath = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1 class="page-title">Laporan Kerusakan</h1>
  </div>
  <div class="head-actions">
    <a class="btn btn-secondary" href="vendor.php">Master Vendor</a>
    <a class="btn btn-primary" href="create.php">Catat Kerusakan</a>
  </div>
</div>

<div class="filter-bar">
  <div class="filter-pills" role="navigation" aria-label="Filter status laporan kerusakan">
    <a class="filter-pill<?= $statusFilter === '' ? ' is-active' : '' ?>" href="index.php">Semua</a>
    <?php foreach ($allowedStatus as $st): ?>
      <a class="filter-pill<?= $statusFilter === $st ? ' is-active' : '' ?>" href="index.php?status=<?= urlencode($st) ?>">
        <?= h($st) ?>
      </a>
    <?php endforeach; ?>
  </div>
  <span class="muted">Menampilkan <?= count($list) ?> baris laporan/penugasan</span>
</div>

<section class="panel">
  <?php if (!$list): ?>
    <div class="empty-state">
      <p>Belum ada laporan kerusakan pada status yang dipilih. Catat laporan baru jika ada fasilitas kamar yang bermasalah.</p>
      <a class="btn btn-primary btn-sm" href="create.php">Catat Kerusakan</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Tanggal</th>
            <th>Lanjutan</th>
            <th>Kamar</th>
            <th>Fasilitas</th>
            <th>Pelapor</th>
            <th>Deskripsi</th>
            <th>Status</th>
            <th>Vendor</th>
            <th>Biaya</th>
            <th>Tgl Selesai</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($list as $r): ?>
            <?php $id = trim($r['id_laporan']); ?>
            <tr>
              <td class="num"><strong><?= h($id) ?></strong></td>
              <td class="num"><?= tgl_id($r['tgl_lapor']) ?></td>
              <td class="num"><?= $r['id_laporan_sebelumnya'] ? h(trim($r['id_laporan_sebelumnya'])) : '-' ?></td>
              <td class="num"><strong><?= h(trim($r['nomor_kamar'])) ?></strong></td>
              <td><?= h($r['nama_fasilitas']) ?></td>
              <td><?= h($r['pelapor']) ?></td>
              <td><?= h($r['deskripsi_kerusakan']) ?></td>
              <td>
                <span class="badge <?= status_badge_class($r['status_laporan']) ?>">
                  <?= h($r['status_laporan']) ?>
                </span>
              </td>
              <td><?= $r['nama_vendor'] ? h($r['nama_vendor']) : '-' ?></td>
              <td class="num"><?= $r['id_penugasan'] ? rupiah($r['biaya_perbaikan']) : '-' ?></td>
              <td class="num"><?= $r['tgl_selesai'] ? tgl_id($r['tgl_selesai']) : '-' ?></td>
              <td class="col-actions">
                <div class="action-group">
                  <a class="btn btn-secondary btn-sm" href="edit.php?id=<?= urlencode($id) ?>">Edit &amp; Vendor</a>
                  <form class="inline-form" method="post" action="delete.php" data-confirm="Hapus laporan kerusakan <?= h($id) ?>?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_laporan" value="<?= h($id) ?>">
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
