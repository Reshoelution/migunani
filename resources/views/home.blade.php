<x-guest-layout>
    <div class="text-center">
        <h1 class="text-2xl font-semibold text-paper">
            {{ __('welcome.title') }}
        </h1>

        <p class="mt-3 text-sm text-gray-400">
            {{ __('welcome.subtitle') }}
        </p>

        <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-center">
            @auth
                <a
                    href="{{ route('dashboard') }}"
                    class="inline-flex items-center justify-center rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink-950 shadow-sm hover:bg-gray-200"
                >
                    {{ __('welcome.dashboard') }}
                </a>
            @else
                <a
                    href="{{ route('login') }}"
                    class="inline-flex items-center justify-center rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink-950 shadow-sm hover:bg-gray-200"
                >
                    {{ __('welcome.login') }}
                </a>

                <a
                    href="{{ route('register') }}"
                    class="inline-flex items-center justify-center rounded-full border border-white/15 bg-ink-900 px-4 py-2 text-sm font-semibold text-gray-300 shadow-sm hover:bg-ink-800"
                >
                    {{ __('welcome.register') }}
                </a>
            @endauth
        </div>

        <p class="mt-4 text-xs text-gray-400">
            {{ __('welcome.guest_note') }}
        </p>
    </div>
</x-guest-layout>
