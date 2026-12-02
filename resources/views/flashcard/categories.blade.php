<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-paper leading-tight">
            {{ $level->kode }} · {{ __('flashcard.choose_category') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <a href="{{ route('flashcard.index') }}" class="text-sm font-medium text-white hover:text-gray-300">
                &larr; {{ __('flashcard.back_to_levels') }}
            </a>

            <p class="mt-4 text-sm text-gray-400">
                {{ __('flashcard.choose_category_hint', ['level' => $level->kode]) }}
            </p>

            @if ($categories->isEmpty())
                <div class="mt-6 rounded-lg bg-ink-900 p-6 text-sm text-gray-400 shadow-sm">
                    {{ __('flashcard.empty_categories') }}
                </div>
            @else
                <div class="mt-6 space-y-3">
                    @foreach ($categories as $category)
                        @if ($category->items_count > 0)
                            <a href="{{ route('flashcard.show', [$level, $category]) }}"
                               class="flex items-center justify-between rounded-lg border border-white/10 bg-ink-900 p-5 shadow-sm transition hover:border-white/40">
                                <span class="font-semibold text-paper">{{ $category->nama }}</span>
                                <span class="text-sm text-gray-400">
                                    {{ trans_choice('flashcard.item_count', $category->items_count) }}
                                </span>
                            </a>
                        @else
                            <div class="flex items-center justify-between rounded-lg border border-white/10 bg-ink-800 p-5">
                                <span class="font-semibold text-gray-400">{{ $category->nama }}</span>
                                <span class="text-sm text-gray-500">{{ __('flashcard.empty_items_badge') }}</span>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
