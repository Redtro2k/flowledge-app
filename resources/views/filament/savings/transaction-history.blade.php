<div class="space-y-5">
    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-900 shadow-xl shadow-emerald-900/20">
        <div class="grid gap-4 px-6 py-5 sm:grid-cols-[1.5fr_1fr] sm:px-8">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-emerald-200/80">Savings History</p>
                <h3 class="mt-2 text-2xl font-semibold text-white">{{ $saving->name }}</h3>
                <p class="mt-2 text-sm text-emerald-100/80">
                    Review deposits made into this savings goal and the holder used to fund each one.
                </p>
            </div>

            <div class="rounded-2xl border border-white/10 bg-white/10 p-4 backdrop-blur">
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-100/80">Current Saved</p>
                <p class="mt-3 text-3xl font-semibold text-white">
                    PHP {{ number_format((float) $saving->current_amount, 2) }}
                </p>
            </div>
        </div>
    </div>

    <livewire:savings-transaction-history-table :saving-id="$saving->id" :key="'saving-transaction-history-'.$saving->id" />
</div>
