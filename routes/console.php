<?php

use App\Mail\RenewalOffer;
use App\Models\Order;
use App\Models\Product;
use App\Services\Registry;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;

Artisan::command('lunar:expire-holds', function (Registry $registry) {
    $this->info($registry->expireHolds().' holds expired.');
})->purpose('Release founder slots held by unpaid orders');

Schedule::command('lunar:expire-holds')->everyMinute();

Artisan::command('lunar:send-renewal-offers {--force : Send even outside the renewal window}', function () {
    if (! Product::renewalWindowOpen() && ! $this->option('force')) {
        $this->info('The renewal window is closed. Nothing sent.');

        return;
    }

    $sent = 0;

    Order::query()->paid()->whereNull('renewal_offer_sent_at')
        ->whereHas('product', fn ($q) => $q->where('slug', 'holiday-member'))
        ->each(function (Order $order) use (&$sent) {
            if ($order->canRenew()) {
                Mail::to($order->email)->queue(new RenewalOffer($order));
                $sent++;
            }

            $order->update(['renewal_offer_sent_at' => now()]);
        });

    $this->info("{$sent} renewal offers queued.");
})->purpose('Email December holiday members their personal January renewal link');

// Goes out on the first morning of the window; later runs only reach anyone missed.
Schedule::command('lunar:send-renewal-offers')->dailyAt('09:00')->timezone('America/New_York');

// Shared hosting can't keep a queue worker running, so the every-minute
// cron drains the queue instead (confirmation emails, PDFs, Beehiiv).
if (config('lunar.queue_via_scheduler')) {
    Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
        ->everyMinute()
        ->withoutOverlapping(5);
}
