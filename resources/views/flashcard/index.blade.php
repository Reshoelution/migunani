<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-paper leading-tight">
            {{ __('flashcard.title') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <h3 class="text-lg font-semibold text-paper">{{ __('flashcard.choose_level') }}</h3>
            <p class="mt-1 text-sm text-gray-400">{{ __('flashcard.choose_level_hint') }}</p>

            @if ($levels->isEmpty())
                <div class="mt-6 rounded-lg bg-ink-900 p-6 text-sm text-gray-400 shadow-sm">
                    {{ __('flashcard.empty_levels') }}
                </div>
            @else
                <div class="mt-6 grid gap-3 sm:grid-cols-2">
                    @foreach ($levels as $level)
                        <a href="{{ route('flashcard.categories', $level) }}"
                           class="block rounded-lg border border-white/10 bg-ink-900 p-5 shadow-sm transition hover:border-white/40">
                            <span class="text-2xl font-bold text-paper">{{ $level->kode }}</span>
                            <span class="mt-1 block text-sm text-gray-400">
                                {{ trans_choice('flashcard.category_count', $level->categories_count) }}
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
