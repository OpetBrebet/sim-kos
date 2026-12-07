<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
$pdo = get_db();

$pendapatanBulanan = $pdo->query("
    SELECT periode_tagihan, SUM(jumlah_bayar) AS total_pendapatan
    FROM pembayaran
    WHERE status_verifikasi = 'Terverifikasi'
    GROUP BY periode_tagihan
    ORDER BY periode_tagihan
")->fetchAll();

$biayaPerKamar = $pdo->query("
    SELECT lk.nomor_kamar, COUNT(pp.id_penugasan) AS jumlah_perbaikan,
           SUM(pp.biaya_perbaikan) AS total_biaya_perbaikan
    FROM laporan_kerusakan lk
    JOIN penugasan_perbaikan pp ON lk.id_laporan = pp.id_laporan
    GROUP BY lk.nomor_kamar
    ORDER BY lk.nomor_kamar
")->fetchAll();

$kamarTersedia = $pdo->query("
    SELECT nomor_kamar, tipe_kamar, harga_bulanan, status_kamar
    FROM kamar
    WHERE status_kamar = 'Tersedia'
    ORDER BY nomor_kamar
")->fetchAll();

$tunggakan = $pdo->query("
    SELECT t.id_sewa, p.nama_lengkap, t.periode_tagihan, t.jumlah_tagihan, t.status_tagihan
    FROM tagihan t
    JOIN sewa_kontrak sk ON t.id_sewa = sk.id_sewa
    JOIN penyewa p ON sk.id_penyewa = p.id_penyewa
    WHERE t.status_tagihan <> 'Lunas'
    ORDER BY t.periode_tagihan DESC, t.id_sewa ASC
")->fetchAll();

$totalPendapatan = array_sum(array_map(static fn ($r) => (float) $r['total_pendapatan'], $pendapatanBulanan));
$totalBiaya = array_sum(array_map(static fn ($r) => (float) $r['total_biaya_perbaikan'], $biayaPerKamar));

$pageTitle = 'Rekapitulasi Keuangan & Hunian';
$activeNav = 'laporan';
$basePath = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="page-head">
  <div>
    <h1 class="page-title">Rekapitulasi</h1>
  </div>
</div>

<section class="summary-strip" aria-label="Ringkasan keuangan">
  <div class="metric-box">
    <div class="metric-label">Total Pendapatan Terverifikasi</div>
    <div class="metric-value"><?= rupiah($totalPendapatan) ?></div>
    <div class="metric-note">Dari <?= count($pendapatanBulanan) ?> periode tagihan</div>
  </div>
  <div class="metric-box">
    <div class="metric-label">Total Biaya Pemeliharaan</div>
    <div class="metric-value"><?= rupiah($totalBiaya) ?></div>
    <div class="metric-note">Tersebar di <?= count($biayaPerKamar) ?> kamar</div>
  </div>
  <div class="metric-box">
    <div class="metric-label">Selisih Bersih Operasional</div>
    <div class="metric-value"><?= rupiah($totalPendapatan - $totalBiaya) ?></div>
    <div class="metric-note">Pendapatan terverifikasi dikurangi biaya perbaikan</div>
  </div>
</section>

<div class="two-col">
  <section class="panel">
    <div class="panel-head">
      <h2 class="panel-title">Pendapatan Bulanan Terverifikasi</h2>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Periode Tagihan</th>
            <th>Total Pendapatan</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$pendapatanBulanan): ?>
            <tr><td colspan="2" class="muted">Belum ada pembayaran berstatus Terverifikasi.</td></tr>
          <?php else: ?>
            <?php foreach ($pendapatanBulanan as $row): ?>
              <tr>
                <td class="num"><strong><?= h(trim($row['periode_tagihan'])) ?></strong></td>
                <td class="num"><?= rupiah($row['total_pendapatan']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="panel">
    <div class="panel-head">
      <h2 class="panel-title">Biaya Pemeliharaan per Kamar</h2>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Nomor Kamar</th>
            <th>Jumlah Perbaikan</th>
            <th>Total Biaya</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$biayaPerKamar): ?>
            <tr><td colspan="3" class="muted">Belum ada penugasan perbaikan tercatat.</td></tr>
          <?php else: ?>
            <?php foreach ($biayaPerKamar as $row): ?>
              <tr>
                <td class="num"><strong><?= h(trim($row['nomor_kamar'])) ?></strong></td>
                <td class="num"><?= (int) $row['jumlah_perbaikan'] ?> kali</td>
                <td class="num"><?= rupiah($row['total_biaya_perbaikan']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

<div class="two-col">
  <section class="panel">
    <div class="panel-head">
      <h2 class="panel-title">Kamar Tersedia</h2>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Kamar</th>
            <th>Tipe</th>
            <th>Harga Bulanan</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$kamarTersedia): ?>
            <tr><td colspan="4" class="muted">Tidak ada kamar berstatus Tersedia saat ini.</td></tr>
          <?php else: ?>
            <?php foreach ($kamarTersedia as $k): ?>
              <tr>
                <td class="num"><strong><?= h(trim($k['nomor_kamar'])) ?></strong></td>
                <td><?= h($k['tipe_kamar']) ?></td>
                <td class="num"><?= rupiah($k['harga_bulanan']) ?></td>
                <td><span class="badge badge-info"><?= h($k['status_kamar']) ?></span></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="panel">
    <div class="panel-head">
      <h2 class="panel-title">Tagihan Belum Lunas</h2>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID Sewa</th>
            <th>Penyewa</th>
            <th>Periode</th>
            <th>Jumlah</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$tunggakan): ?>
            <tr><td colspan="5" class="muted">Semua tagihan telah lunas.</td></tr>
          <?php else: ?>
            <?php foreach ($tunggakan as $tg): ?>
              <tr>
                <td class="num"><strong><?= h(trim($tg['id_sewa'])) ?></strong></td>
                <td><?= h($tg['nama_lengkap']) ?></td>
                <td class="num"><?= h(trim($tg['periode_tagihan'])) ?></td>
                <td class="num"><?= rupiah($tg['jumlah_tagihan']) ?></td>
                <td>
                  <span class="badge <?= status_badge_class($tg['status_tagihan']) ?>">
                    <?= h($tg['status_tagihan']) ?>
                  </span>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
