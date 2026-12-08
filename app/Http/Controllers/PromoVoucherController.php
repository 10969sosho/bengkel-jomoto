<?php

namespace App\Http\Controllers;

use App\Models\PromoVoucher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PromoVoucherController extends Controller
{
    public function index(): View
    {
        return view('admin.promo', ['vouchers' => PromoVoucher::with('serviceOrder')->latest('id')->paginate(20)]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (is_string($request->input('code'))) {
            $request->merge(['code' => strtoupper(trim($request->input('code')))]);
        }

        PromoVoucher::create($request->validate([
            'code' => ['required', 'string', 'alpha_dash:ascii', 'min:4', 'max:32', 'unique:promo_vouchers'],
            'oil_name' => ['required', 'string', 'max:120'],
            'expires_on' => ['required', 'date', 'after_or_equal:today'],
        ], [], ['code' => 'Kode voucher', 'oil_name' => 'Oli standar', 'expires_on' => 'Berlaku sampai']));

        return back()->with('success', 'Voucher berhasil diterbitkan dan siap dibagikan.');
    }
}
