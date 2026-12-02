<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-paper leading-tight">
            {{ __('history.title') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            @if ($attempts->isEmpty())
                <div class="rounded-lg bg-ink-900 p-6 text-sm text-gray-400 shadow-sm">
                    {{ __('history.empty') }}
                </div>
            @else
                <div class="overflow-x-auto rounded-lg bg-ink-900 shadow-sm">
                    <table class="min-w-full divide-y divide-white/10 text-sm">
                        <thead class="bg-ink-800">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-gray-400">{{ __('history.date') }}</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-400">{{ __('history.reference') }}</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-400">{{ __('history.score') }}</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/10">
                            @foreach ($attempts as $attempt)
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-3 text-gray-400">
                                        {{ ($attempt->waktu_selesai ?? $attempt->created_at)->format('d M Y H:i') }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="font-medium text-paper">{{ $attempt->referensi }}</span>
                                        <span class="block text-xs text-gray-400">{{ __('history.'.$attempt->jenis) }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <span class="font-semibold text-paper">{{ $attempt->skor }}%</span>
                                        <span class="block text-xs text-gray-400">{{ $attempt->jumlah_benar }}/{{ $attempt->total_soal }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right">
                                        <a href="{{ route($attempt->resultRoute(), $attempt) }}" class="font-medium text-white hover:text-gray-300">
                                            {{ __('history.detail') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $attempts->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
