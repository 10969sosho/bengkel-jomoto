<?php

use App\Services\WorkshopQr;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('qris:reconcile {--qr=}', function (WorkshopQr $gateway): int {
    $rows = DB::table('workshop_qrs as q')
        ->join('invoices as i', 'i.id', '=', 'q.invoice_id')
        ->where('i.payment_status', 'unpaid')
        ->when($this->option('qr'), fn ($query, $id) => $query->where('q.id', $id),
            fn ($query) => $query->where('q.created_at', '>=', now()->subDays(3))
                ->where(fn ($due) => $due->whereNull('q.checked_at')
                    ->orWhere('q.checked_at', '<', now()->subHour())
                    ->orWhere(fn ($recent) => $recent->where('q.created_at', '>=', now()->subMinutes(15))
                        ->where('q.checked_at', '<', now()->subSeconds(50)))))
        ->orderBy('q.checked_at')->limit(30)->get(['q.*']);
    $errors = 0;
    foreach ($rows as $qr) {
        try {
            $this->line('QR '.$qr->id.($gateway->reconcile($qr) ? ' Lunas' : ' Belum terkonfirmasi'));
        } catch (Throwable $exception) {
            report($exception);
            $this->error('QR '.$qr->id.' gagal diperiksa');
            $errors++;
        }
    }

    return $errors ? 1 : 0;
});
