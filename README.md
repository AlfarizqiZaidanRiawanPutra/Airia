# AIRIA — Pemantauan dan Distribusi Galon Air Minum RT

## Identitas Proyek dan Kelompok

| Identitas | Keterangan |
|---|---|
| Nama proyek | AIRIA — Pemantauan dan Distribusi Galon Air Minum RT |
| Mata kuliah | Proyek Akhir Struktur Data |
| Program studi | S1 Pendidikan Teknologi Informasi |
| Fakultas | Teknik |
| Perguruan tinggi | Universitas Negeri Surabaya |
| Dosen pengampu | Muhammad Sonhaji Akbar, S.Pd., M.Kom.  |

### Daftar Anggota Kelompok

| No. | Nama Lengkap | NIM |
|---:|---|---|---|
| 1 | Ikhlas Samudra | 25050974004 |
| 2 | Alfarizqi Zaidan Riawan Putra | 25050974008 | 
| 3 | Muhammad Magfur Arifin| 25050974021 | 
| 4 | Muhammad Zaidan Rifqii Nur Cahyo | 25050974026 |

---

AIRIA adalah aplikasi web untuk memantau tingkat ketersediaan galon air minum di rumah warga dan membantu pengurus RT mengelola permintaan serta pengantaran galon. Sistem menggabungkan pemantauan level galon, antrean berbasis prioritas, pengelolaan tugas kurir, peta jaringan jalan, dan pencatatan riwayat aktivitas.

**Repository:** https://github.com/AlfarizqiZaidanRiawanPutra/Airia  
**Branch pengembangan pada source yang didokumentasikan:** `dev`  
**Mata kuliah:** Proyek Akhir Struktur Data  
**Program studi:** S1 Pendidikan Teknologi Informasi, Universitas Negeri Surabaya  

---

## 1. Latar Belakang dan Masalah

Pengelolaan distribusi galon air minum di lingkungan RT membutuhkan informasi tentang kondisi persediaan di setiap rumah, pencatatan permintaan, penentuan urutan pelayanan, serta pengaturan rute kurir. Jika informasi tersebut dikelola secara terpisah atau manual, pengurus RT dapat mengalami kesulitan mengetahui rumah yang perlu dilayani lebih dahulu, memantau status permintaan, dan menyusun urutan pengantaran.

Proyek AIRIA mengangkat kebutuhan pengelolaan distribusi galon pada tingkat lingkungan tempat tinggal. Fokus masalah yang ditangani adalah:

1. Pengurus RT membutuhkan informasi level galon dan status permintaan dari setiap rumah.
2. Permintaan perlu diurutkan dengan mempertimbangkan kondisi rumah, termasuk keberadaan lansia, balita, atau penyandang disabilitas.
3. Tugas pengantaran perlu disusun secara teratur untuk setiap kurir.
4. Kurir membutuhkan informasi urutan tujuan dan jalur yang menghubungkan depot dengan rumah warga.
5. Warga membutuhkan informasi mengenai kondisi galon, status permintaan, dan perkembangan pengantaran.

AIRIA merupakan prototipe perangkat lunak untuk membantu koordinasi tersebut. Aplikasi tidak memproduksi air, menguji kualitas air, atau menggantikan proses pengadaan air; kontribusinya berfokus pada pemantauan dan pengelolaan distribusi galon.

## 2. Tujuan Proyek dan SDGs

### 2.1 Tujuan

- Menyediakan pemantauan level dan status galon untuk rumah warga.
- Membentuk permintaan pengantaran ketika level galon mencapai atau berada di bawah ambang batas.
- Memberikan prioritas layanan berdasarkan atribut kelompok rentan pada rumah warga.
- Membantu admin menetapkan permintaan kepada kurir dan menyusun urutan rute pengantaran.
- Menyediakan panel terpisah bagi admin, kurir, dan warga dengan pembatasan akses berdasarkan peran.
- Menerapkan dan menguji Stack, Priority Queue, Doubly Linked List, rekursi, Tree, Graph, serta koneksi database multiple user.

### 2.2 Keterkaitan dengan SDGs

