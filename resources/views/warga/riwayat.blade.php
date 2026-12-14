<x-warga-layout aktif="riwayat">
    <div class="lg:mx-auto lg:max-w-3xl">
        <h1 class="mb-5 text-2xl font-extrabold text-ink lg:mb-8 lg:text-3xl">Riwayat</h1>

        @php
            $label = [
                'menunggu'   => ['waspada', 'Diminta'],
                'ditugaskan' => ['depot', 'Diantar'],
                'selesai'    => ['aman', 'Tiba'],
                'dibatalkan' => ['kritis', 'Batal'],
            ];
        @endphp

        <div class="space-y-3 lg:space-y-4">
            @forelse ($daftar as $p)
                @php [$warna, $kata] = $label[$p['status']] ?? ['aman', $p['status']]; @endphp
                <details class="group rounded-[28px] bg-white shadow-card lg:rounded-[32px]">
                    <summary class="flex min-h-[60px] cursor-pointer list-none items-center justify-between gap-3 px-5 py-3 lg:px-8 lg:py-4 [&::-webkit-details-marker]:hidden">
                        <span class="text-lg font-bold text-ink">{{ $p['tanggal'] }}</span>
                        <span class="flex items-center gap-2">
                            <x-ui.badge :status="$warna" class="!px-4 !py-1.5 !text-lg">{{ $kata }}</x-ui.badge>
                            <svg class="h-6 w-6 text-muted transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                        </span>
                    </summary>

                    <ol class="space-y-4 px-6 pb-5 pt-1 lg:px-10 lg:pb-8">
                        @foreach ([
                            ['Diminta', true, $p['diminta']],
                            ['Diantar', $p['diantar'], null],
                            ['Tiba', $p['tiba'] !== null, $p['tiba']],
                        ] as [$nama, $sudah, $jam])
                            <li class="flex items-center gap-3">
                                <span @class([
                                    'flex h-9 w-9 shrink-0 items-center justify-center rounded-full border-2',
                                    'border-status-aman bg-status-aman-bg text-status-aman-text' => $sudah,
                                    'border-line bg-white text-slate-300' => ! $sudah,
                                ])>
                                    @if ($sudah)
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>
                                    @endif
                                </span>
                                <span class="flex-1 text-lg font-semibold {{ $sudah ? 'text-ink' : 'text-muted' }}">{{ $nama }}</span>
                                @if ($jam)
                                    <span class="text-base font-semibold text-muted">{{ $jam }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </details>
            @empty
                <div class="rounded-[28px] bg-white p-8 text-center shadow-card">
                    <p class="text-lg font-bold text-muted">Belum ada pengantaran</p>
                </div>
            @endforelse
        </div>
    </div>
</x-warga-layout>