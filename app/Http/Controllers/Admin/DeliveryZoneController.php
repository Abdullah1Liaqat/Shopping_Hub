<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryCity;
use App\Models\DeliveryZone;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DeliveryZoneController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/DeliveryZones/Index', [
            'zones' => DeliveryZone::with('cities:id,delivery_zone_id,name')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return Inertia::render('Admin/DeliveryZones/Form', ['zone' => null]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $zone = DeliveryZone::create([
            'name' => $data['name'],
            'base_fee' => $data['base_fee'],
            'extra_kg_fee' => $data['extra_kg_fee'],
            'is_default' => false,
        ]);

        $this->syncCities($zone, $data['cities_text'] ?? '');
        $this->syncDefault($zone, (bool) ($data['is_default'] ?? false));

        return redirect()->route('admin.delivery-zones.index')->with('success', 'Delivery zone added');
    }

    public function edit(DeliveryZone $zone)
    {
        $zone->load('cities');

        return Inertia::render('Admin/DeliveryZones/Form', [
            'zone' => [
                'id' => $zone->id,
                'name' => $zone->name,
                'base_fee' => $zone->base_fee,
                'extra_kg_fee' => $zone->extra_kg_fee,
                'is_default' => $zone->is_default,
                'cities_text' => $zone->cities->pluck('name')->implode("\n"),
            ],
        ]);
    }

    public function update(Request $request, DeliveryZone $zone)
    {
        $data = $this->validated($request);

        $zone->update([
            'name' => $data['name'],
            'base_fee' => $data['base_fee'],
            'extra_kg_fee' => $data['extra_kg_fee'],
        ]);

        $this->syncCities($zone, $data['cities_text'] ?? '');
        $this->syncDefault($zone, (bool) ($data['is_default'] ?? false));

        return redirect()->route('admin.delivery-zones.index')->with('success', 'Delivery zone updated');
    }

    public function destroy(DeliveryZone $zone)
    {
        $zone->delete();

        // There must always be a default zone for cities that are not listed
        if (! DeliveryZone::where('is_default', true)->exists()) {
            DeliveryZone::orderByDesc('base_fee')->first()?->update(['is_default' => true]);
        }

        return back()->with('success', 'Delivery zone deleted');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:100',
            'base_fee' => 'required|numeric|min:0',
            'extra_kg_fee' => 'required|numeric|min:0',
            'is_default' => 'boolean',
            'cities_text' => 'nullable|string|max:5000',
        ]);
    }

    // One city belongs to one zone. A city listed here is moved out of any other zone.
    private function syncCities(DeliveryZone $zone, string $text): void
    {
        $names = collect(preg_split('/[\r\n,]+/', $text) ?: [])
            ->map(fn ($name) => trim($name))
            ->filter()
            ->unique(fn ($name) => mb_strtolower($name))
            ->values();

        foreach ($names as $name) {
            DeliveryCity::updateOrCreate(['name' => $name], ['delivery_zone_id' => $zone->id]);
        }

        $zone->cities()->whereNotIn('name', $names->all())->delete();
    }

    private function syncDefault(DeliveryZone $zone, bool $wantsDefault): void
    {
        if ($wantsDefault) {
            DeliveryZone::where('id', '!=', $zone->id)->update(['is_default' => false]);
            $zone->update(['is_default' => true]);

            return;
        }

        // Unticking the only default would leave none, so keep this one
        if (! DeliveryZone::where('is_default', true)->exists()) {
            $zone->update(['is_default' => true]);
        }
    }
}
