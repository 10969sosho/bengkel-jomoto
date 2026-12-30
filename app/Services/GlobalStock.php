<?php

namespace App\Services;

use App\Models\ServiceOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GlobalStock
{
    public function products(string $search)
    {
        return DB::connection('jomoto_global')->table('global_products')
            ->where('active', 1)->where('bengkel', 1)
            ->when($search !== '', fn ($q) => $q->where(function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->where('name', 'like', $like)->orWhere('sku', 'like', $like)->orWhere('brand', 'like', $like)
                    ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(payload,'$.catalog.partNumber')) LIKE ?", [$like]);
            }))->orderByDesc('stock')->orderBy('name')->orderBy('id');
    }

    public function options(object $row): array
    {
        $catalog = json_decode($row->payload, true, 512, JSON_THROW_ON_ERROR)['catalog'];
        $options = [];
        foreach ($catalog['variants'] ?: [null] as $variant) {
            if (! ($variant['active'] ?? true)) {
                continue;
            }
            $base = $variant['price'] ?? $catalog['price'];
            $discount = $catalog['discountValue'] ?? 0;
            if (($catalog['discountType'] ?? null) === 'percent') {
                $discount = $base * $discount / 100;
            }
            $key = $row->id.':'.($variant['id'] ?? '');
            $options[$key] = [
                'key' => $key, 'name' => mb_substr($row->name.($variant ? ' · '.$variant['name'] : ''), 0, 255),
                'sku' => $variant['sku'] ?? $row->sku, 'brand' => $row->brand, 'kind' => $row->kind,
                'price' => (int) round(max(0, $base - $discount)), 'stock' => min($row->stock, $variant['stock'] ?? $row->stock),
                'unit' => $catalog['unit'] ?? 'unit',
            ];
        }

        return $options;
    }

    public function validateItems(array $items): array
    {
        $remaining = [];
        foreach ($items as &$item) {
            $key = $item['global_key'] ?? null;
            if (! $key) {
                continue;
            }
            $row = $this->products('')->where('id', explode(':', $key, 2)[0])->first();
            $option = $row ? ($this->options($row)[$key] ?? null) : null;
            if (! $option || $item['item_type'] !== 'sparepart') {
                $this->fail('Item GLOBAL tidak tersedia.');
            }
            $remaining[$key] = ($remaining[$key] ?? $option['stock']) - $item['quantity'];
            if ($remaining[$key] < 0) {
                $this->fail('Stok tidak cukup untuk '.$option['name']);
            }
            if ((int) $item['unit_price'] !== $option['price']) {
                $this->fail('Harga berubah. Pilih kembali '.$option['name']);
            }
            $item['item_name'] = $option['name'];
        }

        return $items;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['items' => $message]);
    }

    public function post(ServiceOrder $order, bool $cancel): void
    {
        $lines = [];
        foreach ($order->items()->whereNotNull('global_key')->orderBy('global_key')->get() as $item) {
            [$id,$variant] = explode(':', $item->global_key, 2);
            $lines[] = ['productId' => $id, 'variantId' => $variant, 'quantity' => $item->quantity];
        }
        if (! $lines) {
            return;
        }
        $this->move('WO-'.$order->id, $lines, $cancel);
    }

    public function move(string $reference, array $lines, bool $cancel): void
    {
        $db = DB::connection('jomoto_global');
        $db->transaction(function () use ($db, $reference, $lines, $cancel) {
            $identity = ['channel' => 'bengkel', 'reference' => $reference];
            $sales = $db->table('global_product_sales')->where($identity);
            $sale = $sales->lockForUpdate()->first();
            if ($sale) {
                $stored = json_decode($sale->entries, true, 512, JSON_THROW_ON_ERROR);
                if (! $cancel) {
                    if ($sale->reversed || $stored != $lines) {
                        $this->fail('Referensi stok sudah digunakan.');
                    }

                    return;
                }
                if ($sale->reversed) {
                    return;
                }
                $lines = $stored;
            } elseif ($cancel) {
                return;
            }
            foreach ($lines as $line) {
                $query = $db->table('global_products')->where('id', $line['productId']);
                $row = $query->lockForUpdate()->first();
                $key = $line['productId'].':'.$line['variantId'];
                if (! $row || (! $cancel && (! $row->active || ! $row->bengkel || ! isset($this->options($row)[$key])))) {
                    $this->fail('Item GLOBAL tidak tersedia.');
                }
                $p = json_decode($row->payload, true, 512, JSON_THROW_ON_ERROR);
                $delta = ($cancel ? 1 : -1) * $line['quantity'];
                $p['stock'] = $row->stock + $delta;
                $found = ! $p['catalog']['variants'] && $line['variantId'] === '';
                foreach ($p['catalog']['variants'] as &$v) {
                    if ($v['id'] !== $line['variantId']) {
                        continue;
                    }
                    $v['stock'] += $delta;
                    $found = $v['stock'] >= 0;
                    break;
                }
                unset($v);
                if (! $found || $p['stock'] < 0) {
                    $this->fail('Periksa stok dan varian '.$row->name);
                }
                $query->update(['stock' => $p['stock'], 'payload' => json_encode($p, JSON_THROW_ON_ERROR), 'revision' => $row->revision + 1]);
                $db->table('global_product_changes')->insert(['product_id' => $row->id, 'revision' => $row->revision + 1, 'previous_stock' => $row->stock, 'stock' => $p['stock'], 'movement' => $cancel ? 'Pembatalan BENGKEL' : 'Penjualan BENGKEL', 'document_ref' => $reference]);
            }
            if ($cancel) {
                $sales->update(['reversed' => 1, 'reversed_at' => now()]);
            } else {
                $db->table('global_product_sales')->insert($identity + ['entries' => json_encode($lines, JSON_THROW_ON_ERROR)]);
            }
        });
    }
}
