@extends('layouts.admin')
@section('title', $program->name . ': Biaya & Kuota — Admin PMB YPIB')
@section('page-title', 'Biaya & Kuota')

@section('content')

<style>
    /* Baris rincian: sejajar di desktop; di mobile nama selebar layar, nominal dan hapus di bawahnya. */
    .fee-row { display: grid; grid-template-columns: minmax(0, 1fr) 160px 44px; gap: 8px; align-items: center; }
    .fee-row-remove { width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; border-radius: 6px; }
    .fee-row-remove:hover { background: #FEF2F2; }
    .fee-row-remove:focus-visible { outline: 2px solid #0B41CB; outline-offset: 2px; }
    @media (max-width: 767px) {
        .fee-row { grid-template-columns: minmax(0, 1fr) 44px; padding-bottom: 12px; border-bottom: 1px solid #EEF1F4; }
        .fee-row-name { grid-column: 1 / -1; }
    }
</style>

@php
    $listUrl = route('admin.periods.pricing', array_filter([
        'id' => $period->id, 'campus' => $campus->id,
        'tab' => $terms->offeredAt($campus) ? null : \App\Livewire\Admin\PeriodPricingList::TAB_NOT_OFFERED,
    ]));

    // Isian lama dipakai walau rinciannya kosong: baris yang sudah dihapus admin tidak boleh muncul lagi.
    $details = old('quota', false) === false
        ? ($terms->re_registration_fee_details ?? [])
        : collect(old('fee_names', []))->map(fn ($name, $i) => [
            'name' => (string) $name, 'amount' => preg_replace('/\D/', '', (string) (old('fee_amounts', [])[$i] ?? '')),
        ])->values()->all();
    $detailErrors = collect(['fee_names', 'fee_names.*', 'fee_amounts', 'fee_amounts.*'])
        ->flatMap(fn ($field) => $errors->get($field))->flatten()->unique()->sort(SORT_NATURAL)->values()->all();

    $form = [
        'items'   => $details,
        'minimum' => (int) old('re_registration_minimum_payment', $terms->re_registration_minimum_payment),
        'sources' => $sources,
        'max'     => $maxDetails,
        'impact'  => $impact,
        // Pembanding untuk peringatan sebelum simpan: nilai di database, bukan isian yang baru ditolak.
        'saved'   => [
            'fee'     => (int) $terms->registration_fee,
            'total'   => (int) $terms->re_registration_fee,
            'minimum' => (int) $terms->re_registration_minimum_payment,
        ],
    ];
@endphp

<div class="max-w-2xl">
    <div class="flex items-center gap-3 mb-6">
        <a href="{{ $listUrl }}" aria-label="Kembali ke daftar biaya" class="w-10 h-10 flex items-center justify-center rounded-lg bg-neutral-100 hover:bg-neutral-200 text-neutral-600 transition-colors shrink-0 decoration-none">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
        </a>
        <div class="min-w-0">
            <h1 class="text-xl font-bold text-neutral-900 tracking-tight">{{ $program->name }}</h1>
            <p class="text-sm text-neutral-500">{{ $campus->name }} &middot; {{ $period->name }}</p>
        </div>
    </div>

    @if($readOnly)
        <div class="mb-6 p-4 rounded-lg border border-warning-200 bg-warning-50 text-sm text-neutral-700">
            Periode ini diarsipkan sehingga biaya dan kuotanya hanya baca. Buka kembali periodenya bila perlu mengubah.
        </div>
    @endif

    {{-- form biasa di dalam x-card: @js tidak diproses di dalam atribut komponen Blade --}}
    <x-card class="p-4 md:p-8">
        <form action="{{ route('admin.periods.pricing.update', ['id' => $period->id, 'programId' => $program->id]) }}" method="POST"
              id="pricing-form" x-data="pricingForm(@js($form))" @submit="guard($event)">
            @csrf
            @method('PUT')
            <input type="hidden" name="campus_id" value="{{ $campus->id }}">

            <fieldset @disabled($readOnly) class="space-y-6 border-0 p-0 m-0 min-w-0">
                <section aria-labelledby="section-intake">
                    <h2 id="section-intake" class="text-sm font-semibold text-neutral-900 mb-3">Penerimaan</h2>
                    <div class="space-y-5 md:p-6 md:bg-neutral-50 md:rounded-lg md:border md:border-neutral-200">
                        <div>
                            <input type="hidden" name="is_offered" value="0">
                            <x-toggle name="is_offered" value="1" :checked="(bool) old('is_offered', $terms->offeredAt($campus))" label="Ditawarkan pada periode ini" />
                            @unless($program->is_active)
                                <p class="mt-1 text-xs text-warning-700">Prodi ini nonaktif, jadi belum tampil ke calon pendaftar walau ditawarkan.</p>
                            @endunless
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <x-input-label for="quota" value="Kuota" required="true" />
                                <x-text-input type="number" min="0" id="quota" name="quota" :value="old('quota', $terms->quota)" required :error="$errors->has('quota')" aria-describedby="quota-hint" />
                                <x-input-error :messages="$errors->get('quota')" />
                                <p id="quota-hint" class="mt-1.5 text-xs text-neutral-500">Isi 0 untuk tanpa batas. Pendaftar saat ini: {{ number_format($impact['billed'], 0, ',', '.') }}.</p>
                            </div>
                            <div>
                                <x-input-label for="registration_fee" value="Biaya pendaftaran (Rp)" required="true" />
                                <x-money-input id="registration_fee" name="registration_fee" :value="old('registration_fee', $terms->registration_fee)" required :error="$errors->has('registration_fee')" />
                                <x-input-error :messages="$errors->get('registration_fee')" />
                            </div>
                        </div>
                    </div>
                </section>

                <section aria-labelledby="section-fee">
                    <h2 id="section-fee" class="text-sm font-semibold text-neutral-900 mb-3">Biaya daftar ulang</h2>
                    <div class="space-y-5 md:p-6 md:bg-neutral-50 md:rounded-lg md:border md:border-neutral-200">
                        @if(!$readOnly && $sources->isNotEmpty())
                            <div>
                                <x-input-label for="copy_details" value="Salin rincian dari prodi lain" />
                                <x-select-menu id="copy_details" x-model="copyFrom"
                                               :options="['' => 'Pilih prodi'] + $sources->mapWithKeys(fn ($source) => [$source['id'] => $source['name'] . ' (Rp ' . number_format(collect($source['items'])->sum('amount'), 0, ',', '.') . ')'])->all()" />
                            </div>
                        @endif

                        <div>
                            <div class="space-y-2">
                                <template x-for="(item, index) in items" :key="index">
                                    <div class="fee-row">
                                        <x-text-input type="text" x-model="item.name" name="fee_names[]" maxlength="255" aria-label="Nama rincian" placeholder="Contoh: Dana Pengembangan Pendidikan" class="fee-row-name bg-white" />
                                        <input type="text" inputmode="numeric" autocomplete="off" name="fee_amounts[]" aria-label="Nominal rincian (Rp)" placeholder="0"
                                               :value="rupiah(item.amount)" @input="item.amount = moneyField($event.target)"
                                               class="h-11 w-full border rounded-md px-3.5 text-right text-base md:text-sm text-neutral-900 placeholder-neutral-400 bg-white outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 transition-colors border-neutral-300 disabled:opacity-50 disabled:bg-neutral-50">
                                        @unless($readOnly)
                                            <button type="button" @click="remove(index)" :aria-label="'Hapus rincian ' + (item.name || index + 1)"
                                                    class="fee-row-remove text-error bg-transparent border-none cursor-pointer">
                                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                                            </button>
                                        @endunless
                                    </div>
                                </template>
                                <p x-show="items.length === 0" x-cloak class="py-3 text-sm text-neutral-500">Belum ada rincian biaya.</p>
                            </div>

                            <div aria-live="polite">
                                <div x-show="undo" x-cloak class="mt-3 flex items-center justify-between gap-3 rounded-md border border-neutral-200 bg-white pl-3.5 pr-1 py-1">
                                    <span class="min-w-0 truncate text-sm text-neutral-700" x-text="undo?.label"></span>
                                    <x-button color="neutral" variant="ghost" size="sm" x-on:click="restore()">Urungkan</x-button>
                                </div>
                            </div>

                            <x-input-error :messages="$detailErrors" />

                            <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                                @unless($readOnly)
                                    <x-button color="neutral" variant="outline" size="sm" x-on:click="add()" x-show="items.length < max">Tambah rincian</x-button>
                                    <span x-show="items.length >= max" x-cloak class="text-xs text-neutral-500">Maksimal {{ $maxDetails }} komponen.</span>
                                @endunless
                                <div class="ml-auto text-sm font-bold text-neutral-900">Total Rp <span x-text="rupiah(total)"></span></div>
                            </div>
                        </div>

                        <div class="pt-5 border-t border-neutral-200" @input="minimum = Number($event.target.value.replace(/\D/g, ''))">
                            <x-input-label for="re_registration_minimum_payment" value="Minimal DP (Rp)" required="true" />
                            <x-money-input id="re_registration_minimum_payment" name="re_registration_minimum_payment" :value="old('re_registration_minimum_payment', $terms->re_registration_minimum_payment)" required :error="$errors->has('re_registration_minimum_payment')" aria-describedby="minimum-hint" />
                            <x-input-error :messages="$errors->get('re_registration_minimum_payment')" />
                            <p id="minimum-hint" class="mt-1.5 text-xs" :class="minimum > total && total > 0 ? 'text-warning-700' : 'text-neutral-500'" x-text="minimumHint"></p>
                        </div>
                    </div>
                </section>

                <section aria-labelledby="section-reward">
                    <h2 id="section-reward" class="text-sm font-semibold text-neutral-900 mb-3">Komisi affiliate</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 md:p-6 md:bg-neutral-50 md:rounded-lg md:border md:border-neutral-200">
                        <div>
                            <x-input-label for="referral_reward_amount" value="Komisi pendaftaran (Rp)" required="true" />
                            <x-money-input id="referral_reward_amount" name="referral_reward_amount" :value="old('referral_reward_amount', $terms->referral_reward_amount)" required :error="$errors->has('referral_reward_amount')" />
                            <x-input-error :messages="$errors->get('referral_reward_amount')" />
                        </div>
                        <div>
                            <x-input-label for="re_registration_reward_amount" value="Komisi daftar ulang (Rp)" required="true" />
                            <x-money-input id="re_registration_reward_amount" name="re_registration_reward_amount" :value="old('re_registration_reward_amount', $terms->re_registration_reward_amount)" required :error="$errors->has('re_registration_reward_amount')" />
                            <x-input-error :messages="$errors->get('re_registration_reward_amount')" />
                        </div>
                    </div>
                </section>
            </fieldset>

            @unless($readOnly)
                @if($impact['billed'] > 0)
                    <p class="mt-8 text-sm text-neutral-600">Biaya di sini juga dipakai {{ number_format($impact['billed'], 0, ',', '.') }} pendaftar yang sudah ada. Bila biayanya berubah, tagihan mereka ikut berubah.</p>
                @endif
                <div class="flex justify-end gap-3 pt-6 mt-6 border-t border-neutral-200">
                    <x-button :href="$listUrl" color="neutral" variant="ghost">Batal</x-button>
                    <x-button type="submit" x-bind:disabled="submitting">Simpan perubahan</x-button>
                </div>
            @endunless
        </form>
    </x-card>
</div>

<script>
    window.pricingForm = function (config) {
        const number = (value) => Number(String(value ?? '').replace(/\D/g, ''));

        return {
            items: config.items,
            minimum: config.minimum,
            max: config.max,
            copyFrom: '',
            undo: null,
            submitting: false,
            confirmed: false,

            init() {
                this.$watch('copyFrom', (id) => {
                    const source = config.sources.find((program) => String(program.id) === String(id));
                    if (!source) return;
                    const before = this.items;
                    this.items = source.items.map((item) => ({ ...item }));
                    this.undo = { label: 'Rincian diganti dari ' + source.name + '.', run: () => { this.items = before; } };
                    this.$nextTick(() => { this.copyFrom = ''; });
                });
            },
            get total() { return this.items.reduce((sum, item) => sum + number(item.amount), 0); },
            get minimumHint() {
                if (this.total === 0) return 'Pembayaran pertama paling sedikit sebesar ini.';
                if (this.minimum > this.total) return 'Melebihi total biaya, jadi pendaftar tidak bisa menyelesaikan daftar ulang. Turunkan minimal DP.';
                if (this.minimum === this.total) return 'Sama dengan total, jadi pendaftar harus langsung melunasi.';
                return Math.round(this.minimum / this.total * 100) + '% dari total. Sisanya bisa dicicil.';
            },
            add() {
                this.items.push({ name: '', amount: '' });
                this.$nextTick(() => [...this.$root.querySelectorAll('.fee-row-name')].pop()?.focus());
            },
            remove(index) {
                const [item] = this.items.splice(index, 1);
                this.undo = item.name === '' && number(item.amount) === 0 ? null : {
                    label: (item.name || 'Rincian') + ' dihapus.',
                    run: () => { this.items.splice(Math.min(index, this.items.length), 0, item); },
                };
            },
            restore() {
                this.undo?.run();
                this.undo = null;
            },
            // Biaya dibaca langsung oleh tagihan pendaftar, jadi beri tahu admin siapa yang terdampak sebelum menyimpan.
            affected(form) {
                const { impact, saved } = config;
                const lines = [];

                if (impact.billed > 0 && (this.total !== saved.total || this.minimum !== saved.minimum)) {
                    lines.push(`• ${impact.billed} pendaftar (biaya daftar ulang)`);
                }
                if (impact.unpaid > 0 && number(new FormData(form).get('registration_fee')) !== saved.fee) {
                    lines.push(`• ${impact.unpaid} pendaftar belum bayar (biaya pendaftaran)`);
                }

                return lines;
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
