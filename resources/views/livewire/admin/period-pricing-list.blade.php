@php
    $rupiah = fn ($value) => number_format((int) $value, 0, ',', '.');
    $editUrl = fn ($program) => route('admin.periods.pricing.edit', ['id' => $period->id, 'programId' => $program->id, 'campus' => $campus->id]);
    $emptyTitle = $tab === '' ? "Belum ada prodi yang ditawarkan di {$campus->name}." : 'Semua prodi sudah ditawarkan.';
    $emptyHint = $tab === '' ? 'Buka tab Tidak ditawarkan, lalu ubah prodi yang ingin dibuka.' : null;
@endphp

<div>
    <div class="mb-4 flex flex-wrap gap-2">
        @foreach($tabs as $key => $item)
            <x-filter-tab :active="$tab === $key" :count="$item['count']" wire:key="tab-{{ $key ?: 'ditawarkan' }}"
                          wire:click="setTab('{{ $key }}')" wire:loading.attr="disabled" wire:target="setTab">{{ $item['label'] }}</x-filter-tab>
        @endforeach
    </div>

    <div class="transition-opacity motion-reduce:transition-none" wire:loading.class="opacity-60">
        {{-- Mobile: daftar kartu --}}
        <div class="md:hidden space-y-3">
            @forelse($programs as $program)
                @php $terms = $program->termsFor($period, $campus); @endphp
                <div class="bg-white rounded-lg border border-neutral-200 p-4" wire:key="pricing-card-{{ $program->id }}">
                    <x-truncate :value="$program->name" class="text-sm font-medium text-neutral-900" max="max-w-full" />
                    <div class="text-xs text-neutral-500 mt-1">
                        {{ $program->registration_track === 'non_reguler' ? 'Non-reguler' : 'Reguler' }}@unless($program->is_active) &middot; <span class="text-warning-700">Prodi nonaktif</span>@endunless
                    </div>
                    <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
                        <div><dt class="text-xs text-neutral-500">Kuota</dt><dd class="text-neutral-700">{{ $terms->quota ? $rupiah($terms->quota) : 'Tanpa batas' }}</dd></div>
                        <div><dt class="text-xs text-neutral-500">Pendaftar</dt><dd class="text-neutral-700">{{ $rupiah($registrants[$program->id]['billed'] ?? 0) }}</dd></div>
                        <div><dt class="text-xs text-neutral-500">Biaya pendaftaran</dt><dd class="text-neutral-700">Rp {{ $rupiah($terms->registration_fee) }}</dd></div>
                        <div><dt class="text-xs text-neutral-500">Biaya daftar ulang</dt><dd class="font-medium text-neutral-900">Rp {{ $rupiah($terms->re_registration_fee) }}</dd></div>
                        <div><dt class="text-xs text-neutral-500">Komisi pendaftaran</dt><dd class="text-neutral-700">Rp {{ $rupiah($terms->referral_reward_amount) }}</dd></div>
                        <div><dt class="text-xs text-neutral-500">Komisi daftar ulang</dt><dd class="text-neutral-700">Rp {{ $rupiah($terms->re_registration_reward_amount) }}</dd></div>
                    </dl>
                    <x-button :href="$editUrl($program)" color="neutral" variant="outline" class="mt-4 w-full">{{ $readOnly ? 'Lihat biaya' : 'Ubah biaya' }}</x-button>
                </div>
            @empty
                <div class="bg-white rounded-lg border border-neutral-200 px-4"><x-empty-state :title="$emptyTitle" :description="$emptyHint" /></div>
            @endforelse
        </div>

        {{-- Desktop: tabel --}}
        <div class="hidden md:block relative bg-white rounded-lg border border-neutral-200 overflow-x-auto">
            <table class="min-w-full">
                <thead class="bg-neutral-50 text-xs font-semibold uppercase tracking-wide text-neutral-500">
                    <tr>
                        <th class="px-4 py-3 text-left whitespace-nowrap">Program studi</th>
                        <th class="px-4 py-3 text-right">Kuota</th>
                        <th class="px-4 py-3 text-right">Pendaftaran</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Daftar ulang</th>
                        <th class="px-4 py-3 text-right">Komisi</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 text-sm">
                    @forelse($programs as $program)
                        @php $terms = $program->termsFor($period, $campus); @endphp
                        <tr class="align-middle hover:bg-neutral-50" wire:key="pricing-{{ $program->id }}">
                            <td class="px-4 py-3">
                                <a href="{{ $editUrl($program) }}" class="decoration-none text-neutral-900 hover:text-primary-700"><x-truncate :value="$program->name" class="font-medium" /></a>
                                <div class="text-xs text-neutral-500 whitespace-nowrap">
                                    {{ $program->registration_track === 'non_reguler' ? 'Non-reguler' : 'Reguler' }}@unless($program->is_active) &middot; <span class="text-warning-700">Prodi nonaktif</span>@endunless
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="text-neutral-700">{{ $terms->quota ? $rupiah($terms->quota) : 'Tanpa batas' }}</div>
                                <div class="text-xs text-neutral-500">{{ $rupiah($registrants[$program->id]['billed'] ?? 0) }} pendaftar</div>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap text-neutral-700">Rp {{ $rupiah($terms->registration_fee) }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="font-medium text-neutral-900">Rp {{ $rupiah($terms->re_registration_fee) }}</div>
                                <div class="text-xs text-neutral-500">Minimal DP {{ $rupiah($terms->re_registration_minimum_payment) }}</div>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="text-neutral-700">Rp {{ $rupiah($terms->referral_reward_amount) }}</div>
                                <div class="text-xs text-neutral-500">Daftar ulang {{ $rupiah($terms->re_registration_reward_amount) }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end">
                                    @if($readOnly)
                                        <x-table-action-detail :href="$editUrl($program)" title="Lihat biaya {{ $program->name }}" />
                                    @else
                                        <x-table-action-edit :href="$editUrl($program)" title="Ubah biaya {{ $program->name }}" />
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4"><x-empty-state :title="$emptyTitle" :description="$emptyHint" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
