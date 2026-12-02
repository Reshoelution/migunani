<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-paper leading-tight">
            {{ __('flashcard.title') }} · {{ $category->nama }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <a href="{{ route('flashcard.categories', $level) }}" class="text-sm font-medium text-white hover:text-gray-300">
                &larr; {{ __('flashcard.back_to_categories') }}
            </a>

            @if (! $item)
                <div class="mt-6 rounded-lg bg-ink-900 p-6 text-sm text-gray-400 shadow-sm">
                    {{ __('flashcard.empty_items') }}
                </div>
            @else
                <p class="mt-4 text-sm text-gray-400">
                    {{ __('flashcard.progress', ['current' => $position + 1, 'total' => $total]) }}
                </p>

                <div class="mt-4 flex min-h-[18rem] flex-col items-center justify-center rounded-xl bg-ink-900 p-8 text-center shadow-sm">
                    @if ($flipped)
                        <p class="text-3xl font-bold text-paper">{{ $item->teks_jepang }}</p>
                        <p class="mt-2 text-lg text-gray-400">{{ $item->cara_baca }}</p>

                        <dl class="mt-6 space-y-3 text-left">
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">{{ __('flashcard.meaning_id') }}</dt>
                                <dd class="text-paper">{{ $item->arti_id }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">{{ __('flashcard.meaning_en') }}</dt>
                                <dd class="text-paper">{{ $item->arti_en }}</dd>
                            </div>
                            @if ($item->contoh)
                                <div>
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">{{ __('flashcard.example') }}</dt>
                                    <dd class="text-paper">{{ $item->contoh }}</dd>
                                </div>
                            @endif
                        </dl>
                    @else
                        <p class="text-5xl font-bold text-paper">{{ $item->teks_jepang }}</p>
                    @endif
                </div>

                <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                    @if ($position > 0)
                        <a href="{{ route('flashcard.show', [$level, $category, 'kartu' => $position - 1]) }}"
                           class="inline-flex items-center rounded-full border border-white/15 bg-ink-900 px-4 py-2 text-sm font-semibold text-gray-300 shadow-sm hover:bg-ink-800">
                            {{ __('flashcard.previous') }}
                        </a>
                    @else
                        <span class="inline-flex items-center rounded-full border border-white/15 bg-ink-900 px-4 py-2 text-sm font-semibold text-gray-300 opacity-40 shadow-sm">
                            {{ __('flashcard.previous') }}
                        </span>
                    @endif

                    <a href="{{ $flipped
                            ? route('flashcard.show', [$level, $category, 'kartu' => $position])
                            : route('flashcard.show', [$level, $category, 'kartu' => $position, 'balik' => 1]) }}"
                       class="inline-flex items-center rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink-950 shadow-sm hover:bg-gray-200">
                        {{ $flipped ? __('flashcard.flip_back') : __('flashcard.flip') }}
                    </a>

                    @if ($position < $total - 1)
                        <a href="{{ route('flashcard.show', [$level, $category, 'kartu' => $position + 1]) }}"
                           class="inline-flex items-center rounded-full border border-white/15 bg-ink-900 px-4 py-2 text-sm font-semibold text-gray-300 shadow-sm hover:bg-ink-800">
                            {{ __('flashcard.next') }}
                        </a>
                    @else
                        <a href="{{ route('flashcard.categories', $level) }}"
                           class="inline-flex items-center rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink-950 shadow-sm hover:bg-gray-200">
                            {{ __('flashcard.finish') }}
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
