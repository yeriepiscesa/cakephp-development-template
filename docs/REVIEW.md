# Checklist review perubahan

[Indeks](../README.md) · [Keputusan desain](DECISIONS.md)

Salin bagian yang relevan ke deskripsi pull request. Tandai hal yang tidak berlaku dengan alasan singkat. Daftar ini mencatat target pemeriksaan. Kotak kosong belum mempunyai bukti uji.

## Pilihan implementasi

- [ ] Plugin pemilik, tujuan pengguna dan kondisi sukses sudah jelas.
- [ ] Jalur CRUD, enum atau facade dipilih dengan alasan yang dapat diuji.
- [ ] Tidak ada DTO, repository, port atau provider baru yang hanya meneruskan data tanpa fungsi khusus.
- [ ] Setiap binding DI memiliki satu pemilik. Action dapat di-resolve saat plugin dimuat.
- [ ] Perubahan kontrak publik memperhitungkan pemanggil lama dan memperbarui dokumentasi.

## Skenario penerimaan

| ID | Uji saat relevan | Hasil yang diharapkan |
| --- | --- | --- |
| T01 | CRUD kota, cari dan buka halaman kedua | Filter bertahan, total dan hasil sesuai data yang boleh terlihat |
| T02 | Pengguna tanpa izin melakukan edit atau lookup, termasuk lewat ID langsung | Akses ditolak atau hasil dibatasi. Tidak ada perubahan atau kebocoran jumlah |
| T03 | Kirim field terlindungi dan enum tak dikenal | Nilai sensitif tidak berubah. Kesalahan input dikembalikan sesuai kontrak |
| T04 | Panggil Inventory dari Orders ketika aktor hanya berizin di Orders | Inventory menolak dan stok tetap sama |
| T05 | Paksa invoice gagal setelah stok direservasi pada koneksi yang sama | Status, reservasi dan invoice kembali seperti sebelum transaksi. Tidak ada notifikasi sukses |
| T06 | Dua proses mengalokasikan stok terakhir secara bersamaan | Satu reservasi berhasil. Stok akhir nol |
| T07 | Ulangi request yang berhasil setelah koneksi klien terputus | Tidak ada pemrosesan ganda. Kunci sama dengan payload berbeda ditolak jika memakai idempotency key |
| T08 | Periksa HTML, JSON atau XML yang dijanjikan endpoint, termasuk respons gagal | Status, media type, field, error dan pagination cocok dengan kontrak. Data internal tidak bocor |
| T09 | Notifikasi gagal sesudah commit | Pesanan tetap disetujui. Kegagalan bisa ditelusuri dan pemulihan tidak mengulang mutasi |
| T10 | Jalankan dua request dengan aktor berbeda pada proses yang sama | Tidak ada identity, policy ber-state atau cache data pengguna pertama yang bocor ke pengguna kedua |
| T11 | PATCH menghilangkan field lalu mengirim null eksplisit | Field yang dihilangkan tetap utuh. Null mengikuti nullable dan aturan domain |
| T12 | Aktifkan seluruh plugin terkait dan resolve facade dari action | Binding tidak hilang atau ganda. Tidak ada siklus dependensi |

## Pengujian dan penegakan batas

1. Lakukan unit test untuk enum, DTO, policy dan alur bisnis yang berdiri sendiri. Uji kondisi sukses dan penolakan.
2. Gunakan integration test untuk routing, listener CrudConnect, otorisasi dan respons aktual. Panggil facade lintas plugin secara langsung untuk menguji kontrol yang harus tetap berlaku tanpa controller.
3. Uji transaksi dan konkurensi dengan database yang mendukung perilaku target. Pakai koneksi independen untuk mensimulasikan dua pelaku. Hindari hasil semu dari fixture yang tidak pernah commit.
4. Bandingkan hasil serialisasi dengan OpenAPI bila endpoint memiliki spesifikasi. Periksa juga error yang dihasilkan middleware.
5. Lihat script Composer dan CI aplikasi sebelum memilih perintah. Gunakan PHPUnit, PHPStan dan standar kode CakePHP jika tersedia. Jika batas modul sulit dipastikan melalui review, tambahkan tes arsitektur atau Deptrac dengan aturan berikut.

| Asal dependensi | Batas yang diperiksa |
| --- | --- |
| Domain | Tidak mengimpor Controller, ServerRequest, Response atau View |
| Repository | Tidak memanggil controller atau merender respons |
| Service bisnis | Tidak menerima container sebagai service locator |
| Antar-plugin | Hanya kontrak publik dan facade yang dinyatakan. Tidak ada siklus |
| Infrastruktur global | Registrasi fitur dimiliki plugin, tanpa duplikasi di aplikasi |

## Catatan review yang dapat disalin

```text
Perubahan dan plugin pemilik
Jalur pilihan serta alasan lapisan baru
Kontrak dan konsumen terdampak
Kontrol akses dan scope
Transaksi, pengulangan dan pemulihan
ID skenario, perintah yang dijalankan dan hasil aktual
Pemeriksaan yang belum dilakukan serta risikonya
Keputusan yang perlu direvisi dan tautan PR
```
