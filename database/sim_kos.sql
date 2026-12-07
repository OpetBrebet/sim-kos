--
-- PostgreSQL database dump
--


-- Dumped from database version 18.7
-- Dumped by pg_dump version 18.7

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

ALTER TABLE IF EXISTS ONLY public.tagihan DROP CONSTRAINT IF EXISTS fk_tagihan_sewa;
ALTER TABLE IF EXISTS ONLY public.sewa_kontrak DROP CONSTRAINT IF EXISTS fk_sewa_penyewa;
ALTER TABLE IF EXISTS ONLY public.sewa_kontrak DROP CONSTRAINT IF EXISTS fk_sewa_kamar;
ALTER TABLE IF EXISTS ONLY public.penyewa_pekerja DROP CONSTRAINT IF EXISTS fk_pkj_penyewa;
ALTER TABLE IF EXISTS ONLY public.penugasan_perbaikan DROP CONSTRAINT IF EXISTS fk_penugasan_vendor;
ALTER TABLE IF EXISTS ONLY public.penugasan_perbaikan DROP CONSTRAINT IF EXISTS fk_penugasan_laporan;
ALTER TABLE IF EXISTS ONLY public.pembayaran DROP CONSTRAINT IF EXISTS fk_pembayaran_tagihan;
ALTER TABLE IF EXISTS ONLY public.penyewa_mahasiswa DROP CONSTRAINT IF EXISTS fk_mhs_penyewa;
ALTER TABLE IF EXISTS ONLY public.laporan_kerusakan DROP CONSTRAINT IF EXISTS fk_laporan_sebelumnya;
ALTER TABLE IF EXISTS ONLY public.laporan_kerusakan DROP CONSTRAINT IF EXISTS fk_laporan_penyewa;
ALTER TABLE IF EXISTS ONLY public.laporan_kerusakan DROP CONSTRAINT IF EXISTS fk_laporan_detail_fasilitas;
ALTER TABLE IF EXISTS ONLY public.detail_fasilitas_kamar DROP CONSTRAINT IF EXISTS fk_dfk_kamar;
ALTER TABLE IF EXISTS ONLY public.detail_fasilitas_kamar DROP CONSTRAINT IF EXISTS fk_dfk_fasilitas;
ALTER TABLE IF EXISTS ONLY public.vendor_perbaikan DROP CONSTRAINT IF EXISTS vendor_perbaikan_pkey;
ALTER TABLE IF EXISTS ONLY public.sewa_kontrak DROP CONSTRAINT IF EXISTS sewa_kontrak_pkey;
ALTER TABLE IF EXISTS ONLY public.tagihan DROP CONSTRAINT IF EXISTS pk_tagihan;
ALTER TABLE IF EXISTS ONLY public.pembayaran DROP CONSTRAINT IF EXISTS pk_pembayaran;
ALTER TABLE IF EXISTS ONLY public.detail_fasilitas_kamar DROP CONSTRAINT IF EXISTS pk_detail_fasilitas_kamar;
ALTER TABLE IF EXISTS ONLY public.penyewa DROP CONSTRAINT IF EXISTS penyewa_pkey;
ALTER TABLE IF EXISTS ONLY public.penyewa_pekerja DROP CONSTRAINT IF EXISTS penyewa_pekerja_pkey;
ALTER TABLE IF EXISTS ONLY public.penyewa_pekerja DROP CONSTRAINT IF EXISTS penyewa_pekerja_nik_key;
ALTER TABLE IF EXISTS ONLY public.penyewa_mahasiswa DROP CONSTRAINT IF EXISTS penyewa_mahasiswa_pkey;
ALTER TABLE IF EXISTS ONLY public.penyewa_mahasiswa DROP CONSTRAINT IF EXISTS penyewa_mahasiswa_nim_key;
ALTER TABLE IF EXISTS ONLY public.penyewa DROP CONSTRAINT IF EXISTS penyewa_email_key;
ALTER TABLE IF EXISTS ONLY public.penugasan_perbaikan DROP CONSTRAINT IF EXISTS penugasan_perbaikan_pkey;
ALTER TABLE IF EXISTS ONLY public.laporan_kerusakan DROP CONSTRAINT IF EXISTS laporan_kerusakan_pkey;
ALTER TABLE IF EXISTS ONLY public.kamar DROP CONSTRAINT IF EXISTS kamar_pkey;
ALTER TABLE IF EXISTS ONLY public.fasilitas DROP CONSTRAINT IF EXISTS fasilitas_pkey;
DROP TABLE IF EXISTS public.vendor_perbaikan;
DROP TABLE IF EXISTS public.tagihan;
DROP TABLE IF EXISTS public.sewa_kontrak;
DROP TABLE IF EXISTS public.penyewa_pekerja;
DROP TABLE IF EXISTS public.penyewa_mahasiswa;
DROP TABLE IF EXISTS public.penyewa;
DROP TABLE IF EXISTS public.penugasan_perbaikan;
DROP TABLE IF EXISTS public.pembayaran;
DROP TABLE IF EXISTS public.laporan_kerusakan;
DROP TABLE IF EXISTS public.kamar;
DROP TABLE IF EXISTS public.fasilitas;
DROP TABLE IF EXISTS public.detail_fasilitas_kamar;
SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: detail_fasilitas_kamar; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.detail_fasilitas_kamar (
    nomor_kamar character(3) NOT NULL,
    id_fasilitas character(3) NOT NULL,
    jumlah integer NOT NULL,
    kondisi character varying(15) NOT NULL,
    CONSTRAINT chk_dfk_jumlah CHECK ((jumlah >= 1)),
    CONSTRAINT chk_dfk_kondisi CHECK (((kondisi)::text = ANY ((ARRAY['Baik'::character varying, 'Rusak Ringan'::character varying, 'Rusak Berat'::character varying])::text[])))
);


