<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-paper leading-tight">
            {{ __('typing.title') }} · {{ $level->kode }} · {{ $category->nama }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <a href="{{ route('typing.categories', $level) }}" class="text-sm font-medium text-white hover:text-gray-300">
                &larr; {{ __('typing.back_to_categories') }}
            </a>

            @if ($items->isEmpty())
                <div class="mt-6 rounded-lg bg-ink-900 p-6 text-sm text-gray-400 shadow-sm">
                    {{ __('typing.empty_items') }}
                </div>
            @else
                <p class="mt-4 text-sm text-gray-400">{{ __('typing.start_hint') }}</p>

                <form method="POST" action="{{ route('typing.submit', [$level, $category]) }}" class="mt-4 space-y-4">
                    @csrf

                    @error('answers')
                        <div class="rounded-lg bg-red-500/10 p-4 text-sm text-red-400">{{ $message }}</div>
                    @enderror

                    @foreach ($items as $item)
                        <div class="rounded-xl bg-ink-900 p-6 shadow-sm">
                            <p class="text-sm font-medium text-gray-400">
                                {{ __('typing.question_number', ['number' => $loop->iteration]) }}
                            </p>
                            <p class="mt-1 text-2xl font-semibold text-paper">{{ $item->teks_jepang }}</p>

                            <label for="answer-{{ $item->id }}" class="mt-4 block text-sm font-medium text-gray-300">
                                {{ __('typing.answer_label') }}
                            </label>
                            <input id="answer-{{ $item->id }}"
                                   type="text"
                                   name="answers[{{ $item->id }}]"
                                   value="{{ old('answers.'.$item->id) }}"
                                   placeholder="{{ __('typing.answer_placeholder') }}"
                                   autocomplete="off"
                                   autocapitalize="off"
                                   spellcheck="false"
                                   class="mt-1 block w-full rounded-md border-white/15 shadow-sm focus:border-white/40 focus:ring-white/30">
                        </div>
                    @endforeach

                    <button type="submit"
                            class="inline-flex w-full items-center justify-center rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink-950 shadow-sm hover:bg-gray-200 sm:w-auto">
                        {{ __('typing.submit') }}
                    </button>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
