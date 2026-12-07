<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
$pdo = get_db();

$statusFilter = $_GET['status'] ?? '';
$allowedStatus = ['Aktif', 'Selesai', 'Dibatalkan'];
if (!in_array($statusFilter, $allowedStatus, true)) {
    $statusFilter = '';
}

$sql = "
    SELECT
        sk.id_sewa, sk.id_penyewa, sk.nomor_kamar, sk.tgl_mulai, sk.tgl_selesai,
        sk.harga_sewa, sk.nominal_deposit, sk.status_kontrak,
        p.nama_lengkap, p.jenis_penyewa,
        k.tipe_kamar,
        COUNT(t.periode_tagihan) AS jumlah_tagihan
    FROM sewa_kontrak sk
    JOIN penyewa p ON sk.id_penyewa = p.id_penyewa
    JOIN kamar k ON sk.nomor_kamar = k.nomor_kamar
    LEFT JOIN tagihan t ON sk.id_sewa = t.id_sewa
";
$params = [];
if ($statusFilter !== '') {
    $sql .= " WHERE sk.status_kontrak = :status";
    $params[':status'] = $statusFilter;
}
$sql .= "
    GROUP BY sk.id_sewa, sk.id_penyewa, sk.nomor_kamar, sk.tgl_mulai, sk.tgl_selesai,
             sk.harga_sewa, sk.nominal_deposit, sk.status_kontrak, p.nama_lengkap, p.jenis_penyewa, k.tipe_kamar
    ORDER BY sk.tgl_mulai DESC, sk.id_sewa DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sewaList = $stmt->fetchAll();

$pageTitle = 'Kontrak Sewa';
$activeNav = 'sewa';
$basePath = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1 class="page-title">Kontrak Sewa</h1>
  </div>
  <div class="head-actions">
    <a class="btn btn-primary" href="create.php">Buat Kontrak Baru</a>
  </div>
</div>

<div class="filter-bar">
  <div class="filter-pills" role="navigation" aria-label="Filter status kontrak">
    <a class="filter-pill<?= $statusFilter === '' ? ' is-active' : '' ?>" href="index.php">Semua</a>
    <?php foreach ($allowedStatus as $st): ?>
      <a class="filter-pill<?= $statusFilter === $st ? ' is-active' : '' ?>" href="index.php?status=<?= urlencode($st) ?>">
        <?= h($st) ?>
      </a>
    <?php endforeach; ?>
  </div>
  <span class="muted">Menampilkan <?= count($sewaList) ?> kontrak</span>
</div>

<section class="panel">
  <?php if (!$sewaList): ?>
    <div class="empty-state">
      <p>Belum ada kontrak sewa untuk filter yang dipilih. Buat kontrak baru untuk mulai menagih sewa bulanan.</p>
      <a class="btn btn-primary btn-sm" href="create.php">Buat Kontrak Baru</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID Sewa</th>
            <th>Penyewa</th>
            <th>Kamar</th>
            <th>Tipe</th>
            <th>Tgl Mulai</th>
            <th>Tgl Selesai</th>
            <th>Harga/Bln</th>
            <th>Deposit</th>
            <th>Tagihan</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($sewaList as $s): ?>
            <?php $id = trim($s['id_sewa']); ?>
            <tr>
              <td class="num"><strong><?= h($id) ?></strong></td>
              <td><strong><?= h($s['nama_lengkap']) ?></strong></td>
              <td class="num"><strong><?= h(trim($s['nomor_kamar'])) ?></strong></td>
              <td><?= h($s['tipe_kamar']) ?></td>
              <td class="num"><?= tgl_id($s['tgl_mulai']) ?></td>
              <td class="num"><?= tgl_id($s['tgl_selesai']) ?></td>
              <td class="num"><?= rupiah($s['harga_sewa']) ?></td>
              <td class="num"><?= rupiah($s['nominal_deposit']) ?></td>
              <td class="num"><?= (int) $s['jumlah_tagihan'] ?></td>
              <td>
                <span class="badge <?= status_badge_class($s['status_kontrak']) ?>">
                  <?= h($s['status_kontrak']) ?>
                </span>
              </td>
              <td class="col-actions">
                <div class="action-group">
                  <a class="btn btn-secondary btn-sm" href="../tagihan/create.php?id_sewa=<?= urlencode($id) ?>">Buat Tagihan</a>
                  <a class="btn btn-secondary btn-sm" href="edit.php?id=<?= urlencode($id) ?>">Edit</a>
                  <form class="inline-form" method="post" action="delete.php" data-confirm="Hapus kontrak sewa <?= h($id) ?>?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_sewa" value="<?= h($id) ?>">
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
