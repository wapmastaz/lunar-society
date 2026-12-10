<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    /**
     * Paid founder names in slot order, for laying out the plaque.
     */
    public function engraving(): StreamedResponse
    {
        $rows = Order::query()->paid()->with('tier')->whereNotNull('slot_number')->orderBy('slot_number')->get()
            ->map(fn (Order $o) => [
                $o->slot_number,
                $o->tier->name,
                $o->plaque_name,
                $o->couple_addon ? 'yes' : 'no',
                $o->isLocked() ? 'locked' : 'editable until '.$o->locks_at?->toDateTimeString(),
                $o->email,
            ]);

        return $this->csv('engraving', ['Slot', 'Tier', 'Plaque name', 'Couple/family', 'Name status', 'Email'], $rows->all());
    }

    /**
     * Paid orders with an address: the one typed on the registration form,
     * or the one given at checkout (souvenir orders).
     */
    public function shipping(): StreamedResponse
    {
        $rows = Order::query()->paid()->with('tier', 'product')
            ->where(fn ($q) => $q->whereNotNull('address_line1')->orWhereNotNull('shipping'))
            ->orderBy('paid_at')->get()
            ->map(function (Order $o) {
                $form = $o->address_line1 !== null;

                return [
                    $o->uuid,
                    $o->paid_at?->toDateTimeString(),
                    $o->itemLabel(),
                    $o->slotLabel(),
                    $o->plaque_name,
                    $form ? $o->buyer_name : Arr::get($o->shipping, 'name.full_name'),
                    $form ? $o->address_line1 : Arr::get($o->shipping, 'address.address_line_1'),
                    $form ? $o->address_line2 : Arr::get($o->shipping, 'address.address_line_2'),
                    $form ? $o->city : Arr::get($o->shipping, 'address.admin_area_2'),
                    $form ? $o->state : Arr::get($o->shipping, 'address.admin_area_1'),
                    $form ? $o->postal_code : Arr::get($o->shipping, 'address.postal_code'),
                    $form ? $o->country : Arr::get($o->shipping, 'address.country_code'),
                    $o->phone,
                    $o->email,
                    $o->marketing_opt_in ? 'yes' : 'no',
                ];
            });

        return $this->csv('shipping', ['Order', 'Paid at', 'Item', 'Slot', 'Plaque name', 'Ship to', 'Address 1', 'Address 2', 'City', 'State', 'Postal code', 'Country', 'Phone', 'Email', 'Newsletter opt-in'], $rows->all());
    }

    /**
     * Everyone who has paid, one row per order, for building the supporter list.
     * No card details: Stripe keeps those.
     */
    public function contacts(): StreamedResponse
    {
        $rows = Order::query()->paid()->with('tier', 'product')->orderBy('paid_at')->get()
            ->map(function (Order $o) {
                $form = $o->address_line1 !== null;
                $name = $o->buyer_name ?: trim($o->payer_first_name.' '.$o->payer_last_name);

                return [
                    $o->paid_at?->toDateTimeString(),
                    $name,
                    $o->email,
                    $o->phone,
                    $o->itemLabel(),
                    number_format($o->amount_cents / 100, 2, '.', ''),
                    $o->list_name ?? $o->plaque_name,
                    $form ? $o->address_line1 : Arr::get($o->shipping, 'address.address_line_1'),
                    $form ? $o->city : Arr::get($o->shipping, 'address.admin_area_2'),
                    $form ? $o->state : Arr::get($o->shipping, 'address.admin_area_1'),
                    $form ? $o->postal_code : Arr::get($o->shipping, 'address.postal_code'),
                    $form ? $o->country : Arr::get($o->shipping, 'address.country_code'),
                    $o->marketing_opt_in ? 'yes' : 'no',
                ];
            });

        return $this->csv('contacts', ['Paid at', 'Name', 'Email', 'Phone', 'Offering', 'Amount (USD)', 'Name on list or plaque', 'Address', 'City', 'State', 'Postal code', 'Country', 'Newsletter opt-in'], $rows->all());
    }

    /**
     * @param  list<string>  $header
     * @param  array<int, array<int, mixed>>  $rows
     */
    protected function csv(string $name, array $header, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $header, escape: '');
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($v) => $this->safeCell($v), $row), escape: '');
            }
            fclose($out);
        }, "lunar-society-{$name}-".now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * Stop spreadsheet apps from treating buyer input as a formula.
     */
    protected function safeCell(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
