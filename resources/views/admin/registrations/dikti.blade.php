@extends('layouts.admin')
@section('title', 'Data Dikti ' . $registration->full_name . ' — Admin PMB YPIB')
@section('page-title', 'Data Dikti')

@section('content')
@php
    use App\Support\Dikti;

    $missing = Dikti::missing($registration);
@endphp

<div class="max-w-4xl">
    <div class="flex items-center gap-3 mb-6">
        <a href="{{ route('admin.registrations.show', $registration->id) }}" aria-label="Kembali ke detail pendaftar"
           class="w-10 h-10 flex items-center justify-center rounded-lg bg-neutral-100 hover:bg-neutral-200 text-neutral-600 transition-colors shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
        </a>
        <div class="min-w-0">
            <h1 class="text-xl font-bold text-neutral-900 tracking-tight">Data Dikti</h1>
            <p class="text-sm text-neutral-500">{{ $registration->full_name }}. Simpan per bagian.</p>
        </div>
    </div>

    @if($missing)
        <x-card class="p-4 md:p-6 mb-4">
            <div class="text-sm font-medium text-neutral-900">Belum lengkap untuk Neo Feeder</div>
            <p class="mt-1 text-sm text-neutral-600">{{ implode(', ', $missing) }}.</p>
            <p class="mt-1 text-xs text-neutral-500">NIM diisi di Edit Data, kode prodi di Program Studi, tanggal masuk dan semester di Periode.</p>
        </x-card>
    @endif

    <div class="space-y-4">
        @foreach(Dikti::sections() as $sectionKey => $section)
            <x-card class="p-4 md:p-6">
                <form method="POST" action="{{ route('admin.registrations.dikti.update', [$registration->id, $sectionKey]) }}">
                    @csrf
                    <h2 class="text-sm font-semibold text-neutral-900 mb-4">{{ $section['title'] }}</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        @foreach($section['fields'] as $key => $field)
                            @php $value = old($key, Dikti::value($registration, $key)); @endphp
                            <div>
                                <x-input-label :for="$key" :value="$field['label']" :required="!empty($field['required'])" />
                                @if($field['type'] === 'select' && $key !== 'nationality')
                                    <x-select-menu :id="$key" :name="$key" :options="['' => 'Belum diisi'] + $field['options']" :value="$value" :error="$errors->has($key)" />
                                @elseif($field['type'] === 'date')
                                    <x-text-input type="date" :id="$key" :name="$key" :value="$value" :error="$errors->has($key)" />
                                @else
                                    <x-text-input type="text" :id="$key" :name="$key" :value="$value" :maxlength="$field['max'] ?? 3"
                                                  :inputmode="$field['type'] === 'digits' ? 'numeric' : 'text'" :error="$errors->has($key)" />
                                @endif
                                @if($key === 'nationality')
                                    <p class="mt-1.5 text-xs text-neutral-500">Kode negara dua huruf dari data referensi Neo Feeder. Indonesia = ID. WNA berarti kodenya belum diisi.</p>
                                @elseif($key === 'district_code')
                                    <p class="mt-1.5 text-xs text-neutral-500">Bila kosong, diekspor sebagai 000000.</p>
                                @endif
                                <x-input-error :messages="$errors->get($key)" />
                            </div>
                        @endforeach
                    </div>
                    <div class="flex justify-end pt-5">
                        <x-button type="submit" color="neutral" variant="outline">Simpan {{ lcfirst(\Illuminate\Support\Str::before($section['title'], ' (')) }}</x-button>
                    </div>
                </form>
            </x-card>
        @endforeach
    </div>
</div>
@endsection