**SDG 6 — Air Bersih dan Sanitasi Layak** menjadi tujuan pembangunan berkelanjutan yang paling relevan dengan konteks AIRIA. Aplikasi mendukung pengelolaan distribusi galon air minum di lingkungan RT melalui pemantauan kebutuhan rumah, pencatatan permintaan, penentuan prioritas, dan pengaturan pengantaran. Dengan demikian, kontribusi proyek berada pada sisi koordinasi layanan distribusi air minum di tingkat komunitas, bukan pada penyediaan sumber air atau pengujian kelayakan kualitas air.

Aspek pemerataan layanan juga diperhatikan melalui pemberian skor prioritas tambahan kepada rumah yang memiliki lansia, balita, atau penyandang disabilitas.

## 3. Gambaran Aplikasi dan Fitur

AIRIA dibangun sebagai aplikasi web dengan tiga peran pengguna utama.

| Peran | Tanggung jawab dan fitur |
|---|---|
| **Admin / Pengurus RT** | Mengelola data warga, kurir, rumah, dan wilayah; melihat dashboard dan peta; memantau antrean; menetapkan permintaan kepada kurir; membatalkan penugasan yang masih dapat dibatalkan; melihat laporan dan ringkasan; mengakses halaman demonstrasi struktur data serta perangkat/simulasi. |
| **Kurir** | Melihat daftar tugas miliknya, memulai pengantaran, memperbarui posisi/ruas perjalanan, mengikuti urutan tugas, dan menandai pengantaran ke rumah sebagai selesai. |
| **Warga** | Melihat level dan status galon rumah sendiri, memperbarui level melalui panel, melacak status pengantaran, dan melihat riwayat permintaan rumah sendiri. |

### 3.1 Alur utama sistem

1. **Pembaruan level galon.** Level dapat diterima melalui endpoint sensor atau diperbarui melalui panel admin/warga. Nilai level divalidasi pada rentang 0–100.
2. **Pembentukan permintaan.** Ketika level galon sama dengan atau lebih rendah dari ambang galon dan belum ada permintaan aktif berstatus menunggu atau ditugaskan, sistem membuat satu permintaan baru.
3. **Penentuan prioritas.** Sistem menghitung skor rumah: nilai dasar 1 ditambah satu untuk setiap flag lansia, balita, dan disabilitas yang aktif. Skor yang lebih tinggi dilayani lebih dahulu. Jika skornya sama, permintaan yang lebih dahulu masuk berada di depan.
4. **Penugasan kurir.** Admin memilih kurir dan permintaan yang akan ditugaskan. Sistem menyusun urutan kunjungan dari depot menggunakan Graph, Dijkstra, dan heuristik *nearest neighbor*.
5. **Pencatatan urutan tugas.** Daftar tugas kurir disimpan sebagai Doubly Linked List dan keterhubungan antar-tugas dicatat melalui `prev_id` dan `next_id`.
6. **Proses pengantaran.** Kurir memulai tugas dan menyelesaikan pengantaran sesuai urutan yang diberikan. Tugas yang sudah diproses tidak dapat dibatalkan melalui Undo.
7. **Penyelesaian.** Setelah tugas selesai, permintaan ditandai selesai, waktu respons dicatat, dan level galon pada model aplikasi dikembalikan menjadi 100% dengan status aman.
8. **Riwayat dan laporan.** Aktivitas penugasan dicatat dan dapat dibatalkan selama syarat pembatalan masih terpenuhi. Admin dapat melihat rekap wilayah serta metrik pengantaran.

### 3.2 Fitur yang tersedia pada source code

- Autentikasi dan pengalihan dashboard berdasarkan peran.
- Dashboard admin, peta, antrean permintaan, master data, laporan, ringkasan, dan halaman perangkat/simulasi.
- Panel tugas dan peta kurir.
- Beranda pemantauan galon, pelacakan, dan riwayat warga.
- Endpoint penerimaan data sensor dengan validasi token.
- Pengaturan level galon melalui admin dan warga.
- Prioritas permintaan berdasarkan atribut rumah rentan.
- Penugasan batch kepada kurir, optimasi urutan kunjungan, metrik jarak, dan Undo.
- Simulasi perubahan level galon dan proses distribusi.

## 4. Teknologi yang Digunakan

