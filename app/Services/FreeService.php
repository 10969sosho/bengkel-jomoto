<?php

namespace App\Services;

use App\Models\FreeServiceClaim;
use App\Models\MotorType;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FreeService
{
    public function purchase(Vehicle $vehicle): ?array
    {
        try {
            $match = $this->centerPurchase($vehicle);
            if ($match) {
                return $match;
            }
        } catch (\Throwable $error) {
            report($error);
        }

        $previous = $vehicle->freeServiceClaims()->latest('id')->first();
        $type = $previous?->motorType ?? MotorType::whereRaw('UPPER(name) = ?', [Str::upper(trim($vehicle->model))])->first();

        return ['order_id' => null, 'date' => $previous?->purchase_date?->toImmutable(), 'type' => $type];
    }

    private function centerPurchase(Vehicle $vehicle): ?array
    {
        $owner = $vehicle->owner;
        if (! $owner?->ecommerce_user_id || ! filled($vehicle->chassis_number)) {
            return null;
        }
        $orders = DB::connection('jomoto_main')->table('orders')
            ->where('user_id', $owner->ecommerce_user_id)
            ->where('chassis_no', trim($vehicle->chassis_number))
            ->whereNotNull('invoice_date')->whereNull('cancelled_at')
            ->whereIn('payment_status', ['paid', 'dp_paid'])->get();
        if ($orders->count() !== 1) {
            return null;
        }
        $order = $orders->first();
        $names = DB::connection('jomoto_main')->table('order_items')->where('order_id', $order->id)
            ->where('itemable_type', 'App\\Models\\ItemColor')->pluck('name');
        if ($names->count() !== 1) {
            return null;
        }
        $name = Str::upper(trim($names->first()));
        $aliases = ['V16' => 'V16 / PLUS', 'V16 PLUS' => 'V16 / PLUS', 'PAPIO XO-1' => 'PAPIO XO-1 / XO-2', 'PAPIO XO-2' => 'PAPIO XO-1 / XO-2'];
        $name = $aliases[$name] ?? $name;
        $type = MotorType::whereRaw('UPPER(name) = ?', [$name])->first();
        if (! $type) {
            $type = MotorType::all()->first(fn (MotorType $row) => collect(explode(' / ', Str::upper($row->name)))->contains($name));
        }
        if (! $type || CarbonImmutable::parse($order->invoice_date)->isFuture()) {
            return null;
        }

        return ['order_id' => $order->id, 'date' => CarbonImmutable::parse($order->invoice_date), 'type' => $type];
    }

    public function usedNumbers(Vehicle $vehicle, ?int $centerOrderId): array
    {
        $claims = FreeServiceClaim::where('vehicle_id', $vehicle->id)->when($centerOrderId, fn ($query) => $query->orWhere('center_order_id', $centerOrderId))->pluck('claim_number')->all();
        $legacy = $vehicle->serviceOrders()->where('service_type', 'free_atpm')
            ->where('status', '!=', 'cancelled')->whereIn('coupon_milestone', [1000, 4000, 7000])
            ->pluck('coupon_milestone')->map(fn ($milestone) => [1000 => 1, 4000 => 2, 7000 => 3][$milestone])->all();

        return array_values(array_unique(array_merge($claims, $legacy)));
    }

    public function options(Vehicle $vehicle, int $odometer, ?array $purchase = null): array
    {
        $purchase ??= $this->purchase($vehicle);
        if (! $purchase) {
            return [];
        }
        $used = $this->usedNumbers($vehicle, $purchase['order_id']);
        $options = [];
        foreach ([1 => [1, 1000], 2 => [3, 3000], 3 => [6, 6000]] as $number => [$months, $kilometers]) {
            if (! in_array($number, $used) && ($odometer >= $kilometers || ($purchase['date'] && now()->greaterThanOrEqualTo($purchase['date']->addMonthsNoOverflow($months))))) {
                $options[] = $number;
            }
        }

        return $options;
    }
}
