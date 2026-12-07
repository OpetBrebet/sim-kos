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

$idSewa = trim((string) ($_POST['id_sewa'] ?? ''));
$periode = trim((string) ($_POST['periode_tagihan'] ?? ''));

if ($idSewa === '' || $periode === '') {
    flash_set('error', 'Parameter tagihan tidak valid.');
    redirect_to('index.php');
}

try {
    $pdo = get_db();
    $stmt = $pdo->prepare('DELETE FROM tagihan WHERE id_sewa = :id_sewa AND periode_tagihan = :periode');
    $stmt->execute([':id_sewa' => $idSewa, ':periode' => $periode]);
    if ($stmt->rowCount() > 0) {
        flash_set('success', 'Tagihan ' . $idSewa . ' periode ' . $periode . ' berhasil dihapus.');
    } else {
        flash_set('error', 'Tagihan tidak ditemukan.');
    }
} catch (PDOException $e) {
    flash_set('error', 'Gagal menghapus tagihan: ' . pg_friendly_error($e));
}

redirect_to('index.php');
