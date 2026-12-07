<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? 'SIM-KOS';
$activeNav = $activeNav ?? 'home';
$basePath = $basePath ?? '';

$navItems = [
    'home' => ['label' => 'Beranda', 'href' => $basePath . 'index.php'],
    'kamar' => ['label' => 'Kamar & Fasilitas', 'href' => $basePath . 'kamar/index.php'],
    'penyewa' => ['label' => 'Penyewa', 'href' => $basePath . 'penyewa/index.php'],
    'sewa' => ['label' => 'Kontrak Sewa', 'href' => $basePath . 'sewa/index.php'],
    'tagihan' => ['label' => 'Tagihan & Bayar', 'href' => $basePath . 'tagihan/index.php'],
    'kerusakan' => ['label' => 'Kerusakan & Vendor', 'href' => $basePath . 'kerusakan/index.php'],
    'laporan' => ['label' => 'Rekapitulasi', 'href' => $basePath . 'laporan/index.php'],
];

$flash = flash_get();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($pageTitle) ?> | SIM-KOS</title>
  <link rel="stylesheet" href="<?= h($basePath) ?>assets/style.css">
</head>
<body>
  <a class="skip-link" href="#main-content">Langsung ke konten utama</a>
  <header class="site-header">
    <div class="header-inner">
      <a class="brand" href="<?= h($basePath) ?>index.php">
        <span class="brand-mark">SIM-KOS</span>
        <span class="brand-sub">Manajemen Kos</span>
      </a>
      <button type="button" class="nav-toggle" data-nav-toggle aria-expanded="false" aria-controls="primary-nav">
        Menu
      </button>
      <nav id="primary-nav" class="site-nav" data-nav-menu aria-label="Navigasi utama">
        <?php foreach ($navItems as $key => $item): ?>
          <a href="<?= h($item['href']) ?>"<?= $activeNav === $key ? ' aria-current="page"' : '' ?>>
            <?= h($item['label']) ?>
          </a>
        <?php endforeach; ?>
      </nav>
    </div>
  </header>

  <main id="main-content" class="container">
    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : ($flash['type'] === 'info' ? 'info' : 'success') ?>" role="status">
        <?= h($flash['message']) ?>
      </div>
    <?php endif; ?>