--
-- Name: fasilitas; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.fasilitas (
    id_fasilitas character(3) NOT NULL,
    nama_fasilitas character varying(50) NOT NULL
);


--
-- Name: kamar; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.kamar (
    nomor_kamar character(3) NOT NULL,
    tipe_kamar character varying(20) NOT NULL,
    harga_bulanan numeric(12,2) NOT NULL,
    status_kamar character varying(20) NOT NULL,
    CONSTRAINT chk_kamar_harga CHECK ((harga_bulanan > (0)::numeric)),
    CONSTRAINT chk_kamar_status CHECK (((status_kamar)::text = ANY ((ARRAY['Tersedia'::character varying, 'Terisi'::character varying, 'Dalam Perbaikan'::character varying])::text[])))
);


--
-- Name: laporan_kerusakan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.laporan_kerusakan (
    id_laporan character(4) NOT NULL,
    id_penyewa character(3) NOT NULL,
    nomor_kamar character(3) NOT NULL,
    id_fasilitas character(3) NOT NULL,
    id_laporan_sebelumnya character(4),
    tgl_lapor date NOT NULL,
    deskripsi_kerusakan text NOT NULL,
    status_laporan character varying(15) NOT NULL,
    CONSTRAINT chk_laporan_bukan_diri_sendiri CHECK ((id_laporan_sebelumnya <> id_laporan)),
    CONSTRAINT chk_laporan_status CHECK (((status_laporan)::text = ANY ((ARRAY['Dilaporkan'::character varying, 'Diproses'::character varying, 'Selesai'::character varying])::text[])))
);


--
-- Name: pembayaran; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.pembayaran (
    id_sewa character(4) NOT NULL,
    periode_tagihan character(7) NOT NULL,
    no_urut_bayar integer NOT NULL,
    tgl_bayar date NOT NULL,
    jumlah_bayar numeric(12,2) NOT NULL,
    metode_pembayaran character varying(15) NOT NULL,
    bukti_pembayaran character varying(255) NOT NULL,
    status_verifikasi character varying(25) NOT NULL,
    tgl_verifikasi date,
    CONSTRAINT chk_bayar_jumlah CHECK ((jumlah_bayar > (0)::numeric)),
    CONSTRAINT chk_bayar_metode CHECK (((metode_pembayaran)::text = ANY ((ARRAY['Transfer'::character varying, 'Tunai'::character varying, 'E-Wallet'::character varying])::text[]))),
    CONSTRAINT chk_bayar_status CHECK (((status_verifikasi)::text = ANY ((ARRAY['Menunggu Verifikasi'::character varying, 'Terverifikasi'::character varying, 'Ditolak'::character varying])::text[]))),
    CONSTRAINT chk_bayar_tgl_verifikasi CHECK (((((status_verifikasi)::text = 'Menunggu Verifikasi'::text) AND (tgl_verifikasi IS NULL)) OR (((status_verifikasi)::text <> 'Menunggu Verifikasi'::text) AND (tgl_verifikasi IS NOT NULL)))),
    CONSTRAINT chk_bayar_urut CHECK ((no_urut_bayar > 0))
);


