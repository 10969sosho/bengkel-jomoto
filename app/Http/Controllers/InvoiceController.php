<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\WorkshopQr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class InvoiceController extends Controller
{
    public function print(Invoice $invoice): View
    {
        $invoice->load(['serviceOrder.customer', 'serviceOrder.vehicle', 'serviceOrder.items', 'serviceOrder.technician', 'serviceOrder.sa']);

        return view('invoices.print', compact('invoice'));
    }

    public function closeFree(Request $request, Invoice $invoice): RedirectResponse
    {
        if ($request->user()->role === 'teknisi') {
            abort_unless($invoice->serviceOrder->technician_id === $request->user()->id && $invoice->serviceOrder->location_type === 'offsite', 403);
        }
        $invoice->closeFree();

        return back()->with('success', 'Invoice gratis ditutup tanpa pembayaran.');
    }

    public function qr(Request $request, Invoice $invoice, WorkshopQr $gateway)
    {
        if ($request->user()->role === 'teknisi') {
            abort_unless($invoice->serviceOrder->technician_id === $request->user()->id && $invoice->serviceOrder->location_type === 'offsite', 403);
        }
        if ($request->isMethod('get')) {
            if ($invoice->grand_total === 0) {
                $invoice->load('serviceOrder.items');
            }

            return response()->view('invoices.qr', compact('invoice'))->header('Cache-Control', 'no-store');
        }
        if ($invoice->grand_total <= 0) {
            return response()->json(['error' => 'Total tagihan harus lebih dari Rp0 untuk membuat QRIS.'], 422);
        }
        try {
            return response()->json($gateway->handle($invoice, $request->boolean('generate')))->header('Cache-Control', 'no-store');
        } catch (HttpExceptionInterface $e) {
            return response()->json(['error' => 'Status atau nominal invoice berubah. Muat ulang halaman.'], $e->getStatusCode());
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['error' => 'Pembayaran belum terverifikasi. Periksa status kembali.'], 502);
        }
    }

    public function settle(Request $request, Invoice $invoice): RedirectResponse
    {
        $data = $request->validate([
            'settlement_reference' => ['required', 'string', 'min:4', 'max:100'],
            'verified' => ['accepted'],
        ]);
        $updated = Invoice::whereKey($invoice->id)->where('payment_method', 'qris')
            ->where('payment_status', 'paid')->whereNull('settlement_verified_at')
            ->update(['settlement_reference' => $data['settlement_reference'],
                'settlement_verified_at' => now(), 'settlement_verified_by' => $request->user()->id]);
        abort_unless($updated === 1, 409);

        return back()->with('success', 'Dana masuk telah dikonfirmasi.');
    }

    public function pay(Request $request, Invoice $invoice): RedirectResponse
    {
        if ($invoice->grand_total <= 0) {
            return back()->with('error', 'Tidak ada tagihan yang perlu dibayar.');
        }
        if ($invoice->isPaid()) {
            return back()->with('error', 'Invoice sudah lunas.');
        }

        $data = $request->validate([
            'payment_method' => ['required', 'in:cash,transfer'],
            'cash_received' => [Rule::when($request->input('payment_method') === 'cash', ['required', 'integer', 'min:'.$invoice->grand_total], ['nullable'])],
            'payment_reference' => [Rule::when(in_array($request->input('payment_method'), ['transfer'], true), ['required', 'string', 'max:100'], ['nullable'])],
            'bank_account' => [Rule::when($request->input('payment_method') === 'transfer', ['required', Rule::in(config('payments.accounts'))], ['nullable'])],
        ]);

        DB::transaction(function () use ($invoice, $data) {
            $invoice = Invoice::lockForUpdate()->findOrFail($invoice->id);
            if ($invoice->isPaid() || DB::table('workshop_qrs')->where('invoice_id', $invoice->id)->where('expires', '>', time())->exists()) {
                throw ValidationException::withMessages(['payment_method' => 'Invoice sudah lunas atau QRIS masih aktif. Periksa status pembayaran.']);
            }
            $invoice->markPaid($data['payment_method'], $data['payment_reference'] ?? null, $data['bank_account'] ?? null);
        });

        return back()->with('success', "Pembayaran {$invoice->invoice_number} via ".strtoupper($data['payment_method']).' tercatat.');
    }
}
