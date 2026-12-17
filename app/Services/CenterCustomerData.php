<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CenterCustomerData
{
    public function contacts(Collection $customers): array
    {
        $ids = $customers->pluck('ecommerce_user_id')->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return [];
        }
        $users = DB::connection('jomoto_main')->table('users')->whereIn('id', $ids)->pluck('phone', 'id');
        $addresses = DB::connection('jomoto_main')->table('addresses')->whereIn('user_id', $ids)
            ->orderByDesc('is_default')->orderByDesc('id')->get()->unique('user_id')->keyBy('user_id');
        $result = [];
        foreach ($customers as $customer) {
            $address = $addresses->get($customer->ecommerce_user_id);
            $result[$customer->id] = [
                'phone' => $users[$customer->ecommerce_user_id] ?? $customer->phone ?? $customer->whatsapp,
                'address' => $address ? mb_substr(implode(', ', array_filter([$address->address_line1, $address->address_line2, $address->village, $address->district, $address->city, $address->province, $address->postal_code])), 0, 255) : $customer->address,
            ];
        }

        return $result;
    }
}
