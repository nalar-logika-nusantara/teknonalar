<div align="center">

<img src="public/tn.svg" alt="TeknoNalar Logo" width="80" height="80" />

# TeknoNalar

**Portal Berita & Edukasi Teknologi, Pemrograman, Keamanan Siber, dan Sistem Digital**

[![Live Site](https://img.shields.io/badge/Live-teknonalar.my.id-0ea5e9?style=for-the-badge&logo=googlechrome&logoColor=white)](https://www.teknonalar.my.id)
[![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![Vue.js](https://img.shields.io/badge/Vue.js-3.5-4FC08D?style=for-the-badge&logo=vuedotjs&logoColor=white)](https://vuejs.org)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4.x-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)](https://tailwindcss.com)
[![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net)

*Membaca teknologi secara jernih, mendalam, dan terstruktur dalam Bahasa Indonesia.*

[Kunjungi TeknoNalar](https://www.teknonalar.my.id) · [Jelajahi Berita](https://www.teknonalar.my.id/news) · [Tentang Redaksi](https://www.teknonalar.my.id/about)

</div>

---

## Mengapa TeknoNalar?

**TeknoNalar** adalah platform media digital modern yang menggabungkan pengalaman membaca ala publikasi editorial kelas atas dengan sistem manajemen redaksi yang tangguh. Dibangun di atas arsitektur **Laravel 13** dan **Vue 3 SPA** yang terintegrasi dengan *server-rendered SEO shell*, TeknoNalar dirancang untuk kecepatan, keterbacaan, dan visibilitas mesin pencari.

---

## Sorotan Fitur

### Pengalaman Membaca Editorial
- **4 Kanal Terkurasi:** `Teknologi`, `Pemrograman`, `Cyber Security`, dan `Sistem Digital`.
- **Tata Letak Dinamis:** Karusel *Sorotan Utama*, daftar *Artikel Terbaru*, peringkat *Terpopuler Mingguan*, *Topik Pilihan*, dan seksi video.
- **Kenyamanan Pembaca:** Pengaturan ukuran teks (*Kecil / Sedang / Besar*), *reading progress bar* real-time, *bookmark* lokal (*Artikel Tersimpan*), dan blok referensi sumber terstruktur.
- **Interaksi & Komunitas:** Kolom komentar artikel dan langganan *newsletter* otomatis untuk pembaca setia.

### Studio Penulis & Pengolahan Media
- **Editor Naskah Pintar:** Penyimpanan draf otomatis di perangkat, cadangan naskah format JSON, dan *Search Preview* langsung untuk mengoptimalkan judul serta cuplikan artikel.
- **Manajemen Gambar Terintegrasi:** Mendukung unggah berkas maupun tautan HTTPS, dilengkapi *Image Editor* bawaan di browser serta kompresi otomatis ke format `.sm.webp` di sisi server untuk pemuatan super cepat.

### Portal Redaksi & Keamanan Berlapis
- **Sistem Peran (RBAC):** Pemisahan akses yang jelas antara `member`, `vip`, `editor`, `admin`, dan `owner`.
- **Alur Kurasi Ketat:** Setiap naskah kontributor melalui proses peninjauan redaksi lengkap dengan fitur *approve*, *reject* beserta alasan, dan catatan *feedback*.
- **Manajemen Edisi (`/admin/edition`):** Kontrol penuh bagi redaksi untuk menentukan *Pilihan Redaksi*, topik hangat, dan penempatan slot iklan.
- **Autentikasi & Audit:** Dukungan JWT Auth, verifikasi OTP email, **Login dengan Google**, serta pencatatan aktivitas melalui `ActivityLogService`.

### Arsitektur SEO & Performa
- **Hybrid SSR + SPA:** Halaman publik dirender dengan metadata lengkap (Open Graph, Canonical URL, dan JSON-LD `Article` & `BreadcrumbList`) sebelum diambil alih oleh Vue Router.
- **Peta Situs Otomatis:** Tersedia `/sitemap.xml`, `/news-sitemap.xml`, dan `/robots.txt` dinamis.
- **Cache Berbasis Versi:** Invalidasi cache feed artikel secara instan setiap kali ada artikel baru terbit atau diperbarui.

---

## Tech Stack

| Komponen | Teknologi |
| :--- | :--- |
| **Backend & API** | PHP 8.3+, Laravel 13, Tymon JWT Auth, Laravel Socialite |
| **Frontend & UI** | Vue 3 (Composition API), Vue Router 4, Tailwind CSS 4, Vite 6 |
| **Database & Queue** | SQLite / MySQL / PostgreSQL, Database Queue & File Cache |
| **Media & Assets** | GD & EXIF WebP Pipeline, Custom Storage Controller |

---

## Peta Arsitektur

```text
TeknoNalar/
├── app/
│   ├── Console/Commands/    # Utilitas CLI redaksi & pemeliharaan mingguan
│   ├── Http/Controllers/    # REST API & SSR Page/SEO/Storage Controllers
│   ├── Http/Middleware/     # Keamanan header, proteksi role, & status akun
│   ├── Models/              # Article, User, Comment, Notification, Subscriber, Video, ActivityLog
│   ├── Observers/           # Otomatisasi invalidasi cache & distribusi newsletter
│   └── Services/            # ArticleFeed, ArticleImage, PageSeo, ActivityLogService
├── database/
│   ├── migrations/          # Skema relasional & indeks feed berkinerja tinggi
│   └── seeders/             # Konten editorial & data awal
├── public/
│   ├── editorial/           # Aset visual bawaan berformat WebP
│   └── tn.svg               # Identitas visual TeknoNalar
├── resources/
│   ├── css/                 # Sistem desain editorial & portal
│   ├── js/components/       # Antarmuka Vue 3 (Reader, Writer Studio, Admin Portal)
│   └── views/               # Shell HTML SSR, Sitemap XML, & Template Email
└── routes/                  # Definisi rute API & Web
```

---

<div align="center">

Dikembangkan dengan fokus pada kualitas konten, kecepatan akses, dan arsitektur yang bersih.

**[www.teknonalar.my.id](https://www.teknonalar.my.id)** · Lisensi [MIT](https://opensource.org/licenses/MIT)

</div>
