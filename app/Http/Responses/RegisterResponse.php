<?php

namespace App\Http\Responses;

use App\Http\Responses\Concerns\RedirectsToCurrentTeam;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

class RegisterResponse implements RegisterResponseContract
{
    use RedirectsToCurrentTeam;

    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return new JsonResponse(['two_factor' => false], 201);
        }

        $discount = $request->user()?->signupDiscount;

        if ($discount) {
            $request->session()->flash('signupCoupon', [
                'userId' => $request->user()->id,
                'code' => $discount->code,
                'minimumSubtotal' => (float) $discount->minimum_subtotal,
                'expiresAt' => $discount->expires_at?->toIso8601String(),
            ]);
        }

        return redirect()->intended(Fortify::redirects('register'));
    }
}
