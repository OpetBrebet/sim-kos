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

$nomor = trim((string) ($_POST['nomor_kamar'] ?? ''));
if ($nomor === '') {
    flash_set('error', 'Nomor kamar tidak valid.');
    redirect_to('index.php');
}

try {
    $pdo = get_db();
    $stmt = $pdo->prepare('DELETE FROM kamar WHERE nomor_kamar = :nomor');
    $stmt->execute([':nomor' => $nomor]);
    if ($stmt->rowCount() > 0) {
        flash_set('success', 'Kamar ' . $nomor . ' berhasil dihapus.');
    } else {
        flash_set('error', 'Kamar ' . $nomor . ' tidak ditemukan.');
    }
} catch (PDOException $e) {
    flash_set('error', 'Gagal menghapus kamar ' . $nomor . ': ' . pg_friendly_error($e));
}

redirect_to('index.php');
