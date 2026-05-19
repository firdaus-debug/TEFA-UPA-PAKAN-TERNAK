DROP TABLE IF EXISTS `bahan_produksi`;
CREATE TABLE `bahan_produksi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_produksi` int(11) NOT NULL COMMENT 'ID sesi produksi',
  `id_bahan` int(11) NOT NULL COMMENT 'ID bahan baku',
  `jumlah_pakai` decimal(12,2) NOT NULL COMMENT 'Jumlah bahan yang dipakai',
  `satuan` varchar(20) DEFAULT 'kg',
  PRIMARY KEY (`id`),
  KEY `fk_bp_produksi` (`id_produksi`),
  KEY `fk_bp_bahan` (`id_bahan`),
  CONSTRAINT `fk_bp_bahan` FOREIGN KEY (`id_bahan`) REFERENCES `stok_bahan` (`id`),
  CONSTRAINT `fk_bp_produksi` FOREIGN KEY (`id_produksi`) REFERENCES `produksi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Catatan pemakaian bahan produksi';

LOCK TABLES `bahan_produksi` WRITE;
UNLOCK TABLES;

DROP TABLE IF EXISTS `detail_transaksi`;
CREATE TABLE `detail_transaksi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_transaksi` int(11) NOT NULL,
  `id_produk` int(11) NOT NULL,
  `jumlah` decimal(12,2) NOT NULL,
  `harga_satuan` decimal(12,2) NOT NULL,
  `subtotal` decimal(14,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_transaksi` (`id_transaksi`),
  KEY `id_produk` (`id_produk`),
  CONSTRAINT `detail_transaksi_ibfk_1` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id`) ON DELETE CASCADE,
  CONSTRAINT `detail_transaksi_ibfk_2` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

LOCK TABLES `detail_transaksi` WRITE;
UNLOCK TABLES;

DROP TABLE IF EXISTS `dokumentasi`;

CREATE TABLE `dokumentasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `judul` varchar(200) NOT NULL,
  `kategori` enum('kegiatan','transaksi','produksi','lainnya') DEFAULT 'kegiatan',
  `file_path` varchar(255) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `uploaded_by` (`uploaded_by`),
  CONSTRAINT `dokumentasi_ibfk_1` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
LOCK TABLES `dokumentasi` WRITE;
UNLOCK TABLES;

DROP TABLE IF EXISTS `layanan`;

CREATE TABLE `layanan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_layanan` varchar(200) NOT NULL,
  `kategori` enum('konsultasi','jasa_pengolahan','eduwisata','kurban','penjualan') NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `harga` decimal(12,2) DEFAULT 0.00,
  `icon` varchar(50) DEFAULT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

LOCK TABLES `layanan` WRITE;

INSERT INTO `layanan` VALUES (1,'Konsultasi Peternak','konsultasi','Layanan konsultasi profesional seputar peternakan dan nutrisi pakan ternak.',0.00,'fas fa-comments','aktif','2026-04-16 16:29:01'),(2,'Jasa Mixing Pakan','jasa_pengolahan','Layanan pencampuran bahan pakan sesuai formulasi yang diinginkan pelanggan.',0.00,'fas fa-blender','aktif','2026-04-16 16:29:01'),(3,'Jasa Grinding','jasa_pengolahan','Layanan penggilingan bahan baku pakan menjadi ukuran partikel yang diinginkan.',0.00,'fas fa-cogs','aktif','2026-04-16 16:29:01'),(4,'Jasa Pelleting','jasa_pengolahan','Layanan pembuatan pakan bentuk pellet dengan mesin pelleting modern.',0.00,'fas fa-industry','aktif','2026-04-16 16:29:01'),(5,'Eduwisata Peternakan','eduwisata','Program wisata edukasi peternakan dan pengolahan pakan.',0.00,'fas fa-graduation-cap','aktif','2026-04-16 16:29:01'),(6,'Program Kurban - Penitipan Domba','kurban','Program penitipan domba/kambing untuk kebutuhan kurban.',0.00,'fas fa-mosque','aktif','2026-04-16 16:29:01'),(7,'Penjualan Telur & Susu','penjualan','Penjualan telur ayam dan susu sapi segar hasil produksi peternakan TEFA.',0.00,'fas fa-egg','aktif','2026-04-16 16:29:01'),(8,'Konsultasi Peternak','konsultasi','Layanan konsultasi profesional seputar peternakan dan nutrisi pakan ternak bersama tim ahli berpengalaman.',0.00,'fas fa-comments','aktif','2026-04-21 04:57:46'),(9,'Jasa Mixing Pakan','jasa_pengolahan','Layanan pencampuran bahan pakan sesuai formulasi yang diinginkan pelanggan.',0.00,'fas fa-blender','aktif','2026-04-21 04:57:46'),(10,'Jasa Grinding','jasa_pengolahan','Layanan penggilingan bahan baku pakan menjadi ukuran partikel yang diinginkan.',0.00,'fas fa-cogs','aktif','2026-04-21 04:57:46'),(11,'Jasa Pelleting','jasa_pengolahan','Layanan pembuatan pakan bentuk pellet dengan mesin pelleting modern.',0.00,'fas fa-industry','aktif','2026-04-21 04:57:46'),(12,'Eduwisata Peternakan','eduwisata','Program wisata edukasi peternakan dan pengolahan pakan untuk pelajar, mahasiswa, dan masyarakat umum.',0.00,'fas fa-graduation-cap','aktif','2026-04-21 04:57:46'),(13,'Program Kurban - Penitipan Domba','kurban','Program penitipan domba/kambing untuk kebutuhan kurban dengan perawatan profesional.',0.00,'fas fa-mosque','aktif','2026-04-21 04:57:46'),(14,'Penjualan Telur & Susu','penjualan','Penjualan telur ayam dan susu sapi segar hasil produksi peternakan TEFA.',0.00,'fas fa-egg','aktif','2026-04-21 04:57:46');

