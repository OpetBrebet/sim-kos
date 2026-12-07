<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('index.php');
}

if (!csrf_verify()) {
    flash_set('error', 'Token keamanan tidak valid.');
    redirect_to('index.php');
}

$id = trim((string) ($_POST['id_sewa'] ?? ''));
if ($id === '') {
    flash_set('error', 'ID sewa tidak valid.');
    redirect_to('index.php');
}

try {
    $pdo = get_db();
    $stmt = $pdo->prepare('DELETE FROM sewa_kontrak WHERE id_sewa = :id');
    $stmt->execute([':id' => $id]);
    if ($stmt->rowCount() > 0) {
        flash_set('success', 'Kontrak sewa ' . $id . ' berhasil dihapus.');
    } else {
        flash_set('error', 'Kontrak sewa ' . $id . ' tidak ditemukan.');
    }
} catch (PDOException $e) {
    flash_set('error', 'Gagal menghapus kontrak ' . $id . ': ' . pg_friendly_error($e));
}

redirect_to('index.php');