--
-- Name: penugasan_perbaikan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.penugasan_perbaikan (
    id_penugasan character(4) NOT NULL,
    id_laporan character(4) NOT NULL,
    id_vendor character(4) NOT NULL,
    tgl_penugasan date NOT NULL,
    tgl_selesai date,
    biaya_perbaikan numeric(12,2) DEFAULT 0 NOT NULL,
    catatan_hasil text,
    CONSTRAINT chk_penugasan_biaya CHECK ((biaya_perbaikan >= (0)::numeric)),
    CONSTRAINT chk_penugasan_tanggal CHECK ((tgl_selesai >= tgl_penugasan))
);


--
-- Name: penyewa; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.penyewa (
    id_penyewa character(3) NOT NULL,
    nama_lengkap character varying(100) NOT NULL,
    no_hp character varying(15) NOT NULL,
    email character varying(100),
    kontak_darurat character varying(15),
    jenis_penyewa character varying(15) NOT NULL,
    CONSTRAINT chk_jenis_penyewa CHECK (((jenis_penyewa)::text = ANY ((ARRAY['Mahasiswa'::character varying, 'Pekerja'::character varying])::text[])))
);


--
-- Name: penyewa_mahasiswa; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.penyewa_mahasiswa (
    id_penyewa character(3) NOT NULL,
    nim character varying(20) NOT NULL,
    nama_kampus character varying(100) NOT NULL,
    jurusan character varying(50) NOT NULL
);


--
-- Name: penyewa_pekerja; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.penyewa_pekerja (
    id_penyewa character(3) NOT NULL,
    nik character(16) NOT NULL,
    nama_perusahaan character varying(100) NOT NULL,
    jabatan character varying(50) NOT NULL
);


--
-- Name: sewa_kontrak; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sewa_kontrak (
    id_sewa character(4) NOT NULL,
    id_penyewa character(3) NOT NULL,
    nomor_kamar character(3) NOT NULL,
    tgl_mulai date NOT NULL,
    tgl_selesai date NOT NULL,
    harga_sewa numeric(12,2) NOT NULL,
    nominal_deposit numeric(12,2) DEFAULT 0 NOT NULL,
    status_kontrak character varying(15) NOT NULL,
    CONSTRAINT chk_sewa_deposit CHECK ((nominal_deposit >= (0)::numeric)),
    CONSTRAINT chk_sewa_harga CHECK ((harga_sewa > (0)::numeric)),
    CONSTRAINT chk_sewa_status CHECK (((status_kontrak)::text = ANY ((ARRAY['Aktif'::character varying, 'Selesai'::character varying, 'Dibatalkan'::character varying])::text[]))),
    CONSTRAINT chk_sewa_tanggal CHECK ((tgl_selesai > tgl_mulai))
);


--
-- Name: tagihan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.tagihan (
    id_sewa character(4) NOT NULL,
    periode_tagihan character(7) NOT NULL,
    jumlah_tagihan numeric(12,2) NOT NULL,
    tgl_jatuh_tempo date NOT NULL,
    status_tagihan character varying(15) NOT NULL,
    CONSTRAINT chk_tagihan_jumlah CHECK ((jumlah_tagihan > (0)::numeric)),
    CONSTRAINT chk_tagihan_periode CHECK ((periode_tagihan ~ '^[0-9]{4}-(0[1-9]|1[0-2])$'::text)),
    CONSTRAINT chk_tagihan_status CHECK (((status_tagihan)::text = ANY ((ARRAY['Belum Dibayar'::character varying, 'Sebagian'::character varying, 'Lunas'::character varying])::text[])))
);


--
-- Name: vendor_perbaikan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.vendor_perbaikan (
    id_vendor character(4) NOT NULL,
    nama_vendor character varying(100) NOT NULL,
    bidang_jasa character varying(50) NOT NULL,
    no_kontak character varying(15) NOT NULL
);