UNLOCK TABLES;

DROP TABLE IF EXISTS `mitra`;

CREATE TABLE `mitra` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_kelompok` varchar(200) NOT NULL,
  `jenis_ternak` varchar(150) DEFAULT NULL,
  `kontak` varchar(100) DEFAULT NULL,
  `lokasi` text DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

LOCK TABLES `mitra` WRITE;
/*!40000 ALTER TABLE `mitra` DISABLE KEYS */;
INSERT INTO `mitra` VALUES (1,'Kelompok Ternak Makmur Jaya','Sapi Perah','081234567001','Kec. Sumbersari, Kab. Jember','Mitra aktif sejak 2023','aktif','2026-04-16 16:29:01','2026-04-16 16:29:01'),(2,'Kelompok Ternak Sejahtera','Sapi Potong','081234567002','Kec. Patrang, Kab. Jember','Mitra aktif sejak 2024','aktif','2026-04-16 16:29:01','2026-04-16 16:29:01'),(3,'Kelompok Ternak Berkah Mandiri','Domba/Kambing','081234567003','Kec. Kaliwates, Kab. Jember','Mitra aktif sejak 2023','aktif','2026-04-16 16:29:01','2026-04-16 16:29:01'),(4,'Kelompok Peternak Unggas Bersatu','Ayam Layer & Broiler','081234567004','Kec. Ajung, Kab. Jember','Mitra aktif sejak 2024','aktif','2026-04-16 16:29:01','2026-04-16 16:29:01'),(5,'Kelompok Ternak Makmur Jaya','Sapi Perah','081234567001','Kec. Sumbersari, Kab. Jember','Mitra aktif sejak 2023','aktif','2026-04-21 04:57:46','2026-04-21 04:57:46'),(6,'Kelompok Ternak Sejahtera','Sapi Potong','081234567002','Kec. Patrang, Kab. Jember','Mitra aktif sejak 2024','aktif','2026-04-21 04:57:46','2026-04-21 04:57:46'),(7,'Kelompok Ternak Berkah Mandiri','Domba/Kambing','081234567003','Kec. Kaliwates, Kab. Jember','Mitra aktif sejak 2023','aktif','2026-04-21 04:57:46','2026-04-21 04:57:46'),(8,'Kelompok Peternak Unggas Bersatu','Ayam Layer & Broiler','081234567004','Kec. Ajung, Kab. Jember','Mitra aktif sejak 2024','aktif','2026-04-21 04:57:46','2026-04-21 04:57:46');
/*!40000 ALTER TABLE `mitra` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Struktur tabel pemesanan_layanan
--

DROP TABLE IF EXISTS `pemesanan_layanan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pemesanan_layanan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) DEFAULT NULL COMMENT 'ID user pemesan',
  `id_layanan` int(11) NOT NULL COMMENT 'ID layanan',
  `tanggal_pesan` date NOT NULL,
  `tanggal_jadwal` date DEFAULT NULL COMMENT 'Tanggal pengerjaan',
  `jumlah` decimal(12,2) DEFAULT 1.00 COMMENT 'Jumlah pesanan',
  `total_harga` decimal(12,2) DEFAULT 0.00,
  `catatan` text DEFAULT NULL,
  `status` enum('pending','dikonfirmasi','selesai','dibatalkan') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_pl_user` (`id_user`),
  KEY `fk_pl_layanan` (`id_layanan`),
  CONSTRAINT `fk_pl_layanan` FOREIGN KEY (`id_layanan`) REFERENCES `layanan` (`id`),
  CONSTRAINT `fk_pl_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Tabel pesanan layanan user';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Data untuk tabel pemesanan_layanan
