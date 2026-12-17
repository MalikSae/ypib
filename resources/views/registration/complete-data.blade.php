@extends('layouts.landing')
@section('title', 'Lengkapi Data — PMB YPIB Majalengka')

@section('content')
@php
    use App\Support\Dikti;

    $missing = Dikti::studentMissing($registration);
    [$filled, $total] = Dikti::progress($registration);
    $sections = Dikti::sections();
    $inputClass = 'mt-1 block w-full min-h-11 border-neutral-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 text-base sm:text-sm disabled:bg-neutral-50 disabled:text-neutral-500';

    // Buka bagian yang gagal disimpan; selain itu bagian pertama yang isian wajibnya belum lengkap.
    $openSection = collect($sections)->search(fn ($s) => $errors->hasAny(array_keys($s['fields'])))
        ?: (collect($sections)->search(fn ($s) => array_intersect_key($missing, $s['fields']) !== []) ?: '');
@endphp
<section class="py-16 bg-[#F1F4F7] min-h-[calc(100vh-64px)]">
<div class="pub-container">
<div class="max-w-3xl mx-auto">

    <div class="mb-6">
        <a href="{{ route('registration.status') }}" class="inline-flex items-center gap-2 text-sm font-medium text-neutral-500 hover:text-primary-600 transition-colors">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
            Kembali ke Status Pendaftaran
        </a>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-xl font-semibold text-neutral-900 mb-1">Lengkapi Data</h1>
            <p class="text-sm text-neutral-500">Data ini dipakai kampus untuk pelaporan ke Dikti. Boleh diisi bertahap, simpan per bagian.</p>
        </div>
    </div>

    <div class="pub-card mb-6">
        <div class="text-sm font-medium text-neutral-900">{{ $filled }} dari {{ $total }} isian wajib terisi</div>
        <div class="mt-3 h-2 rounded-full bg-neutral-200 overflow-hidden" role="progressbar" aria-label="Isian wajib terisi" aria-valuemin="0" aria-valuemax="{{ $total }}" aria-valuenow="{{ $filled }}">
            <div class="h-full rounded-full bg-primary-600" style="width: {{ round($filled / $total * 100) }}%"></div>
        </div>
        @if($missing)
            <p class="mt-3 text-sm text-neutral-500">Belum terisi: {{ implode(', ', $missing) }}.</p>
        @endif
    </div>

    @if($denied)
        <div class="pub-flash-warning"><div>{{ $denied }}</div></div>
    @endif
    @if(session('success'))
        <div class="pub-flash-success" role="status">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="pub-flash-error" role="alert">{{ $sections[$openSection]['title'] ?? 'Data' }} belum tersimpan. {{ $errors->first() }}</div>
    @endif
    @if(session('error'))
        <div class="pub-flash-error" role="alert">{{ session('error') }}</div>
    @endif

    <div class="space-y-4" x-data="{ open: @js($openSection) }">
        @foreach($sections as $sectionKey => $section)
            @php $sectionMissing = count(array_intersect_key($missing, $section['fields'])); @endphp
            <div class="bg-white border border-neutral-200 rounded-xl">
                <button type="button" class="w-full min-h-11 px-6 py-4 flex items-center justify-between gap-3 text-left rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                        x-on:click="open = open === '{{ $sectionKey }}' ? '' : '{{ $sectionKey }}'"
                        x-bind:aria-expanded="(open === '{{ $sectionKey }}').toString()" aria-controls="bagian-{{ $sectionKey }}">
                    <span class="text-sm font-semibold text-neutral-900">{{ $section['title'] }}</span>
                    <span class="flex items-center gap-3 flex-shrink-0">
                        @if($sectionMissing)
                            <span class="text-xs text-warning-700 whitespace-nowrap">{{ $sectionMissing }} wajib belum diisi</span>
                        @endif
                        <svg class="w-4 h-4 text-neutral-400 transition-transform motion-reduce:transition-none" x-bind:class="open === '{{ $sectionKey }}' && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                    </span>
                </button>

                <form id="bagian-{{ $sectionKey }}" x-show="open === '{{ $sectionKey }}'" x-cloak method="POST"
                      action="{{ route('registration.complete-data.update', ['section' => $sectionKey] + request()->only('periode')) }}"
                      class="px-6 pb-6 pt-5 border-t border-neutral-200">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach($section['fields'] as $key => $field)
                            @continue(!empty($field['admin']))
                            @php $value = old($key, Dikti::studentValue($registration, $key)); @endphp
                            <div>
                                <label for="{{ $key }}" class="block text-sm font-medium text-neutral-700">
                                    {{ $field['label'] }}@if(!empty($field['required'])) <span class="text-error-600">*</span>@endif
                                </label>
                                @if($field['type'] === 'select')
                                    <select id="{{ $key }}" name="{{ $key }}" class="{{ $inputClass }}" @disabled($denied)>
                                        <option value="">Pilih</option>
                                        @foreach($field['options'] as $optionValue => $optionLabel)
                                            <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input id="{{ $key }}" name="{{ $key }}" value="{{ $value }}" class="{{ $inputClass }}" @disabled($denied)
                                           type="{{ $field['type'] === 'date' ? 'date' : 'text' }}"
                                           @if($field['type'] === 'digits') inputmode="numeric" @endif
                                           @isset($field['max']) maxlength="{{ $field['max'] }}" @endisset>
                                @endif
                                @error($key) <p class="text-error-600 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                    </div>
                    @unless($denied)
                        <div class="mt-5 flex justify-end">
                            <button type="submit" class="btn-primary w-full sm:w-auto justify-center">Simpan {{ lcfirst(\Illuminate\Support\Str::before($section['title'], ' (')) }}</button>
                        </div>
                    @endunless
                </form>
            </div>
        @endforeach
    </div>

</div>
</div>
</section>
@endsection
