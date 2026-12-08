<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Discount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class DiscountController extends Controller
{
    private const CAMPAIGN_TIMEZONE = 'Asia/Karachi';

    public function index(): Response
    {
        return Inertia::render('Admin/Discounts/Index', [
            'campaigns' => Discount::query()
                ->where('audience', '!=', 'signup')
                ->latest()
                ->get(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Discounts/Form', [
            'discount' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        Discount::create($data + ['is_active' => false]);

        return redirect()->route('admin.discounts.index')->with('success', 'Campaign saved as a draft.');
    }

    public function edit(Discount $discount): Response
    {
        abort_if($discount->audience === 'signup', 404);

        return Inertia::render('Admin/Discounts/Form', [
            'discount' => [
                ...$discount->toArray(),
                'starts_at' => $discount->starts_at?->copy()->setTimezone(self::CAMPAIGN_TIMEZONE)->format('Y-m-d\TH:i'),
                'expires_at' => $discount->expires_at?->copy()->setTimezone(self::CAMPAIGN_TIMEZONE)->format('Y-m-d\TH:i'),
            ],
        ]);
    }

    public function update(Request $request, Discount $discount): RedirectResponse
    {
        abort_if($discount->audience === 'signup', 404);

        $input = $request->except(['_token', '_method']);

        if (array_keys($input) === ['is_active']) {
            $discount->update($request->validate([
                'is_active' => ['required', 'boolean'],
            ]));

            return back()->with('success', $discount->is_active ? 'Campaign activated.' : 'Campaign deactivated.');
        }

        $discount->update($this->validated($request, $discount));

        return redirect()->route('admin.discounts.index')->with('success', 'Campaign updated.');
    }

    public function destroy(Discount $discount): RedirectResponse
    {
        abort_if($discount->audience === 'signup', 404);

        $discount->delete();

        return redirect()->route('admin.discounts.index')->with('success', 'Campaign deleted.');
    }

    /**
     * @return array{code: string, campaign_name: string, description: ?string, type: string, value: numeric-string|int|float, minimum_subtotal: numeric-string|int|float, audience: string, starts_at: ?string, expires_at: string}
     */
    private function validated(Request $request, ?Discount $discount = null): array
    {
        $codeRule = Rule::unique('discounts', 'code');

        if ($discount) {
            $codeRule->ignore($discount->id);
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'max:100', $codeRule],
            'campaign_name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'type' => ['required', Rule::in(['percentage', 'fixed'])],
            'value' => ['required', 'numeric', 'gt:0'],
            'minimum_subtotal' => ['required', 'numeric', 'min:0'],
            'audience' => ['required', Rule::in(['everyone', 'new_customers'])],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['required', 'date'],
        ]);

        if ($data['type'] === 'percentage' && (float) $data['value'] > 100) {
            throw ValidationException::withMessages([
                'value' => 'A percentage discount cannot exceed 100.',
            ]);
        }

        $startsAt = $data['starts_at'] !== null
            ? Carbon::parse($data['starts_at'], self::CAMPAIGN_TIMEZONE)
            : null;
        $expiresAt = Carbon::parse($data['expires_at'], self::CAMPAIGN_TIMEZONE);

        if ($startsAt !== null && $expiresAt->lessThanOrEqualTo($startsAt)) {
            throw ValidationException::withMessages([
                'expires_at' => 'The end time must be after the start time.',
            ]);
        }

        $data['starts_at'] = $startsAt?->utc()->toDateTimeString();
        $data['expires_at'] = $expiresAt->utc()->toDateTimeString();

        return $data;
    }
}
