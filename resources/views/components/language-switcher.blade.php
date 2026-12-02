@props(['id' => 'locale'])

<form method="POST" action="{{ route('language.update') }}" class="flex items-center gap-2">
    @csrf

    <label for="{{ $id }}" class="sr-only">{{ __('language.label') }}</label>

    <select
        id="{{ $id }}"
        name="locale"
        onchange="this.form.submit()"
        class="rounded-md border-white/15 bg-ink-900 py-1 text-sm text-gray-300 shadow-sm focus:border-white/40 focus:ring-white/30"
    >
        @foreach (config('app.available_locales') as $code => $name)
            <option value="{{ $code }}" @selected(app()->getLocale() === $code)>{{ $name }}</option>
        @endforeach
    </select>

    <noscript>
        <button type="submit" class="text-sm font-medium text-white hover:text-gray-300">
            {{ __('language.change') }}
        </button>
    </noscript>
</form>
