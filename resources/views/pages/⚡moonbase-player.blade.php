<?php

use App\Enums\OrderStatus;
use App\Exceptions\ContestException;
use App\Models\ContestPlayer;
use App\Models\ContestSelection;
use App\Models\Order;
use App\Services\Contest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::site')] #[Title('My Moon Base Contest zones')] class extends Component {
    #[Locked]
    public ContestPlayer $player;

    public ?int $quadrant = null;
    public bool $confirming = false;
    public int $package = 5;
    public bool $choose = false;

    #[Locked]
    public ?string $orderUuid = null;

    public function mount(ContestPlayer $player): void
    {
        $this->player = $player;
    }

    #[Computed]
    public function selections()
    {
        return $this->player->selections()->where('status', ContestSelection::CONFIRMED)->orderBy('quadrant')->get();
    }

    #[Computed]
    public function credits(): int
    {
        return $this->player->credits();
    }

    #[Computed]
    public function order(): ?Order
    {
        $order = $this->orderUuid ? Order::firstWhere('uuid', $this->orderUuid) : null;

        return $order?->status === OrderStatus::Pending ? $order : null;
    }

    public function review(): void
    {
        $this->validate(['quadrant' => ['required', 'integer', 'min:1', 'max:'.Contest::openQuadrants()]], [
            'quadrant.required' => 'Choose an available zone on the map, or type its number.',
        ]);

        $this->confirming = true;
    }

    public function pick(Contest $contest): void
    {
        try {
            $selection = $contest->pick($this->player, (int) $this->quadrant);
        } catch (ContestException $e) {
            $this->confirming = false;
            $this->addError('quadrant', $e->getMessage());

            return;
        }

        Cache::forget('contest.reserved');
        unset($this->selections, $this->credits);
        $this->confirming = false;
        $this->quadrant = null;
        $this->dispatch('quadrant-picked', quadrant: $selection->quadrant);
        session()->flash('picked', $selection->label().' is yours. Good luck!');
    }

    public function buy(Contest $contest): void
    {
        $this->validate(['package' => ['required', 'integer', Rule::in(array_keys(Contest::packages()))]]);

        try {
            $this->orderUuid = $contest->buyMore($this->player, $this->package, request()->ip(), $this->choose)->uuid;
        } catch (ContestException $e) {
            $this->addError('package', $e->getMessage());
        }

        unset($this->order);
    }
}; ?>

@php($open = \App\Services\Contest::isOpen())

