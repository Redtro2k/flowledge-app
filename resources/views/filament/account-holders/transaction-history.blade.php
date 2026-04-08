<div class="space-y-5">
    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-gradient-to-br from-slate-950 via-slate-900 to-teal-900 shadow-xl shadow-slate-900/20">
        <div class="grid gap-4 px-6 py-5 sm:grid-cols-[1.5fr_1fr] sm:px-8">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-teal-200/80">Transaction History</p>
                <h3 class="mt-2 text-2xl font-semibold text-white">{{ $holder->name }}</h3>
                <p class="mt-2 text-sm text-slate-300">
                    Review the latest deposits and withdrawals recorded for this holder.
                </p>
            </div>

            <div class="rounded-2xl border border-white/10 bg-white/10 p-4 backdrop-blur">
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-300">Current Balance</p>
                <p class="mt-3 text-3xl font-semibold text-white">
                    {{ $holder->currency }} {{ number_format((float) $holder->current_balance, 2) }}
                </p>
            </div>
        </div>
    </div>

    <livewire:holder-transaction-history-table :holder-id="$holder->id" :key="'holder-transaction-history-'.$holder->id" />
</div>
