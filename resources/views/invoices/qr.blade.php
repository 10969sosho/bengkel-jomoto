@extends('layouts.app')
@section('title','QRIS OCBC')
@section('page_title','QRIS OCBC')
@section('page_icon','qr-code')
@section('content')
<div class="mx-auto max-w-md space-y-4 rounded-3xl border border-slate-200 bg-white p-6 text-center shadow-sm">
    <p class="text-sm text-slate-500">{{ $invoice->invoice_number }}</p>
    <h1 class="text-2xl font-bold">Rp {{ number_format($invoice->grand_total,0,',','.') }}</h1>
    @if($invoice->grand_total === 0)
        <h2 class="font-bold text-emerald-800">Tidak ada tagihan</h2>
        @foreach($invoice->serviceOrder->items->where('is_free',true) as $line)
            <p class="rounded-xl bg-slate-50 p-3 text-sm">{{ $line->item_name }} · Rp {{ number_format($line->unit_price,0,',','.') }} × {{ $line->quantity }} · Gratis</p>
        @endforeach
        <p class="text-sm text-slate-600">QRIS tidak diperlukan untuk invoice Rp0. Jika nominal ini keliru, minta SA memeriksa rincian biaya.</p>
        @include('invoices.close-free')
    @else
    <div id="qr" class="flex justify-center bg-white p-4"></div>
    <p id="info" role="status" class="text-sm">Memeriksa pembayaran…</p>
    <button id="generate" hidden class="rounded-xl bg-purple-600 px-4 py-3 font-bold text-white">Buat QRIS</button>
    <button id="check" class="rounded-xl border border-slate-200 px-4 py-3">Cek status</button>
    @endif
    <a class="block text-sm text-slate-600" href="{{ auth()->user()->role==='sa'?route('sa.payments.index'):route('teknisi.index') }}">Kembali</a>
</div>
@if($invoice->grand_total > 0)
<script src="{{ asset('qrcode.min.js') }}"></script>
<script>
(()=>{
const box=document.getElementById('qr'),info=document.getElementById('info'),create=document.getElementById('generate'),check=document.getElementById('check');
let poll,expiry,content;
async function refresh(generate=false){
    clearTimeout(poll);
    create.disabled=check.disabled=true;
    try{
        const res=await fetch(location.pathname,{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':@js(csrf_token())},body:JSON.stringify({generate})});
        if(!res.ok && [409,422].includes(res.status)){
            box.replaceChildren();create.hidden=true;info.textContent=(await res.json()).error;return;
        }
        if(!res.ok)throw Error();
        const data=await res.json();
        clearTimeout(expiry);
        if(data.paid){box.replaceChildren();info.textContent='Invoice sudah lunas.';create.hidden=check.hidden=true;return}
        create.hidden=!!data.qr;
        if(!data.qr){box.replaceChildren();content=null;info.textContent='Belum lunas. Buat QRIS jika belum membayar.';return}
        if(content!==data.qr){
            box.replaceChildren();
            new QRCode(box,{text:data.qr,width:220,height:220,correctLevel:QRCode.CorrectLevel.M});
            content=data.qr;
        }
        info.textContent='Menunggu konfirmasi OCBC. Berlaku sampai '+new Date(data.expires*1000).toLocaleTimeString('id-ID',{timeZone:'Asia/Jakarta'})+' WIB.';
        expiry=setTimeout(()=>{box.replaceChildren();content=null;info.textContent='QR kedaluwarsa. Periksa status sebelum membayar lagi.'},Math.max(0,data.expires*1000-Date.now()));
        poll=setTimeout(()=>refresh(),7000);
    }catch{info.textContent='Status belum terverifikasi. Cek kembali sebelum melakukan pembayaran.'}
    finally{create.disabled=check.disabled=false}
}
create.onclick=()=>refresh(true);
check.onclick=()=>refresh();
refresh();
})();
</script>
@endif
@endsection
