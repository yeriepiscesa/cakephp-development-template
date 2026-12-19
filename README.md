# CakePHP Custom Architecture

**CakePHP 5.4 · Modular monolith · Edisi 0.2 · 19 Desember 2026**

Mulai dari fitur CakePHP dan plugin yang sudah tersedia. Tambahkan satu lapisan ketika ada masalah spesifik yang bisa dijelaskan dan diuji. Paket ini merekam keputusan desain serta kriteria review. Implementasi dan hasil uji aplikasi perlu diverifikasi terpisah.

## Jalankan contoh

[Lima contoh implementasi CakePHP 5.4](examples/README.md) mencakup CRUD, service sederhana, kontrak API, panggilan antar-plugin dan transaksi. Gunakan PHP 8.4 dengan PDO SQLite dan Composer 2.

```sh
cd examples
composer install
composer test
```

## Mulai dari jenis perubahan

| Permintaan | Jalur pertama | Kapan perlu langkah tambahan |
| --- | --- | --- |
| Daftar kota dengan pencarian dan paginasi | CrudConnect, Table, scope akses | Tambah filter melalui Search jika diperlukan |
| Pilihan arah pada form | Enum di Domain, label di UI | Gunakan tabel bila pengguna perlu mengubah daftar saat runtime |
| Tambah pelanggan lewat API | ApiCrudController dan validasi Table | Tentukan kontrak input dan output sesuai endpoint |
| Setujui pesanan dan tahan stok | Action menerima facade melalui DI | Koordinasikan transaksi, otorisasi tiap plugin dan penanganan permintaan ulang |
| Kirim pemberitahuan setelah persetujuan | Jalankan setelah commit | Tambah antrean jika harus diproses di luar request |

## Peta dokumen

| Dokumen | Gunakan untuk |
| --- | --- |
| [AGENTS.md](AGENTS.md) | Instruksi operasional untuk AI coding agent |
| [Arsitektur dan diagram](docs/ARCHITECTURE.md) | Alur request, komunikasi plugin, DI dan batas transaksi |
| [Kontrak dan akses](docs/CONTRACTS.md) | Policy, scope, validasi, enum, DTO, error, OpenAPI dan format respons |
| [Keandalan](docs/RELIABILITY.md) | Transaksi, retry, konkurensi, event, logging dan audit |
| [Checklist review](docs/REVIEW.md) | Skenario uji, aturan dependensi dan bukti perubahan |
| [Log keputusan](docs/DECISIONS.md) | Alasan keputusan, hal yang masih terbuka dan riwayat revisi |

## Cara menggunakan

Tempatkan `AGENTS.md` di root repositori aplikasi bersama direktori `docs/`. Gabungkan dengan instruksi yang sudah ada jika namanya sama. Di proyek percakapan, jadikan dokumen tersebut rujukan saat meminta perubahan kode. Diagram menggunakan Mermaid dan dapat ditinjau sebagai teks di editor Markdown.

Untuk perubahan arsitektur, catat masalah dan hasil yang diinginkan di log keputusan, perbarui aturan terkait, lalu tambahkan contoh pengujian ke checklist. Pertahankan ID lama agar alasan keputusan terdahulu tetap bisa dilacak.

## Cakupan

Orders, Inventory dan Cities berbagi data uji SQLite sementara. Billing masih berupa ilustrasi desain. Contoh menggunakan JSON dan menyertakan skema OpenAPI manual. Implementasi autentikasi host, CI dan pengujian konkurensi pada database target tetap menjadi tanggung jawab aplikasi.
