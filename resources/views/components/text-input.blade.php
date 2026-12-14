@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'min-h-touch border-slate-300 focus:border-brand-600 focus:ring-brand-500 rounded-btn shadow-sm']) }}>