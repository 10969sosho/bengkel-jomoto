@if($invoice->isPaid())
    <p class="text-sm font-bold text-emerald-800">Invoice ditutup · Gratis</p>
@else
    <form method="POST" action="{{ route('invoices.close-free',$invoice) }}">
        @csrf
        <button type="submit" class="rounded-xl bg-slate-900 px-4 py-3 text-sm font-bold text-white">Tutup Invoice Gratis</button>
    </form>
@endif
