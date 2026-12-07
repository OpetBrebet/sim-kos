<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
$pdo = get_db();

$error = null;
$suggestedCode = next_code($pdo, 'vendor_perbaikan', 'id_vendor', 'V', 3);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Token keamanan tidak valid.';
    } else {
        $action = $_POST['action'] ?? 'create';
        try {
            if ($action === 'create') {
                $id = next_code($pdo, 'vendor_perbaikan', 'id_vendor', 'V', 3);
                $nama = trim((string) ($_POST['nama_vendor'] ?? ''));
                $bidang = trim((string) ($_POST['bidang_jasa'] ?? ''));
                $kontak = trim((string) ($_POST['no_kontak'] ?? ''));
                if ($nama === '' || $bidang === '' || $kontak === '') {
                    $error = 'Nama vendor, bidang jasa, dan nomor kontak wajib diisi.';
                } else {
                    $pdo->prepare('
                        INSERT INTO vendor_perbaikan (id_vendor, nama_vendor, bidang_jasa, no_kontak)
                        VALUES (:id, :nama, :bidang, :kontak)
                    ')->execute([':id' => $id, ':nama' => $nama, ':bidang' => $bidang, ':kontak' => $kontak]);
                    flash_set('success', 'Vendor ' . $nama . ' (' . $id . ') berhasil ditambahkan.');
                    redirect_to('vendor.php');
                }
            } elseif ($action === 'delete') {
                $id = trim((string) ($_POST['id_vendor'] ?? ''));
                $pdo->prepare('DELETE FROM vendor_perbaikan WHERE id_vendor = :id')->execute([':id' => $id]);
                flash_set('success', 'Vendor ' . $id . ' berhasil dihapus.');
                redirect_to('vendor.php');
            }
        } catch (PDOException $e) {
            $error = pg_friendly_error($e);
        }
    }
}

$vendors = $pdo->query('
    SELECT vp.*, COUNT(pp.id_penugasan) AS total_penugasan
    FROM vendor_perbaikan vp
    LEFT JOIN penugasan_perbaikan pp ON vp.id_vendor = pp.id_vendor
    GROUP BY vp.id_vendor
    ORDER BY vp.id_vendor
')->fetchAll();

$pageTitle = 'Master Vendor Perbaikan';
$activeNav = 'kerusakan';
$basePath = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1 class="page-title">Master Vendor</h1>
  </div>
  <div class="head-actions">
    <a class="btn btn-secondary" href="index.php">Kembali</a>
  </div>
</div>

<?php if ($error): ?>
  <div class="alert alert-error" role="alert"><?= h($error) ?></div>
<?php endif; ?>

<div class="split-grid">
  <section class="panel">
    <div class="panel-head">
      <h2 class="panel-title">Daftar Vendor Terdaftar</h2>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Nama Vendor</th>
            <th>Bidang Jasa</th>
            <th>Kontak</th>
            <th>Tugas</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($vendors as $v): ?>
            <tr>
              <td class="num"><strong><?= h(trim($v['id_vendor'])) ?></strong></td>
              <td><strong><?= h($v['nama_vendor']) ?></strong></td>
              <td><?= h($v['bidang_jasa']) ?></td>
              <td class="num"><?= h($v['no_kontak']) ?></td>
              <td class="num"><?= (int) $v['total_penugasan'] ?></td>
              <td class="col-actions">
                <form class="inline-form" method="post" action="vendor.php" data-confirm="Hapus vendor <?= h($v['nama_vendor']) ?>?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id_vendor" value="<?= h(trim($v['id_vendor'])) ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="panel">
    <div class="panel-head">
      <h2 class="panel-title">Tambah Vendor Baru</h2>
    </div>
    <div class="panel-body">
      <form method="post" action="vendor.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-grid">
          <div class="field field-full">
            <label for="nama_vendor">Nama Vendor <span class="req">*</span></label>
            <input id="nama_vendor" name="nama_vendor" type="text" maxlength="100" required placeholder="Nama badan usaha / teknisi">
          </div>
          <div class="field field-full">
            <label for="bidang_jasa">Bidang Jasa <span class="req">*</span></label>
            <input id="bidang_jasa" name="bidang_jasa" type="text" maxlength="50" required placeholder="Contoh: Servis AC, Kelistrikan">
          </div>
          <div class="field field-full">
            <label for="no_kontak">Nomor Kontak <span class="req">*</span></label>
            <input id="no_kontak" name="no_kontak" type="text" maxlength="15" required placeholder="08xxxxxxxxxx">
          </div>
        </div>
        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Tambah Vendor</button>
        </div>
      </form>
    </div>
  </section>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
