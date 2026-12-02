@php($user = auth()->user())

<x-guest-layout>
    <div class="text-center">
        <h1 class="text-lg font-semibold text-paper">
            {{ $user->isRejected() ? __('pending.title_rejected') : __('pending.title_waiting') }}
        </h1>

        <p class="mt-3 text-sm text-gray-400">
            {{ $user->isRejected() ? __('pending.message_rejected') : __('pending.message_waiting') }}
        </p>

        <form method="POST" action="{{ route('logout') }}" class="mt-6">
            @csrf
            <x-primary-button>{{ __('pending.logout') }}</x-primary-button>
        </form>
    </div>
</x-guest-layout>
