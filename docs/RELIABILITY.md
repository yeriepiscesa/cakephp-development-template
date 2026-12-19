# Konsistensi data dan penanganan kegagalan

[Indeks](../README.md) · [Kontrak](CONTRACTS.md) · [Checklist](REVIEW.md)

## Pemilik transaksi

Untuk satu penyimpanan ORM biasa, manfaatkan transaksi bawaan yang sesuai. Bila beberapa penulisan harus berhasil bersama, facade atau Application Service yang memimpin operasi membuka transaksi terluar pada koneksi yang dipakai seluruh penulisan. Setiap plugin tetap menangani policy dan mutasi datanya sendiri.

```mermaid
flowchart TD
  A[Verifikasi aktor dan input] --> B[Mulai transaksi pada satu koneksi]
  B --> C[Transisi status bersyarat]
  C --> D[Reservasi melalui InventoryFacade]
  D --> E[Buat invoice melalui BillingFacade]
  E --> F[Commit]
  C -->|Konflik| R[Rollback]
  D -->|Gagal| R
  E -->|Gagal| R
  R --> X[Petakan error]
  F --> H[Hasil sukses]
  F --> N[Efek setelah commit]
```

Gunakan `Connection::transactional()`. Lempar exception atau kembalikan `false` dari callback saat penulisan gagal. Jika memilih `false`, pemanggil harus menanganinya dengan eksplisit. Pakai `saveOrFail()` bila kesalahan penyimpanan perlu membatalkan operasi. Jangan menelan exception di dalam callback atau mengembalikan objek error yang dianggap sebagai hasil sukses.

Satu database dapat diakses melalui beberapa koneksi. Verifikasi bahwa seluruh mutasi memakai koneksi transaksional yang sama. Jika lintas koneksi, dokumentasikan tahapan, kondisi gagal dan langkah pemulihan. Jangan menjanjikan rollback atomik lintas koneksi.

## Contoh persetujuan pesanan

1. Orders memeriksa izin aktor terhadap pesanan dan memastikan scope tenant bila dipakai.
2. Dalam transaksi, ubah status hanya bila masih `pending`. Pastikan jumlah baris yang berubah tepat satu. Bila nol, periksa kembali visibilitas dan status sebelum merespons.
3. Inventory memeriksa izin lokal. Reservasi stok melalui perubahan atomik yang mensyaratkan stok mencukupi. Cegah reservasi ganda untuk operasi yang sama.
4. Billing membuat invoice dengan kunci unik yang sesuai. Jika salah satu langkah gagal, rollback mencakup status, reservasi dan invoice.
5. Hanya setelah commit, picu notifikasi. Bila notifikasi gagal, catat dan ulangi sesuai kebijakan tanpa mengulang persetujuan.

## Pilih perlindungan sesuai risiko

| Risiko | Mekanisme minimum | Bukti yang harus terlihat |
| --- | --- | --- |
| Record duplikat | Unique constraint pada kunci bisnis | Dua penulisan bersamaan menghasilkan satu record |
| Perubahan menimpa data baru | Periksa versi saat update | Penulis dengan versi usang mendapat konflik |
| Dua pengguna mengambil stok terakhir | Update bersyarat atau row lock singkat | Stok tidak negatif dan hanya satu reservasi berhasil |
| Permintaan yang sama dikirim ulang | Operasi alami idempoten atau idempotency key | Klien menerima hasil konsisten tanpa efek ganda |

Jika memakai idempotency key, batasi berdasarkan aktor atau tenant dan jenis operasi. Klaim kunci secara atomik, simpan sidik payload dan hasil sesuai masa berlaku. Periksa izin sebelum menampilkan kembali hasil. Untuk kunci sama dengan payload berbeda, tolak sebagai konflik. Tentukan respons untuk operasi yang masih berjalan.

## Efek samping

- Gunakan panggilan langsung jika pemanggil membutuhkan hasil atau kegagalan harus membatalkan transaksi.
- Gunakan event setelah commit untuk reaksi terpisah. Listener dapat berjalan sinkron. Untuk pekerjaan berat di luar request, pilih job atau queue bila dibutuhkan.
- Jika pesan wajib tetap tersedia ketika proses berhenti setelah commit, simpan outbox dalam transaksi yang sama, lalu kirim melalui worker. Tangani pengiriman ulang secara idempoten.
- Tambahkan cache setelah ada bukti hambatan kinerja. Sertakan dimensi akses dalam cache key dan tentukan invalidasi setelah perubahan berhasil.

## Logging dan audit

Catat ID korelasi, plugin, operasi, hasil, durasi dan kode kegagalan. Simpan detail diagnosis internal dengan akses terbatas. Jangan mencatat password, token, identitas lengkap, body mentah atau data pribadi yang tidak perlu.

Untuk operasi sensitif, catat siapa melakukan apa, pada resource mana, kapan dan hasilnya. Jika jejak audit wajib konsisten dengan perubahan yang berhasil, simpan dalam transaksi yang sama. Bedakan upaya yang ditolak dari perubahan yang berhasil. Kegagalan setelah commit harus dapat ditelusuri tanpa melaporkan bahwa data sudah di-rollback.

Referensi [transaksi CakePHP](https://book.cakephp.org/5.x/orm/database-basics.html) dan [penyimpanan ORM](https://book.cakephp.org/5.x/orm/saving-data.html).
