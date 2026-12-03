<!-- Mobile Top Bar -->
<div class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-white/10 bg-ink-950 px-4 lg:hidden">
    <a href="{{ route('dashboard') }}">
        <x-application-logo class="block h-9 w-auto fill-current text-paper" />
    </a>

    <button @click="sidebar = true" class="inline-flex items-center justify-center rounded-full p-2 text-gray-400 hover:bg-ink-800 hover:text-white focus:outline-none" aria-label="{{ __('Menu') }}">
        <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
        </svg>
    </button>
</div>

<!-- Mobile Overlay -->
<div x-show="sidebar" x-cloak @click="sidebar = false" class="fixed inset-0 z-30 bg-black/60 lg:hidden"></div>

<!-- Sidebar -->
<aside
    :class="sidebar ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
    class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-white/10 bg-ink-950 transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen"
>
    <!-- Logo -->
    <div class="flex h-16 shrink-0 items-center justify-between px-4">
        <a href="{{ route('dashboard') }}">
            <x-application-logo class="block h-9 w-auto fill-current text-paper" />
        </a>

        <button @click="sidebar = false" class="rounded-full p-2 text-gray-400 hover:text-white focus:outline-none lg:hidden" aria-label="{{ __('Close') }}">
            <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- Navigation Links -->
    <div class="flex-1 space-y-1 overflow-y-auto px-2 py-4">
        <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
            {{ __('Dashboard') }}
        </x-responsive-nav-link>
        <x-responsive-nav-link :href="route('quiz.index')" :active="request()->routeIs('quiz.*')">
            {{ __('quiz.nav') }}
        </x-responsive-nav-link>
        <x-responsive-nav-link :href="route('test.index')" :active="request()->routeIs('test.*')">
            {{ __('test.nav') }}
        </x-responsive-nav-link>
        <x-responsive-nav-link :href="route('typing.index')" :active="request()->routeIs('typing.*')">
            {{ __('typing.nav') }}
        </x-responsive-nav-link>
        <x-responsive-nav-link :href="route('writing.index')" :active="request()->routeIs('writing.*')">
            {{ __('writing.nav') }}
        </x-responsive-nav-link>
        <x-responsive-nav-link :href="route('history.index')" :active="request()->routeIs('history.*')">
            {{ __('history.nav') }}
        </x-responsive-nav-link>
    </div>

    <!-- User -->
    <div class="shrink-0 space-y-3 border-t border-white/10 px-4 py-4">
        <x-language-switcher id="locale-sidebar" />

        <div class="min-w-0">
            <div class="truncate text-sm font-medium text-paper">{{ Auth::user()->name }}</div>
            <div class="truncate text-xs text-gray-400">{{ Auth::user()->email }}</div>
        </div>

        <div class="space-y-1">
            <x-responsive-nav-link :href="route('profile.edit')">
                {{ __('Profile') }}
            </x-responsive-nav-link>

            <!-- Authentication -->
            <form method="POST" action="{{ route('logout') }}">
                @csrf

                <x-responsive-nav-link :href="route('logout')"
                        onclick="event.preventDefault();
                                    this.closest('form').submit();">
                    {{ __('Log Out') }}
                </x-responsive-nav-link>
            </form>
        </div>
    </div>
</aside>
