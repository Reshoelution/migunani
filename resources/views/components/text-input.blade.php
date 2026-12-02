@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-white/15 focus:border-white/40 focus:ring-white/30 rounded-md shadow-sm']) }}>