| Teknologi | Penggunaan dalam proyek |
|---|---|
| PHP `^8.3` | Bahasa pemrograman backend. |
| Laravel `^13.17` | Framework aplikasi web, routing, autentikasi, validasi, ORM, migration, dan seeder. Versi framework yang tercatat pada `composer.lock` adalah Laravel 13.45.0. |
| Blade | Template halaman web. |
| SQLite | Database default pada `.env.example` untuk pengembangan lokal. Konfigurasi Laravel juga menyediakan driver MySQL, MariaDB, dan PostgreSQL. |
| Eloquent ORM | Pengelolaan model dan relasi database. |
| JavaScript dan Alpine.js | Interaksi halaman dan pemanggilan endpoint aplikasi. |
| Leaflet | Visualisasi peta. |
| Vite dan npm | Pengelolaan serta build aset frontend. |
| Tailwind CSS | Styling antarmuka. |
| Composer | Pengelolaan dependensi PHP. |
| Git dan GitHub | Version control dan kolaborasi source code. |
| FrankenPHP dan Caddy | Runtime web pada konfigurasi deployment berbasis container. |

## 5. Struktur Repository

```text
Airia/
├── app/
│   ├── Console/Commands/       # Perintah simulasi dan reset demo
│   ├── DataStructures/         # Stack, Priority Queue, Linked List, Tree, Graph
│   ├── Http/Controllers/       # Controller admin, kurir, warga, API, dan autentikasi
│   ├── Http/Middleware/        # Middleware pembatasan peran
│   ├── Models/                 # Model Eloquent
│   └── Services/               # Logika antrean dan penerimaan data sensor
├── bootstrap/                  # Bootstrap aplikasi Laravel
├── config/                     # Konfigurasi aplikasi
├── data/komplek.csv            # Data awal titik, rumah, dan jaringan jalan
├── database/
│   ├── migrations/             # Definisi skema database
│   └── seeders/                # Data awal/demonstrasi AIRIA
├── public/                     # Entry point aplikasi dan aset publik
├── resources/
│   ├── css/                    # CSS aplikasi dan peta
│   ├── js/                     # JavaScript dan modul peta
│   └── views/                  # Template Blade
├── routes/                     # Route web, autentikasi, sensor, dan API panel
├── tests/
│   ├── Feature/                 # Pengujian alur aplikasi dan hak akses
│   └── Unit/                    # Pengujian struktur data
├── composer.json               # Dependensi dan perintah backend
├── package.json                # Dependensi frontend
├── vite.config.js              # Konfigurasi Vite
├── vercel.json                 # Konfigurasi deployment Vercel
└── Dockerfile.vercel           # Image deployment berbasis FrankenPHP
```

## 6. Penerapan Struktur Data

Seluruh kelas struktur data khusus berada di `app/DataStructures/`. Struktur tersebut tidak hanya menjadi contoh teori, tetapi digunakan oleh service dan controller untuk mengelola antrean, riwayat, urutan pengantaran, hierarki wilayah, dan pencarian rute.

### 6.1 Stack — Riwayat Aktivitas dan Undo

**Implementasi:** `app/DataStructures/Stack.php`  
**Pemakaian:** `app/Services/AntreanService.php`, method `riwayat()` dan `undo()`.

Stack menyimpan objek riwayat aktivitas dengan prinsip **LIFO (Last In, First Out)**. Aktivitas yang terakhir dicatat menjadi elemen teratas dan menjadi aktivitas pertama yang diproses saat admin menjalankan Undo.

Operasi yang tersedia adalah `push()`, `pop()`, `peek()`, `isEmpty()`, `size()`, dan `toArray()`. Data riwayat aktivitas persisten disimpan pada tabel `riwayat_aktivitas`, kemudian dimuat kembali ke Stack ketika dibutuhkan. Undo menghapus riwayat aksi teratas dan memulihkan status permintaan serta susunan tugas jika tugas pada batch tersebut belum mulai diproses kurir.

### 6.2 Queue — Antrean Permintaan Berprioritas

**Implementasi:** `app/DataStructures/PriorityQueue.php`  
**Pemakaian:** `app/Services/AntreanService.php`, method `antrean()` dan `tugaskan()`.

Antrean menggunakan Priority Queue. Nilai prioritas yang lebih besar diletakkan lebih dahulu. Jika dua permintaan memiliki prioritas sama, permintaan yang masuk lebih dahulu tetap berada di depan sehingga urutan setara mengikuti FIFO.

