<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\User;
use App\Services\ArticleFeed;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LocalEditorialSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local') || Article::withTrashed()->exists() || User::exists()) {
            return;
        }

        $stories = [
            ['chip-ai', 'Teknologi', 'Bagaimana Chip AI Mengubah Cara Komputer Bekerja?', 24, 115,
                'Saat ponsel menghapus suara bising dari rekaman, ada ribuan operasi matematika kecil yang perlu diselesaikan hampir bersamaan. Menjalankannya satu per satu akan membuat suara yang terdengar di ujung telepon terlambat.',
                'Prosesor khusus AI dirancang untuk mengerjakan banyak perkalian dan penjumlahan sekaligus. Data suara dibagi menjadi potongan singkat, lalu model menghitung bagian mana yang paling mungkin berasal dari orang yang berbicara.',
                'CPU tetap mengatur aplikasi dan aliran data. Ketika model dan perangkat lunaknya sesuai, bagian perhitungan yang repetitif bisa dialihkan ke NPU. Keuntungannya paling terasa pada pekerjaan yang berlangsung terus-menerus, seperti transkripsi atau penjernihan suara.',
                'Ada batasnya. Model yang lebih besar dari memori perangkat masih bisa membutuhkan server. Karena itu, saat membandingkan laptop AI, periksa juga aplikasi yang benar-benar mendukung chip tersebut.'],
            ['ponsel', 'Teknologi', 'Apa yang Membuat Kamera Ponsel Bagus Selain Megapiksel?', 58, 650,
                'Dua kamera dengan resolusi sama bisa menghasilkan foto malam yang sangat berbeda. Perhatikan bagian gelap pada foto jalan setelah hujan. Pada satu kamera, tekstur aspal terlihat jelas. Pada kamera lain, detailnya tampak seperti sapuan cat.',
                'Ukuran sensor, kualitas lensa, dan stabilisasi ikut menentukan banyaknya cahaya yang bisa direkam. Perangkat lunak juga dapat menggabungkan beberapa foto untuk meredam bintik pada gambar.',
                'Untuk membandingkan dua ponsel, ambil objek yang sama pada kondisi terang, redup, dan bergerak. Perbesar hasilnya di layar yang sama, lalu lihat apakah detail dan warna masih terlihat alami.'],
            ['kode', 'Pemrograman', 'Belajar Rust dari Nol, Mulai dari Mana?', 122, 1090,
                'Mulailah dengan program yang punya satu tugas kecil, seperti menghitung rata-rata nilai. Buat proyek dengan Cargo, ubah berkas main.rs, kemudian jalankan cargo run untuk melihat hasilnya.',
                'Setelah perhitungan bekerja, tambahkan masukan dari keyboard. Teks yang dibaca program belum otomatis menjadi angka. Gunakan trim untuk membuang baris baru, lalu parse untuk mengubahnya menjadi tipe angka yang dibutuhkan.',
                'Coba masukkan huruf atau baris kosong. Tangani hasil yang gagal dengan match sehingga program bisa memberi tahu pembaca bagian yang perlu diperbaiki.'],
            ['privasi', 'Cyber Security', 'Passkey dan Masa Depan Login Tanpa Kata Sandi', 176, 930,
                'Saat membuat passkey, perangkat menyimpan kunci privat dan layanan menerima kunci publik. Ketika Anda masuk kembali, layanan mengirim tantangan yang harus ditandatangani oleh perangkat.',
                'Sidik jari, pengenalan wajah, atau PIN berfungsi membuka akses ke kunci di perangkat. Situs tidak perlu menerima salinan sidik jari Anda.',
                'Sebelum mengandalkannya sebagai cara masuk utama, periksa cara memulihkan akun saat perangkat hilang. Beberapa sistem menyediakan sinkronisasi antarperangkat, sementara yang lain mengandalkan kunci cadangan.'],
            ['server', 'Sistem Digital', 'Ke Mana Perginya Data Saat Disimpan di Cloud?', 235, 774,
                'Setelah Anda menekan tombol simpan, aplikasi mengirim data ke layanan penyimpanan. Di balik ikon awan ada server fisik, perangkat jaringan, dan media penyimpanan di pusat data.',
                'Layanan bisa menempatkan salinan di beberapa lokasi agar berkas tetap tersedia ketika salah satu mesin berhenti bekerja. Proses ini berlangsung di belakang layar.',
                'Sinkronisasi dan pencadangan punya tujuan berbeda. Jika penghapusan ikut disinkronkan, salinan di perangkat lain juga bisa hilang. Periksa riwayat versi dan masa penyimpanan berkas yang dihapus.'],
            ['wifi', 'Teknologi', 'Kenapa Wi-Fi di Rumah Lambat Meski Sinyal Penuh?', 320, 1420,
                'Ikon Wi-Fi menunjukkan kekuatan sinyal antara perangkat dan titik akses. Perjalanan menuju sebuah situs masih melewati router, jaringan penyedia internet, dan server tujuan.',
                'Coba bandingkan kecepatan di dekat router dengan kecepatan melalui kabel pada jam yang sama. Jika hanya koneksi nirkabel yang melambat, perhatikan jarak, penghalang, dan jumlah perangkat yang memakai kanal yang sama.',
                'Pindahkan router ke area terbuka dan uji lagi dari lokasi yang biasa dipakai bekerja. Lakukan satu perubahan setiap kali agar penyebabnya lebih mudah dikenali.'],
            ['keyboard', 'Pemrograman', 'Navigasi Keyboard yang Sering Terlupakan Saat Membuat Web', 438, 225,
                'Coba isi sebuah formulir hanya dengan tombol Tab, Shift dan Enter. Jika penanda fokus hilang, pengunjung tidak tahu tombol mana yang akan dijalankan.',
                'Elemen tombol dan tautan bawaan browser sudah memiliki perilaku keyboard. Gunakan keduanya sesuai fungsi, lalu buat garis fokus yang mudah dibedakan dari latar halaman.',
                'Saat membuka dialog, pindahkan fokus ke dalamnya. Setelah dialog ditutup, kembalikan fokus ke tombol yang digunakan untuk membukanya.'],
            ['satelit', 'Sistem Digital', 'Mengapa Orbit Satelit Memengaruhi Kecepatan Internet?', 615, 379,
                'Sinyal perlu waktu untuk menempuh jarak antara antena dan satelit. Semakin tinggi orbit, semakin panjang perjalanan yang dilalui dalam satu kali permintaan dan balasan.',
                'Satelit orbit rendah bergerak cepat terhadap permukaan bumi. Agar koneksi tetap tersambung, jaringan perlu mengalihkan hubungan dari satu satelit ke satelit lain.',
                'Saat membaca hasil uji jaringan, bandingkan latensi bersama kecepatan unduh. Latensi yang rendah sangat membantu percakapan video karena jeda antarbalasan menjadi lebih singkat.'],
            ['fiber', 'Sistem Digital', 'Bagaimana Serat Optik Membawa Data Lewat Cahaya?', 840, 403,
                'Saat pesan dikirim lewat jaringan serat optik, pemancar mengubah sinyal listrik menjadi perubahan cahaya. Di ujung lain, penerima membaca perubahan tersebut dan mengubahnya kembali menjadi sinyal listrik.',
                'Inti serat dikelilingi lapisan dengan indeks bias berbeda. Perbedaan ini membantu menjaga cahaya tetap merambat di sepanjang inti, bahkan ketika kabel mengikuti belokan yang landai.',
                'Satu serat juga dapat membawa beberapa panjang gelombang sekaligus. Masing-masing dapat digunakan sebagai jalur data tersendiri sehingga kapasitasnya meningkat.'],
        ];

        DB::transaction(function () use ($stories) {
            $author = User::create([
                'name' => 'Redaksi TeknoNalar',
                'email' => 'redaksi@example.invalid',
                'password' => null,
                'is_active' => false,
                'is_admin' => false,
            ]);

            foreach ($stories as $story) {
                [$image, $category, $title, $minutes, $views] = $story;
                $time = now()->subMinutes($minutes);
                DB::table('articles')->insert([
                    'user_id' => $author->id,
                    'title' => $title,
                    'content' => implode("\n\n", array_slice($story, 5)),
                    'category' => $category,
                    'image_url' => '/editorial/'.$image.'.webp',
                    'status' => 'published',
                    'created_at' => $time,
                    'updated_at' => $time,
                    'views_count' => $views,
                    'weekly_views_count' => $views,
                ]);
            }
        });
        ArticleFeed::invalidate();
    }
}
