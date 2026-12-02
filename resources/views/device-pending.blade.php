@php($rejected = $device?->isRejected())

<x-guest-layout>
    <div class="text-center">
        <h1 class="text-lg font-semibold text-paper">
            {{ $rejected ? __('device.title_rejected') : __('device.title_waiting') }}
        </h1>

        <p class="mt-3 text-sm text-gray-400">
            @if ($device?->wasRejectedForLimit())
                {{ __('device.message_limit') }}
            @elseif ($rejected)
                {{ __('device.message_rejected') }}
            @else
                {{ __('device.message_waiting') }}
            @endif
        </p>

        <form method="POST" action="{{ route('logout') }}" class="mt-6">
            @csrf
            <x-primary-button>{{ __('device.logout') }}</x-primary-button>
        </form>
    </div>
</x-guest-layout>
