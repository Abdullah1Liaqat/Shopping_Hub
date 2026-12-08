<?php

namespace App\Services;

use App\Models\DeliveryCity;
use App\Models\DeliveryZone;
use App\Models\Setting;

/**
 * Delivery charge = f(order weight, destination zone), then free-delivery rules.
 *
 * Weight comes from each product's weight class (light, medium, heavy, bulky).
 * The zone comes from the city the customer types (cities are listed per zone in admin).
 * The zone's tariff is what the courier charges: base_fee covers the first kg,
 * extra_kg_fee is added for every additional kg (rounded up).
 */
class Delivery
{
    public const WEIGHT_CLASSES = [
        'light' => 'Light',
        'medium' => 'Medium',
        'heavy' => 'Heavy',
        'bulky' => 'Bulky',
    ];

    public const DEFAULT_KG = ['light' => 0.5, 'medium' => 2, 'heavy' => 10, 'bulky' => 30];

    // rule name => [settings key, default]
    public const RULE_KEYS = [
        'tier1_min' => ['free_tier1_min_order', 5000],
        'tier1_free_fee_max' => ['free_tier1_fee_max', 500],
        'tier1_discount' => ['free_tier1_discount', 50],
        'tier2_min' => ['free_tier2_min_order', 10000],
        'tier2_free_fee_below' => ['free_tier2_fee_below', 2000],
        'tier2_discount' => ['free_tier2_discount', 50],
    ];

    /** Kilograms per weight class, from settings. */
    public function classKg(): array
    {
        $kg = [];

        foreach (self::DEFAULT_KG as $key => $default) {
            $kg[$key] = (float) Setting::get('weight_'.$key, $default);
        }

        return $kg;
    }

    /** Options for the product form and the settings page. */
    public function classOptions(): array
    {
        $kg = $this->classKg();

        return collect(self::WEIGHT_CLASSES)
            ->map(fn ($label, $value) => ['value' => $value, 'label' => $label, 'kg' => $kg[$value]])
            ->values()
            ->all();
    }

    public function rules(): array
    {
        $rules = [];

        foreach (self::RULE_KEYS as $name => [$key, $default]) {
            $rules[$name] = (float) Setting::get($key, $default);
        }

        return $rules;
    }

    /** City names for the checkout suggestions. */
    public function cityNames(): array
    {
        return DeliveryCity::orderBy('name')->pluck('name')->all();
    }

    /**
     * Total weight in kg. Each line needs 'quantity' and 'weight_class'.
     */
    public function weight(array $lines): float
    {
        $kg = $this->classKg();
        $total = 0.0;

        foreach ($lines as $line) {
            $total += ($kg[$line['weight_class'] ?? 'light'] ?? $kg['light']) * (int) $line['quantity'];
        }

        return round($total, 2);
    }

    public function zoneFor(?string $city): ?DeliveryZone
    {
        $city = trim((string) $city);

        if ($city !== '') {
            $match = DeliveryCity::with('zone')
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($city)])
                ->first();

            if ($match) {
                return $match->zone;
            }
        }

        // Unknown city: the zone marked as default, or the most expensive one
        return DeliveryZone::where('is_default', true)->first()
            ?? DeliveryZone::orderByDesc('base_fee')->first();
    }

    /**
     * Free-delivery rules (tier 2 is checked first).
     *  - items total >= tier1_min: free if the fee is at most tier1_free_fee_max, otherwise tier1_discount % off
     *  - items total >= tier2_min: free if the fee is below tier2_free_fee_below, otherwise tier2_discount % off
     */
    public function applyDiscounts(float $fee, float $itemsTotal): float
    {
        if ($fee <= 0) {
            return 0.0;
        }

        $r = $this->rules();

        if ($r['tier2_min'] > 0 && $itemsTotal >= $r['tier2_min']) {
            return $fee < $r['tier2_free_fee_below']
                ? 0.0
                : round($fee * (1 - $r['tier2_discount'] / 100), 2);
        }

        if ($r['tier1_min'] > 0 && $itemsTotal >= $r['tier1_min']) {
            return $fee <= $r['tier1_free_fee_max']
                ? 0.0
                : round($fee * (1 - $r['tier1_discount'] / 100), 2);
        }

        return round($fee, 2);
    }

    /**
     * @param  array  $lines  each with 'quantity' and 'weight_class'
     * @return array{weight: float, zone: ?string, estimate: float, fee: float}
     *                                                                          estimate = what the courier charges, fee = what the customer pays
     */
    public function quote(array $lines, float $itemsTotal, ?string $city): array
    {
        $weight = $this->weight($lines);
        $zone = $this->zoneFor($city);

        if (! $zone) {
            return ['weight' => $weight, 'zone' => null, 'estimate' => 0.0, 'fee' => 0.0];
        }

        $extraKg = max(0, (int) ceil($weight - 1));
        $estimate = round((float) $zone->base_fee + $extraKg * (float) $zone->extra_kg_fee, 2);

        return [
            'weight' => $weight,
            'zone' => $zone->name,
            'estimate' => $estimate,
            'fee' => $this->applyDiscounts($estimate, $itemsTotal),
        ];
    }
}