--
-- Data for Name: detail_fasilitas_kamar; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.detail_fasilitas_kamar VALUES ('A01', 'F01', 1, 'Rusak Ringan');
INSERT INTO public.detail_fasilitas_kamar VALUES ('A01', 'F02', 1, 'Baik');
INSERT INTO public.detail_fasilitas_kamar VALUES ('A02', 'F01', 1, 'Baik');
INSERT INTO public.detail_fasilitas_kamar VALUES ('A03', 'F03', 1, 'Rusak Berat');
INSERT INTO public.detail_fasilitas_kamar VALUES ('B01', 'F04', 1, 'Baik');
INSERT INTO public.detail_fasilitas_kamar VALUES ('B01', 'F03', 2, 'Baik');
INSERT INTO public.detail_fasilitas_kamar VALUES ('B02', 'F01', 1, 'Baik');
INSERT INTO public.detail_fasilitas_kamar VALUES ('B02', 'F04', 1, 'Rusak Ringan');
INSERT INTO public.detail_fasilitas_kamar VALUES ('B03', 'F05', 1, 'Rusak Ringan');


--
-- Data for Name: fasilitas; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.fasilitas VALUES ('F01', 'Kasur Springbed');
INSERT INTO public.fasilitas VALUES ('F02', 'Meja Belajar');
INSERT INTO public.fasilitas VALUES ('F03', 'Lemari Pakaian');
INSERT INTO public.fasilitas VALUES ('F04', 'AC');
INSERT INTO public.fasilitas VALUES ('F05', 'Pemanas Air');


--
-- Data for Name: kamar; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.kamar VALUES ('A01', 'Standar', 1200000.00, 'Terisi');
INSERT INTO public.kamar VALUES ('A02', 'Standar', 1200000.00, 'Tersedia');
INSERT INTO public.kamar VALUES ('A03', 'Standar', 1250000.00, 'Dalam Perbaikan');
INSERT INTO public.kamar VALUES ('B01', 'AC', 1750000.00, 'Tersedia');
INSERT INTO public.kamar VALUES ('B02', 'AC', 1750000.00, 'Terisi');
INSERT INTO public.kamar VALUES ('B03', 'AC VIP', 2100000.00, 'Terisi');


--
-- Data for Name: laporan_kerusakan; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.laporan_kerusakan VALUES ('L001', 'P01', 'A01', 'F02', NULL, '2026-08-15', 'Engsel laci meja lepas', 'Selesai');
INSERT INTO public.laporan_kerusakan VALUES ('L002', 'P02', 'B02', 'F04', NULL, '2026-09-03', 'AC kurang dingin', 'Selesai');
INSERT INTO public.laporan_kerusakan VALUES ('L003', 'P02', 'B02', 'F04', 'L002', '2026-09-12', 'AC bocor setelah dicuci', 'Diproses');
INSERT INTO public.laporan_kerusakan VALUES ('L004', 'P06', 'B03', 'F05', NULL, '2026-09-14', 'Pemanas air tidak mau menyala', 'Diproses');
INSERT INTO public.laporan_kerusakan VALUES ('L005', 'P01', 'A01', 'F01', NULL, '2026-09-16', 'Pegas kasur berbunyi', 'Diproses');


--
-- Data for Name: pembayaran; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.pembayaran VALUES ('S001', '2026-08', 1, '2026-08-05', 1200000.00, 'Transfer', 'b1.jpg', 'Terverifikasi', '2026-08-06');
INSERT INTO public.pembayaran VALUES ('S001', '2026-09', 1, '2026-09-07', 600000.00, 'E-Wallet', 'b2.jpg', 'Terverifikasi', '2026-09-08');
INSERT INTO public.pembayaran VALUES ('S003', '2026-09', 1, '2026-09-10', 2100000.00, 'Tunai', 'b3.jpg', 'Ditolak', '2026-09-11');
INSERT INTO public.pembayaran VALUES ('S003', '2026-09', 2, '2026-09-12', 2100000.00, 'Transfer', 'b4.jpg', 'Menunggu Verifikasi', NULL);


