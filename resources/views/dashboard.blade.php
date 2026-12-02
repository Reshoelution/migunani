<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-paper leading-tight">
            {{ __('dashboard.title') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-lg bg-ink-900 p-6 shadow-sm">
                <h1 class="text-xl font-semibold text-paper">
                    {{ __('dashboard.welcome', ['name' => Auth::user()->name]) }}
                </h1>

                <p class="mt-1 text-sm text-gray-400">
                    {{ __('dashboard.subtitle') }}
                </p>
            </div>

            @php
                $cards = [
                    ['route' => 'quiz.index', 'title' => __('quiz.title'), 'description' => __('dashboard.quiz_desc')],
                    ['route' => 'test.index', 'title' => __('test.title'), 'description' => __('dashboard.test_desc')],
                    ['route' => 'typing.index', 'title' => __('typing.title'), 'description' => __('dashboard.typing_desc')],
                    ['route' => 'writing.index', 'title' => __('writing.title'), 'description' => __('dashboard.writing_desc')],
                    ['route' => 'history.index', 'title' => __('history.title'), 'description' => __('dashboard.history_desc')],
                ];

                if (Auth::user()->isAdmin()) {
                    $cards[] = ['route' => null, 'href' => url('/admin'), 'title' => __('dashboard.admin_title'), 'description' => __('dashboard.admin_desc')];
                }
            @endphp

            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($cards as $card)
                    <a
                        href="{{ $card['route'] ? route($card['route']) : $card['href'] }}"
                        class="group rounded-lg bg-ink-900 p-5 shadow-sm ring-1 ring-white/10 transition hover:ring-white/30"
                    >
                        <h3 class="font-semibold text-paper group-hover:text-white">
                            {{ $card['title'] }}
                        </h3>

                        <p class="mt-1 text-sm text-gray-400">
                            {{ $card['description'] }}
                        </p>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
