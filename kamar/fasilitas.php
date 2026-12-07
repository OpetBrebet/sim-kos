<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
$pdo = get_db();

$error = null;
$suggestedCode = next_code($pdo, 'fasilitas', 'id_fasilitas', 'F', 2);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Token keamanan tidak valid.';
    } else {
        $action = $_POST['action'] ?? 'create';
        try {
            if ($action === 'create') {
                $id = next_code($pdo, 'fasilitas', 'id_fasilitas', 'F', 2);
                $nama = trim((string) ($_POST['nama_fasilitas'] ?? ''));
                if ($nama === '') {
                    $error = 'Nama fasilitas wajib diisi.';
                } else {
                    $stmt = $pdo->prepare('INSERT INTO fasilitas (id_fasilitas, nama_fasilitas) VALUES (:id, :nama)');
                    $stmt->execute([':id' => $id, ':nama' => $nama]);
                    flash_set('success', 'Fasilitas ' . $nama . ' (' . $id . ') berhasil ditambahkan.');
                    redirect_to('fasilitas.php');
                }
            } elseif ($action === 'update') {
                $id = trim((string) ($_POST['id_fasilitas'] ?? ''));
                $nama = trim((string) ($_POST['nama_fasilitas'] ?? ''));
                if ($id === '' || $nama === '') {
                    $error = 'Nama fasilitas wajib diisi.';
                } else {
                    $stmt = $pdo->prepare('UPDATE fasilitas SET nama_fasilitas = :nama WHERE id_fasilitas = :id');
                    $stmt->execute([':nama' => $nama, ':id' => $id]);
                    flash_set('success', 'Fasilitas ' . $id . ' berhasil diperbarui.');
                    redirect_to('fasilitas.php');
                }
            } elseif ($action === 'delete') {
                $id = trim((string) ($_POST['id_fasilitas'] ?? ''));
                $stmt = $pdo->prepare('DELETE FROM fasilitas WHERE id_fasilitas = :id');
                $stmt->execute([':id' => $id]);
                flash_set('success', 'Fasilitas ' . $id . ' berhasil dihapus.');
                redirect_to('fasilitas.php');
            }
        } catch (PDOException $e) {
            $error = pg_friendly_error($e);
        }
    }
}

$list = $pdo->query('
    SELECT f.id_fasilitas, f.nama_fasilitas, COUNT(dfk.nomor_kamar) AS dipakai_kamar
    FROM fasilitas f
    LEFT JOIN detail_fasilitas_kamar dfk ON f.id_fasilitas = dfk.id_fasilitas
    GROUP BY f.id_fasilitas, f.nama_fasilitas
    ORDER BY f.id_fasilitas
')->fetchAll();

$pageTitle = 'Master Fasilitas';
$activeNav = 'kamar';
$basePath = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1 class="page-title">Master Fasilitas</h1>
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
      <h2 class="panel-title">Daftar Master Fasilitas</h2>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Nama Fasilitas</th>
            <th>Terpasang</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($list as $item): ?>
            <tr>
              <td class="num"><strong><?= h(trim($item['id_fasilitas'])) ?></strong></td>
              <td>
                <form method="post" action="fasilitas.php" class="action-group">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="update">
                  <input type="hidden" name="id_fasilitas" value="<?= h(trim($item['id_fasilitas'])) ?>">
                  <input type="text" name="nama_fasilitas" value="<?= h($item['nama_fasilitas']) ?>" maxlength="50" required aria-label="Nama fasilitas <?= h(trim($item['id_fasilitas'])) ?>" style="min-height:36px;padding:0.3rem 0.6rem;border:1px solid var(--input-border);border-radius:4px;font:inherit;">
                  <button type="submit" class="btn btn-secondary btn-sm">Ubah</button>
                </form>
              </td>
              <td class="num"><?= (int) $item['dipakai_kamar'] ?> kamar</td>
              <td class="col-actions">
                <form class="inline-form" method="post" action="fasilitas.php" data-confirm="Hapus master fasilitas <?= h($item['nama_fasilitas']) ?>?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id_fasilitas" value="<?= h(trim($item['id_fasilitas'])) ?>">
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
      <h2 class="panel-title">Tambah Fasilitas Baru</h2>
    </div>
    <div class="panel-body">
      <form method="post" action="fasilitas.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-grid">
          <div class="field field-full">
            <label for="nama_fasilitas">Nama Fasilitas <span class="req">*</span></label>
            <input id="nama_fasilitas" name="nama_fasilitas" type="text" maxlength="50" required placeholder="Contoh: Meja Rias, Wi-Fi Router">
          </div>
        </div>
        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Tambah Fasilitas</button>
        </div>
      </form>
    </div>
  </section>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
