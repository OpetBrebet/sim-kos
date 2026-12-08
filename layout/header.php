<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? 'SIM-KOS';
$activeNav = $activeNav ?? 'home';
$basePath = $basePath ?? '';

$navItems = [
    'home' => [
        'label' => 'Beranda',
        'href' => $basePath . 'index.php',
        'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5V21h-6.5v-6h-5v6H3v-10.5Z"/></svg>',
    ],
    'kamar' => [
        'label' => 'Kamar',
        'href' => $basePath . 'kamar/index.php',
        'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v14H4V5Zm2 2v4h5V7H6Zm7 0v4h5V7h-5Zm-7 6v4h12v-4H6Z"/></svg>',
    ],
    'penyewa' => [
        'label' => 'Penyewa',
        'href' => $basePath . 'penyewa/index.php',
        'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a4.5 4.5 0 1 0-4.5-4.5A4.5 4.5 0 0 0 12 12Zm0 2c-4.2 0-7.5 2.1-7.5 4.8V21h15v-2.2c0-2.7-3.3-4.8-7.5-4.8Z"/></svg>',
    ],
    'sewa' => [
        'label' => 'Kontrak Sewa',
        'href' => $basePath . 'sewa/index.php',
        'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 2h9l5 5v15H6V2Zm8 1.5V8h4.5L14 3.5ZM8.5 11v1.8h7V11h-7Zm0 4v1.8h7V15h-7Z"/></svg>',
    ],
    'tagihan' => [
        'label' => 'Tagihan & Bayar',
        'href' => $basePath . 'tagihan/index.php',
        'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18v14H3V5Zm2 2v2h14V7H5Zm0 4v6h14v-6H5Zm2 2h4v2H7v-2Z"/></svg>',
    ],
    'kerusakan' => [
        'label' => 'Kerusakan & Vendor',
        'href' => $basePath . 'kerusakan/index.php',
        'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21.4 18.6 14 11.2a5.5 5.5 0 0 0-7.1-7l3.1 3.1-2.7 2.7-3.1-3.1a5.5 5.5 0 0 0 7 7.1l7.4 7.4a1.5 1.5 0 0 0 2.1 0l.7-.7a1.5 1.5 0 0 0 0-2.1Z"/></svg>',
    ],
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
  <div class="app-shell">
    <aside class="sidebar" aria-label="Sidebar navigasi">
      <div class="sidebar-top">
        <a class="brand" href="<?= h($basePath) ?>index.php">
          <span class="brand-mark">SIM-KOS</span>
          <span class="brand-sub">Kos IPB Residences Bogor</span>
        </a>
        <button type="button" class="nav-toggle" data-nav-toggle aria-expanded="false" aria-controls="primary-nav">
          Menu
        </button>
      </div>
      <nav id="primary-nav" class="site-nav" data-nav-menu aria-label="Navigasi utama">
        <?php foreach ($navItems as $key => $item): ?>
          <a href="<?= h($item['href']) ?>"<?= $activeNav === $key ? ' aria-current="page"' : '' ?>>
            <span class="nav-icon"><?= $item['icon'] ?></span>
            <span><?= h($item['label']) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>
    </aside>

    <div class="app-main">
      <main id="main-content" class="container">
        <?php if ($flash): ?>
          <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : ($flash['type'] === 'info' ? 'info' : 'success') ?>" role="status">
            <?= h($flash['message']) ?>
          </div>
        <?php endif; ?>
