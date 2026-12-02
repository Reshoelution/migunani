<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-paper leading-tight">
            {{ __('test.title') }} · {{ $test->level->kode }} · {{ $test->judul }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <a href="{{ route('test.index') }}" class="text-sm font-medium text-white hover:text-gray-300">
                &larr; {{ __('test.back_to_list') }}
            </a>

            <div class="mt-4 flex items-center justify-between rounded-lg bg-ink-900 p-4 shadow-sm">
                <p class="text-sm font-medium text-gray-400">{{ __('test.time_left') }}</p>
                <p id="test-timer" class="font-mono text-xl font-bold text-paper">--:--</p>
            </div>

            <p class="mt-4 text-sm text-gray-400">{{ __('test.start_hint') }}</p>

            <form id="test-form" method="POST" action="{{ route('test.submit', $attempt) }}"
                  data-seconds="{{ $remaining }}" class="mt-4 space-y-4">
                @csrf

                @error('answers')
                    <div class="rounded-lg bg-red-500/10 p-4 text-sm text-red-400">{{ $message }}</div>
                @enderror

                @foreach ($questions as $question)
                    <div class="rounded-xl bg-ink-900 p-6 shadow-sm">
                        <p class="text-sm font-medium text-gray-400">
                            {{ __('test.question_number', ['number' => $loop->iteration]) }}
                        </p>
                        <h3 class="mt-1 text-lg font-semibold text-paper whitespace-pre-line">{{ $question->teks }}</h3>

                        <div class="mt-4 space-y-2">
                            @foreach ($question->options as $option)
                                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-white/10 p-3 hover:bg-ink-800">
                                    <input type="radio"
                                           name="answers[{{ $question->id }}]"
                                           value="{{ $option->id }}"
                                           @checked(old('answers.'.$question->id) == $option->id)
                                           class="mt-1 border-white/15 text-white focus:ring-white/30">
                                    <span class="text-sm text-paper">
                                        <span class="font-semibold">{{ chr(65 + $loop->index) }}.</span> {{ $option->teks }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <button type="submit"
                        class="inline-flex w-full items-center justify-center rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink-950 shadow-sm hover:bg-gray-200 sm:w-auto">
                    {{ __('test.submit') }}
                </button>
            </form>

            <script>
                (function () {
                    const form = document.getElementById('test-form');
                    const timer = document.getElementById('test-timer');
                    let remaining = Math.max(0, Number(form.dataset.seconds));

                    function render() {
                        const minutes = Math.floor(remaining / 60);
                        const seconds = remaining % 60;
                        timer.textContent = minutes + ':' + String(seconds).padStart(2, '0');
                    }

                    function tick() {
                        render();

                        if (remaining <= 0) {
                            form.requestSubmit();
                            return;
                        }

                        remaining--;
                        setTimeout(tick, 1000);
                    }

                    tick();
                })();
            </script>
        </div>
    </div>
</x-app-layout>
