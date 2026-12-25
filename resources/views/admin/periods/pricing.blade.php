@extends('layouts.admin')
@section('title', 'Biaya & Kuota — Admin PMB YPIB')
@section('page-title', 'Biaya & Kuota')

@section('content')

@php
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

<div x-data="{ copying: @js($errors->has('source_period_id')) }">
    <div class="mb-6 flex flex-col md:flex-row md:items-start justify-between gap-4">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('admin.periods.index') }}" aria-label="Kembali ke daftar periode" class="w-10 h-10 flex items-center justify-center rounded-lg bg-neutral-100 hover:bg-neutral-200 text-neutral-600 transition-colors shrink-0 decoration-none">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <div class="min-w-0">
                <h1 class="text-xl font-bold text-neutral-900 tracking-tight">Biaya &amp; Kuota</h1>
                <p class="text-sm text-neutral-500">
                    {{ $period->name }} &middot; {{ $period->open_date->isoFormat('D MMM Y') }} &ndash; {{ $period->close_date->isoFormat('D MMM Y') }} &middot; {{ $period->phaseLabel() }}
                </p>
            </div>
        </div>
        @unless($readOnly)
            <x-button color="neutral" variant="outline" class="shrink-0" x-on:click="copying = !copying" x-bind:aria-expanded="copying.toString()" aria-controls="copy-panel">
                Salin dari periode lain
            </x-button>
        @endunless
    </div>

    @if($readOnly)
        <div class="mb-6 p-4 rounded-lg border border-warning-200 bg-warning-50 text-sm text-neutral-700">
            Periode ini diarsipkan sehingga biaya dan kuotanya hanya baca. Buka kembali periodenya bila perlu mengubah.
        </div>
    @else
        <div id="copy-panel" x-show="copying" x-cloak class="mb-6 bg-white p-4 rounded-lg border border-neutral-200">
            <form action="{{ route('admin.periods.pricing.copy', ['id' => $period->id, 'campus' => $campus->id]) }}" method="POST"
                  class="flex flex-col md:flex-row gap-3 md:items-end"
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
                <x-button type="submit" color="neutral" variant="outline">Salin nilai</x-button>
            </form>
        </div>
    @endif
</div>

{{-- Pilih kampus: biaya, kuota, dan komisi diatur terpisah per kampus. Bukan <nav>: nav[aria-label] dipakai gaya pagination. --}}
<div class="mb-6 flex gap-6 border-b border-neutral-200" role="group" aria-label="Kampus">
    @foreach($campuses as $option)
        <a href="{{ route('admin.periods.pricing', ['id' => $period->id, 'campus' => $option->id]) }}"
           @if($option->id === $campus->id) aria-current="page" @endif
           class="decoration-none -mb-px py-3 text-sm font-semibold border-b-2 transition-colors {{ $option->id === $campus->id ? 'border-primary-600 text-primary-700' : 'border-transparent text-neutral-500 hover:text-neutral-700' }}">
            {{ $option->name }}@unless($option->is_active) (nonaktif)@endunless
        </a>
    @endforeach
</div>

<livewire:admin.period-pricing-list :period-id="$period->id" :campus-id="$campus->id" />

@endsection