--
-- Data for Name: penugasan_perbaikan; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.penugasan_perbaikan VALUES ('PG01', 'L001', 'V002', '2026-08-16', '2026-08-17', 75000.00, 'Penggantian engsel laci');
INSERT INTO public.penugasan_perbaikan VALUES ('PG02', 'L002', 'V001', '2026-09-04', '2026-09-04', 100000.00, 'Pembersihan filter AC');
INSERT INTO public.penugasan_perbaikan VALUES ('PG03', 'L003', 'V001', '2026-09-13', NULL, 0.00, 'Perbaikan AC');
INSERT INTO public.penugasan_perbaikan VALUES ('PG04', 'L004', 'V003', '2026-09-15', NULL, 150000.00, 'Pengecekan pemanas air');
INSERT INTO public.penugasan_perbaikan VALUES ('PG05', 'L005', 'V002', '2026-09-18', NULL, 300000.00, 'Penggantian pegas kasur');


--
-- Data for Name: penyewa; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.penyewa VALUES ('P01', 'Andi Pratama', '081234567801', 'andiP@apps.ipb.ac.id', '081111111101', 'Mahasiswa');
INSERT INTO public.penyewa VALUES ('P02', 'Siti Rahma', '081234567802', 'sitiR@apps.ipb.ac.id', '081111111102', 'Mahasiswa');
INSERT INTO public.penyewa VALUES ('P03', 'Budi Santoso', '081234567803', 'budiS@apps.ipb.ac.id', '081111111103', 'Mahasiswa');
INSERT INTO public.penyewa VALUES ('P04', 'Nadia Putri', '081234567804', 'nadiaP@apps.ipb.ac.id', '081111111104', 'Mahasiswa');
INSERT INTO public.penyewa VALUES ('P05', 'Rizky Maulana', '081234567805', 'rizkyM@apps.ipb.ac.id', '081111111105', 'Mahasiswa');
INSERT INTO public.penyewa VALUES ('P06', 'Dimas Anggara', '081234567806', 'dimasA@gmail.com', '081111111106', 'Pekerja');
INSERT INTO public.penyewa VALUES ('P07', 'Fajar Nugroho', '081234567807', 'fajarN@gmail.com', '081111111107', 'Pekerja');
INSERT INTO public.penyewa VALUES ('P08', 'Rina Wijaya', '081234567808', 'rinaW@gmail.com', '081111111108', 'Pekerja');
INSERT INTO public.penyewa VALUES ('P09', 'Hendra Kusuma', '081234567809', 'hendraK@gmail.com', NULL, 'Pekerja');
INSERT INTO public.penyewa VALUES ('P10', 'Maya Sari', '081234567810', NULL, '081111111110', 'Pekerja');


--
-- Data for Name: penyewa_mahasiswa; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.penyewa_mahasiswa VALUES ('P01', 'M0403251001', 'IPB University', 'Ilmu Komputer');
INSERT INTO public.penyewa_mahasiswa VALUES ('P02', 'M0403251002', 'IPB University', 'Statistika dan Sains Data');
INSERT INTO public.penyewa_mahasiswa VALUES ('P03', 'G6401241015', 'IPB University', 'Ilmu Komputer');
INSERT INTO public.penyewa_mahasiswa VALUES ('P04', 'H2401241022', 'IPB University', 'Aktuaria');
INSERT INTO public.penyewa_mahasiswa VALUES ('P05', 'F3401241008', 'IPB University', 'Kecerdasan Buatan');


--
-- Data for Name: penyewa_pekerja; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.penyewa_pekerja VALUES ('P06', '3201011205980001', 'PT Telkom', 'Engineer');
INSERT INTO public.penyewa_pekerja VALUES ('P07', '3201012308970002', 'Bank Mandiri', 'Satpam');
INSERT INTO public.penyewa_pekerja VALUES ('P08', '3271044501990003', 'RSUD Kota Bogor', 'Apoteker');
INSERT INTO public.penyewa_pekerja VALUES ('P09', '3271021911950004', 'PT PN', 'Staf');
INSERT INTO public.penyewa_pekerja VALUES ('P10', '3201225607990005', 'Balai Penelitian', 'Peneliti');


--
-- Data for Name: sewa_kontrak; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.sewa_kontrak VALUES ('S001', 'P01', 'A01', '2026-08-01', '2027-01-31', 1200000.00, 500000.00, 'Aktif');
INSERT INTO public.sewa_kontrak VALUES ('S002', 'P02', 'B02', '2026-09-01', '2027-02-28', 1750000.00, 750000.00, 'Aktif');
INSERT INTO public.sewa_kontrak VALUES ('S003', 'P06', 'B03', '2026-08-01', '2027-01-31', 2100000.00, 1000000.00, 'Aktif');
INSERT INTO public.sewa_kontrak VALUES ('S004', 'P03', 'A02', '2026-01-01', '2026-06-30', 1200000.00, 500000.00, 'Selesai');
INSERT INTO public.sewa_kontrak VALUES ('S005', 'P07', 'A03', '2026-07-01', '2026-12-31', 1250000.00, 500000.00, 'Aktif');
INSERT INTO public.sewa_kontrak VALUES ('S006', 'P04', 'A02', '2026-12-01', '2027-05-31', 1200000.00, 0.00, 'Dibatalkan');