Skor prioritas rumah dihitung melalui `app/Models/Rumah.php`, method `skorPrioritas()`:

`skor = 1 + flag_lansia + flag_balita + flag_disabilitas`

Setiap flag bernilai 1 jika kondisi terkait aktif dan 0 jika tidak. Dengan demikian, skor berada pada rentang 1 sampai 4. Alasan prioritas dicatat melalui method `alasanPrioritas()`.

Operasi Priority Queue yang tersedia adalah `enqueue()`, `dequeue()`, `peek()`, `isEmpty()`, `size()`, dan `toArray()`. Implementasi saat ini menggunakan array terurut, bukan binary heap.

### 6.3 Doubly Linked List — Urutan Tugas Kurir

**Implementasi:** `app/DataStructures/DoublyLinkedList.php` dan `app/DataStructures/ListNode.php`  
**Pemakaian:** `app/Services/AntreanService.php`, method `daftarTugas()`, `simpanUrutan()`, `tugaskan()`, dan `selesai()`.

Doubly Linked List menyimpan daftar tugas aktif milik setiap kurir. Setiap node memiliki referensi ke node sebelumnya (`prev`) dan sesudahnya (`next`). Pada database, hubungan tersebut dicatat melalui kolom `prev_id` dan `next_id` pada tabel `tugas_antars`.

Operasi yang tersedia mencakup `append()`, `prepend()`, `insertAt()`, `removeAt()`, `search()`, `get()`, `count()`, dan `toArray()`. Struktur ini dipakai untuk menambahkan tugas sesuai urutan rute, mencari tugas yang telah selesai, menghapusnya dari daftar aktif, dan menyimpan ulang hubungan antar-tugas.

### 6.4 Rekursif — Penelusuran dan Penghitungan Data Bertingkat

**Implementasi utama:** `app/DataStructures/TreeNode.php`  
**Pemakaian:** `app/Http/Controllers/Admin/DataStructureController.php` dan `app/Http/Controllers/Admin/ReportController.php`.

Rekursi digunakan ketika sebuah method memanggil dirinya sendiri untuk memproses node dan keturunannya. Implementasi yang tersedia meliputi:

- `find()`: mencari node berdasarkan ID dengan penelusuran depth-first.
- `sum()`: menjumlahkan nilai pada node dan seluruh keturunannya.
- `height()`: menghitung tinggi pohon berdasarkan tinggi anak.
- `toArray()`: mengubah pohon menjadi array bersarang.
- `nodeKeArray()` pada `DataStructureController`: membentuk representasi hierarki untuk halaman struktur data.
- `ratakan()` pada `ReportController`: menelusuri pohon wilayah secara preorder untuk membentuk baris laporan.

Rekursi digunakan karena data wilayah memiliki hubungan induk-anak dengan kedalaman yang dapat bertambah, sehingga proses dapat diterapkan tanpa menetapkan jumlah tingkat secara kaku.

### 6.5 Tree — Hierarki Wilayah RT, Gang, dan Rumah

**Implementasi:** `app/DataStructures/TreeNode.php`  
**Pemakaian:** `DataStructureController::bangunPohon()` dan `ReportController::rekapWilayah()`.

Tree merepresentasikan susunan wilayah bertingkat: **RT → Gang → Rumah**. Hubungan induk-anak disimpan pada tabel `wilayahs` menggunakan kolom `parent_id`. Controller membangun objek `TreeNode` dari data tersebut.

Tree digunakan untuk menampilkan hierarki wilayah, menghitung jumlah galon kritis pada sebuah node beserta turunannya, menghitung tinggi pohon, dan menyusun rekap jumlah rumah, galon, permintaan antre, serta rumah rentan.

### 6.6 Graph — Pemetaan Jaringan Jalan dan Pencarian Rute

**Implementasi:** `app/DataStructures/Graph.php`  
**Pemakaian:** `app/Services/AntreanService.php`, `DataStructureController::bangunGraf()`, dan `PetaApiController`.

Graph menggunakan **adjacency list**. Simpul mewakili titik depot, persimpangan, atau rumah; sisi mewakili hubungan jalan; bobot sisi menyimpan jarak dalam meter. Data simpul berada pada tabel `titiks`, sedangkan sisi dan bobotnya disimpan pada tabel `jalurs`. `addEdge()` membuat hubungan dua arah.

