# Jomoto · Motorcycle workshop management

A service adviser checks in a motorcycle. A technician records the inspection. The customer approves an estimate before work starts. Jomoto keeps these steps together for each vehicle, even when one customer owns several.

## Automated checks

Workshop tests run against SQLite and use fictional payment labels. See the [workflow](.github/workflows/quality.yml) for the commands.

## What can still change before invoicing?

The [workshop workflow](tests/Feature/NewWorkshopWorkflowTest.php) follows a booking through inspection, approval, and the work order. The [final adjustment scenario](tests/Feature/EstimateFinalAdjustmentTest.php) covers a later decision — the adviser can revise the estimate during the final check before the invoice is issued.

The Laravel 13 application also handles [inspection uploads](tests/Feature/InspectionUploadTest.php), [free service claims](tests/Feature/FreeServiceClaimTest.php), and [customer synchronization](app/Services/JomotoCustomerSyncService.php).

## Local setup

Start from a fresh clone with PHP 8.5 and Composer. Use an isolated development database.

```sh
cp .env.example .env
composer install
php artisan key:generate
```

Keep SQLite for the workshop database. Set `TRANSFER_ACCOUNTS` to pipe-separated labels in the local environment before accepting transfers. Without configured accounts, transfer validation rejects the payment. Configure separate local databases before trying customer or stock synchronization. Leave external services disconnected for the first walkthrough.

```sh
touch database/database.sqlite
php artisan migrate
php artisan serve --host=127.0.0.1
```

For the Vite assets, run `npm install` followed by `npm run dev` in a second terminal at the repository root.

## Fitur utama


- **Role Management**: Dashboard terpisah untuk Admin, Service Adviser (SA), Teknisi, dan Customer.
- **Workflow Servis Terstruktur**:
  - Pendaftaran & Diagnosa oleh SA (SPK / Work Order)
  - Lembar Pemeriksaan Kendaraan oleh Teknisi
  - Lembar Estimasi Biaya (Jasa, Sparepart, & Sub-Material Custom)
  - Persetujuan Pelanggan
  - Timer Pengerjaan Aktual Teknisi
  - Terbit Kwitansi / Invoice PDF otomatis
- **Tipe Servis Lengkap**:
  - Servis Reguler
  - Servis Gratis ATPM (KM 1.000, 4.000, 7.000)
  - Servis Gratis Jomoto (KM 10.000, 20.000, dst)
  - Servis Panggilan / Home Service (On-site & Off-site)
- **Multi-Kendaraan**: 1 Customer dapat memiliki banyak unit motor.
- **Reminder Servis**: Tombol instan kirim pengingat lewat WhatsApp Web.
- **Integrasi**: API-Ready untuk ERP & sinkronisasi stok sparepart dari e-commerce Jomoto.

## Dokumentasi Teknis

Silakan baca file detail arsitektur dan rancangan database di:
[`PROJECT_BENGKEL_DETAIL.md`](./PROJECT_BENGKEL_DETAIL.md)
