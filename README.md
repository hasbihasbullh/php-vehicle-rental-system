# Vehicle Rental Management System / Sistem Manajemen Penyewaan Kendaraan

![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-5.7%2B%20%2F%20MariaDB-4479A1?style=flat-square&logo=mysql&logoColor=white)
![UI](https://img.shields.io/badge/UI-shadcn%2Fui%20Style-18181B?style=flat-square)
![i18n](https://img.shields.io/badge/Language-ID%20%2F%20EN-16A34A?style=flat-square)

> **[Bahasa Indonesia](#bahasa-indonesia)** | **[English](#english)**

---

## Bahasa Indonesia

### Tentang Proyek

**RentalFlow — Sistem Manajemen Penyewaan Kendaraan (Vehicle Rental Management System)** adalah aplikasi web berbasis **PHP OOP (Native)** dan **MySQL (PDO)** yang menerapkan konsep **Inheritance, Method Overriding, Polymorphism, dan Factory Pattern** pada hierarki kelas kendaraan (`Vehicle` → `Car`, `Motorcycle`, `Bus` + `VehicleFactory`).

Aplikasi ini dibangun dengan arsitektur **Front Controller**, skema database dan kode berbahasa Inggris penuh (`db_vehicle_rental`), antarmuka modern bergaya **shadcn/ui** (palet netral Zinc, tipografi *Inter*, ikon *Lucide*, responsif, dan print-friendly), galeri **multi-gambar armada**, serta dukungan **multi-bahasa Indonesia (default) & Inggris (`ID | EN`)**.

---

### Fitur Utama

- **Autentikasi & Keamanan**
  - Login berbasis session dengan `password_hash()` / `password_verify()` dan `session_regenerate_id(true)`.
  - Proteksi **CSRF token** (`hash_equals`) pada seluruh form `POST`.
  - Proteksi XSS menggunakan helper `e()`, 100% **PDO Prepared Statements**, serta transaksi SQL (`BEGIN` / `SELECT ... FOR UPDATE` / `COMMIT`) untuk mencegah *double booking*.
  - Flash notifications untuk feedback sukses, peringatan, dan error (termasuk penanganan constraint `UNIQUE` & `FOREIGN KEY`).
- **Multi-Bahasa (`ID | EN`)**
  - Default **Bahasa Indonesia** dengan tombol switcher `ID | EN` di topbar dan halaman login.
  - Pilihan bahasa disimpan di session & cookie (`app_lang`, 30 hari).
  - Kamus terpisah di `lang/id.php` dan `lang/en.php` (**315 translation keys**), termasuk pemformatan tanggal lokal Indonesia & zona waktu **WIB (`Asia/Jakarta`)**.
- **Dashboard & Analitik**
  - Kartu KPI: Total Armada (tersedia & perawatan), Unit Sedang Disewa (+ peringatan jatuh tempo), Total Pendapatan, dan Pelanggan Aktif.
  - Grafik batang pendapatan bulanan, distribusi ketersediaan armada berdasarkan kelas OOP (*Mobil, Motor, Bus*), serta tabel 6 transaksi terbaru.
- **Armada Kendaraan (Full CRUD + Maintenance + Multi-Gambar)**
  - Tambah, ubah, hapus armada, pencarian (kode/nama/plat nomor), filter jenis & status, estimasi biaya 3 hari polimorfik, dan tombol ubah status perawatan (`available` ↔ `maintenance`).
  - **Galeri Multi-Gambar (`vehicle_images`)**: Unggah hingga **6 foto per kendaraan** (maks. **2 MB/foto**, format `JPG`, `PNG`, `WEBP`) dengan validasi MIME asli di server (`finfo_file`), proteksi `public/uploads/.htaccess`, modal galeri (pratinjau *slider* 16:9, **Jadikan Utama / Cover**, hapus foto + file fisik otomatis), dan **12 foto *seed* default** untuk seluruh 8 unit armada.
- **Master Pelanggan (Full CRUD)**
  - Pengelolaan data penyewa (kode pelanggan, nama, HP, email, NIK/KTP unik, jenis SIM, alamat, status aktif/nonaktif) beserta penghitung total riwayat sewa.
- **Transaksi Sewa, Pengembalian & Struk Siap Cetak**
  - Formulir **Buat Penyewaan** dengan *live calculator* biaya & jatuh tempo, pratinjau *carousel* foto kendaraan, dan kartu aturan OOP (deskripsi, syarat, simulasi tarif 1/3/7/14 hari, denda/hari).
  - Kode transaksi otomatis (`RNT-YYYYMM-NNN`), penyimpanan *snapshot* tarif & penyesuaian (`base_cost`, `adjustment_amount`, `late_days`).
  - Modal pengembalian dengan pratinjau keterlambatan & denda otomatis, pembatalan sewa, serta **Struk Penyewaan (`receipt.php`)** siap cetak (A4 Portrait).
- **Simulasi Biaya OOP (Polymorphism)**
  - Perbandingan interaktif aturan induk (`Vehicle`) vs hasil *override* (`Car`, `Motorcycle`, `Bus`) untuk biaya sewa, selisih diskon/biaya sopir, denda (`0–30` hari), dan total akhir, lengkap dengan kalkulasi instan dan preset durasi cepat (`1`, `3`, `7`, `14`, `30 hari`).
- **Laporan Formal & Ekspor CSV**
  - Filter rentang tanggal, jenis kendaraan, dan status; ringkasan 4 KPI pendapatan sewa & denda; **Ekspor CSV**; serta **Cetak Laporan Formal (A4 Landscape)** dengan kop dokumen, tabel akuntansi bergaris ganda, catatan audit transaksi dibatalkan, dan blok tanda tangan sejajar.

---

### Aturan Bisnis OOP (Polymorphism)

| Class | Biaya Sewa (`calculateCost`) | Denda Keterlambatan (`calculateLateFee`) | Syarat (`getTerms`) |
| :--- | :--- | :--- | :--- |
| `Vehicle` *(Induk)* | `daily_rate × days` | 50% × `daily_rate` × hari terlambat | KTP asli sebagai jaminan |
| `Car` | Diskon **10%** jika sewa **≥ 7 hari** | Mewarisi induk (**50% / hari**) | + SIM A aktif, BBM ditanggung penyewa |
| `Motorcycle` | Diskon **15%** jika sewa **≥ 3 hari** | *Override* penuh (**100% / hari**) | + SIM C aktif, termasuk 2 helm SNI |
| `Bus` | Induk + **biaya sopir Rp 350.000 / hari** | Induk + **Rp 350.000 / hari** | *Override* penuh (KTP PJ, surat bermaterai, DP 30%) |

---

### Panduan Instalasi (Laragon / XAMPP)

#### Prasyarat
- **PHP 8.1+** dengan ekstensi `pdo_mysql` dan `fileinfo` aktif
- **MySQL 5.7+** atau **MariaDB 10.4+**
- Web server lokal (**Laragon**, **XAMPP**, atau PHP built-in server)

#### Langkah Instalasi

1. **Clone repositori** ke direktori web server:
   ```bash
   git clone https://github.com/hasbihasbullh/php-vehicle-rental-system.git
   cd php-vehicle-rental-system
   ```
   *(Letakkan di `C:\laragon\www\php-vehicle-rental-system` atau `C:\xampp\htdocs\php-vehicle-rental-system`.)*

2. **Impor database**:
   - Buka **phpMyAdmin**, **HeidiSQL**, atau CLI MySQL.
   - Impor file `database/db_vehicle_rental.sql` (otomatis membuat database `db_vehicle_rental`, 5 tabel, akun admin default, 8 armada, 12 foto galeri, 5 pelanggan, dan 4 contoh transaksi).

3. **Sesuaikan konfigurasi koneksi** di `config/Database.php` bila kredensial MySQL lokal Anda berbeda (default: host `localhost`, database `db_vehicle_rental`, user `root`, password kosong).

4. **Jalankan aplikasi** melalui browser, lalu masuk dengan akun default:
   - **Username:** `admin`
   - **Password:** `admin123`
   - *(Opsional: gunakan `add_admin.php` untuk membuat akun admin manual, lalu hapus/amankan file tersebut setelah setup.)*

---

## English

### About the Project

**RentalFlow — Vehicle Rental Management System** is a **Native PHP OOP** and **MySQL (PDO)** web application demonstrating **Inheritance, Method Overriding, Polymorphism, and the Factory Pattern** (`Vehicle` → `Car`, `Motorcycle`, `Bus` + `VehicleFactory`).

It uses a **Front Controller** architecture, an all-English codebase and database schema (`db_vehicle_rental`), a **shadcn/ui-inspired** interface (Zinc neutral palette, *Inter* font, *Lucide* icons, print-ready layouts), a **multi-image vehicle gallery**, and **Bilingual UI (`ID` default | `EN`)**.

### Key Features

- **Authentication & Security**: Session auth (`password_hash` / `password_verify`, `session_regenerate_id`), **CSRF protection** on all `POST` requests, XSS escaping (`e()`), PDO Prepared Statements, row-level locking (`SELECT ... FOR UPDATE`) inside SQL transactions, and session flash alerts.
- **Bilingual (`ID | EN`)**: Indonesian default with a topbar/login `ID | EN` toggle stored in session & cookie (`lang/id.php` & `lang/en.php`, **315 translation keys**).
- **Dashboard & Analytics**: Fleet availability & revenue KPIs, overdue rental warning banner, monthly revenue chart, OOP vehicle-type breakdown, and recent transactions table.
- **Vehicle Fleet (Full CRUD + Maintenance + Multi-Image Gallery)**:
  - Manage fleet records, search/filter by type & status, view polymorphic 3-day cost estimates, and toggle `available` ↔ `maintenance`.
  - **Multi-Image Gallery (`vehicle_images`)**: Upload up to **6 photos per vehicle** (max **2 MB/file**, `JPG/PNG/WEBP`) with server-side MIME detection (`finfo_file`), `.htaccess` script-execution blocking inside `public/uploads/`, an interactive 16:9 gallery modal (set cover photo, delete photo + physical file), and **12 default seeded fleet photos**.
- **Customer Directory (Full CRUD)**: Manage renter profiles, unique National ID (KTP), driver license types, active/inactive status, and rental counts.
- **Rentals, Returns & Printable Receipts**: Live OOP cost estimator + vehicle photo carousel on the booking screen, auto-generated `RNT-YYYYMM-NNN` codes, return modal with live late-fee preview, rental cancellation, and A4 Portrait printable receipts (`receipt.php`).
- **Interactive OOP Cost Simulator**: Live comparison of parent `Vehicle` rules vs overridden `Car`, `Motorcycle`, and `Bus` rules for both rental cost and late fees (`0–30` days), with quick duration presets (`1/3/7/14/30 days`).
- **Formal Reports & CSV Export**: Filter by date range, vehicle type, and status; export to CSV; or print an **A4 Landscape formal accounting report** with letterhead, double-underlined totals, audit footnote, and balanced signature columns.

### OOP Pricing Rules (Polymorphism)

| Class | Rental Cost (`calculateCost`) | Late Fee (`calculateLateFee`) | Terms (`getTerms`) |
| :--- | :--- | :--- | :--- |
| `Vehicle` *(Base)* | `daily_rate × days` | 50% × `daily_rate` × late days | Original National ID (KTP) as deposit |
| `Car` | **10% discount** for **≥ 7 days** | Inherits base (**50% / day**) | + active SIM A, fuel borne by renter |
| `Motorcycle` | **15% discount** for **≥ 3 days** | Full override (**100% / day**) | + active SIM C, 2 SNI helmets included |
| `Bus` | Base + **mandatory driver Rp 350,000 / day** | Base + **Rp 350,000 / day** | Full override (PIC KTP, stamped letter, 30% DP) |

### Installation Guide (Laragon / XAMPP)

1. Clone the repository into your web server root (`C:\laragon\www\` or `C:\xampp\htdocs\`):
   ```bash
   git clone https://github.com/hasbihasbullh/php-vehicle-rental-system.git
   cd php-vehicle-rental-system
   ```
2. Import `database/db_vehicle_rental.sql` into MySQL (creates `db_vehicle_rental` with all tables and seed data).
3. Update credentials in `config/Database.php` if needed.
4. Open the app in your browser and sign in with **`admin` / `admin123`** *(remove or secure `add_admin.php` after setup)*.

---

## Tech Stack

| Layer | Technology |
| :--- | :--- |
| **Backend** | PHP 8.1+ (Native OOP, PDO, `fileinfo`) |
| **Database** | MySQL 5.7+ / MariaDB (`InnoDB`, `utf8mb4`) |
| **Frontend & Styling** | Bootstrap 5.3 + Custom shadcn/ui CSS (`public/css/style.css`) |
| **Icons & Typography** | Lucide Icons, Inter (Google Fonts) |
| **Internationalization** | Lightweight PHP dictionary i18n (`lang/id.php`, `lang/en.php`) |
| **Media & Print** | Secured local multi-image uploads + Dedicated A4 Portrait/Landscape print stylesheets |

---

## Project Structure

```text
php-vehicle-rental-system/
├── classes/
│   ├── Auth.php                  # Session authentication & guard
│   ├── Vehicle.php               # Base OOP class (shared getters, gallery & default pricing)
│   ├── Car.php                   # Subclass: 10% discount >= 7 days, inherits 50% late fee
│   ├── Motorcycle.php            # Subclass: 15% discount >= 3 days, overrides 100% late fee
│   ├── Bus.php                   # Subclass: +Rp 350,000/day driver fee on rent & late fee
│   ├── VehicleFactory.php        # Factory Pattern (DB row -> Car/Motorcycle/Bus object)
│   ├── VehicleManager.php        # Fleet CRUD, maintenance toggle & multi-image upload manager
│   ├── Customer.php              # Customer master CRUD & rental count stats
│   └── Rental.php                # Transactional rentals, returns, cancellations & reports
├── config/
│   └── Database.php              # PDO connection manager (db_vehicle_rental)
├── database/
│   └── db_vehicle_rental.sql     # Full MySQL schema & seed data (5 tables + 12 photo records)
├── docs/
│   └── screenshots/              # Application preview screenshots (9 PNGs)
├── helpers/
│   └── Functions.php             # XSS escaping, Rupiah, localized WIB dates, i18n, CSRF & flash
├── lang/
│   ├── id.php                    # Indonesian translations (default, 315 keys)
│   └── en.php                    # English translations (315 keys)
├── public/
│   ├── css/
│   │   └── style.css             # shadcn/ui design system, gallery & print stylesheets
│   └── uploads/
│       ├── .htaccess             # Disables PHP/script execution inside uploads directory
│       └── vehicles/             # Multi-image fleet photos (includes 12 default seed photos)
├── views/
│   ├── customer/index.php        # Customer directory & CRUD modal
│   ├── dashboard/index.php       # KPI overview, revenue bars, fleet breakdown & recent rentals
│   ├── layouts/
│   │   ├── header.php            # Sidebar, topbar, ID|EN switcher & flash alerts
│   │   └── footer.php            # Bootstrap JS & Lucide icon init
│   ├── rental/
│   │   ├── index.php             # Rental history, live return modal & cancellation
│   │   ├── create.php            # New rental form, live OOP preview & vehicle photo carousel
│   │   └── receipt.php           # Printable A4 Portrait rental receipt
│   ├── report/index.php          # Filterable reports, CSV export & A4 Landscape formal print
│   ├── simulator/index.php       # Live OOP Inheritance & Method Overriding cost simulator
│   └── vehicle/index.php         # Fleet CRUD, maintenance toggle & multi-image gallery modal
├── .gitignore
├── add_admin.php                 # Initial administrator account seeder
├── index.php                     # Main front-controller router
├── login.php                     # Sign-in page
├── logout.php                    # Session termination handler
└── README.md
```

---

## Database Schema (ERD)

```mermaid
erDiagram
    users {
        int id PK
        varchar name
        varchar username UK
        varchar password
        enum role
        timestamp created_at
    }

    vehicles {
        int id PK
        varchar code UK
        varchar name
        enum type
        varchar license_plate UK
        smallint year
        int daily_rate
        smallint capacity
        enum status
        text notes
        timestamp created_at
    }

    vehicle_images {
        int id PK
        int vehicle_id FK
        varchar image_path
        tinyint is_primary
        int sort_order
        timestamp created_at
    }

    customers {
        int id PK
        varchar customer_code UK
        varchar name
        varchar phone
        varchar email
        varchar id_card_number UK
        enum driver_license
        text address
        enum status
        timestamp created_at
    }

    rentals {
        int id PK
        varchar rental_code UK
        int vehicle_id FK
        int customer_id FK
        date rental_date
        int duration_days
        date due_date
        date return_date
        int daily_rate_snapshot
        int base_cost
        int adjustment_amount
        int rental_cost
        int late_days
        int late_fee
        int total_cost
        enum status
        text notes
        timestamp created_at
    }

    vehicles ||--o{ vehicle_images : "has gallery (CASCADE)"
    vehicles ||--o{ rentals : "rented in (RESTRICT)"
    customers ||--o{ rentals : "books (RESTRICT)"
```

---

## Application Routes

| Route | Module (ID) | Module (EN) |
| :--- | :--- | :--- |
| `login.php` | Halaman Masuk | Sign In |
| `index.php?page=dashboard` | Dashboard | Dashboard |
| `index.php?page=vehicles` | Armada Kendaraan & Galeri Foto | Vehicle Fleet & Photo Gallery |
| `index.php?page=customers` | Data Pelanggan | Customers |
| `index.php?page=rental-create` | Buat Penyewaan | New Rental |
| `index.php?page=rentals` | Transaksi Sewa & Pengembalian | Rental Transactions & Returns |
| `index.php?page=receipt&id={id}` | Struk Penyewaan (Cetak) | Printable Rental Receipt |
| `index.php?page=simulator` | Simulasi Biaya OOP | OOP Cost Simulator |
| `index.php?page=reports` | Laporan Formal & Ekspor CSV | Formal Reports & CSV Export |

---

## Screenshots

| Dashboard | Vehicle Fleet |
| :---: | :---: |
| ![Dashboard](docs/screenshots/dashboard.png) | ![Vehicle Fleet](docs/screenshots/vehicles.png) |

| Multi-Image Vehicle Gallery | Customers |
| :---: | :---: |
| ![Vehicle Gallery](docs/screenshots/vehicle-gallery.png) | ![Customers](docs/screenshots/customers.png) |

| Create Rental | Rental Transactions |
| :---: | :---: |
| ![Create Rental](docs/screenshots/create-rental.png) | ![Rental Transactions](docs/screenshots/rentals.png) |

| OOP Cost Simulator | Reports & CSV Export |
| :---: | :---: |
| ![OOP Simulator](docs/screenshots/oop-simulator.png) | ![Reports](docs/screenshots/reports.png) |

| Printable Formal Report (A4 Landscape) |
| :---: |
| ![Printable Formal Report](docs/screenshots/print-report.png) |

---

## References & Credits / Referensi

- **Learning Reference / Referensi Alur Belajar**:  
  [Project Sederhana OOP PHP/MySQL tentang Penyewaan Kendaraan — Jurnalistik Agun](https://jurnalistik.agun.my.id/project-sederhana-oop-phpmysql-tentang-penyewaan-kendaraan/)
- **Enhancements in this Repository / Pengembangan pada Versi Ini**:
  - Full English database schema (`db_vehicle_rental`) & OOP codebase while preserving Inheritance, Method Overriding, Polymorphism, and Factory Pattern.
  - Bilingual UI (**Indonesian default & English `ID | EN`**, 315 translation keys) with localized WIB dates.
  - Modern **shadcn/ui-styled** dashboard, multi-image vehicle gallery (`vehicle_images`), full CRUD (*Vehicles + Maintenance*, *Customers*), printable receipts, formal A4 Landscape reports, live OOP simulator, CSRF protection, and CSV export.
