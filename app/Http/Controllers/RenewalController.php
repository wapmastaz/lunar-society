<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The personal January renewal link emailed to December holiday members.
 */
class RenewalController extends Controller
{
    public function __invoke(Request $request, Order $order): RedirectResponse
    {
        $error = match (true) {
            ! $request->hasValidSignature() => 'This renewal link has expired or is not valid. Enter your email below and we will send you a new one.',
            ! Product::renewalWindowOpen() => 'The January renewal offer is open from January 1 to 31, 2027.',
            $order->isPaid() && $order->product?->slug === 'holiday-member' && ! $order->canRenew() => 'This membership has already been renewed for 2027. Thank you!',
            ! $order->canRenew() => 'This link is not for a December Holiday Membership.',
            default => null,
        };

        if ($error) {
            return redirect()->route('souvenirs')->with('renewal_error', $error);
        }

        session(['renewal.order' => $order->uuid]);

        return redirect()->route('souvenirs.show', 'holiday-renewal');
    }
}