<div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 sm:py-16">
    <a href="{{ route('moonbase') }}" class="inline-flex items-center gap-2 text-sm text-zinc-400 hover:text-white">
        <flux:icon.arrow-left variant="micro" class="size-4" /> Moon Base Contest
    </a>

    <div class="mt-6 flex flex-wrap items-end justify-between gap-6">
        <div>
            <p class="eyebrow">Player page</p>
            <h1 class="mt-3 font-display text-5xl text-white">{{ $player->full_name }}</h1>
            <p class="mt-2 text-zinc-300">Membership number {{ $player->memberNumberLabel() ?? 'pending' }}</p>
        </div>
        <dl class="grid grid-cols-2 gap-3 text-center">
            <div class="panel px-6 py-4"><dt class="text-xs uppercase tracking-wide text-zinc-400">Zones</dt><dd class="font-display text-4xl text-white">{{ $this->selections->count() }}</dd></div>
            <div class="panel border-gold/40 px-6 py-4"><dt class="text-xs uppercase tracking-wide text-zinc-400">Left to pick</dt><dd class="font-display text-4xl text-gold">{{ $this->credits }}</dd></div>
        </dl>
    </div>

    @if (session('picked'))
        <p role="status" class="mt-6 rounded-xl border border-emerald-400/40 bg-emerald-400/10 p-4 text-emerald-100">{{ session('picked') }}</p>
    @endif

    <div class="mt-10 grid items-start gap-8 lg:grid-cols-[1.4fr_1fr]">
        <x-moon-map wire:key="map-{{ $this->selections->count() }}" :selectable="$open && $this->credits > 0" model="quadrant" :mine="$this->selections->pluck('quadrant')->all()" :focus="$this->selections->first()?->quadrant" />

        <div class="space-y-6">
            @if (! $open)
                <div class="panel p-6 text-zinc-300">The contest is not open for picks right now. Your zones are safe.</div>
            @elseif ($this->credits > 0)
                <div class="panel p-6">
                    <h2 class="text-xl font-semibold text-white">Pick a zone</h2>
                    <p class="mt-1 text-sm text-zinc-300">Click an available zone on the map, or type its number. Picks are final.</p>
                    @if (! $confirming)
                        <form wire:submit="review" class="mt-4 space-y-4" novalidate>
                            <flux:input wire:model.live="quadrant" type="number" min="1" max="{{ \App\Services\Contest::openQuadrants() }}" label="Zone number" icon="map-pin" />
                            <flux:button type="submit" variant="primary" class="w-full">Review my pick</flux:button>
                        </form>
                    @else
                        <div class="mt-4 rounded-xl border border-gold/40 bg-gold/5 p-4">
                            <p class="text-zinc-100">Lock in <span class="font-mono font-bold text-gold">{{ \App\Models\ContestSelection::format((int) $quadrant) }}</span>? <strong>This cannot be changed.</strong></p>
                            <div class="mt-4 flex gap-3">
                                <flux:button wire:click="pick" variant="primary" class="flex-1">Yes, lock it in</flux:button>
                                <flux:button wire:click="$set('confirming', false)" variant="ghost">Back</flux:button>
                            </div>
                        </div>
                    @endif
                    <flux:error name="quadrant" class="mt-3" />
                </div>
            @endif

            @if ($open)
                <div class="panel p-6">
                    <h2 class="text-xl font-semibold text-white">Get more zones</h2>
                    @if ($this->order)
                        <p class="mt-2 text-sm text-zinc-300">{{ $this->order->itemLabel() }}</p>
                        <x-stripe-pay-button :order="$this->order" class="mt-4" />
                    @else
                        <form wire:submit="buy" class="mt-4 space-y-4">
                            <flux:select wire:model="package" label="Package">
                                @foreach (\App\Services\Contest::packages() as $n => $cents)
                                    <flux:select.option :value="$n">{{ $n }} {{ str('selection')->plural($n) }}: ${{ number_format($cents / 100) }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:checkbox wire:model.live="choose" label="Let me choose my zones (+${{ number_format(\App\Services\Contest::choiceFeeCents() / 100) }})" description="Otherwise we draw them at random for you as soon as you pay." />
                            <flux:button type="submit" class="w-full">Continue to payment</flux:button>
                        </form>
                    @endif
                </div>
            @endif

            <div class="panel p-6">
                <h2 class="text-xl font-semibold text-white">Refer friends, earn free picks</h2>
                <p class="mt-1 text-sm text-zinc-300">For every {{ config('contest.referral_threshold') }} new paying players who join with your link, you earn a free selection.</p>
                <div x-data="{ copied: false }" class="mt-4 flex gap-2">
                    <input readonly value="{{ $player->referralUrl() }}" class="min-w-0 flex-1 rounded-lg border border-white/15 bg-white/5 px-3 py-2 font-mono text-xs text-white" aria-label="Your referral link">
                    <button type="button" @click="navigator.clipboard.writeText(@js($player->referralUrl())); copied = true" class="rounded-lg bg-white/10 px-3 text-sm font-semibold text-white hover:bg-white/15" x-text="copied ? 'Copied' : 'Copy'"></button>
                </div>
                <p class="mt-3 text-sm text-zinc-400">Paying players referred: {{ $player->referrals()->whereHas('paidOrders')->count() }} · Free selections earned: {{ $player->referral_awards }}</p>
            </div>

            <div class="panel p-6">
                <h2 class="text-xl font-semibold text-white">My zones</h2>
                <p class="mt-1 text-xs text-zinc-400">Tap a zone to pinpoint it on the map.</p>
                @if ($this->selections->isEmpty())
                    <p class="mt-2 text-sm text-zinc-400">None yet.</p>
                @else
                    <ul class="mt-3 flex flex-wrap gap-2">
                        @foreach ($this->selections as $selection)
                            <li><button type="button" @click="$dispatch('map-focus', { quadrant: {{ $selection->quadrant }} }); document.getElementById('moonmap-goto')?.scrollIntoView({ behavior: 'smooth', block: 'center' })" class="rounded-lg bg-emerald-500/15 px-2.5 py-1 font-mono text-sm text-emerald-200 hover:bg-emerald-500/25" title="Show on the map">{{ $selection->label() }}</button></li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>

    <p class="mt-10 text-xs text-zinc-500">Keep this page private: anyone with the link can pick zones for you. Need a new link? Ask on the <a href="{{ route('moonbase') }}" class="underline">contest page</a>. <a href="{{ route('moonbase.rules') }}" class="underline">Official rules</a>.</p>
</div>
