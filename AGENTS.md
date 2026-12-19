# Panduan AI agent untuk CakePHP 5.4

Baca aturan ini sebelum mengubah kode. Pertahankan pola yang sudah digunakan plugin. Pilih implementasi paling sederhana yang memenuhi kebutuhan dan dapat diuji.

Lihat [contoh implementasi](examples/README.md) dan pilih jalur yang paling dekat dengan fitur. Jika mengubah contoh di repositori ini, jalankan `composer install` dan `composer test` dari `examples/`. Pertahankan fixture dan identity simulasi di area tes.

## Pilih jalur paling pendek

1. Periksa route, controller, policy, Table, konfigurasi plugin, contoh terdekat dan tes yang tersedia. Identifikasi plugin pemilik resource.
2. Gunakan alur `Router → Controller → Action → Response`. Action mengurus HTTP, memeriksa izin dan mengoordinasikan hasil. Gunakan Component untuk perilaku controller yang memang dipakai bersama.
3. Untuk CRUD standar gunakan `yeriepiscesa/cakephp-crud-connect`. Pertahankan action, ORM, validasi, pencarian dan paginasi yang sudah cukup. Jangan membuat facade, repository atau action pengganti untuk sekadar meneruskan pemanggilan.
4. Untuk proses bisnis di luar CRUD, injeksikan Service Facade melalui parameter action. Facade membungkus operasi dan dapat langsung memakai Table, enum atau facade publik plugin lain. Gunakan constructor injection untuk dependency internal.
5. Ambil pilihan tetap dari enum Domain. Gunakan penyimpanan dinamis bila daftar tersebut memang dikelola saat runtime.
6. Sebelum menambah lapisan, sebutkan masalah yang dipecahkan. Ekstrak satu use case bila alur memiliki tanggung jawab, dependency atau kebutuhan uji tersendiri. Repository, port, adapter, provider dan event bersifat opsional. Jangan membuat folder kosong untuk melengkapi diagram.

## Jaga batas modul dan DI

- Gunakan satu container CakePHP. `Application::services()` hanya memuat infrastruktur global. Plugin pemilik mendaftarkan layanan di `services()` miliknya. Pecah menjadi provider per fitur hanya ketika registrasi mulai sulit dirawat.
- Daftarkan satu binding di satu tempat. Jangan menginjeksikan container ke class bisnis atau mengambil service melalui service locator. Jaga facade tetap fokus.
- Panggil plugin lain dalam proses yang sama melalui facade atau kontrak publiknya. Hindari siklus, akses langsung ke repository atau tabel internal plugin lain, serta registrasi ulang service miliknya.
- Lihat [diagram dan contoh DI](docs/ARCHITECTURE.md) saat mengubah batas modul.

## Lindungi data dan kontrak

- Untuk operasi terlindungi, periksa izin sebelum perubahan atau pengungkapan data. Terapkan scope pada query termasuk `index`, `lookup`, ekspor dan pencarian sebelum pagination. Pisahkan pembatasan akses dari filter pengguna.
- Teruskan policy lokal yang relevan dan identity tepercaya ke facade sebagai argumen operasi. Teruskan ke dependency yang memerlukannya. Saat melintasi plugin, kirim identity dan data minimum. Plugin tujuan menentukan policy sendiri. Jangan simpan konteks request pada singleton.
- Batasi field yang dapat ditulis dan dibaca. Peroleh identitas, tenant dan field audit dari konteks server yang sah. Validasi input, aturan bisnis dan constraint penyimpanan pada pemiliknya.
- Untuk kontrak input bertipe gunakan `#[RequestToDto]` pada parameter action dengan DTO Domain. Definisikan output API dan error secara eksplisit. Sinkronkan enum dan skema OpenAPI. Render HTML, JSON atau XML sesuai kontrak endpoint di batas HTTP.
- Baca [aturan kontrak](docs/CONTRACTS.md) bila menyentuh akses, data atau API.

## Pastikan hasil konsisten

- Jika beberapa perubahan harus berhasil bersama, pemilik workflow mengendalikan transaksi pada koneksi yang sama. Propagasikan kegagalan agar rollback terjadi. Tangani konflik dan pengulangan bila operasi dapat memicu efek ganda.
- Jalankan efek samping yang tak dapat dibatalkan setelah commit. Gunakan event, queue atau outbox hanya bila persyaratan pengiriman membutuhkannya.
- Petakan kesalahan di batas HTTP. Catat request ID, operasi dan hasil tanpa rahasia atau data sensitif. Lihat [keandalan](docs/RELIABILITY.md).

## Sebelum menyerahkan perubahan

Jalankan tes yang relevan serta pemeriksaan yang tersedia di proyek. Gunakan [checklist review](docs/REVIEW.md). Laporkan jalur pilihan, alasan lapisan baru, hasil tes yang benar-benar dijalankan, risiko dan hal yang belum diverifikasi. Jika aturan arsitektur berubah, perbarui [log keputusan](docs/DECISIONS.md).