Algoritma dan operasi yang tersedia:

- `addNode()` dan `addEdge()` untuk menambahkan simpul dan hubungan jalan.
- `nodes()` dan `neighbors()` untuk membaca struktur graf.
- `dijkstra()` untuk mencari jalur terpendek antara dua titik.
- `nearestNeighborRoute()` untuk memilih tujuan terdekat berikutnya secara berulang.
- `rute()` untuk menghitung total jarak sesuai urutan tujuan, termasuk opsi kembali ke depot.

Saat admin menetapkan beberapa permintaan, sistem menghitung urutan kunjungan menggunakan heuristik *nearest neighbor*, dengan setiap ruas dihitung melalui Dijkstra. Hasil jarak rute tersebut dibandingkan dengan urutan berdasarkan antrean awal. Jika hasil heuristik lebih panjang, sistem menggunakan urutan awal. Pendekatan ini merupakan heuristik untuk membantu pengurutan pengantaran, **bukan jaminan solusi optimal global untuk Traveling Salesperson Problem (TSP)**.

### 6.7 Database dan Multiple User

**Implementasi:** `app/Models/`, `database/migrations/`, `app/Http/Middleware/RoleMiddleware.php`, dan `routes/`.

Database menyimpan akun, data rumah dan wilayah, kondisi galon, permintaan, tugas, riwayat, titik, jaringan jalan, dan metrik pengantaran. Satu aplikasi mendukung banyak akun dengan peran `admin`, `kurir`, dan `warga`. Route panel dilindungi middleware `auth` dan `role` sesuai peran.

Akses data warga dibatasi berdasarkan akun yang sedang masuk. Contohnya, panel warga mengambil rumah berdasarkan `user_id` milik akun tersebut. Endpoint peta warga juga tidak menampilkan level, status, atau penanda kerentanan rumah lain. Registrasi publik tidak dibuka; data akun warga dan kurir dikelola admin melalui master data, sedangkan data demo dibuat melalui seeder.

### 6.8 Ringkasan Operasi dan Kompleksitas

Notasi: `n` adalah jumlah elemen, `V` jumlah simpul graph, `E` jumlah sisi graph, `k` jumlah tujuan pengantaran, dan `h` tinggi tree.

| Struktur / operasi | Kompleksitas waktu pada implementasi | Kompleksitas ruang | Keterangan |
|---|---:|---:|---|
| Stack `push`, `pop`, `peek` | O(1) | O(n) total | Stack memakai array dan indeks `top`. |
| Priority Queue `enqueue` | O(n) | O(n) total | Mencari posisi sisip dengan penelusuran array dan `array_splice()`. |
| Priority Queue `dequeue` | O(n) | O(n) total | Mengambil elemen pertama menggunakan `array_shift()`. |
| Priority Queue `peek` | O(1) | — | Membaca elemen prioritas tertinggi. |
| Doubly Linked List `append` / `prepend` | O(1) | O(n) total | Referensi head/tail memungkinkan penyisipan di ujung tanpa traversal. |
| Doubly Linked List `search`, `get`, `insertAt`, `removeAt` | O(n) | O(n) total | Operasi berbasis indeks perlu mencari node melalui `nodeAt()`. |
| Tree `find`, `sum`, `height`, `toArray` | O(n) per penelusuran | O(h) ruang stack rekursi; O(n) untuk hasil array | Setiap node pada subtree dapat dikunjungi. |
| Graph `dijkstra` | O(V² + E) | O(V + E) termasuk adjacency list; O(V) ruang bantu | Pemilihan simpul berjarak terkecil menggunakan pemindaian linear, bukan heap. |
| Graph `nearestNeighborRoute` | O(k² × (V² + E)) batas atas dari pemanggilan Dijkstra | O(V + E + k) di luar struktur graf | Di setiap langkah, algoritma membandingkan sisa tujuan dengan memanggil Dijkstra berulang kali. |

Kompleksitas di atas mengikuti cara implementasi pada source code saat ini, bukan kompleksitas teoretis dari versi struktur data lain. Khusus Graph, `dijkstra()` memakai pemindaian linear untuk memilih simpul dengan jarak minimum yang belum dikunjungi, sehingga kompleksitasnya berbeda dari implementasi Dijkstra yang menggunakan priority queue.

