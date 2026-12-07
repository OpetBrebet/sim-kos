<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Konfigurasi koneksi PostgreSQL untuk SIM-KOS.
 * Default mengikuti database lokal proyek pada PostgreSQL port 5432.
 * Dapat diubah melalui environment variable SIMKOS_DB_* bila diperlukan.
 */
define('DB_HOST', getenv('SIMKOS_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('SIMKOS_DB_PORT') ?: '5432');
define('DB_NAME', getenv('SIMKOS_DB_NAME') ?: 'proyek');
define('DB_USER', getenv('SIMKOS_DB_USER') ?: 'postgres');
define('DB_PASS', getenv('SIMKOS_DB_PASS') !== false ? getenv('SIMKOS_DB_PASS') : '');

/**
 * Mengembalikan instance PDO singleton dengan prepared statements asli PostgreSQL.
 */
function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', DB_HOST, DB_PORT, DB_NAME);
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        $detail = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Koneksi Basis Data Gagal</title>';
        echo '<style>body{font-family:system-ui,sans-serif;background:#F6F4EF;color:#1B2420;padding:2rem;line-height:1.6}';
        echo '.box{max-width:640px;margin:3rem auto;background:#fff;border:1px solid #DDD7CC;border-radius:8px;padding:1.75rem}';
        echo 'h1{font-size:1.35rem;margin:0 0 .75rem;color:#8E2424}code{background:#EFECE5;padding:.15rem .35rem;border-radius:4px}</style></head><body>';
        echo '<div class="box"><h1>Koneksi ke PostgreSQL gagal</h1>';
        echo '<p>Aplikasi tidak dapat terhubung ke database <code>' . htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') . '</code> pada <code>' . htmlspecialchars(DB_HOST . ':' . DB_PORT, ENT_QUOTES, 'UTF-8') . '</code>.</p>';
        echo '<p>Periksa apakah layanan PostgreSQL sudah aktif dan pengaturan pada <code>config/db.php</code> sudah sesuai.</p>';
        echo '<p><strong>Detail teknis:</strong> ' . $detail . '</p></div></body></html>';
        exit;
    }
}

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiah(float|int|string|null $amount): string
{
    if ($amount === null || $amount === '') {
        return 'Rp 0';
    }
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function tgl_id(?string $date): string
{
    if (!$date) {
        return '-';
    }
    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $ts = strtotime($date);
    if ($ts === false) {
        return h($date);
    }
    $m = (int) date('n', $ts);
    return date('d', $ts) . ' ' . ($months[$m] ?? date('M', $ts)) . ' ' . date('Y', $ts);
}

function status_badge_class(string $status): string
{
    return match ($status) {
        'Terisi', 'Lunas', 'Terverifikasi', 'Aktif', 'Baik', 'Selesai' => 'badge-ok',
        'Tersedia', 'Dilaporkan' => 'badge-info',
        'Sebagian', 'Diproses', 'Menunggu Verifikasi', 'Rusak Ringan', 'Dalam Perbaikan' => 'badge-warn',
        'Belum Dibayar', 'Ditolak', 'Dibatalkan', 'Rusak Berat' => 'badge-danger',
        default => 'badge-neutral',
    };
}

function flash_set(string $type, string $message): void
{
    $_SESSION['simkos_flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function flash_get(): ?array
{
    if (!isset($_SESSION['simkos_flash'])) {
        return null;
    }
    $flash = $_SESSION['simkos_flash'];
    unset($_SESSION['simkos_flash']);
    return $flash;
}

function csrf_token(): string
{
    if (empty($_SESSION['simkos_csrf'])) {
        $_SESSION['simkos_csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['simkos_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function csrf_verify(): bool
{
    $sent = $_POST['csrf_token'] ?? '';
    return is_string($sent) && hash_equals(csrf_token(), $sent);
}

function redirect_to(string $path): never
{
    header('Location: ' . $path);
    exit;
}

/**
 * Mengubah galat constraint PostgreSQL menjadi pesan operasional yang jelas.
 */
function pg_friendly_error(PDOException $e): string
{
    $code = (string) $e->getCode();
    $msg = $e->getMessage();

    if ($code === '23505') {
        if (str_contains($msg, 'email')) {
            return 'Alamat email tersebut sudah digunakan oleh penyewa lain.';
        }
        if (str_contains($msg, 'nim')) {
            return 'NIM tersebut sudah terdaftar pada penyewa lain.';
        }
        if (str_contains($msg, 'nik')) {
            return 'NIK tersebut sudah terdaftar pada penyewa lain.';
        }
        return 'Kode atau data yang dimasukkan sudah terdaftar. Silakan gunakan kode lain.';
    }

    if ($code === '23001' || $code === '23503') {
        if (
            $code === '23001'
            || stripos($msg, 'RESTRICT') !== false
            || stripos($msg, 'still referenced') !== false
            || stripos($msg, 'is referenced from') !== false
            || stripos($msg, 'delete') !== false
        ) {
            return 'Data tidak dapat dihapus karena masih digunakan oleh data transaksi lain.';
        }
        return 'Data yang dipilih tidak ditemukan. Muat ulang halaman lalu coba lagi.';
    }

    if ($code === '23514') {
        if (str_contains($msg, 'chk_sewa_tanggal')) {
            return 'Tanggal selesai sewa harus lebih lambat daripada tanggal mulai.';
        }
        if (str_contains($msg, 'chk_tagihan_periode')) {
            return 'Format periode tagihan harus Tahun-Bulan, misalnya 2026-10.';
        }
        if (str_contains($msg, 'chk_bayar_tgl_verifikasi')) {
            return 'Tanggal verifikasi harus kosong untuk status Menunggu Verifikasi, dan wajib diisi untuk status Terverifikasi atau Ditolak.';
        }
        if (str_contains($msg, 'chk_penugasan_tanggal')) {
            return 'Tanggal selesai perbaikan tidak boleh lebih awal daripada tanggal penugasan.';
        }
        if (str_contains($msg, 'chk_laporan_bukan_diri_sendiri')) {
            return 'Laporan sebelumnya tidak boleh sama dengan laporan ini.';
        }
        return 'Data yang dimasukkan belum sesuai aturan. Periksa kembali isian Anda.';
    }

    if ($code === '22001') {
        return 'Teks yang dimasukkan terlalu panjang. Mohon dipersingkat.';
    }

    if ($code === '22003') {
        return 'Nominal angka terlalu besar. Masukkan nilai yang lebih kecil.';
    }

    if ($code === '22007' || $code === '22008') {
        return 'Format tanggal tidak valid. Pilih tanggal yang benar.';
    }

    return 'Terjadi kendala saat menyimpan data. Silakan periksa kembali isian Anda.';
}

/**
 * Menghasilkan saran kode ID berikutnya sesuai pola CHAR(3)/CHAR(4) pada Fase 3.
 */
function next_code(PDO $pdo, string $table, string $column, string $prefix, int $digits): string
{
    $allowedTables = [
        'penyewa', 'fasilitas', 'sewa_kontrak', 'laporan_kerusakan',
        'vendor_perbaikan', 'penugasan_perbaikan',
    ];
    if (!in_array($table, $allowedTables, true)) {
        return $prefix . str_pad('1', $digits, '0', STR_PAD_LEFT);
    }

    $stmt = $pdo->prepare("SELECT {$column} FROM {$table} WHERE {$column} LIKE :pfx");
    $stmt->execute([':pfx' => $prefix . '%']);
    $max = 0;
    $prefixLen = strlen($prefix);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $val) {
        $numPart = substr(trim((string) $val), $prefixLen);
        if (ctype_digit($numPart)) {
            $max = max($max, (int) $numPart);
        }
    }
    return $prefix . str_pad((string) ($max + 1), $digits, '0', STR_PAD_LEFT);
}

/**
 * Menyelaraskan status_tagihan di tabel TAGIHAN berdasarkan total PEMBAYARAN terverifikasi.
 */
function sync_tagihan_status(PDO $pdo, string $idSewa, string $periode): void
{
    $stmtTagihan = $pdo->prepare(
        'SELECT jumlah_tagihan FROM tagihan WHERE id_sewa = :id_sewa AND periode_tagihan = :periode'
    );
    $stmtTagihan->execute([':id_sewa' => $idSewa, ':periode' => $periode]);
    $jumlahTagihan = $stmtTagihan->fetchColumn();
    if ($jumlahTagihan === false) {
        return;
    }

    $stmtBayar = $pdo->prepare(
        "SELECT COALESCE(SUM(jumlah_bayar), 0)
         FROM pembayaran
         WHERE id_sewa = :id_sewa
           AND periode_tagihan = :periode
           AND status_verifikasi = 'Terverifikasi'"
    );
    $stmtBayar->execute([':id_sewa' => $idSewa, ':periode' => $periode]);
    $totalTerverifikasi = (float) $stmtBayar->fetchColumn();
    $target = (float) $jumlahTagihan;

    if ($totalTerverifikasi <= 0.0) {
        $newStatus = 'Belum Dibayar';
    } elseif ($totalTerverifikasi + 0.009 >= $target) {
        $newStatus = 'Lunas';
    } else {
        $newStatus = 'Sebagian';
    }

    $stmtUpd = $pdo->prepare(
        'UPDATE tagihan SET status_tagihan = :status WHERE id_sewa = :id_sewa AND periode_tagihan = :periode'
    );
    $stmtUpd->execute([
        ':status' => $newStatus,
        ':id_sewa' => $idSewa,
        ':periode' => $periode,
    ]);
}
