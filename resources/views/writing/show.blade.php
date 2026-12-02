<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-paper leading-tight">
            {{ __('writing.title') }} · {{ $level->kode }} · {{ $category->nama }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <a href="{{ route('writing.categories', $level) }}" class="text-sm font-medium text-white hover:text-gray-300">
                &larr; {{ __('writing.back_to_categories') }}
            </a>

            @if ($items->isEmpty())
                <div class="mt-6 rounded-lg bg-ink-900 p-6 text-sm text-gray-400 shadow-sm">
                    {{ __('writing.empty_items') }}
                </div>
            @else
                <p class="mt-4 text-sm text-gray-400">{{ __('writing.canvas_hint') }}</p>

                <div class="mt-4 rounded-xl bg-ink-900 p-6 text-center shadow-sm">
                    <p class="text-sm font-medium text-gray-400">{{ __('writing.sample_label') }}</p>
                    <p id="sample-letter" class="mt-1 text-7xl font-semibold text-paper">{{ $items->first()->teks_jepang }}</p>
                </div>

                <p class="mt-6 text-sm font-medium text-gray-300">{{ __('writing.pick_letter') }}</p>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ($items as $item)
                        <button type="button"
                                data-letter="{{ $item->teks_jepang }}"
                                aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                                class="rounded-full border px-4 py-2 text-lg font-semibold shadow-sm {{ $loop->first ? 'border-white bg-white text-ink-950' : 'border-white/15 bg-ink-900 text-paper hover:bg-ink-800' }}">
                            {{ $item->teks_jepang }}
                        </button>
                    @endforeach
                </div>

                <canvas id="writing-canvas"
                        class="mt-4 aspect-square w-full touch-none rounded-xl border border-white/15 bg-ink-900 shadow-sm"
                        width="600" height="600">{{ __('writing.canvas_hint') }}</canvas>

                <div class="mt-4">
                    <button type="button" id="clear-canvas"
                            class="inline-flex items-center rounded-full border border-white/15 bg-ink-900 px-4 py-2 text-sm font-semibold text-gray-300 shadow-sm hover:bg-ink-800">
                        {{ __('writing.clear') }}
                    </button>
                </div>

                <script>
                    (function () {
                        const canvas = document.getElementById('writing-canvas');
                        const sample = document.getElementById('sample-letter');
                        const clearButton = document.getElementById('clear-canvas');
                        const buttons = Array.from(document.querySelectorAll('[data-letter]'));
                        const ctx = canvas.getContext('2d');
                        const activeClasses = ['border-white', 'bg-white', 'text-ink-950'];
                        const inactiveClasses = ['border-white/15', 'bg-ink-900', 'text-paper'];
                        let activePointer = null;

                        function fit() {
                            const rect = canvas.getBoundingClientRect();
                            const dpr = window.devicePixelRatio || 1;
                            canvas.width = Math.round(rect.width * dpr);
                            canvas.height = Math.round(rect.height * dpr);
                            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
                            ctx.lineWidth = 10;
                            ctx.lineCap = 'round';
                            ctx.lineJoin = 'round';
                            ctx.strokeStyle = '#1f2937';
                        }

                        function clear() {
                            ctx.clearRect(0, 0, canvas.width, canvas.height);
                        }

                        fit();
                        // shortcut: resizing clears the drawing; upgrade if redraw on resize is needed.
                        window.addEventListener('resize', fit);

                        canvas.addEventListener('pointerdown', function (event) {
                            if (activePointer !== null) {
                                return;
                            }

                            activePointer = event.pointerId;
                            canvas.setPointerCapture(event.pointerId);
                            ctx.beginPath();
                            ctx.moveTo(event.offsetX, event.offsetY);
                        });

                        canvas.addEventListener('pointermove', function (event) {
                            if (event.pointerId !== activePointer) {
                                return;
                            }

                            ctx.lineTo(event.offsetX, event.offsetY);
                            ctx.stroke();
                        });

                        ['pointerup', 'pointercancel'].forEach(function (type) {
                            canvas.addEventListener(type, function (event) {
                                if (event.pointerId === activePointer) {
                                    activePointer = null;
                                }
                            });
                        });

                        clearButton.addEventListener('click', clear);

                        buttons.forEach(function (button) {
                            button.addEventListener('click', function () {
                                sample.textContent = button.dataset.letter;
                                clear();

                                buttons.forEach(function (other) {
                                    other.setAttribute('aria-pressed', 'false');
                                    other.classList.remove(...activeClasses);
                                    other.classList.add(...inactiveClasses);
                                });

                                button.setAttribute('aria-pressed', 'true');
                                button.classList.remove(...inactiveClasses);
                                button.classList.add(...activeClasses);
                            });
                        });
                    })();
                </script>
            @endif
        </div>
    </div>
</x-app-layout>