## 7. Struktur Database

Migration proyek mendefinisikan tabel-tabel utama berikut.

| Tabel | Isi dan fungsi |
|---|---|
| `users` | Akun dan peran pengguna. |
| `wilayahs` | Hierarki RT, gang, dan rumah melalui `parent_id`. |
| `rumahs` | Pemilik akun rumah, alamat, wilayah, dan flag lansia/balita/disabilitas. |
| `galons` | Level, ambang batas, dan status galon milik rumah. |
| `permintaans` | Permintaan pengantaran, skor prioritas, status, dan waktu. |
| `tugas_antars` | Penugasan kurir, urutan `prev_id`/`next_id`, batch, jarak, jalur, dan status tugas. |
| `riwayat_aktivitas` | Aktivitas admin beserta data yang diperlukan untuk Undo. |
| `titiks` | Titik depot, persimpangan, dan rumah beserta koordinat. |
| `jalurs` | Hubungan antar-titik dengan bobot jarak. |
| `metrik_pengantarans` | Perbandingan jarak rute, batch, kurir, dan waktu respons. |

Migration dasar Laravel juga menyediakan tabel autentikasi, cache, dan jobs. Relasi antartabel diterapkan melalui foreign key pada migration.

## 8. Instalasi dan Menjalankan Aplikasi

### 8.1 Kebutuhan sistem

- PHP 8.3 atau lebih baru, sesuai batas versi pada `composer.json`.
- Composer 2.
- Node.js dan npm. Konfigurasi container proyek menggunakan Node.js 22.
- Ekstensi PHP yang diperlukan Laravel serta driver database yang dipilih.
- SQLite untuk konfigurasi pengembangan lokal bawaan, atau server database lain yang dikonfigurasi di `.env`.

### 8.2 Langkah instalasi lokal

Jalankan perintah dari direktori proyek.

```bash
# 1. Clone repository
 git clone https://github.com/AlfarizqiZaidanRiawanPutra/Airia.git
 cd Airia

# 2. Source yang didokumentasikan berada pada branch dev
 git switch dev

# 3. Instal dependensi PHP
 composer install

# 4. Buat konfigurasi environment
 cp .env.example .env

# 5. Buat application key
 php artisan key:generate

# 6. Instal dependensi frontend
 npm ci
```

Pada Windows PowerShell, pengganti perintah penyalinan environment adalah:

```powershell
Copy-Item .env.example .env
```

### 8.3 Konfigurasi database SQLite

File `.env.example` menggunakan `DB_CONNECTION=sqlite`. Pastikan file database tersedia sebelum menjalankan migration.

Linux/macOS:

```bash
touch database/database.sqlite
```

Windows PowerShell:

```powershell
New-Item -ItemType File -Force database/database.sqlite
```

Periksa `.env` dan pastikan `DB_CONNECTION=sqlite`. Konfigurasi default Laravel akan menggunakan `database/database.sqlite` apabila `DB_DATABASE` tidak diisi.

### 8.4 Migration dan data demo

Untuk database pengembangan baru, jalankan:

```bash
php artisan migrate:fresh --seed
```

Perintah tersebut menghapus tabel yang sudah ada, menjalankan ulang seluruh migration, lalu memasukkan data demo dari `DatabaseSeeder` dan `AiriaSeeder`. **Jangan gunakan `migrate:fresh` pada database yang berisi data penting.**

Seeder membaca `data/komplek.csv` apabila file tersebut tersedia. Pada arsip yang diperiksa, CSV berisi 1 depot, 31 persimpangan, dan 22 rumah yang dikelompokkan ke dalam 4 gang. Apabila file CSV tidak tersedia, seeder memiliki data bawaan alternatif.

**Catatan data demo:** pada CSV di arsip ini, kolom `has_elderly`, `has_toddler`, dan `has_disability` belum berisi nilai `1`. Karena seeder hanya mengaktifkan flag jika nilainya tepat `1`, seluruh rumah dari CSV tersebut akan dibuat sebagai rumah reguler. Untuk memperlihatkan antrean prioritas, aktifkan flag rumah melalui halaman Master Data atau lengkapi CSV sebelum menjalankan seeder. Pengujian `test_rumah_rentan_didahulukan` juga membutuhkan setidaknya satu rumah dengan `has_elderly=1`.