--
-- Data for Name: tagihan; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.tagihan VALUES ('S001', '2026-08', 1200000.00, '2026-08-10', 'Lunas');
INSERT INTO public.tagihan VALUES ('S001', '2026-09', 1200000.00, '2026-09-10', 'Sebagian');
INSERT INTO public.tagihan VALUES ('S002', '2026-09', 1750000.00, '2026-09-10', 'Belum Dibayar');
INSERT INTO public.tagihan VALUES ('S003', '2026-09', 2100000.00, '2026-09-10', 'Belum Dibayar');
INSERT INTO public.tagihan VALUES ('S004', '2026-06', 1200000.00, '2026-06-10', 'Belum Dibayar');


--
-- Data for Name: vendor_perbaikan; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.vendor_perbaikan VALUES ('V001', 'CV Sejuk Teknik Bogor', 'Servis AC', '085611112221');
INSERT INTO public.vendor_perbaikan VALUES ('V002', 'Berkah Kayu Furniture', 'Perbaikan furnitur', '085611112222');
INSERT INTO public.vendor_perbaikan VALUES ('V003', 'Tirta Jaya Plumbing', 'Instalasi Air', '085611112223');
INSERT INTO public.vendor_perbaikan VALUES ('V004', 'Sinar Listrik Mandiri', 'Kelistrikan', '085611112224');
INSERT INTO public.vendor_perbaikan VALUES ('V005', 'Karya Bangunan Sentosa', 'Renovasi Cat', '085611112225');


--
-- Name: fasilitas fasilitas_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fasilitas
    ADD CONSTRAINT fasilitas_pkey PRIMARY KEY (id_fasilitas);


--
-- Name: kamar kamar_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.kamar
    ADD CONSTRAINT kamar_pkey PRIMARY KEY (nomor_kamar);


--
-- Name: laporan_kerusakan laporan_kerusakan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.laporan_kerusakan
    ADD CONSTRAINT laporan_kerusakan_pkey PRIMARY KEY (id_laporan);


--
-- Name: penugasan_perbaikan penugasan_perbaikan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.penugasan_perbaikan
    ADD CONSTRAINT penugasan_perbaikan_pkey PRIMARY KEY (id_penugasan);


--
-- Name: penyewa penyewa_email_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.penyewa
    ADD CONSTRAINT penyewa_email_key UNIQUE (email);


--
-- Name: penyewa_mahasiswa penyewa_mahasiswa_nim_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.penyewa_mahasiswa
    ADD CONSTRAINT penyewa_mahasiswa_nim_key UNIQUE (nim);


--
-- Name: penyewa_mahasiswa penyewa_mahasiswa_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.penyewa_mahasiswa
    ADD CONSTRAINT penyewa_mahasiswa_pkey PRIMARY KEY (id_penyewa);


--
-- Name: penyewa_pekerja penyewa_pekerja_nik_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.penyewa_pekerja
    ADD CONSTRAINT penyewa_pekerja_nik_key UNIQUE (nik);


--
-- Name: penyewa_pekerja penyewa_pekerja_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.penyewa_pekerja
    ADD CONSTRAINT penyewa_pekerja_pkey PRIMARY KEY (id_penyewa);


--
-- Name: penyewa penyewa_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.penyewa
    ADD CONSTRAINT penyewa_pkey PRIMARY KEY (id_penyewa);


--
-- Name: detail_fasilitas_kamar pk_detail_fasilitas_kamar; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_fasilitas_kamar
    ADD CONSTRAINT pk_detail_fasilitas_kamar PRIMARY KEY (nomor_kamar, id_fasilitas);


--
-- Name: pembayaran pk_pembayaran; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pembayaran
    ADD CONSTRAINT pk_pembayaran PRIMARY KEY (id_sewa, periode_tagihan, no_urut_bayar);


