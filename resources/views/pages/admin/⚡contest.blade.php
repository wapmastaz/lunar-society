<?php

use App\Models\ContestPlayer;
use App\Models\ContestSelection;
use App\Services\Contest;
use App\Services\Stripe;
use Flux\Flux;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Moon Base Contest')] class extends Component {
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    public string $refundConfirm = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function stats(): array
    {
        return app(Contest::class)->stats();
    }

    #[Computed]
    public function selections()
    {
        $search = trim($this->search);
        $quadrant = (int) preg_replace('/\D/', '', $search);

        return ContestSelection::query()->with('player')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->when($quadrant > 0, fn ($q) => $q->orWhere('quadrant', $quadrant))
                ->orWhereHas('player', fn ($q) => $q->where('email', 'like', "%{$search}%")->orWhere('full_name', 'like', "%{$search}%"))))
            ->orderBy('quadrant')
            ->paginate(50);
    }

    #[Computed]
    public function topReferrers()
    {
        return ContestPlayer::query()
            ->withCount(['referrals as paying_referrals' => fn ($q) => $q->whereHas('paidOrders')])
            ->whereHas('referrals', fn ($q) => $q->whereHas('paidOrders'))
            ->orderByDesc('paying_referrals')
            ->limit(10)
            ->get();
    }

    public function refundAll(Stripe $stripe): void
    {
        $this->resetErrorBag();

        if ($this->refundConfirm !== 'REFUND ALL') {
            $this->addError('refundConfirm', 'Type REFUND ALL to confirm.');

            return;
        }

        [$done, $failed] = app(Contest::class)->refundAll($stripe);
        Cache::forget('contest.reserved');
        unset($this->stats, $this->selections);
        $this->refundConfirm = '';
        Flux::modal('refund-all')->close();
        Flux::toast(variant: $failed ? 'warning' : 'success', text: "{$done} contest entries refunded.".($failed ? " {$failed} failed: check the log and Stripe." : ''));
    }
}; ?>

@php
    $s = $this->stats;
    $min = $s['minimum'];
    $playerPct = min(100, (int) round($s['players'] / max(1, $min['players']) * 100));
    $centsPct = min(100, (int) round($s['cents'] / max(1, $min['cents']) * 100));
@endphp

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <flux:heading size="xl" level="1">Moon Base Contest</flux:heading>
        <div class="flex items-center gap-2">
            <flux:badge :color="\App\Services\Contest::isOpen() ? 'green' : 'zinc'">{{ \App\Services\Contest::isOpen() ? 'Open for entries' : 'Closed (CONTEST_OPEN is off)' }}</flux:badge>
            <flux:button :href="route('moonbase')" size="sm" icon="arrow-top-right-on-square" target="_blank">Contest page</flux:button>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <flux:card class="space-y-1">
            <flux:text>Paying players</flux:text>
            <flux:heading size="xl">{{ number_format($s['players']) }}</flux:heading>
        </flux:card>
        <flux:card class="space-y-1">
            <flux:text>Selections sold</flux:text>
            <flux:heading size="xl">{{ number_format($s['selections']) }}</flux:heading>
            <flux:text class="text-xs">{{ number_format($s['picked']) }} picked on the map</flux:text>
        </flux:card>
        <flux:card class="space-y-1">
            <flux:text>Contest entries (paid)</flux:text>
            <flux:heading size="xl">${{ number_format($s['cents'] / 100, 2) }}</flux:heading>
            <flux:text class="text-xs">Memberships bought with entries not included</flux:text>
        </flux:card>
        <flux:card class="space-y-1">
            <flux:text>Fallen Astronauts Fund</flux:text>
            <flux:heading size="xl">${{ number_format($s['fund_cents'] / 100, 2) }}</flux:heading>
            <flux:text class="text-xs">${{ number_format(config('contest.fund_per_selection_cents') / 100) }} per selection sold</flux:text>
        </flux:card>
        <flux:card class="space-y-2">
            <flux:text>Minimum by {{ \Illuminate\Support\Carbon::parse($min['by'])->format('M j, Y') }}</flux:text>
            <flux:heading size="lg">{{ $s['reached'] ? 'Reached' : 'Not yet' }}</flux:heading>
            <div class="text-xs text-zinc-500">{{ $playerPct }}% of {{ number_format($min['players']) }} players</div>
            <div class="h-1.5 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700"><div class="h-full bg-amber-500" style="width: {{ $playerPct }}%"></div></div>
            <div class="text-xs text-zinc-500">{{ $centsPct }}% of ${{ number_format($min['cents'] / 100) }}</div>
            <div class="h-1.5 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700"><div class="h-full bg-amber-500" style="width: {{ $centsPct }}%"></div></div>
        </flux:card>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Quadrant number, name or email" class="sm:max-w-xs" clearable />
        <flux:spacer />
        <flux:button :href="route('admin.exports.contest-players')" icon="users" size="sm">Players CSV</flux:button>
        <flux:button :href="route('admin.exports.contest-selections')" icon="map-pin" size="sm">Quadrants CSV</flux:button>
        <flux:modal.trigger name="refund-all">
            <flux:button icon="arrow-uturn-left" size="sm" variant="danger">Refund all entries</flux:button>
        </flux:modal.trigger>
    </div>

    <div class="grid gap-6 lg:grid-cols-[2fr_1fr]">
        <flux:table :paginate="$this->selections">
            <flux:table.columns>
                <flux:table.column>Quadrant</flux:table.column>
                <flux:table.column>Player</flux:table.column>
                <flux:table.column>Status</flux:table.column>
                <flux:table.column>Picked</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($this->selections as $selection)
                    <flux:table.row :key="$selection->id">
                        <flux:table.cell class="font-mono">{{ $selection->label() }}</flux:table.cell>
                        <flux:table.cell>
                            <span class="block font-medium">{{ $selection->player->full_name }}</span>
                            <span class="block text-xs text-zinc-500">{{ $selection->player->email }} · {{ $selection->player->memberNumberLabel() ?? 'no number yet' }}</span>
                        </flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" :color="$selection->status === 'confirmed' ? 'green' : 'blue'">{{ $selection->status === 'confirmed' ? 'reserved' : 'held at checkout' }}</flux:badge>
                            @if ($selection->source === 'referral')
                                <flux:badge size="sm" color="amber" class="ms-1">referral</flux:badge>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>{{ $selection->created_at->format('M j, g:i A') }}</flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="4" class="text-center">No quadrants picked yet.</flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>

        <flux:card class="space-y-3">
            <flux:heading size="lg">Top referrers</flux:heading>
            @forelse ($this->topReferrers as $p)
                <div class="flex justify-between text-sm">
                    <span>{{ $p->full_name }} <span class="text-zinc-500">({{ $p->referral_code }})</span></span>
                    <span class="tabular-nums">{{ $p->paying_referrals }} · {{ $p->referral_awards }} free</span>
                </div>
            @empty
                <flux:text>No referrals yet.</flux:text>
            @endforelse
        </flux:card>
    </div>

    <flux:modal name="refund-all" class="md:w-[28rem]">
        <form wire:submit="refundAll" class="space-y-5">
            <flux:heading size="lg">Refund every contest entry?</flux:heading>
            <flux:text>This refunds the contest part of every paid entry through Stripe and clears every quadrant from the map. Memberships bought together with an entry are not refunded. It cannot be undone.</flux:text>
            <flux:input wire:model="refundConfirm" label="Type REFUND ALL to confirm" autocomplete="off" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" variant="danger">Refund all</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
