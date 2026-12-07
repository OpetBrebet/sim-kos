<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
$pdo = get_db();

// Ringkasan operasional langsung dari basis data PostgreSQL
$kamarStats = $pdo->query("
    SELECT
        COUNT(*) AS total,
        COUNT(*) FILTER (WHERE status_kamar = 'Tersedia') AS tersedia,
        COUNT(*) FILTER (WHERE status_kamar = 'Terisi') AS terisi,
        COUNT(*) FILTER (WHERE status_kamar = 'Dalam Perbaikan') AS perbaikan
    FROM kamar
")->fetch();

$kontrakAktif = (int) $pdo->query("SELECT COUNT(*) FROM sewa_kontrak WHERE status_kontrak = 'Aktif'")->fetchColumn();

$tagihanSummary = $pdo->query("
    SELECT
        COUNT(*) FILTER (WHERE status_tagihan <> 'Lunas') AS belum_lunas,
        COALESCE(SUM(jumlah_tagihan) FILTER (WHERE status_tagihan <> 'Lunas'), 0) AS nominal_belum_lunas
    FROM tagihan
")->fetch();

$verifPending = (int) $pdo->query("SELECT COUNT(*) FROM pembayaran WHERE status_verifikasi = 'Menunggu Verifikasi'")->fetchColumn();

$pendapatanTotal = (float) $pdo->query("
    SELECT COALESCE(SUM(jumlah_bayar), 0)
    FROM pembayaran
    WHERE status_verifikasi = 'Terverifikasi'
")->fetchColumn();

// Tagihan yang perlu tindak lanjut (Belum Dibayar / Sebagian)
$tagihanPrioritas = $pdo->query("
    SELECT
        t.id_sewa,
        t.periode_tagihan,
        t.jumlah_tagihan,
        t.tgl_jatuh_tempo,
        t.status_tagihan,
        p.nama_lengkap,
        sk.nomor_kamar,
        COALESCE(SUM(pb.jumlah_bayar) FILTER (WHERE pb.status_verifikasi = 'Terverifikasi'), 0) AS total_terverifikasi,
        COUNT(pb.no_urut_bayar) FILTER (WHERE pb.status_verifikasi = 'Menunggu Verifikasi') AS menunggu_verif
    FROM tagihan t
    JOIN sewa_kontrak sk ON t.id_sewa = sk.id_sewa
    JOIN penyewa p ON sk.id_penyewa = p.id_penyewa
    LEFT JOIN pembayaran pb ON t.id_sewa = pb.id_sewa AND t.periode_tagihan = pb.periode_tagihan
    WHERE t.status_tagihan <> 'Lunas'
    GROUP BY t.id_sewa, t.periode_tagihan, t.jumlah_tagihan, t.tgl_jatuh_tempo, t.status_tagihan, p.nama_lengkap, sk.nomor_kamar
    ORDER BY t.tgl_jatuh_tempo ASC
")->fetchAll();

// Kamar tersedia siap disewakan (Mission Objective 6a)
$kamarTersedia = $pdo->query("
    SELECT k.nomor_kamar, k.tipe_kamar, k.harga_bulanan
    FROM kamar k
    WHERE k.status_kamar = 'Tersedia'
    ORDER BY k.nomor_kamar
")->fetchAll();

$fasilitasTersediaRows = $pdo->query("
    SELECT dfk.nomor_kamar, f.nama_fasilitas, dfk.jumlah, dfk.kondisi
    FROM detail_fasilitas_kamar dfk
    JOIN fasilitas f ON dfk.id_fasilitas = f.id_fasilitas
    ORDER BY dfk.nomor_kamar, f.nama_fasilitas
")->fetchAll();
$fasilitasTersediaByKamar = [];
foreach ($fasilitasTersediaRows as $fr) {
    $fasilitasTersediaByKamar[trim($fr['nomor_kamar'])][] = $fr;
}

// Laporan kerusakan yang sedang berjalan
$kerusakanAktif = $pdo->query("
    SELECT
        lk.id_laporan,
        lk.nomor_kamar,
        f.nama_fasilitas,
        p.nama_lengkap AS pelapor,
        lk.deskripsi_kerusakan,
        lk.status_laporan,
        lk.tgl_lapor,
        vp.nama_vendor
    FROM laporan_kerusakan lk
    JOIN penyewa p ON lk.id_penyewa = p.id_penyewa
    JOIN fasilitas f ON lk.id_fasilitas = f.id_fasilitas
    LEFT JOIN penugasan_perbaikan pp ON lk.id_laporan = pp.id_laporan
    LEFT JOIN vendor_perbaikan vp ON pp.id_vendor = vp.id_vendor
    WHERE lk.status_laporan <> 'Selesai'
    ORDER BY lk.tgl_lapor DESC
")->fetchAll();

$pageTitle = 'Beranda Operasional';
$activeNav = 'home';
$basePath = '';
require __DIR__ . '/layout/header.php';
?>

<div class="page-head">
  <div>
    <h1 class="page-title">Beranda</h1>
  </div>
  <div class="head-actions">
    <a class="btn btn-primary" href="sewa/create.php">Buat Kontrak Sewa</a>
    <a class="btn btn-secondary" href="tagihan/create.php">Terbitkan Tagihan</a>
  </div>
</div>

<section class="summary-strip" aria-label="Ringkasan data kos">
  <div class="metric-box">
    <div class="metric-label">Kamar Terisi</div>
    <div class="metric-value"><?= (int) $kamarStats['terisi'] ?> / <?= (int) $kamarStats['total'] ?></div>
    <div class="metric-note"><?= (int) $kamarStats['tersedia'] ?> tersedia, <?= (int) $kamarStats['perbaikan'] ?> perbaikan</div>
  </div>
  <div class="metric-box">
    <div class="metric-label">Kontrak Aktif</div>
    <div class="metric-value"><?= $kontrakAktif ?></div>
  </div>
  <div class="metric-box">
    <div class="metric-label">Tagihan Belum Lunas</div>
    <div class="metric-value"><?= (int) $tagihanSummary['belum_lunas'] ?></div>
    <div class="metric-note"><?= $verifPending ?> menunggu verifikasi</div>
  </div>
  <div class="metric-box">
    <div class="metric-label">Pendapatan Terverifikasi</div>
    <div class="metric-value"><?= rupiah($pendapatanTotal) ?></div>
  </div>
</section>

<section class="panel" aria-labelledby="heading-tagihan">
  <div class="panel-head">
    <h2 id="heading-tagihan" class="panel-title">Tagihan Perlu Tindak Lanjut</h2>
    <a class="btn btn-secondary btn-sm" href="tagihan/index.php">Semua Tagihan</a>
  </div>
  <?php if (!$tagihanPrioritas): ?>
    <div class="empty-state">
      <p>Seluruh tagihan sewa saat ini sudah berstatus Lunas. Terbitkan tagihan periode baru saat memasuki bulan berikutnya.</p>
      <a class="btn btn-primary btn-sm" href="tagihan/create.php">Terbitkan Tagihan Baru</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Periode</th>
            <th>Jatuh Tempo</th>
            <th>ID Sewa</th>
            <th>Penyewa</th>
            <th>Kamar</th>
            <th>Tagihan</th>
            <th>Terbayar</th>
            <th>Menunggu Verif</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($tagihanPrioritas as $row): ?>
            <tr>
              <td class="num"><strong><?= h(trim($row['periode_tagihan'])) ?></strong></td>
              <td class="num"><?= tgl_id($row['tgl_jatuh_tempo']) ?></td>
              <td class="num"><?= h(trim($row['id_sewa'])) ?></td>
              <td><strong><?= h($row['nama_lengkap']) ?></strong></td>
              <td class="num"><?= h(trim($row['nomor_kamar'])) ?></td>
              <td class="num"><?= rupiah($row['jumlah_tagihan']) ?></td>
              <td class="num"><?= rupiah($row['total_terverifikasi']) ?></td>
              <td class="num">
                <?php if ((int) $row['menunggu_verif'] > 0): ?>
                  <span class="badge badge-warn"><?= (int) $row['menunggu_verif'] ?></span>
                <?php else: ?>
                  0
                <?php endif; ?>
              </td>
              <td>
                <span class="badge <?= status_badge_class($row['status_tagihan']) ?>">
                  <?= h($row['status_tagihan']) ?>
                </span>
              </td>
              <td class="col-actions">
                <a class="btn btn-primary btn-sm" href="tagihan/bayar.php?id_sewa=<?= urlencode(trim($row['id_sewa'])) ?>&amp;periode=<?= urlencode(trim($row['periode_tagihan'])) ?>">
                  Kelola Bayar
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<section class="panel" aria-labelledby="heading-kamar">
  <div class="panel-head">
    <h2 id="heading-kamar" class="panel-title">Kamar Tersedia</h2>
    <a class="btn btn-secondary btn-sm" href="kamar/index.php">Semua Kamar</a>
  </div>
  <?php if (!$kamarTersedia): ?>
    <div class="empty-state">
      <p>Belum ada kamar berstatus Tersedia saat ini. Periksa status kamar yang selesai kontrak atau selesai perbaikan.</p>
      <a class="btn btn-secondary btn-sm" href="kamar/index.php">Periksa Daftar Kamar</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Kamar</th>
            <th>Tipe</th>
            <th>Fasilitas Terpasang</th>
            <th>Harga/Bulan</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($kamarTersedia as $k): ?>
            <?php $no = trim($k['nomor_kamar']); $fas = $fasilitasTersediaByKamar[$no] ?? []; ?>
            <tr>
              <td class="num"><strong><?= h($no) ?></strong></td>
              <td><?= h($k['tipe_kamar']) ?></td>
              <td>
                <?php if (!$fas): ?>
                  <span class="muted">-</span>
                <?php else: ?>
                  <ul class="facility-list">
                    <?php foreach ($fas as $f): ?>
                      <li><?= h($f['nama_fasilitas']) ?> (<?= (int) $f['jumlah'] ?>, <?= h($f['kondisi']) ?>)</li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
              </td>
              <td class="num"><?= rupiah($k['harga_bulanan']) ?></td>
              <td class="col-actions">
                <a class="btn btn-secondary btn-sm" href="sewa/create.php?kamar=<?= urlencode($no) ?>">
                  Buat Kontrak
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<section class="panel" aria-labelledby="heading-kerusakan">
  <div class="panel-head">
    <h2 id="heading-kerusakan" class="panel-title">Laporan Kerusakan Aktif</h2>
    <div class="action-group">
      <a class="btn btn-secondary btn-sm" href="kerusakan/create.php">Catat Laporan</a>
      <a class="btn btn-secondary btn-sm" href="kerusakan/index.php">Semua Laporan</a>
    </div>
  </div>
  <?php if (!$kerusakanAktif): ?>
    <div class="empty-state">
      <p>Tidak ada laporan kerusakan yang masih terbuka. Semua fasilitas kamar dalam kondisi terkendali.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Tanggal</th>
            <th>Kamar</th>
            <th>Fasilitas</th>
            <th>Pelapor</th>
            <th>Keluhan</th>
            <th>Vendor</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($kerusakanAktif as $lk): ?>
            <tr>
              <td class="num"><strong><?= h(trim($lk['id_laporan'])) ?></strong></td>
              <td class="num"><?= tgl_id($lk['tgl_lapor']) ?></td>
              <td class="num"><strong><?= h(trim($lk['nomor_kamar'])) ?></strong></td>
              <td><?= h($lk['nama_fasilitas']) ?></td>
              <td><?= h($lk['pelapor']) ?></td>
              <td><?= h($lk['deskripsi_kerusakan']) ?></td>
              <td><?= $lk['nama_vendor'] ? h($lk['nama_vendor']) : '-' ?></td>
              <td>
                <span class="badge <?= status_badge_class($lk['status_laporan']) ?>">
                  <?= h($lk['status_laporan']) ?>
                </span>
              </td>
              <td class="col-actions">
                <a class="btn btn-secondary btn-sm" href="kerusakan/edit.php?id=<?= urlencode(trim($lk['id_laporan'])) ?>">Detail</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/layout/footer.php'; ?>
