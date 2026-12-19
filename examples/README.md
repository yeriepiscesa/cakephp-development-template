# Lima contoh CakePHP 5.4

[Indeks arsitektur](../README.md) · [Aturan agent](../AGENTS.md) · [Route](routes.php) · [Tes](tests/run.php)

Jalankan dari root repositori dengan PHP 8.4, Composer 2, ekstensi yang diminta CakePHP, PDO SQLite dan utilitas unzip atau ekstensi zip.

```sh
cd examples
composer install
composer test
```

Hasil yang diharapkan adalah `34 pemeriksaan lulus.` Setiap eksekusi membuat database SQLite di memori. Tidak ada migrasi, server web atau koneksi ke database aplikasi. Skrip berhenti dengan exit code non-nol bila pemeriksaan gagal.

## Pilih contoh terkecil

| Kebutuhan | Titik masuk | Batas implementasi |
| --- | --- | --- |
| CRUD dan lookup | [CitiesController](basic-crud/src/Controller/CitiesController.php) | Action CrudConnect, Table, Entity dan policy |
| Menghitung pesanan pending | [OrdersController](simple-service/src/Controller/OrdersController.php) | Satu facade dengan Table langsung |
| Laporan berdasarkan status | [ReportsController](api-contract/src/Controller/ReportsController.php) | Kontrak query dan response di atas facade yang sama |
| Mengambil satu unit stok | [InventoryFacade](cross-plugin/src/Service/InventoryFacade.php) | Operasi publik milik Inventory dengan policy lokal |
| Menyetujui pesanan | [ApprovalsController](transaction/src/Controller/ApprovalsController.php) | Facade khusus untuk transaksi Orders dan Inventory |

Kelima contoh berbagi satu proyek Composer. Folder merupakan pengelompokan untuk belajar. Di aplikasi asli, gabungkan `simple-service/src`, `api-contract/src` dan `transaction/src` di bawah `plugins/Orders/src` sesuai namespace. `basic-crud/src` menjadi bagian plugin Cities dan `cross-plugin/src` milik Inventory. Jika hanya membutuhkan laporan, ambil registrasi untuk OrderFacade dan OrdersTablePolicy saja.

## 1. CRUD standar

`GET /cities?q=Ban` mencocokkan Bandung dan Banjar. Pengguna tenant 1 hanya menerima Bandung dan total 1. `GET /cities/lookup?q=Ban` memakai batas yang sama. `GET /cities/{id}`, `POST /cities`, `PATCH /cities/{id}` dan `DELETE /cities/{id}` memakai action standar.

- [CitiesTable](basic-crud/src/Model/Table/CitiesTable.php) mengaktifkan Search dan validasi nama.
- [City](basic-crud/src/Model/Entity/City.php) membatasi mass assignment ke `name` dan menyembunyikan tenant.
- [CitiesTablePolicy](basic-crud/src/Policy/CitiesTablePolicy.php) menentukan izin dan scope. Hook `beforePaginate`, `beforeLookup` dan `beforeFind` membatasi query. `beforeSave` menetapkan tenant dari identity. Kolom lookup tidak dapat dipilih bebas.

## 2. Facade sederhana

`GET /orders/pending` menghasilkan `{"status":"success","count":2}` untuk tenant pertama sebelum persetujuan. [OrderFacade](simple-service/src/Service/OrderFacade.php) memeriksa izin lalu menghitung data dalam scope. [OrdersPlugin](simple-service/src/OrdersPlugin.php) mendaftarkan facade dan policy. Parameter action diisi oleh CakePHP, sedangkan Table masuk melalui constructor. Tidak ada repository tambahan.

## 3. Kontrak API

`GET /orders/report?status=pending` memakai `#[RequestToDto(source: RequestToDtoSource::Query)]`. [ReportQuery](api-contract/src/Domain/Dto/Request/ReportQuery.php) mengubah query ke [OrderStatus](simple-service/src/Domain/Enum/OrderStatus.php). Status hilang, tidak dikenal atau berupa array menghasilkan 422 bagi pengguna berizin. [OrderReport](api-contract/src/Domain/Dto/Response/OrderReport.php) membatasi output.

