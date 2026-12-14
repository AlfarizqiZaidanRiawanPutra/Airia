{{-- Galon SVG beranimasi. Membaca `level` (0-100) dan `kritis` (true/false) dari x-data induk (Alpine). --}}
<div {{ $attributes->merge(['class' => 'mx-auto w-52']) }}>
    <style>
        @keyframes airia-gelombang { from { transform: translateX(0); } to { transform: translateX(-200px); } }
        .airia-gelombang { animation: airia-gelombang 4s linear infinite; }
        @media (prefers-reduced-motion: reduce) {
            .airia-gelombang { animation: none; }
            .airia-air { transition: none !important; }
        }
    </style>

    <svg viewBox="0 0 200 300" class="h-auto w-full" role="img" :aria-label="'Level galon ' + level + ' persen'">
        <defs>
            <clipPath id="airia-badan">
                <path d="M70 20h60v30c0 10 40 20 40 50v150c0 20-15 30-35 30H65c-20 0-35-10-35-30V100c0-30 40-40 40-50Z"/>
            </clipPath>
        </defs>

        <g clip-path="url(#airia-badan)">
            <rect width="200" height="300" class="fill-brand-50"/>
            <g class="airia-air" style="transition: transform .8s ease;" :style="'transform: translateY(' + (280 - level * 2.2) + 'px)'">
                <path class="airia-gelombang fill-current transition-colors duration-700"
                      :class="kritis ? 'text-status-kritis' : 'text-brand-500'"
                      d="M-200 6q50-12 100 0t100 0t100 0t100 0t100 0t100 0V320H-200Z"/>
            </g>
        </g>

        <path d="M70 20h60v30c0 10 40 20 40 50v150c0 20-15 30-35 30H65c-20 0-35-10-35-30V100c0-30 40-40 40-50Z"
              fill="none" stroke-width="6" stroke-linejoin="round" class="transition-colors duration-700"
              :class="kritis ? 'stroke-status-kritis' : 'stroke-brand-700'"/>
        <rect x="62" y="6" width="76" height="16" rx="8" class="fill-brand-700"/>
    </svg>
</div>