<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-paper leading-tight">
            {{ __('quiz.result_title') }} · {{ $attempt->referensi }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl bg-ink-900 p-6 text-center shadow-sm">
                <p class="text-sm text-gray-400">
                    {{ $attempt->waktu_selesai?->format('d M Y H:i') }}
                </p>
                <p class="mt-3 text-5xl font-bold text-paper">{{ $attempt->skor }}%</p>
                <p class="mt-2 text-sm text-gray-400">
                    {{ __('quiz.score_line', ['benar' => $attempt->jumlah_benar, 'total' => $attempt->total_soal]) }}
                </p>
            </div>

            <h3 class="mt-8 text-lg font-semibold text-paper">{{ __('quiz.review_title') }}</h3>

            <div class="mt-4 space-y-3">
                @foreach ($answers as $entry)
                    <div class="rounded-xl bg-ink-900 p-6 shadow-sm">
                        <div class="flex items-start justify-between gap-3">
                            <p class="text-sm font-medium text-gray-400">
                                {{ __('quiz.question_number', ['number' => $loop->iteration]) }}
                            </p>
                            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $entry['answer']->benar ? 'bg-emerald-500/15 text-emerald-400' : 'bg-red-500/15 text-red-400' }}">
                                {{ $entry['answer']->benar ? __('quiz.correct') : __('quiz.wrong') }}
                            </span>
                        </div>

                        <p class="mt-1 font-semibold text-paper whitespace-pre-line">{{ $entry['question']->teks }}</p>

                        <dl class="mt-3 space-y-1 text-sm">
                            <div class="flex flex-wrap gap-x-2">
                                <dt class="text-gray-400">{{ __('quiz.your_answer') }}:</dt>
                                <dd class="{{ $entry['answer']->benar ? 'text-emerald-400' : 'text-red-400' }}">
                                    {{ $entry['selected']?->teks ?? __('quiz.no_answer') }}
                                </dd>
                            </div>
                            <div class="flex flex-wrap gap-x-2">
                                <dt class="text-gray-400">{{ __('quiz.correct_answer') }}:</dt>
                                <dd class="text-paper">{{ $entry['correct']?->teks ?? __('quiz.no_answer') }}</dd>
                            </div>
                        </dl>

                        @if ($entry['question']->penjelasan)
                            <p class="mt-3 rounded-md bg-ink-800 p-3 text-sm text-gray-300">
                                <span class="font-semibold">{{ __('quiz.explanation') }}:</span>
                                {{ $entry['question']->penjelasan }}
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ $attempt->category
                        ? route('quiz.categories', $attempt->category->level)
                        : route('quiz.index') }}"
                   class="inline-flex items-center rounded-full border border-white/15 bg-ink-900 px-4 py-2 text-sm font-semibold text-gray-300 shadow-sm hover:bg-ink-800">
                    {{ __('quiz.back_to_categories') }}
                </a>
                <a href="{{ route('history.index') }}"
                   class="inline-flex items-center rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink-950 shadow-sm hover:bg-gray-200">
                    {{ __('quiz.back_to_history') }}
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
