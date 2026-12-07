document.addEventListener('DOMContentLoaded', function () {
  // Mobile navigation toggle
  var navToggle = document.querySelector('[data-nav-toggle]');
  var navMenu = document.querySelector('[data-nav-menu]');
  if (navToggle && navMenu) {
    navToggle.addEventListener('click', function () {
      var expanded = navToggle.getAttribute('aria-expanded') === 'true';
      navToggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
      navMenu.classList.toggle('is-open', !expanded);
    });
  }

  // Konfirmasi hapus data (Delete confirmation)
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      var msg = form.getAttribute('data-confirm') || 'Yakin ingin menghapus data ini?';
      if (!window.confirm(msg)) {
        event.preventDefault();
      }
    });
  });

  // Toggle subform Mahasiswa / Pekerja pada form Penyewa
  var jenisSelect = document.querySelector('[data-jenis-penyewa]');
  var boxMhs = document.querySelector('[data-subform="Mahasiswa"]');
  var boxPkj = document.querySelector('[data-subform="Pekerja"]');

  function syncPenyewaSubform() {
    if (!jenisSelect || !boxMhs || !boxPkj) return;
    var val = jenisSelect.value;
    var isMhs = val === 'Mahasiswa';
    boxMhs.hidden = !isMhs;
    boxPkj.hidden = isMhs;

    boxMhs.querySelectorAll('input').forEach(function (el) {
      el.required = isMhs;
      el.disabled = !isMhs;
    });
    boxPkj.querySelectorAll('input').forEach(function (el) {
      el.required = !isMhs;
      el.disabled = isMhs;
    });
  }

  if (jenisSelect) {
    jenisSelect.addEventListener('change', syncPenyewaSubform);
    syncPenyewaSubform();
  }

  // Auto-fill harga sewa ketika memilih kamar di form Kontrak Sewa
  var kamarSelect = document.querySelector('[data-kamar-harga]');
  var hargaInput = document.querySelector('[data-target-harga]');
  if (kamarSelect && hargaInput) {
    kamarSelect.addEventListener('change', function () {
      var opt = kamarSelect.options[kamarSelect.selectedIndex];
      var price = opt ? opt.getAttribute('data-harga') : '';
      if (price && !hargaInput.dataset.userEdited) {
        hargaInput.value = price;
      }
    });
    hargaInput.addEventListener('input', function () {
      hargaInput.dataset.userEdited = '1';
    });
  }

  // Auto-fill jumlah tagihan ketika memilih kontrak sewa di form Tagihan
  var sewaSelect = document.querySelector('[data-sewa-harga]');
  var tagihanInput = document.querySelector('[data-target-tagihan]');
  if (sewaSelect && tagihanInput) {
    sewaSelect.addEventListener('change', function () {
      var opt = sewaSelect.options[sewaSelect.selectedIndex];
      var price = opt ? opt.getAttribute('data-harga') : '';
      if (price && !tagihanInput.dataset.userEdited) {
        tagihanInput.value = price;
      }
    });
    tagihanInput.addEventListener('input', function () {
      tagihanInput.dataset.userEdited = '1';
    });
  }

  // Sinkronisasi tanggal verifikasi pada form Pembayaran sesuai constraint chk_bayar_tgl_verifikasi
  var verifSelect = document.querySelector('[data-status-verif]');
  var tglVerifInput = document.querySelector('[data-tgl-verif]');
  function syncVerifDate() {
    if (!verifSelect || !tglVerifInput) return;
    var waiting = verifSelect.value === 'Menunggu Verifikasi';
    if (waiting) {
      tglVerifInput.value = '';
      tglVerifInput.readOnly = true;
      tglVerifInput.required = false;
    } else {
      tglVerifInput.readOnly = false;
      tglVerifInput.required = true;
      if (!tglVerifInput.value) {
        tglVerifInput.value = new Date().toISOString().slice(0, 10);
      }
    }
  }
  if (verifSelect && tglVerifInput) {
    verifSelect.addEventListener('change', syncVerifDate);
    syncVerifDate();
  }

  // Indikator loading saat form dikirim (R-27 loading state)
  document.querySelectorAll('form').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (event.defaultPrevented) return;
      var submitBtn = form.querySelector('button[type="submit"]');
      if (submitBtn && !submitBtn.disabled) {
        submitBtn.classList.add('is-submitting');
        submitBtn.setAttribute('aria-busy', 'true');
        if (submitBtn.textContent.trim().length < 24) {
          submitBtn.textContent = 'Memproses...';
        }
      }
    });
  });

  // Tutup menu mobile dengan tombol Escape (R-32 keyboard accessibility)
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && navToggle && navMenu && navMenu.classList.contains('is-open')) {
      navMenu.classList.remove('is-open');
      navToggle.setAttribute('aria-expanded', 'false');
      navToggle.focus();
    }
  });
});