--

LOCK TABLES `pemesanan_layanan` WRITE;
/*!40000 ALTER TABLE `pemesanan_layanan` DISABLE KEYS */;
/*!40000 ALTER TABLE `pemesanan_layanan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Struktur tabel produk
--

DROP TABLE IF EXISTS `produk`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `produk` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(150) NOT NULL,
  `kategori` enum('sapi_perah','sapi_potong','ayam_layer','ayam_broiler','domba_kambing','unggas_hobi') NOT NULL,
  `harga` decimal(12,2) NOT NULL DEFAULT 0.00,
  `kandungan_nutrisi` text DEFAULT NULL,
  `bentuk_pakan` varchar(100) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `peruntukan` varchar(200) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `stok` decimal(12,2) NOT NULL DEFAULT 0.00,
  `satuan` varchar(20) DEFAULT 'kg',
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Data untuk tabel produk
--

LOCK TABLES `produk` WRITE;
/*!40000 ALTER TABLE `produk` DISABLE KEYS */;
INSERT INTO `produk` VALUES (1,'Super Feed Sapi Perah Premium','sapi_perah',185000.00,'Protein: 18%, Lemak: 5%, Serat Kasar: 12%, Kalsium: 1.2%, Fosfor: 0.8%','Pellet','Pakan konsentrat sapi perah dengan formulasi khusus untuk meningkatkan produksi susu.','Sapi Perah Laktasi',NULL,500.00,'kg','aktif','2026-04-16 16:29:01','2026-04-16 16:29:01'),(2,'Super Feed Sapi Potong Starter','sapi_potong',165000.00,'Protein: 16%, Lemak: 4%, Serat Kasar: 14%, TDN: 72%','Crumble','Pakan starter untuk sapi potong fase pertumbuhan awal.','Sapi Potong Fase Starter',NULL,350.00,'kg','aktif','2026-04-16 16:29:01','2026-04-16 16:29:01'),(3,'Super Feed Ayam Layer Pro','ayam_layer',210000.00,'Protein: 17%, Lemak: 4.5%, Serat Kasar: 7%, Kalsium: 3.5%','Fine Crumble','Pakan ayam petelur fase produksi dengan kandungan kalsium tinggi.','Ayam Layer Fase Produksi',NULL,840.00,'kg','aktif','2026-04-16 16:29:01','2026-04-16 16:33:04'),(4,'Super Feed Broiler Finisher','ayam_broiler',195000.00,'Protein: 20%, Lemak: 6%, Serat Kasar: 5%, ME: 3100 kcal/kg','Pellet','Pakan broiler fase finisher untuk pertumbuhan maksimal.','Ayam Broiler 22-35 Hari',NULL,600.00,'kg','aktif','2026-04-16 16:29:01','2026-04-16 16:29:01'),(5,'Super Feed Domba Penggemukan','domba_kambing',155000.00,'Protein: 14%, Lemak: 3.5%, Serat Kasar: 18%, TDN: 68%','Mash','Pakan konsentrat domba/kambing untuk penggemukan intensif.','Domba & Kambing Penggemukan',NULL,250.00,'kg','aktif','2026-04-16 16:29:01','2026-04-16 16:29:01'),(6,'Super Feed Unggas Hobi Custom','unggas_hobi',225000.00,'Protein: 15-22% (custom), Lemak: 3-6%','Custom (Pellet/Crumble)','Pakan custom untuk unggas hobi dengan formulasi sesuai permintaan.','Unggas Hobi (Custom)',NULL,150.00,'kg','aktif','2026-04-16 16:29:01','2026-04-16 16:29:01'),(8,'Super Feed Sapi Perah Premium','sapi_perah',185000.00,'Protein: 18%, Lemak: 5%, Serat Kasar: 12%, Kalsium: 1.2%, Fosfor: 0.8%','Pellet','Pakan konsentrat sapi perah dengan formulasi khusus untuk meningkatkan produksi susu. Mengandung probiotik dan mineral esensial.','Sapi Perah Laktasi',NULL,500.00,'kg','aktif','2026-04-21 04:57:46','2026-04-21 04:57:46'),(9,'Super Feed Sapi Potong Starter','sapi_potong',165000.00,'Protein: 16%, Lemak: 4%, Serat Kasar: 14%, TDN: 72%','Crumble','Pakan starter untuk sapi potong fase pertumbuhan awal. Diformulasi khusus untuk penggemukan optimal.','Sapi Potong Fase Starter',NULL,350.00,'kg','aktif','2026-04-21 04:57:46','2026-04-21 04:57:46'),(10,'Super Feed Ayam Layer Pro','ayam_layer',210000.00,'Protein: 17%, Lemak: 4.5%, Serat Kasar: 7%, Kalsium: 3.5%, ME: 2700 kcal/kg','Fine Crumble','Pakan ayam petelur fase produksi dengan kandungan kalsium tinggi untuk kualitas kerabang telur optimal.','Ayam Layer Fase Produksi',NULL,800.00,'kg','aktif','2026-04-21 04:57:46','2026-04-21 04:57:46'),(11,'Super Feed Broiler Finisher','ayam_broiler',195000.00,'Protein: 20%, Lemak: 6%, Serat Kasar: 5%, ME: 3100 kcal/kg','Pellet','Pakan broiler fase finisher untuk pertumbuhan maksimal dan konversi pakan efisien.','Ayam Broiler 22-35 Hari',NULL,600.00,'kg','aktif','2026-04-21 04:57:46','2026-04-21 04:57:46'),(12,'Super Feed Domba Penggemukan','domba_kambing',155000.00,'Protein: 14%, Lemak: 3.5%, Serat Kasar: 18%, TDN: 68%','Mash','Pakan konsentrat domba/kambing untuk program penggemukan intensif. Bebas antibiotik.','Domba & Kambing Penggemukan',NULL,250.00,'kg','aktif','2026-04-21 04:57:46','2026-04-21 04:57:46'),(13,'Super Feed Unggas Hobi Custom','unggas_hobi',225000.00,'Protein: 15-22% (custom), Lemak: 3-6%, Serat Kasar: 5-10%','Custom (Pellet/Crumble)','Pakan custom untuk unggas hobi (burung, ayam hias, dll) dengan formulasi sesuai permintaan.','Unggas Hobi (Custom)',NULL,150.00,'kg','aktif','2026-04-21 04:57:46','2026-04-21 04:57:46');
/*!40000 ALTER TABLE `produk` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Struktur tabel produksi
--

DROP TABLE IF EXISTS `produksi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `produksi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_produk` int(11) NOT NULL,
  `tanggal_produksi` date NOT NULL,
  `jumlah_produksi` decimal(12,2) NOT NULL,
  `bahan_digunakan` text DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `id_produk` (`id_produk`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `produksi_ibfk_1` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id`) ON DELETE CASCADE,
  CONSTRAINT `produksi_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Data untuk tabel produksi
--

LOCK TABLES `produksi` WRITE;
/*!40000 ALTER TABLE `produksi` DISABLE KEYS */;
INSERT INTO `produksi` VALUES (1,3,'2027-06-14',40.00,'[{\"id\":\"1\",\"jumlah\":30},{\"id\":\"2\",\"jumlah\":20}]','testtttt',1,'2026-04-16 16:33:04');
/*!40000 ALTER TABLE `produksi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Struktur tabel stok_bahan
--

DROP TABLE IF EXISTS `stok_bahan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stok_bahan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_bahan` varchar(150) NOT NULL,
  `jumlah` decimal(12,2) NOT NULL DEFAULT 0.00,
  `satuan` varchar(20) DEFAULT 'kg',
  `harga_per_satuan` decimal(12,2) DEFAULT 0.00,
  `supplier` varchar(200) DEFAULT NULL,
  `tanggal_masuk` date DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Data untuk tabel stok_bahan
--

LOCK TABLES `stok_bahan` WRITE;
/*!40000 ALTER TABLE `stok_bahan` DISABLE KEYS */;
INSERT INTO `stok_bahan` VALUES (1,'Jagung Giling',1970.00,'kg',5500.00,'CV. Tani Makmur','2026-03-01','Jagung lokal kualitas baik','2026-04-16 16:29:01'),(2,'Bungkil Kedelai',1480.00,'kg',9000.00,'PT. Sumber Protein','2026-03-01','Protein tinggi import','2026-04-16 16:29:01'),(3,'Dedak Padi',1000.00,'kg',3500.00,'UD. Padi Sejahtera','2026-02-28','Dedak halus','2026-04-16 16:29:01'),(4,'Tepung Ikan',500.00,'kg',15000.00,'PT. Laut Jaya','2026-02-25','Protein hewani','2026-04-16 16:29:01'),(5,'Premix Mineral',200.00,'kg',25000.00,'PT. Vitamin Indo','2026-02-20','Vitamin dan mineral lengkap','2026-04-16 16:29:01'),(6,'Probiotik',50.00,'kg',85000.00,'PT. Bio Feed','2026-02-15','Probiotik ternak','2026-04-16 16:29:01'),(8,'Jagung Giling',2000.00,'kg',5500.00,'CV. Tani Makmur','2026-03-01','Jagung lokal kualitas baik','2026-04-21 04:57:46'),(9,'Bungkil Kedelai',1500.00,'kg',9000.00,'PT. Sumber Protein','2026-03-01','Protein tinggi import','2026-04-21 04:57:46'),(10,'Dedak Padi',1000.00,'kg',3500.00,'UD. Padi Sejahtera','2026-02-28','Dedak halus','2026-04-21 04:57:46'),(11,'Tepung Ikan',500.00,'kg',15000.00,'PT. Laut Jaya','2026-02-25','Protein hewani','2026-04-21 04:57:46'),(12,'Premix Mineral',200.00,'kg',25000.00,'PT. Vitamin Indo','2026-02-20','Vitamin dan mineral lengkap','2026-04-21 04:57:46'),(13,'Probiotik',50.00,'kg',85000.00,'PT. Bio Feed','2026-02-15','Probiotik ternak','2026-04-21 04:57:46');
/*!40000 ALTER TABLE `stok_bahan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Struktur tabel stok_produk
--

DROP TABLE IF EXISTS `stok_produk`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stok_produk` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_produk` int(11) NOT NULL,
  `jenis` enum('masuk','keluar') NOT NULL,
  `jumlah` decimal(12,2) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `tanggal` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `id_produk` (`id_produk`),
  CONSTRAINT `stok_produk_ibfk_1` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Data untuk tabel stok_produk
--

LOCK TABLES `stok_produk` WRITE;
/*!40000 ALTER TABLE `stok_produk` DISABLE KEYS */;
INSERT INTO `stok_produk` VALUES (1,3,'masuk',40.00,'Hasil produksi','2027-06-14','2026-04-16 16:33:04');
/*!40000 ALTER TABLE `stok_produk` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Struktur tabel transaksi
--

DROP TABLE IF EXISTS `transaksi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transaksi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kode_transaksi` varchar(50) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `id_mitra` int(11) DEFAULT NULL COMMENT 'ID mitra pemesan',
  `nama_pemesan` varchar(150) NOT NULL,
  `telepon` varchar(20) NOT NULL,
  `alamat` text NOT NULL,
  `metode_pengiriman` enum('cod','ambil_sendiri') DEFAULT 'cod',
  `total_harga` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status` enum('pending','diproses','dikirim','selesai','dibatalkan') DEFAULT 'pending',
  `bukti_pembayaran` varchar(255) DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `stok_dipotong` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Flag: 1=stok sudah dipotong, 0=belum',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode_transaksi` (`kode_transaksi`),
  KEY `id_user` (`id_user`),
  KEY `fk_transaksi_mitra` (`id_mitra`),
  CONSTRAINT `fk_transaksi_mitra` FOREIGN KEY (`id_mitra`) REFERENCES `mitra` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transaksi_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Data untuk tabel transaksi
--

LOCK TABLES `transaksi` WRITE;
/*!40000 ALTER TABLE `transaksi` DISABLE KEYS */;
/*!40000 ALTER TABLE `transaksi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Struktur tabel users
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','manager','user') NOT NULL DEFAULT 'user',
  `telepon` varchar(20) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Data untuk tabel users
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Administrator','admin@tefa.ac.id','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin','085274715625',NULL,NULL,'2026-04-16 16:29:01','2026-04-16 16:29:01'),(2,'Manager TEFA','manager@tefa.ac.id','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','manager','081234567891',NULL,NULL,'2026-04-16 16:29:01','2026-04-16 16:29:01'),(3,'User Demo','user@tefa.ac.id','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user','081234567890',NULL,NULL,'2026-04-16 16:29:01','2026-04-16 16:29:01');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;



