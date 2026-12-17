@extends('layouts.admin')
@php $isEdit = $period->exists; @endphp
@section('title', ($isEdit ? 'Edit Periode PMB' : 'Tambah Periode PMB') . ' — Admin PMB YPIB')
@section('page-title', $isEdit ? 'Edit Periode PMB' : 'Tambah Periode PMB')

@section('content')

<div class="max-w-4xl">
    <div class="flex items-center gap-3 mb-6">
        <a href="{{ route('admin.periods.index') }}" class="w-10 h-10 flex items-center justify-center rounded-lg bg-neutral-100 hover:bg-neutral-200 text-neutral-600 transition-colors shrink-0 decoration-none">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
        </a>
        <div>
            <h1 class="text-xl font-bold text-neutral-900 tracking-tight">{{ $isEdit ? 'Edit Periode PMB' : 'Tambah Periode PMB' }}</h1>
            <p class="text-sm text-neutral-400">
                @if($isEdit)
                    Status: <strong>{{ $period->phaseLabel() }}</strong>.
                @else
                    Periode baru berstatus draft. Tayangkan dari daftar periode setelah data lengkap.
                @endif
            </p>
        </div>
    </div>

    <x-card class="p-4 md:p-8">
        <form action="{{ $isEdit ? route('admin.periods.update', $period->id) : route('admin.periods.store') }}"
              method="POST" enctype="multipart/form-data" x-data="{ submitting: false }" @submit="submitting = true">
            @csrf
            @if($isEdit) @method('PUT') @endif

            <div class="mb-8">
                <label class="block text-sm font-semibold text-neutral-900 mb-3">Informasi Periode</label>
                <div class="md:p-6 md:bg-neutral-50 md:rounded-lg md:border md:border-neutral-200 space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <x-input-label for="name" value="Nama Periode" required="true" />
                            <x-text-input type="text" id="name" name="name" :value="old('name', $period->name)" required :error="$errors->has('name')" />
                            <x-input-error :messages="$errors->get('name')" />
                        </div>
                        <div>
                            <x-input-label for="year" value="Tahun Angkatan" required="true" />
                            <x-text-input type="number" id="year" name="year" :value="old('year', $period->year)" required
                                          :disabled="$isEdit && ($period->registrations_count ?? 0) > 0" :error="$errors->has('year')" />
                            @if($isEdit && ($period->registrations_count ?? 0) > 0)
                                <input type="hidden" name="year" value="{{ $period->year }}">
                                <p class="mt-1.5 text-xs text-neutral-400">Terkunci karena sudah ada pendaftar (dipakai pada nomor pendaftaran dan NIM).</p>
                            @endif
                            <x-input-error :messages="$errors->get('year')" />
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <x-input-label for="open_date" value="Tanggal Buka Pendaftaran" required="true" />
                            <x-text-input type="date" id="open_date" name="open_date"
                                          :value="old('open_date', optional($period->open_date)->format('Y-m-d'))" required :error="$errors->has('open_date')" />
                            <x-input-error :messages="$errors->get('open_date')" />
                        </div>
                        <div>
                            <x-input-label for="close_date" value="Tanggal Tutup Pendaftaran" required="true" />
                            <x-text-input type="date" id="close_date" name="close_date"
                                          :value="old('close_date', optional($period->close_date)->format('Y-m-d'))" required :error="$errors->has('close_date')" />
                            <x-input-error :messages="$errors->get('close_date')" />
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <x-input-label for="payment_grace_days" value="Masa Bayar Setelah Tutup (hari)" required="true" />
                            <x-text-input type="number" min="0" max="30" id="payment_grace_days" name="payment_grace_days"
                                          :value="old('payment_grace_days', $period->payment_grace_days)" required :error="$errors->has('payment_grace_days')" />
                            <p class="mt-1.5 text-xs text-neutral-400">Pendaftar yang mendaftar sampai tanggal tutup masih boleh mengunggah bukti bayar selama hari ini.</p>
                            <x-input-error :messages="$errors->get('payment_grace_days')" />
                        </div>
                        <div>
                            <x-input-label for="re_registration_deadline" value="Tenggat Daftar Ulang" />
                            <x-text-input type="date" id="re_registration_deadline" name="re_registration_deadline"
                                          :value="old('re_registration_deadline', optional($period->re_registration_deadline)->format('Y-m-d'))"
                                          :error="$errors->has('re_registration_deadline')" />
                            <p class="mt-1.5 text-xs text-neutral-400">Wajib diisi sebelum periode ditayangkan.</p>
                            <x-input-error :messages="$errors->get('re_registration_deadline')" />
                        </div>
                    </div>
                </div>
            </div>

            <div class="mb-8">
                <label class="block text-sm font-semibold text-neutral-900 mb-3">Data untuk Neo Feeder</label>
                <div class="md:p-6 md:bg-neutral-50 md:rounded-lg md:border md:border-neutral-200 space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <x-input-label for="study_start_date" value="Tanggal Masuk Kuliah" />
                            <x-text-input type="date" id="study_start_date" name="study_start_date"
                                          :value="old('study_start_date', optional($period->study_start_date)->format('Y-m-d'))" :error="$errors->has('study_start_date')" />
                            <x-input-error :messages="$errors->get('study_start_date')" />
                        </div>
                        <div>
                            <x-input-label for="start_semester" value="Mulai Semester" />
                            <x-text-input type="text" inputmode="numeric" maxlength="5" id="start_semester" name="start_semester"
                                          :value="old('start_semester', $period->start_semester)" placeholder="Cth: 20271" :error="$errors->has('start_semester')" />
                            <p class="mt-1.5 text-xs text-neutral-500">Tahun diikuti 1 (ganjil), 2 (genap), atau 3 (pendek).</p>
                            <x-input-error :messages="$errors->get('start_semester')" />
                        </div>
                    </div>
                </div>
            </div>

            <div class="mb-8">
                <label class="block text-sm font-semibold text-neutral-900 mb-3">Tanda Tangan Surat Kelulusan</label>
                <div class="md:p-6 md:bg-neutral-50 md:rounded-lg md:border md:border-neutral-200 space-y-5"
                     x-data="{ preview: @js($period->chairSignaturePreview()) }">
                    <div>
                        <x-input-label for="chair_name" value="Nama Ketua PMB" />
                        <x-text-input type="text" id="chair_name" name="chair_name" maxlength="150"
                                      :value="old('chair_name', $period->chair_name)" placeholder="Cth: Dr. Ujang Permana, M.Si." :error="$errors->has('chair_name')" />
                        <p class="mt-1.5 text-xs text-neutral-500">Dicetak di bawah tanda tangan. Kosongkan bila nama sudah ada di dalam gambar.</p>
                        <x-input-error :messages="$errors->get('chair_name')" />
                    </div>
                    <div>
                        <x-input-label for="chair_signature" value="Stempel dan Tanda Tangan (satu gambar)" />
                        <div x-show="preview" x-cloak class="mb-3 inline-block rounded-md border border-neutral-200 bg-white p-3">
                            <img x-bind:src="preview" alt="Pratinjau stempel dan tanda tangan" class="h-28 w-auto max-w-full object-contain">
                        </div>
                        <x-file-input id="chair_signature" name="chair_signature" accept="image/png" :error="$errors->has('chair_signature')"
                                      x-on:change="if ($event.target.files[0]) preview = URL.createObjectURL($event.target.files[0])" />
                        <p class="mt-1.5 text-xs text-neutral-500">PNG transparan, maksimal 2 MB. Potong mepet ke gambarnya agar tidak tampil kecil.</p>
                        <x-input-error :messages="$errors->get('chair_signature')" />
                        @if($period->chair_signature_path)
                            <x-checkbox name="remove_chair_signature" value="1" label="Hapus gambar tersimpan" />
                        @elseif($period->chairSignatureFile())
                            <p class="mt-1.5 text-xs text-warning-700">Periode ini masih memakai gambar bawaan. Unggah gambar baru bila ketuanya berbeda.</p>
                        @elseif($period->exists)
                            <p class="mt-1.5 text-xs text-warning-700">Gambar belum diunggah. Surat kelulusan dicetak tanpa stempel dan tanda tangan.</p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="mb-8">
                <label class="block text-sm font-semibold text-neutral-900 mb-3">Rekening Pembayaran Kampus</label>
                <div class="md:p-6 md:bg-neutral-50 md:rounded-lg md:border md:border-neutral-200 space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <x-input-label for="university_bank_name" value="Nama Bank" />
                            <x-text-input type="text" id="university_bank_name" name="university_bank_name"
                                          :value="old('university_bank_name', $period->university_bank_name)" placeholder="Cth: BRI, BCA, BNI"
                                          :error="$errors->has('university_bank_name')" />
                            <x-input-error :messages="$errors->get('university_bank_name')" />
                        </div>
                        <div>
                            <x-input-label for="university_bank_account" value="Nomor Rekening" />
                            <x-text-input type="text" id="university_bank_account" name="university_bank_account" class="font-mono"
                                          :value="old('university_bank_account', $period->university_bank_account)" placeholder="Cth: 1234567890"
                                          :error="$errors->has('university_bank_account')" />
                            <x-input-error :messages="$errors->get('university_bank_account')" />
                        </div>
                    </div>
                    <div>
                        <x-input-label for="university_bank_account_name" value="Atas Nama (Pemilik Rekening)" />
                        <x-text-input type="text" id="university_bank_account_name" name="university_bank_account_name"
                                      :value="old('university_bank_account_name', $period->university_bank_account_name)" placeholder="Cth: YPIB Majalengka"
                                      :error="$errors->has('university_bank_account_name')" />
                        <x-input-error :messages="$errors->get('university_bank_account_name')" />
                    </div>
                </div>
            </div>

            <div class="mb-8">
                <label class="block text-sm font-semibold text-neutral-900 mb-3">Kontak WhatsApp Admin</label>
                <div class="md:p-6 md:bg-neutral-50 md:rounded-lg md:border md:border-neutral-200">
                    <x-input-label for="admin_whatsapp" value="Nomor WhatsApp" />
                    <x-text-input type="text" id="admin_whatsapp" name="admin_whatsapp" class="font-mono md:w-1/2"
                                  :value="old('admin_whatsapp', $period->admin_whatsapp)" placeholder="Cth: 081234567890"
                                  oninput="this.value = this.value.replace(/[^0-9]/g, '')" :error="$errors->has('admin_whatsapp')" />
                    <x-input-error :messages="$errors->get('admin_whatsapp')" />
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-6 border-t border-neutral-200">
                <a href="{{ route('admin.periods.index') }}" class="decoration-none">
                    <x-button color="neutral" variant="ghost">Batal</x-button>
                </a>
                <x-button type="submit" color="primary" ::disabled="submitting">Simpan Periode</x-button>
            </div>
        </form>
    </x-card>
</div>

@endsection
