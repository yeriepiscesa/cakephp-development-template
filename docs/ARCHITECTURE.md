# Arsitektur dan diagram

[Indeks](../README.md) · [Aturan agent](../AGENTS.md) · [Log keputusan](DECISIONS.md)

## Alur request

**Router → Controller → Action → Response** adalah alur utama. Middleware autentikasi, otorisasi dan penanganan error mengikuti konfigurasi aplikasi. Diagram berikut merangkum pilihan desain per endpoint. Agent memilih jalur saat mengembangkan fitur sehingga aplikasi tidak membutuhkan percabangan generik `isCrud()`.

```mermaid
flowchart TD
  R[Router] --> C[Controller] --> A[Action]
  A -.-> K[Component bila perlu]
  A --> P[Otorisasi dan scope sesuai resource]
  P -->|CRUD standar| B[CrudConnect]
  B --> M[Table dan Entity]
  M --> H[Hasil action]
  P -->|Proses bisnis| F[Service Facade]
  D[DI pada parameter action] -.-> F
  I[Policy lokal dan identity] -.-> F
  F --> H
  H --> V[Render atau serialisasi]
  V --> O[Respons HTML, JSON atau XML]
  P -->|Ditolak| X[Penanganan error HTTP]
  X --> O
```

Garis penuh menunjukkan pemanggilan atau hasil. Garis putus-putus menunjukkan dependency atau dukungan opsional. Untuk pemeriksaan per-record, muat resource dalam scope yang diizinkan terlebih dahulu. Petakan kegagalan validasi, bisnis dan penyimpanan ke [kontrak error](CONTRACTS.md).

### Contoh CRUD

Untuk daftar kota, gunakan `CrudController`, Table, scope pengguna dan filter Search. Batasi hasil sebelum menghitung total. Tambahkan pilihan arah melalui `Direction::cases()` jika daftar bersifat tetap. Jika endpoint hanya merender form, ambil opsi enum saat menyiapkan view. Tidak perlu service untuk menyalin daftar tersebut.

## Batas facade dan plugin

```mermaid
flowchart TD
  A[Orders Action] -->|DTO, OrderPolicy, identity| F[OrderFacade]
  F --> M[OrdersTable]
  F --> E[Domain Enum]
  F -->|Bila kompleks| U[ApproveOrder]
  U -->|Kontrak publik dan identity| I[InventoryFacade]
  IP[InventoryPolicy] -.-> I
  I --> S[StockTable]
  M --> DB[(Database)]
  S --> DB
```

Jika persetujuan masih ringkas, `OrderFacade` langsung memanggil `InventoryFacade`. Ketika operasi approve memiliki banyak langkah dan dependency berbeda dari cancel, ekstrak `ApproveOrder` di Application. Pertahankan satu pintu masuk bagi pemanggil. Jangan memindahkan seluruh logic ke satu class yang memiliki semua dependency plugin.

| Kebutuhan nyata | Pilihan pertama | Kapan menambah abstraksi |
| --- | --- | --- |
| Query lokal | Table, finder atau Query | Repository bila ada akses data kompleks atau beberapa sumber yang perlu disatukan |
| Aturan satu entity | Entity atau Table Rules | Value Object bila satu nilai memiliki perilaku atau invariant yang dipakai ulang |
| Panggilan antar-plugin | Public facade melalui DI | Port bila konsumen memerlukan kontrak stabil untuk implementasi yang dapat diganti |
| Perbedaan kontrak | Pemetaan sederhana dalam pemanggil | Adapter bila penerjemahan implementasi cukup kompleks atau harus diisolasi |
| Operasi lintas fitur | Facade yang memimpin workflow | Use case bila alur sudah memiliki tanggung jawab dan skenario uji mandiri |

Port adalah interface yang dipakai konsumen. Adapter mengimplementasikan port dan dapat memanggil public facade plugin tujuan. Gunakan panggilan PHP dalam proses yang sama. Data yang melintasi batas harus memiliki kontrak publik yang jelas. Jika terjadi siklus, identifikasi pemilik proses dan pindahkan koordinasi ke sana. Hindari menyembunyikan siklus melalui event.

## Registrasi DI

```mermaid
flowchart TD
  G["Application::services()"] -->|Infrastruktur bersama| C[Container CakePHP]
  O["OrdersPlugin::services()"] -->|Registrasi langsung| C
  O -.->|Saat fitur bertambah| P[ApprovalServiceProvider]
  P -->|Binding fitur approval| C
  I["InventoryPlugin::services()"] -->|Layanan Inventory| C
  C -->|Injeksi parameter| A[Action]
  C -->|Injeksi constructor| F[Facade dan dependency]
```

Semua registrasi masuk ke satu container. Setiap binding hanya melalui satu jalur. Service provider tidak otomatis menyembunyikan implementasi plugin dari modul lain. Jaga batas akses melalui kontrak dan pengujian.

Contoh registrasi sederhana untuk facade dengan satu dependency yang sudah terdaftar oleh Inventory, menggunakan import class sesuai namespace proyek.

```php
public function services(ContainerInterface $container): void
{
    $container->add(OrderFacade::class)
        ->addArgument(InventoryFacade::class);
}
```

Jika kelompok approval tumbuh, pindahkan definisi terkait ke `ApprovalServiceProvider::services()`, cantumkan seluruh service yang disediakan pada `$provides`, lalu pasang provider melalui `$container->addServiceProvider(new ApprovalServiceProvider())` di plugin pemilik. Hapus registrasi langsung yang sudah berpindah. Uji resolusi action dengan seluruh plugin wajib aktif.

## Struktur minimum

Mulai dari controller, model dan policy yang dibutuhkan. Tambahkan path berikut hanya saat ada class yang menempatinya.

```text
plugins/Orders/src/
├── OrdersPlugin.php
├── Controller/
├── Model/
├── Policy/
├── Service/OrderFacade.php
├── Domain/
│   ├── Dto/Request/
│   ├── Dto/Response/
│   ├── Enum/
│   └── Contract/
├── Application/
├── Repository/
├── Port/
├── Adapter/
└── ServiceProvider/
```

Nama class plugin dan direktori mengikuti konvensi proyek yang telah ada. Lihat [CakePHP DI](https://book.cakephp.org/5.x/development/dependency-injection.html), [plugin hooks](https://book.cakephp.org/5.x/plugins.html) dan [CrudConnect](https://github.com/yeriepiscesa/cakephp-crud-connect).
