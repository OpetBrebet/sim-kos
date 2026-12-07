<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
$pdo = get_db();

$jenisFilter = $_GET['jenis'] ?? '';
if (!in_array($jenisFilter, ['Mahasiswa', 'Pekerja'], true)) {
    $jenisFilter = '';
}
$q = trim((string) ($_GET['q'] ?? ''));

$sql = "
    SELECT
        p.id_penyewa, p.nama_lengkap, p.no_hp, p.email, p.kontak_darurat, p.jenis_penyewa,
        pm.nim, pm.nama_kampus, pm.jurusan,
        pp.nik, pp.nama_perusahaan, pp.jabatan
    FROM penyewa p
    LEFT JOIN penyewa_mahasiswa pm ON p.id_penyewa = pm.id_penyewa
    LEFT JOIN penyewa_pekerja pp ON p.id_penyewa = pp.id_penyewa
    WHERE 1=1
";
$params = [];
if ($jenisFilter !== '') {
    $sql .= " AND p.jenis_penyewa = :jenis";
    $params[':jenis'] = $jenisFilter;
}
if ($q !== '') {
    $sql .= " AND (
        LOWER(p.nama_lengkap) LIKE :q
        OR LOWER(p.id_penyewa) LIKE :q
        OR LOWER(COALESCE(pm.nim, '')) LIKE :q
        OR LOWER(COALESCE(pp.nik, '')) LIKE :q
        OR LOWER(COALESCE(pp.nama_perusahaan, '')) LIKE :q
    )";
    $params[':q'] = '%' . strtolower($q) . '%';
}
$sql .= " ORDER BY p.id_penyewa ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$penyewaList = $stmt->fetchAll();

$pageTitle = 'Daftar Penyewa';
$activeNav = 'penyewa';
$basePath = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1 class="page-title">Penyewa</h1>
  </div>
  <div class="head-actions">
    <a class="btn btn-primary" href="create.php">Tambah Penyewa</a>
  </div>
</div>

<div class="filter-bar">
  <div class="filter-pills" role="navigation" aria-label="Filter jenis penyewa">
    <a class="filter-pill<?= $jenisFilter === '' ? ' is-active' : '' ?>" href="index.php<?= $q !== '' ? '?q=' . urlencode($q) : '' ?>">Semua</a>
    <a class="filter-pill<?= $jenisFilter === 'Mahasiswa' ? ' is-active' : '' ?>" href="index.php?jenis=Mahasiswa<?= $q !== '' ? '&amp;q=' . urlencode($q) : '' ?>">Mahasiswa</a>
    <a class="filter-pill<?= $jenisFilter === 'Pekerja' ? ' is-active' : '' ?>" href="index.php?jenis=Pekerja<?= $q !== '' ? '&amp;q=' . urlencode($q) : '' ?>">Pekerja</a>
  </div>
  <form class="search-inline" method="get" action="index.php">
    <?php if ($jenisFilter !== ''): ?>
      <input type="hidden" name="jenis" value="<?= h($jenisFilter) ?>">
    <?php endif; ?>
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Cari nama, NIM, NIK, instansi..." aria-label="Cari penyewa">
    <button type="submit" class="btn btn-secondary btn-sm">Cari</button>
    <?php if ($q !== ''): ?>
      <a class="btn btn-secondary btn-sm" href="index.php<?= $jenisFilter !== '' ? '?jenis=' . urlencode($jenisFilter) : '' ?>">Reset</a>
    <?php endif; ?>
  </form>
</div>

<section class="panel">
  <?php if (!$penyewaList): ?>
    <div class="empty-state">
      <p>Tidak ditemukan data penyewa yang cocok dengan filter saat ini. Ubah kata kunci pencarian atau tambahkan penyewa baru.</p>
      <a class="btn btn-primary btn-sm" href="create.php">Tambah Penyewa</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Nama</th>
            <th>No. HP</th>
            <th>Email</th>
            <th>Kontak Darurat</th>
            <th>Jenis</th>
            <th>NIM / NIK</th>
            <th>Kampus / Perusahaan</th>
            <th>Jurusan / Jabatan</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($penyewaList as $p): ?>
            <?php $id = trim($p['id_penyewa']); ?>
            <tr>
              <td class="num"><strong><?= h($id) ?></strong></td>
              <td><strong><?= h($p['nama_lengkap']) ?></strong></td>
              <td class="num"><?= h($p['no_hp']) ?></td>
              <td><?= $p['email'] ? h($p['email']) : '-' ?></td>
              <td class="num"><?= $p['kontak_darurat'] ? h($p['kontak_darurat']) : '-' ?></td>
              <td>
                <span class="badge <?= $p['jenis_penyewa'] === 'Mahasiswa' ? 'badge-info' : 'badge-ok' ?>">
                  <?= h($p['jenis_penyewa']) ?>
                </span>
              </td>
              <td class="num"><?= h($p['jenis_penyewa'] === 'Mahasiswa' ? ($p['nim'] ?? '-') : ($p['nik'] ?? '-')) ?></td>
              <td><?= h($p['jenis_penyewa'] === 'Mahasiswa' ? ($p['nama_kampus'] ?? '-') : ($p['nama_perusahaan'] ?? '-')) ?></td>
              <td><?= h($p['jenis_penyewa'] === 'Mahasiswa' ? ($p['jurusan'] ?? '-') : ($p['jabatan'] ?? '-')) ?></td>
              <td class="col-actions">
                <div class="action-group">
                  <a class="btn btn-secondary btn-sm" href="edit.php?id=<?= urlencode($id) ?>">Edit</a>
                  <form class="inline-form" method="post" action="delete.php" data-confirm="Hapus data penyewa <?= h($p['nama_lengkap']) ?>?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_penyewa" value="<?= h($id) ?>">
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
