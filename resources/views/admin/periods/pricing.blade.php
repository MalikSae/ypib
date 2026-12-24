@extends('layouts.admin')
@section('title', 'Biaya & Kuota — Admin PMB YPIB')
@section('page-title', 'Biaya & Kuota per Periode')

@section('content')

<style>
    /* Tombol buka/tutup rincian biaya daftar ulang: tampak sebagai kontrol yang bisa diklik. */
    .fee-toggle {
        display: flex; align-items: center; justify-content: space-between; gap: 12px;
        width: 100%; padding: 10px 14px; text-align: left; cursor: pointer;
        border: 1px solid #DEE3E9; border-radius: 10px; background: #F7F9FB;
        color: #0B41CB; font-size: 14px; font-weight: 600;
        transition: background 0.15s, border-color 0.15s;
    }
    .fee-toggle:hover { background: #F2F5FD; border-color: #B8C7F0; }
    .fee-toggle:focus-visible { outline: 2px solid #0B41CB; outline-offset: 2px; }
    .fee-toggle-left { display: flex; align-items: center; gap: 8px; min-width: 0; flex-wrap: wrap; }
    .fee-toggle-chevron { width: 16px; height: 16px; flex-shrink: 0; transition: transform 0.15s; }
    .fee-toggle-chevron.is-open { transform: rotate(180deg); }
    .fee-toggle-hint { color: #7A8794; font-size: 12px; font-weight: 500; }
    .fee-toggle-total { color: #3B404F; font-weight: 700; white-space: nowrap; }

    /* Baris rincian: sejajar di desktop; di mobile nama selebar layar, nominal dan hapus di bawahnya. */
    .fee-row { display: grid; grid-template-columns: minmax(0, 1fr) 160px 44px; gap: 8px; align-items: center; }
    .fee-row-remove { width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; border-radius: 6px; font-size: 20px; line-height: 1; }
    .fee-row-remove:hover { background: #FEF2F2; }
    .fee-row-remove:focus-visible { outline: 2px solid #0B41CB; outline-offset: 2px; }
    @media (max-width: 767px) {
        .fee-toggle { flex-direction: column; align-items: flex-start; gap: 4px; }
        .fee-toggle-left { flex-wrap: nowrap; }
        .fee-toggle-hint { white-space: nowrap; }
        .fee-toggle-total { padding-left: 24px; }
        .fee-row { grid-template-columns: minmax(0, 1fr) 44px; padding-bottom: 12px; border-bottom: 1px solid #EEF1F4; }
        .fee-row-name { grid-column: 1 / -1; }
    }
</style>

@php
    $campusRegistrants = $registrants[$campus->id] ?? [];
    // Pembanding untuk peringatan sebelum simpan: nilai di database, bukan isian form yang baru ditolak.
    $impact = $programs->filter(fn ($program) => isset($campusRegistrants[$program->id]))->map(function ($program) use ($campusRegistrants, $period, $campus) {
        $terms = $program->termsFor($period, $campus);

        return [
            'id' => $program->id, 'name' => $program->name,
            'fee' => (int) $terms->registration_fee,
            'total' => (int) $terms->re_registration_fee,
            'minimum' => (int) $terms->re_registration_minimum_payment,
        ] + $campusRegistrants[$program->id];
    })->values();

    // Pesan sebelum menyalin, per pilihan kampus ('' = semua kampus).
    $copyWarning = function (string $scope, string $others, array $rows) {
        $billed = collect($rows)->sum('billed');

        return "Kuota, biaya, komisi, dan status ditawarkan untuk semua prodi di {$scope} akan ditimpa nilai dari periode sumber.{$others}"
            . ($billed > 0 ? "\n\nTagihan {$billed} pendaftar yang sudah ada di periode ini bisa ikut berubah." : '')
            . "\n\nTindakan ini tidak bisa dibatalkan. Lanjutkan?";
    };
    $copyWarnings = $campuses->mapWithKeys(fn ($c) => [
        $c->id => $copyWarning($c->name, ' Kampus lain tidak berubah.', $registrants[$c->id] ?? []),
    ])->put('', $copyWarning('semua kampus (' . $campuses->pluck('name')->implode(', ') . ')', '', collect($registrants)->flatten(1)->all()));
@endphp

<div class="mb-6 flex flex-col md:flex-row md:items-center gap-3">
    <a href="{{ route('admin.periods.index') }}" class="w-10 h-10 flex items-center justify-center rounded-lg bg-neutral-100 hover:bg-neutral-200 text-neutral-600 transition-colors shrink-0 decoration-none">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
    </a>
    <div>
        <h1 class="text-xl font-bold text-neutral-900 tracking-tight">Biaya &amp; Kuota &mdash; {{ $period->name }}</h1>
        <p class="mt-0.5 text-sm text-neutral-400">
            {{ $period->open_date->isoFormat('D MMM Y') }} &ndash; {{ $period->close_date->isoFormat('D MMM Y') }}
            &middot; {{ $period->phaseLabel() }}.
            Perubahan biaya juga berlaku untuk pendaftar yang sudah ada di periode ini. Periode lain tidak berubah.
        </p>
    </div>
</div>

{{-- Pilih kampus: biaya, kuota, dan komisi diatur terpisah per kampus --}}
<div class="mb-6 flex flex-wrap items-center gap-2">
    <span class="text-xs font-semibold uppercase tracking-wider text-neutral-400 mr-1">Kampus</span>
    @foreach($campuses as $option)
        <a href="{{ route('admin.periods.pricing', ['id' => $period->id, 'campus' => $option->id]) }}"
           class="decoration-none px-4 py-2 text-sm font-semibold rounded-xl border transition-colors {{ $option->id === $campus->id ? 'bg-primary-600 text-white border-primary-600' : 'bg-white text-neutral-700 border-neutral-200 hover:bg-neutral-50' }}">
            {{ $option->name }}@unless($option->is_active) <span class="opacity-70">(nonaktif)</span>@endunless
        </a>
    @endforeach
</div>

@if($readOnly)
    <div class="mb-6 p-4 rounded-lg border border-warning-200 bg-warning-50 text-sm text-neutral-700">
        Periode ini diarsipkan sehingga biaya dan kuotanya hanya baca. Buka kembali periodenya bila perlu mengubah.
    </div>
@else
    <div class="mb-6 bg-white p-4 rounded-lg border border-neutral-200">
        <form action="{{ route('admin.periods.pricing.copy', ['id' => $period->id, 'campus' => $campus->id]) }}" method="POST"
              class="flex flex-col sm:flex-row gap-3 sm:items-end"
              x-data="{ scope: @js((string) $campus->id), warnings: @js($copyWarnings) }"
              data-confirm="{{ $copyWarnings[$campus->id] }}" :data-confirm="warnings[scope]">
            @csrf
            <div class="flex-1">
                <x-input-label for="source_period_id" value="Salin biaya dan kuota dari periode" />
                <x-select-menu id="source_period_id" name="source_period_id" required :error="$errors->has('source_period_id')"
                               :value="old('source_period_id')"
                               :options="['' => 'Pilih periode sumber'] + $otherPeriods->mapWithKeys(fn ($o) => [$o->id => $o->name . ' (' . $o->year . ')'])->all()" />
                <x-input-error :messages="$errors->get('source_period_id')" />
            </div>
            <div class="flex-1">
                <x-input-label for="copy_campus_id" value="Untuk kampus" />
                <x-select-menu id="copy_campus_id" name="campus_id" x-model="scope" :value="$campus->id"
                               :options="$campuses->mapWithKeys(fn ($c) => [$c->id => $c->name])->all() + ['' => 'Semua kampus']" />
            </div>
            <x-button type="submit" color="neutral" variant="outline">Salin Nilai</x-button>
        </form>
    </div>
@endif

<form action="{{ route('admin.periods.pricing.update', $period->id) }}" method="POST" id="pricing-form"
      x-data="pricingForm(@js($impact))" @submit="guard($event)">
    @csrf
    @method('PUT')
    <input type="hidden" name="campus_id" value="{{ $campus->id }}">

    <fieldset @if($readOnly) disabled @endif class="space-y-4 border-0 p-0 m-0 min-w-0">
        @foreach($programs as $program)
            @php
                $terms = $program->termsFor($period, $campus);
                // Kampus selain bawaan: prodi baru ditawarkan setelah admin mencentangnya.
                $offeredNow = ($terms->exists || $campus->is_default) ? (bool) $terms->is_offered : false;
                $key = "programs.{$program->id}";
                // Isian lama dipakai walau rinciannya kosong: baris yang sudah dihapus admin tidak boleh muncul lagi.
                $oldRow = old($key);
                $details = $oldRow === null
                    ? ($terms->re_registration_fee_details ?? [])
                    : collect($oldRow['fee_names'] ?? [])->map(fn ($name, $i) => [
                        'name' => (string) $name, 'amount' => preg_replace('/\D/', '', (string) ($oldRow['fee_amounts'][$i] ?? '')),
                    ])->values()->all();
                $detailErrors = collect(['fee_names', 'fee_names.*', 'fee_amounts', 'fee_amounts.*'])
                    ->flatMap(fn ($field) => $errors->get("{$key}.{$field}"))->flatten()->unique()->sort(SORT_NATURAL)->values()->all();
            @endphp

            {{-- div biasa (bukan x-card): @js tidak diproses di dalam atribut komponen Blade --}}
            <div class="bg-white overflow-hidden rounded-lg border border-neutral-200 p-5"
                 x-data="{ open: @js($detailErrors !== []), items: @js($details), get total() { return this.items.reduce((a, i) => a + (parseInt(i.amount) || 0), 0); } }">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-4">
                    <div>
                        <div class="text-sm font-bold text-neutral-900">{{ $program->name }}</div>
                        <div class="text-xs text-neutral-400">
                            {{ $program->faculty?->name }} &middot; {{ $program->registration_track === 'non_reguler' ? 'Non-Reguler' : 'Reguler' }}
                            @if($billed = $campusRegistrants[$program->id]['billed'] ?? 0)
                                &middot; {{ number_format($billed, 0, ',', '.') }} pendaftar
                            @endif
                            @unless($program->is_active)
                                &middot; <span class="text-warning-700 font-semibold">prodi nonaktif</span>
                            @endunless
                        </div>
                    </div>
                    <input type="hidden" name="programs[{{ $program->id }}][is_offered]" value="0">
                    <x-toggle name="programs[{{ $program->id }}][is_offered]" value="1" :checked="(bool) (old($key . '.is_offered', $offeredNow ? 1 : 0))" label="Ditawarkan pada periode ini" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                    <div>
                        <x-input-label :for="'quota_'.$program->id" value="Kuota (0 = tanpa batas)" />
                        <x-text-input type="number" min="0" :id="'quota_'.$program->id" :name="'programs['.$program->id.'][quota]'" :value="old($key.'.quota', $terms->quota)" required :error="$errors->has($key.'.quota')" />
                        <x-input-error :messages="$errors->get($key.'.quota')" />
                    </div>
                    <div>
                        <x-input-label :for="'fee_'.$program->id" value="Biaya Pendaftaran (Rp)" />
                        <x-money-input :id="'fee_'.$program->id" :name="'programs['.$program->id.'][registration_fee]'" :value="old($key.'.registration_fee', $terms->registration_fee)" required :error="$errors->has($key.'.registration_fee')" />
                        <x-input-error :messages="$errors->get($key.'.registration_fee')" />
                    </div>
                    <div>
                        <x-input-label :for="'dp_'.$program->id" value="Minimal DP Daftar Ulang (Rp)" />
                        <x-money-input :id="'dp_'.$program->id" :name="'programs['.$program->id.'][re_registration_minimum_payment]'" :value="old($key.'.re_registration_minimum_payment', $terms->re_registration_minimum_payment)" required :error="$errors->has($key.'.re_registration_minimum_payment')" />
                        <x-input-error :messages="$errors->get($key.'.re_registration_minimum_payment')" />
                    </div>
                    <div>
                        <x-input-label :for="'ref_'.$program->id" value="Komisi Pendaftaran (Rp)" />
                        <x-money-input :id="'ref_'.$program->id" :name="'programs['.$program->id.'][referral_reward_amount]'" :value="old($key.'.referral_reward_amount', $terms->referral_reward_amount)" required :error="$errors->has($key.'.referral_reward_amount')" />
                        <x-input-error :messages="$errors->get($key.'.referral_reward_amount')" />
                    </div>
                    <div>
                        <x-input-label :for="'rereg_'.$program->id" value="Komisi Daftar Ulang (Rp)" />
                        <x-money-input :id="'rereg_'.$program->id" :name="'programs['.$program->id.'][re_registration_reward_amount]'" :value="old($key.'.re_registration_reward_amount', $terms->re_registration_reward_amount)" required :error="$errors->has($key.'.re_registration_reward_amount')" />
                        <x-input-error :messages="$errors->get($key.'.re_registration_reward_amount')" />
                    </div>
                </div>

                <div class="mt-4 pt-4 border-t border-neutral-100">
                    <button type="button" class="fee-toggle" @click="open = !open" :aria-expanded="open.toString()">
                        <span class="fee-toggle-left">
                            <svg class="fee-toggle-chevron" :class="{ 'is-open': open }" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                            </svg>
                            <span x-text="open ? 'Sembunyikan rincian biaya daftar ulang' : 'Atur rincian biaya daftar ulang'"></span>
                            <span class="fee-toggle-hint" x-text="'(' + items.length + ' komponen)'"></span>
                        </span>
                        <span class="fee-toggle-total">Total: Rp <span x-text="rupiah(total)"></span></span>
                    </button>

                    <div x-show="open" x-cloak class="mt-3 space-y-2">
                        <template x-for="(item, index) in items" :key="index">
                            <div class="fee-row">
                                <x-text-input type="text" x-model="item.name" :name="'programs['.$program->id.'][fee_names][]'" maxlength="255" aria-label="Nama rincian" placeholder="Contoh: Dana Pengembangan Pendidikan" class="fee-row-name" />
                                <input type="text" inputmode="numeric" autocomplete="off" name="programs[{{ $program->id }}][fee_amounts][]" aria-label="Nominal rincian (Rp)" placeholder="0"
                                       :value="rupiah(item.amount)" @input="item.amount = moneyField($event.target)"
                                       class="h-11 w-full border rounded-md px-3.5 text-base md:text-sm text-neutral-900 placeholder-neutral-400 bg-white outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 transition-colors border-neutral-300">
                                <button type="button" @click="items.splice(index, 1)" aria-label="Hapus rincian"
                                        class="fee-row-remove text-error bg-transparent border-none cursor-pointer">&times;</button>
                            </div>
                        </template>
                        <button type="button" x-show="items.length < {{ $maxDetails }}" @click="items.push({ name: '', amount: '' })"
                                class="text-sm font-semibold text-primary-600 hover:text-primary-700 bg-transparent border-none cursor-pointer">
                            + Tambah rincian
                        </button>
                        <x-input-error :messages="$detailErrors" />
                        <p class="text-xs text-neutral-400">Total biaya daftar ulang dihitung otomatis dari rincian di atas. Maksimal {{ $maxDetails }} komponen.</p>
                    </div>
                </div>
            </div>
        @endforeach
    </fieldset>

    @unless($readOnly)
        <div class="flex justify-end gap-3 pt-6 mt-6 border-t border-neutral-200">
            <a href="{{ route('admin.periods.index') }}" class="decoration-none">
                <x-button color="neutral" variant="ghost">Batal</x-button>
            </a>
            <x-button type="submit" color="primary" ::disabled="submitting">Simpan Biaya &amp; Kuota</x-button>
        </div>
    @endunless
</form>

<script>
    // Biaya dibaca langsung oleh tagihan pendaftar, jadi beri tahu admin siapa yang terdampak sebelum menyimpan.
    window.pricingForm = function (impact) {
        return {
            submitting: false,
            confirmed: false,
            affected(form) {
                const data = new FormData(form);
                const number = (value) => Number(String(value ?? '').replace(/\D/g, ''));

                return impact.flatMap((program) => {
                    const field = (name) => `programs[${program.id}][${name}]`;
                    const total = data.getAll(field('fee_amounts') + '[]').reduce((sum, value) => sum + number(value), 0);
                    const lines = [];

                    if (total !== program.total || number(data.get(field('re_registration_minimum_payment'))) !== program.minimum) {
                        lines.push(`• ${program.name}: ${program.billed} pendaftar (biaya daftar ulang)`);
                    }
                    if (program.unpaid > 0 && number(data.get(field('registration_fee'))) !== program.fee) {
                        lines.push(`• ${program.name}: ${program.unpaid} pendaftar belum bayar (biaya pendaftaran)`);
                    }

                    return lines;
                });
            },
            async guard(event) {
                const lines = this.confirmed ? [] : this.affected(event.target);
                if (lines.length === 0) { this.submitting = true; return; }

                event.preventDefault();
                const form = event.target;
                if (await window.adminConfirm('Biaya baru juga berlaku untuk pendaftar yang sudah ada:\n\n' + lines.join('\n') + '\n\nTagihan mereka ikut berubah. Simpan?')) {
                    this.confirmed = true;
                    form.requestSubmit();
                }
            },
        };
    };
</script>

@endsection
