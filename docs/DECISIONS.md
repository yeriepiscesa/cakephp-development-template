# Log keputusan arsitektur

[Indeks](../README.md) · [Checklist dan ID skenario](REVIEW.md)

**19 Desember 2026 · Revisi 0.2**  
Rangkuman kesepakatan desain untuk CakePHP 5.4. Status pedoman menunjukkan keputusan yang dipakai saat merancang fitur. Status penerapan pada aplikasi memerlukan bukti tersendiri.

## Keputusan yang menjadi pedoman

| ID | Keputusan | Alasan dan batas penerapan | Bukti review |
| --- | --- | --- | --- |
| D01 | Utamakan MVC dan CrudConnect untuk CRUD | Mencegah implementasi ulang operasi standar. Gunakan facade untuk workflow bisnis | T01, T02 |
| D02 | Satu container, registrasi per plugin | Mengurangi penumpukan registrasi di aplikasi. Provider dibuat sesuai kompleksitas fitur | T12 |
| D03 | Facade publik dengan dependency eksplisit | Menjaga arah dependensi. Ekstrak operasi yang berkembang secara mandiri | T04, T12 |
| D04 | Identity dapat diteruskan dan policy dimiliki plugin masing-masing | Izin Orders tidak otomatis berlaku di Inventory. Pertahankan scope meski tidak ada filter | T02, T04, T10 |
| D05 | Domain mendefinisikan DTO, enum dan kontrak | Menyatukan arti nilai pada input, output dan OpenAPI. Hindari tabel untuk pilihan tetap | T03, T08, T11 |
| D06 | Setiap validasi memiliki pemilik yang jelas | Pisahkan kontrak, izin, aturan bisnis dan integritas penyimpanan | T03, T06, T11 |
| D07 | Pemilik workflow mengendalikan transaksi | Perubahan terkait harus atomik pada satu koneksi. Side effect mengikuti commit | T05, T09 |
| D08 | Perlindungan konkurensi mengikuti risiko | Hindari duplikasi dan stok negatif tanpa menambah infrastruktur pada semua endpoint | T06, T07 |
| D09 | Pemetaan error dan format respons berada di batas HTTP | Jadikan kode kegagalan stabil serta format sesuai konsumen | T08 |
| D10 | Logging terstruktur dan audit sesuai sensitivitas | Memungkinkan penelusuran tanpa mencatat rahasia. Event, queue dan outbox bersyarat | T09, T10 |
| D11 | Verifikasi instruksi agent melalui pengujian dan review dependensi | Mendeteksi regresi akses dan perubahan batas modul sejak awal | T01–T12 sesuai risiko |

## Bukti dari contoh

[Contoh 0.2](../examples/README.md) menggunakan CakePHP 5.4.5 dan CrudConnect dengan commit yang dikunci. Skenario lokal mencakup scope akses, validasi, DI, penolakan antar-plugin, rollback, retry dan kegagalan listener. OpenAPI 3.0.3 disusun manual untuk satu endpoint. Q01–Q05 tetap perlu ditinjau sesuai konfigurasi aplikasi tujuan.

## Hal yang masih terbuka

| ID | Perlu diputuskan ketika | Bukti yang dibutuhkan |
| --- | --- | --- |
| Q01 | Menyusun spesifikasi API pertama | Versi OpenAPI, generator, format error yang kompatibel dan contoh hasil serialisasi |
| Q02 | Menghubungkan aplikasi nyata dengan CrudConnect | Lokasi pemeriksaan policy dan scope untuk action biasa, lookup dan API pada versi terpasang |
| Q03 | Menerapkan transaksi lintas plugin pertama | Peta koneksi database, kebutuhan atomicity dan hasil simulasi kegagalan |
| Q04 | Menetapkan CI proyek | Script Composer yang tersedia, risiko prioritas dan aturan dependensi yang bisa diuji |
| Q05 | Menyimpan jejak audit atau mengirim pesan penting | Data yang boleh dicatat, retensi, hak baca, toleransi kehilangan dan kebutuhan retry |

## Cara merevisi

Tambahkan ID baru untuk keputusan yang mengubah perilaku. Catat tanggal, konteks, pilihan, alasan, dampak, pengujian dan tautan PR. Tandai keputusan lama sebagai digantikan oleh ID baru. Perbarui dokumen terkait beserta [AGENTS.md](../AGENTS.md) bila perilaku agent ikut berubah.

| Tanggal | Revisi | Perubahan |
| --- | --- | --- |
| 19 Desember 2026 | 0.1 | Konsolidasi alur MVC, CrudConnect, kontrak Domain, DI terdistribusi dan aturan hasil review awal |
| 19 Desember 2026 | 0.2 | Tambah lima contoh yang dapat dijalankan, kontrak laporan dan pengujian SQLite. |
