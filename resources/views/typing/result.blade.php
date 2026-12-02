<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-paper leading-tight">
            {{ __('typing.result_title') }} · {{ $level->kode }} · {{ $category->nama }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl bg-ink-900 p-6 text-center shadow-sm">
                <p class="mt-3 text-5xl font-bold text-paper">{{ $benar }}/{{ $total }}</p>
                <p class="mt-2 text-sm text-gray-400">
                    {{ __('typing.score_line', ['benar' => $benar, 'total' => $total]) }}
                </p>
            </div>

            <div class="mt-6 space-y-3">
                @foreach ($rows as $row)
                    <div class="rounded-xl bg-ink-900 p-6 shadow-sm">
                        <div class="flex items-start justify-between gap-3">
                            <p class="text-sm font-medium text-gray-400">
                                {{ __('typing.question_number', ['number' => $loop->iteration]) }}
                            </p>
                            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $row['benar'] ? 'bg-emerald-500/15 text-emerald-400' : 'bg-red-500/15 text-red-400' }}">
                                {{ $row['benar'] ? __('typing.correct') : __('typing.wrong') }}
                            </span>
                        </div>

                        <p class="mt-1 text-lg font-semibold text-paper">{{ $row['item']->teks_jepang }}</p>

                        <dl class="mt-3 space-y-1 text-sm">
                            <div class="flex flex-wrap gap-x-2">
                                <dt class="text-gray-400">{{ __('typing.your_answer') }}:</dt>
                                <dd class="{{ $row['benar'] ? 'text-emerald-400' : 'text-red-400' }}">
                                    {{ $row['given'] !== '' ? $row['given'] : __('typing.no_answer') }}
                                </dd>
                            </div>
                            <div class="flex flex-wrap gap-x-2">
                                <dt class="text-gray-400">{{ __('typing.correct_answer') }}:</dt>
                                <dd class="text-paper">{{ $row['item']->cara_baca }}</dd>
                            </div>
                        </dl>
                    </div>
                @endforeach
            </div>

            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('typing.show', [$level, $category]) }}"
                   class="inline-flex items-center rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink-950 shadow-sm hover:bg-gray-200">
                    {{ __('typing.try_again') }}
                </a>
                <a href="{{ route('typing.categories', $level) }}"
                   class="inline-flex items-center rounded-full border border-white/15 bg-ink-900 px-4 py-2 text-sm font-semibold text-gray-300 shadow-sm hover:bg-ink-800">
                    {{ __('typing.back_to_categories') }}
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
