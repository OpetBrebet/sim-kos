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

$id = trim((string) ($_POST['id_laporan'] ?? ''));
if ($id === '') {
    flash_set('error', 'ID laporan tidak valid.');
    redirect_to('index.php');
}

try {
    $pdo = get_db();
    $stmt = $pdo->prepare('DELETE FROM laporan_kerusakan WHERE id_laporan = :id');
    $stmt->execute([':id' => $id]);
    if ($stmt->rowCount() > 0) {
        flash_set('success', 'Laporan kerusakan ' . $id . ' berhasil dihapus.');
    } else {
        flash_set('error', 'Laporan kerusakan tidak ditemukan.');
    }
} catch (PDOException $e) {
    flash_set('error', 'Gagal menghapus laporan ' . $id . ': ' . pg_friendly_error($e));
}

redirect_to('index.php');
