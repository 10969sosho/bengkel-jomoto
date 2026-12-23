<?php

namespace App\Http\Controllers;

use App\Models\ServiceOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RatingController extends Controller
{
    public function update(Request $request, ServiceOrder $serviceOrder): RedirectResponse
    {
        abort_unless((int) $serviceOrder->customer_id === $request->user()->id, 403);
        abort_unless($serviceOrder->status === 'invoiced', 409);
        $rating = $request->validate(['rating' => ['required', 'integer', 'between:1,5']])['rating'];
        $updated = $request->user()->customerOrders()->whereKey($serviceOrder->id)
            ->where('status', 'invoiced')
            ->where(fn ($query) => $query->whereNull('rating')->orWhere('rating', '<', $rating))
            ->update(['rating' => $rating, 'rated_at' => now()]);
        if (! $updated) {
            throw ValidationException::withMessages(['rating' => 'Rating hanya bisa dinaikkan. Periksa nilai terakhir.']);
        }

        return redirect()->to(route('customer.index').'#rating-'.$serviceOrder->id)->with('success', 'Terima kasih! Rating Anda sudah tersimpan.');
    }

    public function index(Request $request): View
    {
        $filter = $request->validate(['rating' => ['nullable', 'in:1,2,3,4,5,empty']])['rating'] ?? null;
        $query = ServiceOrder::where('status', 'invoiced');
        $stats = (clone $query)->selectRaw('COUNT(*) AS total, COUNT(rating) AS rated, AVG(rating) AS average_rating')->first();
        $orders = $query->with(['customer', 'technician', 'sa', 'vehicle'])
            ->when($filter, fn ($query) => $filter === 'empty' ? $query->whereNull('rating') : $query->where('rating', $filter))
            ->orderByDesc('rated_at')->latest('id')->paginate(20)->withQueryString();

        return view('admin.ratings', compact('orders', 'stats', 'filter'));
    }
}
