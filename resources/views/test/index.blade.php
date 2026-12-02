<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-paper leading-tight">
            {{ __('test.title') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <p class="text-sm text-gray-400">{{ __('test.choose_hint') }}</p>

            @if (session('error'))
                <div class="mt-4 rounded-lg bg-red-500/10 p-4 text-sm text-red-400">
                    {{ session('error') }}
                </div>
            @endif

            @if ($tests->isEmpty())
                <div class="mt-6 rounded-lg bg-ink-900 p-6 text-sm text-gray-400 shadow-sm">
                    {{ __('test.empty') }}
                </div>
            @else
                <div class="mt-6 space-y-3">
                    @foreach ($tests as $test)
                        <div class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-white/10 bg-ink-900 p-5 shadow-sm">
                            <div>
                                <span class="inline-flex rounded-full bg-ink-800 px-2 py-0.5 text-xs font-semibold text-gray-400">
                                    {{ $test->level->kode }}
                                </span>
                                <h3 class="mt-1 font-semibold text-paper">{{ $test->judul }}</h3>
                                <p class="mt-1 text-sm text-gray-400">
                                    {{ trans_choice('test.question_count', $test->question_links_count) }}
                                    &middot;
                                    {{ trans_choice('test.duration', $test->durasi_menit) }}
                                </p>
                            </div>

                            @if ($test->question_links_count > 0)
                                <form method="POST" action="{{ route('test.start', $test) }}">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex items-center rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink-950 shadow-sm hover:bg-gray-200">
                                        {{ __('test.start') }}
                                    </button>
                                </form>
                            @else
                                <span class="rounded-full bg-ink-800 px-3 py-1 text-xs font-semibold text-gray-400">
                                    {{ __('test.no_questions_badge') }}
                                </span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
