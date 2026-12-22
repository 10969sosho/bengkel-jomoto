<?php

namespace App\Services;

use App\Models\Invoice;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

class WorkshopQr
{
    protected function bank(array $data): array
    {
        $child = new Process(['/usr/bin/env', '-i', 'PATH=/usr/local/bin:/usr/bin:/bin', '/usr/local/bin/php', base_path('scripts/workshop-qr.php')]);
        $child->setInput(json_encode($data, JSON_THROW_ON_ERROR));
        $child->setTimeout(48);
        $child->run();
        if (! $child->isSuccessful()) {
            throw new \RuntimeException('OCBC tidak tersedia.');
        }

        return json_decode($child->getOutput(), true, 512, JSON_THROW_ON_ERROR);
    }

    public function notify(array $event): string
    {
        $refs = $event['refs'];
        $matches = DB::table('workshop_qrs')->whereIn('reference', $refs)->orWhereIn('partner', $refs)->orWhereIn('external', $refs)->get();
        if ($matches->isEmpty()) {
            return 'unmatched';
        }
        $qr = $matches->first();
        if ($matches->count() !== 1 || (! in_array($qr->reference, $refs, true) && ! in_array($qr->partner, $refs, true) && ! in_array($qr->external, $refs, true)) ||
            $event['currency'] !== 'IDR' || (float) $event['amount'] !== (float) $qr->amount) {
            return 'rejected';
        }
        if ($event['status'] !== '00') {
            return 'accepted';
        }

        return $this->reconcile($qr) ? 'accepted' : 'rejected';
    }

    public function reconcile(object $qr): bool
    {
        $result = $this->bank(['op' => 'query', 'reference' => $qr->reference, 'external' => $qr->external, 'date' => $qr->date, 'amount' => $qr->amount]);
        DB::table('workshop_qrs')->where('id', $qr->id)->update(['checked_at' => now()]);
        if ($result['paid'] !== true) {
            return false;
        }

        $paidAt = CarbonImmutable::createFromFormat(DATE_ATOM, $result['paid_at'])->setTimezone(config('app.timezone'));
        if ($paidAt->lt($qr->created_at) || $paidAt->gt(now()->addMinute())) {
            throw new \RuntimeException('Waktu pembayaran QRIS tidak sesuai.');
        }

        return DB::transaction(function () use ($qr, $result, $paidAt): bool {
            $invoice = Invoice::lockForUpdate()->findOrFail($qr->invoice_id);
            if ($invoice->isPaid()) {
                return $invoice->payment_method === 'qris' && $invoice->payment_reference === $result['reference'];
            }
            abort_unless($invoice->payment_status === 'unpaid' && $invoice->serviceOrder->status === 'invoiced'
                && (float) $invoice->getRawOriginal('grand_total') === (float) $qr->amount && $qr->amount > 0, 409);
            $updated = DB::table('workshop_qrs')->where('id', $qr->id)->where('invoice_id', $invoice->id)
                ->where('external', $qr->external)->where('amount', $qr->amount)->whereNull('provider_reference')
                ->update(['provider_reference' => $result['reference'], 'issuer_reference' => $result['issuer'], 'updated_at' => now()]);
            abort_unless($updated === 1, 409);
            $invoice->update(['payment_status' => 'paid', 'payment_method' => 'qris', 'payment_reference' => $result['reference'], 'paid_at' => $paidAt]);

            return true;
        });
    }

    public function handle(Invoice $invoice, bool $generate): array
    {
        return DB::transaction(function () use ($invoice, $generate) {
            $invoice = Invoice::lockForUpdate()->findOrFail($invoice->id);
            if ($invoice->isPaid()) {
                return ['paid' => true];
            }
            abort_unless($invoice->serviceOrder->status === 'invoiced' && $invoice->grand_total > 0, 422);
            $qr = DB::table('workshop_qrs')->where('invoice_id', $invoice->id)->latest('id')->first();
            if ($qr && (! $generate || $qr->expires <= time())) {
                abort_if((int) $qr->amount !== $invoice->grand_total, 409);
                if ($this->reconcile($qr)) {
                    return ['paid' => true];
                }
            }
            if ($generate && (! $qr || $qr->expires <= time())) {
                $partner = '99'.random_int(100000000000000000, 999999999999999999);
                $data = $this->bank(['op' => 'generate', 'partner' => $partner, 'amount' => $invoice->grand_total]);
                $qr = (object) ($data + ['partner' => $partner, 'amount' => $invoice->grand_total, 'invoice_id' => $invoice->id, 'expires' => time() + 180, 'created_at' => now(), 'updated_at' => now()]);
                DB::table('workshop_qrs')->insert((array) $qr);
            }

            return ['paid' => false, 'qr' => $qr && $qr->expires > time() ? $qr->qr : null, 'expires' => $qr->expires ?? 0];
        });
    }
}