Seeder membuat akun demo untuk pengurus RT, kurir, dan warga. Password akun demo diambil dari environment `SEED_PASSWORD`; jika variabel itu tidak ditentukan, source code menggunakan nilai default `password`. Atur password demo yang kuat untuk lingkungan lokal dan jangan gunakan konfigurasi demo tersebut untuk layanan produksi.

### 8.5 Build dan jalankan aplikasi

```bash
# Build aset frontend
npm run build

# Jalankan server pengembangan Laravel
php artisan serve
```

Buka alamat lokal yang ditampilkan oleh Laravel (umumnya `http://127.0.0.1:8000`) melalui browser. Untuk pengembangan frontend dengan Vite, jalankan `npm run dev` pada terminal terpisah.

### 8.6 Menjalankan pengujian

```bash
php artisan test
```

atau:

```bash
composer test
```

Pastikan ekstensi PHP yang dibutuhkan PHPUnit tersedia. Pengujian proyek dikonfigurasi menggunakan SQLite in-memory melalui `phpunit.xml`; pengujian tidak ditujukan untuk menghapus database pengembangan utama.

## 9. Endpoint Penting

| Endpoint | Metode | Fungsi dan akses |
|---|---|---|
| `/api/sensor` | POST | Menerima pembaruan level galon dari perangkat/simulasi. Memerlukan header `X-Sensor-Token`. |
| `/admin/antrean` | GET | Halaman antrean dan penugasan admin. |
| `/admin/data-structures` | GET | Visualisasi antrean, linked list, stack, tree, dan graph; admin saja. |
| `/admin/reports` | GET | Rekap wilayah dan metrik pengantaran; admin saja. |
| `/admin/master-data` | GET | Pengelolaan data rumah/warga dan kurir; admin saja. |
| `/kurir` | GET | Halaman daftar tugas kurir yang sedang masuk. |
| `/warga` | GET | Beranda pemantauan galon warga. |
| `/warga/lacak` | GET | Pelacakan status pengantaran warga. |
| `/warga/riwayat` | GET | Riwayat permintaan milik warga. |

Endpoint sensor menerima parameter `galon_id` dan `level` (bilangan bulat 0–100). Token dibaca dari konfigurasi `SENSOR_TOKEN`; token yang benar harus dikirim melalui header `X-Sensor-Token`. Jangan menaruh token asli dalam README atau source code.

## 10. Pengujian dan Bukti Implementasi

Source code menyediakan pengujian berikut:

### 10.1 Unit test struktur data

File: `tests/Unit/DataStructuresTest.php`

- Stack: urutan LIFO, `peek`, `pop`, dan kondisi kosong.
- Priority Queue: prioritas lebih tinggi didahulukan dan prioritas sama mengikuti FIFO.
- Doubly Linked List: sisip, hapus, pencarian, dan jumlah elemen.
- Tree dan rekursi: `sum`, pencarian node, dan tinggi tree.
- Graph: Dijkstra, jalur yang tidak terjangkau, nearest neighbor, rute berurutan, dan perbandingan jarak.

### 10.2 Feature test aplikasi

- `tests/Feature/AlurAiriaTest.php`: validasi token sensor, batas level, pencegahan permintaan ganda, prioritas rumah rentan, penugasan, Undo, penyelesaian tugas, transisi status, hak akses peran, privasi data rumah, dan penutupan registrasi publik.
- `tests/Feature/PerangkatAdminTest.php`: akses admin ke dashboard/perangkat dan penolakan akses warga.
- `tests/Feature/RingkasanAdminTest.php`: ringkasan admin dan pembatasan akses peran.
- Folder `tests/Feature/Auth/`: autentikasi, logout, verifikasi email, reset/perubahan password, konfirmasi password, dan profil.

Pada snapshot source ini terdapat 6 method unit test dan 19 method feature test. Keberadaan file pengujian menunjukkan skenario yang disiapkan, tetapi tidak dengan sendirinya membuktikan seluruh tes telah lulus. Jalankan `php artisan test` pada environment proyek dan simpan tangkapan layar atau output terminal sebagai bukti pengujian untuk laporan akhir. Pastikan juga data seed memenuhi prasyarat setiap skenario, terutama tersedianya rumah dengan flag lansia untuk pengujian antrean prioritas.

