<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
$pdo = get_db();

$statusFilter = $_GET['status'] ?? '';
$allowedStatus = ['Tersedia', 'Terisi', 'Dalam Perbaikan'];
if (!in_array($statusFilter, $allowedStatus, true)) {
    $statusFilter = '';
}

$sql = "
    SELECT k.nomor_kamar, k.tipe_kamar, k.harga_bulanan, k.status_kamar
    FROM kamar k
";
$params = [];
if ($statusFilter !== '') {
    $sql .= " WHERE k.status_kamar = :status";
    $params[':status'] = $statusFilter;
}
$sql .= " ORDER BY k.nomor_kamar ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$kamarList = $stmt->fetchAll();

// Ambil detail fasilitas per kamar
$fasilitasRows = $pdo->query("
    SELECT dfk.nomor_kamar, f.id_fasilitas, f.nama_fasilitas, dfk.jumlah, dfk.kondisi
    FROM detail_fasilitas_kamar dfk
    JOIN fasilitas f ON dfk.id_fasilitas = f.id_fasilitas
    ORDER BY dfk.nomor_kamar, f.id_fasilitas
")->fetchAll();

$fasilitasByKamar = [];
foreach ($fasilitasRows as $fr) {
    $fasilitasByKamar[trim($fr['nomor_kamar'])][] = $fr;
}

$pageTitle = 'Daftar Kamar & Fasilitas';
$activeNav = 'kamar';
$basePath = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1 class="page-title">Kamar &amp; Fasilitas</h1>
  </div>
  <div class="head-actions">
    <a class="btn btn-secondary" href="fasilitas.php">Master Fasilitas</a>
    <a class="btn btn-primary" href="create.php">Tambah Kamar</a>
  </div>
</div>

<div class="filter-bar">
  <div class="filter-pills" role="navigation" aria-label="Filter status kamar">
    <a class="filter-pill<?= $statusFilter === '' ? ' is-active' : '' ?>" href="index.php">Semua</a>
    <?php foreach ($allowedStatus as $st): ?>
      <a class="filter-pill<?= $statusFilter === $st ? ' is-active' : '' ?>" href="index.php?status=<?= urlencode($st) ?>">
        <?= h($st) ?>
      </a>
    <?php endforeach; ?>
  </div>
  <span class="muted">Menampilkan <?= count($kamarList) ?> kamar</span>
</div>

<section class="panel">
  <?php if (!$kamarList): ?>
    <div class="empty-state">
      <p>
        <?= $statusFilter !== ''
            ? 'Tidak ada kamar dengan status "' . h($statusFilter) . '". Pilih filter lain atau tambahkan kamar baru.'
            : 'Belum ada data kamar di basis data. Tambahkan unit kamar pertama untuk memulai pengelolaan.' ?>
      </p>
      <a class="btn btn-primary btn-sm" href="create.php">Tambah Kamar</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Nomor Kamar</th>
            <th>Tipe Kamar</th>
            <th>Harga Bulanan</th>
            <th>Status</th>
            <th>Fasilitas Terpasang</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($kamarList as $k): ?>
            <?php
              $no = trim($k['nomor_kamar']);
              $fas = $fasilitasByKamar[$no] ?? [];
            ?>
            <tr>
              <td class="num"><strong><?= h($no) ?></strong></td>
              <td><?= h($k['tipe_kamar']) ?></td>
              <td class="num"><?= rupiah($k['harga_bulanan']) ?></td>
              <td>
                <span class="badge <?= status_badge_class($k['status_kamar']) ?>">
                  <?= h($k['status_kamar']) ?>
                </span>
              </td>
              <td>
                <?php if (!$fas): ?>
                  <span class="muted">-</span>
                <?php else: ?>
                  <ul class="facility-list">
                    <?php foreach ($fas as $f): ?>
                      <li><?= h($f['nama_fasilitas']) ?> (<?= (int) $f['jumlah'] ?>, <?= h($f['kondisi']) ?>)</li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
              </td>
              <td class="col-actions">
                <div class="action-group">
                  <a class="btn btn-secondary btn-sm" href="edit.php?id=<?= urlencode($no) ?>">Edit &amp; Fasilitas</a>
                  <form class="inline-form" method="post" action="delete.php" data-confirm="Hapus kamar <?= h($no) ?>? Data fasilitas kamar ini akan ikut terhapus.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="nomor_kamar" value="<?= h($no) ?>">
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