```json
{"status":"success","data":{"status":"pending","count":2}}
```

[OpenAPI 3.0.3](api-contract/openapi.json) mendeskripsikan endpoint laporan. Buka file itu di Swagger Editor untuk meninjau skema. Spesifikasi ditulis manual dan tes membandingkan enum serta respons yang diharapkan. Bearer auth merupakan asumsi untuk host API. Sesuaikan skema keamanan dengan aplikasi sebenarnya.

## 4. Panggilan antar-plugin

[InventoryPlugin](cross-plugin/src/InventoryPlugin.php) mendaftarkan layanan miliknya. Orders mengirim SKU dan identity ke Inventory. [StocksTablePolicy](cross-plugin/src/Policy/StocksTablePolicy.php) memeriksa izin reservasi secara mandiri. Satu update bersyarat mengurangi stok jika jumlahnya positif dalam tenant aktor. Kunci gabungan `(tenant_id, sku)` memastikan satu baris per produk dan tenant.

## 5. Transaksi dan retry

`POST /orders/1/approve` mengubah `pending` menjadi `approved` lalu mereservasi satu unit. [ApprovalFacade](transaction/src/Service/ApprovalFacade.php) memiliki transaksi terluar. Kedua Table memakai koneksi `default` yang sama. Method bulk update tidak menjalankan callback save ORM. Guard status dan tenant harus ada pada kondisi SQL.

| Hasil callback transaksi | Dampak |
| --- | --- |
| `true` | Commit dan satu event `Orders.Approved` |
| `null` | Sudah approved. Respons sukses yang sama tanpa reservasi atau event kedua |
| `false` | Stok kosong. Rollback dan HTTP 409 |
| Exception | Rollback dan teruskan kegagalan ke penanganan error aplikasi |

Contoh ini mengasumsikan status approved bersifat final, satu SKU per order dan satu unit per SKU. Notifikasi bersifat best-effort. Kegagalan listener setelah commit dicatat. Untuk pengiriman terjamin pertimbangkan outbox sesuai [pedoman keandalan](../docs/RELIABILITY.md).

## Integrasi dan batas tes

[Bootstrap tes](tests/bootstrap.php) menyiapkan fixture, Router, AuthorizationMiddleware, OrmResolver, ControllerFactory, TableContainer dan satu container per request simulasi. Identitas uji dibuat di server. Jangan mengambil permission atau tenant dari payload klien. Aplikasi nyata perlu memasang mekanisme autentikasi, parsing body, penanganan exception serta konfigurasi plugin termasuk Crud, Search dan CrudConnect. Gunakan route eksplisit dan pertahankan proteksi request sesuai cara autentikasi.

Tes memakai JSON, memeriksa kode exception sebelum rendering error host, dan mengulang request secara berurutan. HTML, XML, autentikasi token, server HTTP lengkap dan perlombaan dua koneksi pada database produksi belum diuji. Untuk T06, jalankan dua proses dengan koneksi berbeda pada engine target dan periksa stok serta jumlah reservasi.

## Referensi implementasi

- [CakePHP 5.4 migration guide](https://book.cakephp.org/5.x/appendices/5-4-migration-guide.html) dan [DI, TableContainer serta RequestToDto](https://book.cakephp.org/5.x/development/dependency-injection.html)
- [Plugin hooks](https://book.cakephp.org/5.x/plugins.html), [Routing](https://book.cakephp.org/5.x/development/routing.html) dan [JSON/XML](https://book.cakephp.org/5.x/views/json-and-xml-views.html)
- [Authorization 3 dan scope](https://book.cakephp.org/authorization/3/checking-authorization.html), [transaksi](https://book.cakephp.org/5.x/orm/database-basics.html) dan [events](https://book.cakephp.org/5.x/core-libraries/events.html)
- [CrudConnect versi yang diuji](https://github.com/yeriepiscesa/cakephp-crud-connect/tree/4dd649d08c8eba9aca30280331c6dccdf7bf35b9). Composer memakai arsip commit tetap. Saat memperbarui, cocokkan metadata paket dengan composer.json upstream dan buat ulang lock file.