## 11. Keamanan dan Privasi

- Route panel dilindungi autentikasi dan middleware peran.
- Endpoint sensor menggunakan token pada header `X-Sensor-Token` dan memvalidasi ID galon serta rentang level.
- Panel warga hanya mengambil data rumah yang terhubung dengan akun warga yang sedang login.
- Endpoint peta warga menyamarkan level, status, dan flag kerentanan rumah lain.
- Registrasi publik tidak dibuka; akun warga dan kurir dikelola admin.
- File `.env` berisi konfigurasi rahasia dan harus tetap berada di luar version control. Gunakan `.env.example` untuk contoh konfigurasi tanpa kredensial.
- Untuk deployment, gunakan `APP_DEBUG=false`, `APP_ENV=production`, application key dan token sensor yang kuat, serta kredensial database privat.

## 12. Deployment

Repository menyediakan `vercel.json`, `Dockerfile.vercel`, dan `Caddyfile` untuk deployment berbasis container. Dockerfile menggunakan FrankenPHP dengan PHP 8.4, memasang ekstensi `pdo_pgsql`, dan membangun aset menggunakan Node.js 22. Karena itu, konfigurasi deployment perlu menyediakan koneksi PostgreSQL beserta environment Laravel yang diperlukan, termasuk `APP_KEY`, `APP_URL`, dan token sensor yang aman.

Konfigurasi deployment yang tersedia merupakan konfigurasi teknis pada repository. Keberhasilan deployment harus diverifikasi pada dashboard penyedia hosting dan alamat aplikasi yang digunakan saat pengumpulan.

## 13. Keterkaitan dengan CPL dan CPMK

| Capaian | Bukti penerapan pada AIRIA |
|---|---|
| **CPL-12** — Implementasi ilmu STEM dan informatika dalam bidang pendidikan | Proyek menerapkan pemrograman web, database, algoritma, dan struktur data untuk membangun solusi perangkat lunak. |
| **CPL-9** — Etika profesi guru dan teknologi informasi | Aplikasi membatasi akses berdasarkan peran dan membatasi informasi rumah yang ditampilkan kepada warga lain. Penggunaan data nyata tetap harus mengikuti izin dan privasi pemilik data. |
| **CPL-10** — Tanggung jawab, etika, dan kejujuran | Pengembangan kelompok perlu disertai pencantuman sumber pustaka, pustaka perangkat lunak, dan kontribusi anggota secara jujur dalam laporan. |
| **CPMK-1** — Evaluasi efisiensi algoritma | Kompleksitas operasi Stack, Priority Queue, Linked List, Tree, dan Graph dianalisis berdasarkan implementasi aktual. |
| **CPMK-2** — Integrasi berbagai struktur data | AIRIA menggabungkan Stack, Priority Queue, Doubly Linked List, Tree, rekursi, dan Graph ke dalam satu alur distribusi. |
| **CPMK-3** — Penerapan struktur data pada perangkat lunak | Struktur data diterapkan pada fitur antrean, Undo, urutan tugas kurir, hierarki wilayah, laporan, dan rute. |
| **CPMK-4** — Pemilihan struktur data sesuai kebutuhan | Stack dipilih untuk Undo, Priority Queue untuk prioritas permintaan, Linked List untuk tugas berurutan, Tree untuk hierarki, dan Graph untuk jaringan jalan. |
| **CPMK-9** — Pemecahan masalah nyata dengan bahasa pemrograman | Aplikasi membantu mengelola kebutuhan dan proses distribusi galon pada konteks komunitas RT. |
| **CPMK-10** — Analisis kelebihan dan keterbatasan struktur data | Analisis menjelaskan, antara lain, biaya enqueue/dequeue Priority Queue berbasis array dan keterbatasan heuristik nearest neighbor. |

## 14. Referensi Teknis

- Source code AIRIA: https://github.com/AlfarizqiZaidanRiawanPutra/Airia
- Laravel: https://laravel.com/docs
- Leaflet: https://leafletjs.com/reference.html
- Vite: https://vite.dev/guide/
- Tailwind CSS: https://tailwindcss.com/docs
- United Nations — Sustainable Development Goal 6: https://sdgs.un.org/goals/goal6
