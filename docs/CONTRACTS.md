# Kontrak data, akses dan HTTP

[Indeks](../README.md) · [Arsitektur](ARCHITECTURE.md) · [Checklist](REVIEW.md)

## Otorisasi selalu mengikuti pemilik resource

Ambil identity dari konteks request yang sudah diautentikasi. Untuk operasi terproteksi, controller memeriksa akses action dan facade memastikan izin operasi pada resource yang tepat sebelum membaca data terlarang atau melakukan perubahan. Gunakan kembali keputusan yang masih valid untuk resource dan operasi yang sama. Verifikasi kembali bila resource, operasi atau keadaan yang menentukan izin berubah.

| Lokasi | Tanggung jawab |
| --- | --- |
| Action CRUD | Pastikan pemeriksaan benar-benar dijalankan lewat controller, middleware, component atau listener yang sesuai |
| Query koleksi | Terapkan scope sebelum search, pagination, hitungan dan ekspor. Sertakan lookup dan data relasi |
| Action non-CRUD | Kirim DTO atau input terverifikasi, policy lokal dan identity ke facade sebagai argumen operasi |
| Facade dan dependency lokal | Gunakan policy dan identity hanya untuk keputusan yang relevan. Teruskan scope terverifikasi jika itu saja yang diperlukan repository |
| Plugin lain | Terima identity dan parameter minimum. Tentukan policy lokal dan periksa izin saat dipanggil langsung tanpa controller |
| Job atau command jika ada | Tentukan aktor sistem atau pengguna yang sah. Periksa ulang kewenangan yang masih berlaku saat eksekusi |

Filter opsional dari URL tidak boleh memperluas scope. Jika ada tenancy, dapatkan tenant dari relasi pengguna yang diverifikasi. Uji akses lintas tenant lewat ID langsung, pencarian dan daftar. Jangan menyimpan policy yang membawa state request atau identity pada shared service. Kenalkan `AuthorizationContext` hanya ketika beberapa nilai konteks selalu berulang bersama.

## Kontrak Domain dan OpenAPI

```mermaid
flowchart LR
  R[Query atau body] --> M[RequestToDto]
  M --> D[Request DTO] --> F[Facade]
  F --> O[Response DTO] --> S[Serialisasi API]
  D -.-> A[OpenAPI]
  O -.-> A
  E[Enum] -.-> A
  X[Error schema] -.-> A
```

Gunakan `#[RequestToDto]` untuk parameter action yang menerima input bertipe. Implementasikan `public static function createFromArray(array $data): self` pada DTO. Pilih sumber query atau body secara eksplisit bila maknanya dapat bertabrakan. Simpan route ID sebagai parameter route yang diperiksa. Tolak ID yang bertentangan jika body juga mengirimkannya. Untuk PATCH, bedakan field yang tidak dikirim dari field yang sengaja diisi `null`.

Mapping hanya membentuk objek. Validasi nilai sebelum dipakai dan petakan input yang tidak sah ke error klien yang konsisten. DTO Domain tidak perlu mengenal controller, request, response atau template. Response DTO menyajikan hanya field yang boleh diekspos. Gunakan serializer atau view sesuai kontrak endpoint.

| Aturan | Pemilik utama |
| --- | --- |
| Field wajib, bentuk data dan sumber input | Kontrak request dan mapper |
| Format, panjang dan tipe data | Validator CakePHP yang sesuai dengan operasi |
| Pilihan tetap | Enum Domain. Tolak nilai di luar daftar sebelum menjalankan operasi |
| Field yang boleh diubah | Daftar field per operasi dan `$_accessible` pada Entity |
| Foreign key dan uniqueness | Table Rules untuk umpan balik awal dan constraint database untuk integritas |
| Transisi status | Entity, Table atau use case yang memiliki aturan tersebut |
| Hak operasi dan visibilitas | Policy dan scope pemilik resource |

Gunakan enum seperti `Direction` dengan nilai `left`, `right`, `straight` atau `Status` dengan `active` dan `inactive`. Pisahkan nilai stabil dari label terjemahan. `Gender` dengan pilihan `male` dan `female` hanya contoh ketika dua pilihan itu tepat untuk domain. Jika pilihan dapat dikelola oleh admin, pertimbangkan tabel. Hindari daftar nilai yang disalin ke beberapa validator dan dokumentasi.

## Kontrak respons

- Untuk halaman admin gunakan template, pesan validasi dan redirect yang sudah ada. Pertahankan perilaku form ketika input ditolak.
- [CrudController](https://github.com/yeriepiscesa/cakephp-crud-connect/blob/master/src/Controller/CrudController.php) menyediakan operasi CRUD dan lookup. [ApiCrudController](https://github.com/yeriepiscesa/cakephp-crud-connect/blob/master/src/Controller/ApiCrudController.php) mendaftarkan JsonView dan XmlView. [ApiController](https://github.com/yeriepiscesa/cakephp-crud-connect/blob/master/src/Controller/ApiController.php) memilih JSON secara eksplisit. Verifikasi versi yang terpasang dan format tiap endpoint.
- Pada API, definisikan field hasil, envelope, pagination, content type, status dan kegagalan. Jaga kompatibilitas klien lama. Jangan mengirim atribut internal, token atau trace.
- Gunakan DTO, enum dan metadata endpoint sebagai sumber skema OpenAPI. Dokumentasikan path, method, autentikasi, parameter, nullable, required, media type serta skema sukses dan gagal. Cocokkan contoh respons aktual dengan spesifikasi. Pemilihan generator masih terbuka.

## Error API

Gunakan exception bawaan yang sesuai. Tambahkan exception khusus saat pemanggil perlu membedakan kegagalan bisnis. Petakan di batas HTTP dan hindari penanganan berulang di setiap action. Pertahankan kode bisnis stabil lintas bahasa dan format.

| Status | Makna dalam pedoman ini |
| --- | --- |
| 400 | Request rusak atau tidak dapat dibaca |
| 401 | Autentikasi yang diwajibkan tidak tersedia atau tidak sah |
| 403 | Aktor tidak memiliki izin |
| 404 | Resource tidak ditemukan atau disembunyikan sesuai kebijakan visibilitas |
| 409 | Konflik keadaan atau pengulangan yang tidak kompatibel |
| 422 | Request terbaca tetapi field atau nilai tidak valid |
| 500 | Kegagalan tak terduga dengan pesan publik generik |

Contoh kontrak JSON untuk konflik. Field `code` dan `requestId` merupakan usulan standar aplikasi. Sesuaikan sebelum mengubah API yang telah dipakai konsumen.

```json
{
  "status": "error",
  "code": "ORDER_ALREADY_APPROVED",
  "message": "Pesanan sudah disetujui.",
  "errors": {},
  "requestId": "req-8f21"
}
```

## Referensi

[RequestToDto](https://book.cakephp.org/5.x/development/dependency-injection.html) · [Authorization dan scope](https://book.cakephp.org/authorization/3/checking-authorization.html) · [Mass assignment](https://book.cakephp.org/5.x/orm/entities.html) · [JSON dan XML](https://book.cakephp.org/5.x/views/json-and-xml-views.html)