--
-- Name: tagihan pk_tagihan; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tagihan
    ADD CONSTRAINT pk_tagihan PRIMARY KEY (id_sewa, periode_tagihan);


--
-- Name: sewa_kontrak sewa_kontrak_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sewa_kontrak
    ADD CONSTRAINT sewa_kontrak_pkey PRIMARY KEY (id_sewa);


--
-- Name: vendor_perbaikan vendor_perbaikan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vendor_perbaikan
    ADD CONSTRAINT vendor_perbaikan_pkey PRIMARY KEY (id_vendor);


--
-- Name: detail_fasilitas_kamar fk_dfk_fasilitas; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_fasilitas_kamar
    ADD CONSTRAINT fk_dfk_fasilitas FOREIGN KEY (id_fasilitas) REFERENCES public.fasilitas(id_fasilitas) ON DELETE RESTRICT;


--
-- Name: detail_fasilitas_kamar fk_dfk_kamar; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_fasilitas_kamar
    ADD CONSTRAINT fk_dfk_kamar FOREIGN KEY (nomor_kamar) REFERENCES public.kamar(nomor_kamar) ON DELETE CASCADE;


--
-- Name: laporan_kerusakan fk_laporan_detail_fasilitas; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.laporan_kerusakan
    ADD CONSTRAINT fk_laporan_detail_fasilitas FOREIGN KEY (nomor_kamar, id_fasilitas) REFERENCES public.detail_fasilitas_kamar(nomor_kamar, id_fasilitas) ON DELETE RESTRICT;


--
-- Name: laporan_kerusakan fk_laporan_penyewa; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.laporan_kerusakan
    ADD CONSTRAINT fk_laporan_penyewa FOREIGN KEY (id_penyewa) REFERENCES public.penyewa(id_penyewa) ON DELETE RESTRICT;


--
-- Name: laporan_kerusakan fk_laporan_sebelumnya; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.laporan_kerusakan
    ADD CONSTRAINT fk_laporan_sebelumnya FOREIGN KEY (id_laporan_sebelumnya) REFERENCES public.laporan_kerusakan(id_laporan);


--
-- Name: penyewa_mahasiswa fk_mhs_penyewa; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.penyewa_mahasiswa
    ADD CONSTRAINT fk_mhs_penyewa FOREIGN KEY (id_penyewa) REFERENCES public.penyewa(id_penyewa) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: pembayaran fk_pembayaran_tagihan; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pembayaran
    ADD CONSTRAINT fk_pembayaran_tagihan FOREIGN KEY (id_sewa, periode_tagihan) REFERENCES public.tagihan(id_sewa, periode_tagihan) ON DELETE RESTRICT;


--
-- Name: penugasan_perbaikan fk_penugasan_laporan; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.penugasan_perbaikan
    ADD CONSTRAINT fk_penugasan_laporan FOREIGN KEY (id_laporan) REFERENCES public.laporan_kerusakan(id_laporan) ON DELETE RESTRICT;


--
-- Name: penugasan_perbaikan fk_penugasan_vendor; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.penugasan_perbaikan
    ADD CONSTRAINT fk_penugasan_vendor FOREIGN KEY (id_vendor) REFERENCES public.vendor_perbaikan(id_vendor) ON DELETE RESTRICT;


--
-- Name: penyewa_pekerja fk_pkj_penyewa; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.penyewa_pekerja
    ADD CONSTRAINT fk_pkj_penyewa FOREIGN KEY (id_penyewa) REFERENCES public.penyewa(id_penyewa) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: sewa_kontrak fk_sewa_kamar; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sewa_kontrak
    ADD CONSTRAINT fk_sewa_kamar FOREIGN KEY (nomor_kamar) REFERENCES public.kamar(nomor_kamar) ON DELETE RESTRICT;


--
-- Name: sewa_kontrak fk_sewa_penyewa; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sewa_kontrak
    ADD CONSTRAINT fk_sewa_penyewa FOREIGN KEY (id_penyewa) REFERENCES public.penyewa(id_penyewa) ON DELETE RESTRICT;


--
-- Name: tagihan fk_tagihan_sewa; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tagihan
    ADD CONSTRAINT fk_tagihan_sewa FOREIGN KEY (id_sewa) REFERENCES public.sewa_kontrak(id_sewa) ON DELETE RESTRICT;


--
-- PostgreSQL database dump complete
--


