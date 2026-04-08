<x-filament-widgets::widget>
    <x-filament::section>
        <div class="flex items-start justify-between gap-4">
            <div>
                <h3 class="text-base font-semibold text-gray-950 dark:text-white">Savings Goal Health</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Active goals that need attention before their target date.
                </p>
            </div>

            <div class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                {{ $atRiskCount }} at risk
            </div>
        </div>

        <div class="mt-6 space-y-4">
            @forelse ($goals as $goal)
                <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-white/[0.02]">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="font-semibold text-gray-950 dark:text-white">{{ $goal['name'] }}</p>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                PHP {{ number_format($goal['current_amount'], 2) }} of PHP {{ number_format($goal['target_amount'], 2) }}
                            </p>
                        </div>

                        <div class="text-right">
                            <p class="text-sm font-semibold text-gray-950 dark:text-white">
                                {{ number_format($goal['progress_percentage'], 1) }}%
                            </p>
                            <p class="text-xs {{ $goal['is_at_risk'] ? 'text-rose-600 dark:text-rose-300' : 'text-emerald-600 dark:text-emerald-300' }}">
                                {{ $goal['is_at_risk'] ? 'Behind pace' : 'On track' }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-4 h-2.5 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                        <div
                            class="h-full rounded-full {{ $goal['is_at_risk'] ? 'bg-rose-500' : 'bg-emerald-500' }}"
                            style="width: {{ min(100, $goal['progress_percentage']) }}%;"
                        ></div>
                    </div>

                    <div class="mt-3 flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
                        <span>{{ $goal['days_left'] }} days left</span>
                        <span>{{ $goal['is_at_risk'] ? 'Consider adding a deposit soon.' : 'Good momentum.' }}</span>
                    </div>
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-gray-300 px-6 py-10 text-center text-sm text-gray-500 dark:border-white/10 dark:text-gray-400">
                    No active savings goals yet.
                </div>
            @endforelse
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
