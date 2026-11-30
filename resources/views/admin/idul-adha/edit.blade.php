<x-layouts.admin>
    <x-slot name="title">Edit Idul Adha — {{ $qurban->person_name }}</x-slot>
    <x-slot name="backUrl">{{ route('admin.idul-adha.index') }}</x-slot>

    @php
        $hijriYear = (string) ($qurban->hijri_year ?? '1448');

        $currentAnimalType = $qurban->animal_type instanceof \App\Enums\AnimalType
            ? $qurban->animal_type->value
            : ($qurban->animal_type ?? '');

        $currentProcurementType = $qurban->procurement_type instanceof \App\Enums\ProcurementType
            ? $qurban->procurement_type->value
            : ($qurban->procurement_type ?? \App\Enums\ProcurementType::Masjid->value);

        $initialAnimalType = old('animal_type', $currentAnimalType);
        $initialProcurementType = old('procurement_type', $currentProcurementType);
        $initialAgreedAmount = old('agreed_amount', (int) ($qurban->agreed_amount ?? 0));
        $initialSlaughterCareFee = old('slaughter_care_fee', (int) ($qurban->slaughter_care_fee ?? 0));

        $proofPath = $qurban->proof_image;
        $proofExists = $proofPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($proofPath);
        $existingProofUrl = $proofExists ? \Illuminate\Support\Facades\Storage::disk('public')->url($proofPath) : null;
    @endphp

    <div class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Edit Data Idul Adha</h2>
                <p class="text-sm text-gray-500">
                    Perbarui data orang, rincian qurban sapi atau kambing, maupun infaq.
                </p>
            </div>
            @if ($qurban->hijri_year)
                <span class="inline-flex w-fit items-center rounded-lg bg-[#c49c4d]/15 px-3 py-1.5 text-xs font-semibold text-[#9c7832]">
                    Periode {{ $hijriYear }} H
                </span>
            @endif
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 shadow-xs">
                <p class="font-semibold">Periksa kembali isian form:</p>
                <ul class="mt-1.5 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.idul-adha.update', $qurban->id) }}" method="POST" enctype="multipart/form-data"
            x-data="idulAdhaEditForm({
                animalType: @js($initialAnimalType),
                procurementType: @js($initialProcurementType),
                agreedAmount: @js($initialAgreedAmount),
                slaughterCareFee: @js($initialSlaughterCareFee)
            })"
            class="space-y-6">
            @csrf
            @method('PUT')
            <input type="hidden" name="hijri_year" value="{{ old('hijri_year', $hijriYear) }}">

            {{-- 1. Data Orang --}}
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm space-y-4">
                <h3 class="text-base font-bold text-gray-900">Data Orang</h3>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="received_date" class="block text-xs font-semibold text-gray-700">
                            Tanggal Terima <span class="text-red-500">*</span>
                        </label>
                        <input id="received_date" type="date" name="received_date"
                            value="{{ old('received_date', $qurban->received_date?->toDateString() ?? now()->toDateString()) }}" required
                            class="mt-1.5 w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 shadow-xs focus:border-[#c49c4d] focus:outline-none focus:ring-1 focus:ring-[#c49c4d]">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="person_name" class="block text-xs font-semibold text-gray-700">
                            Nama Lengkap <span class="text-red-500">*</span>
                        </label>
                        <input id="person_name" type="text" name="person_name"
                            value="{{ old('person_name', $qurban->person_name) }}" required
                            placeholder="Nama orang / pengqurban / penyumbang infaq"
                            class="mt-1.5 w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 shadow-xs focus:border-[#c49c4d] focus:outline-none focus:ring-1 focus:ring-[#c49c4d]">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="phone" class="block text-xs font-semibold text-gray-700">
                            No. HP / WA (Opsional)
                        </label>
                        <input id="phone" type="text" name="phone"
                            value="{{ old('phone', $qurban->phone) }}"
                            placeholder="08xxxxxxxxxx"
                            class="mt-1.5 w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 shadow-xs focus:border-[#c49c4d] focus:outline-none focus:ring-1 focus:ring-[#c49c4d]">
                    </div>

                    <div>
                        <label for="address" class="block text-xs font-semibold text-gray-700">
                            Alamat (Opsional)
                        </label>
                        <input id="address" type="text" name="address"
                            value="{{ old('address', $qurban->address) }}"
                            placeholder="Contoh: Blok A / RT 02"
                            class="mt-1.5 w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 shadow-xs focus:border-[#c49c4d] focus:outline-none focus:ring-1 focus:ring-[#c49c4d]">
                    </div>
                </div>
            </div>

            {{-- 2. Qurban & Infaq --}}
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm space-y-4">
                <div>
                    <h3 class="text-base font-bold text-gray-900">Qurban &amp; Infaq</h3>
                    <p class="text-xs text-gray-500">
                        Kosongkan jenis hewan jika hanya mencatat infaq. Untuk qurban lewat masjid, nominal kesepakatan sudah termasuk uang sembelih &amp; pemeliharaan; untuk pengadaan sendiri, isi uang penyembelihan &amp; pemeliharaan.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="animal_type" class="block text-xs font-semibold text-gray-700">
                            Jenis Hewan Qurban
                        </label>
                        <select id="animal_type" name="animal_type" x-model="animalType"
                            @change="if (!animalType) { agreedAmount = 0; slaughterCareFee = 0; }"
                            class="mt-1.5 w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-gray-900 shadow-xs focus:border-[#c49c4d] focus:outline-none focus:ring-1 focus:ring-[#c49c4d]">
                            <option value="">— Tanpa Qurban (Hanya Infaq) —</option>
                            @foreach (\App\Enums\AnimalType::cases() as $animal)
                                <option value="{{ $animal->value }}">{{ $animal->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="animalType !== ''">
                        <label for="procurement_type" class="block text-xs font-semibold text-gray-700">
                            Jenis Pengadaan
                        </label>
                        <select id="procurement_type" name="procurement_type" x-model="procurementType"
                            class="mt-1.5 w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 shadow-xs focus:border-[#c49c4d] focus:outline-none focus:ring-1 focus:ring-[#c49c4d]">
                            @foreach (\App\Enums\ProcurementType::cases() as $proc)
                                <option value="{{ $proc->value }}">{{ $proc->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="infaq_amount" class="block text-xs font-semibold text-gray-700">
                            Infaq Idul Adha (Rp)
                        </label>
                        <input id="infaq_amount" type="number" min="0" step="1000" name="infaq_amount"
                            value="{{ old('infaq_amount', (int) ($qurban->infaq_amount ?? 0)) }}"
                            class="mt-1.5 w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 shadow-xs focus:border-[#c49c4d] focus:outline-none focus:ring-1 focus:ring-[#c49c4d]">
                    </div>
                </div>

                <div x-show="animalType !== ''" class="grid grid-cols-1 gap-4 sm:grid-cols-2 pt-1">
                    <div x-show="procurementType === '{{ \App\Enums\ProcurementType::Masjid->value }}'">
                        <label for="agreed_amount" class="block text-xs font-semibold text-gray-700">
                            Nominal Kesepakatan (Rp)
                            <span class="font-normal text-gray-400">— sudah termasuk uang sembelih &amp; pemeliharaan</span>
                        </label>
                        <input id="agreed_amount" type="number" min="0" step="1000" name="agreed_amount"
                            x-model="agreedAmount"
                            class="mt-1.5 w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 shadow-xs focus:border-[#c49c4d] focus:outline-none focus:ring-1 focus:ring-[#c49c4d]">
                    </div>

                    <div x-show="procurementType === '{{ \App\Enums\ProcurementType::SelfProcured->value }}'">
                        <label for="slaughter_care_fee" class="block text-xs font-semibold text-gray-700">
                            Uang Penyembelihan &amp; Pemeliharaan (Rp)
                        </label>
                        <input id="slaughter_care_fee" type="number" min="0" step="1000" name="slaughter_care_fee"
                            x-model="slaughterCareFee"
                            class="mt-1.5 w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 shadow-xs focus:border-[#c49c4d] focus:outline-none focus:ring-1 focus:ring-[#c49c4d]">
                    </div>
                </div>

                <div>
                    <label for="notes" class="block text-xs font-semibold text-gray-700">
                        Catatan (Opsional)
                    </label>
                    <textarea id="notes" name="notes" rows="2"
                        placeholder="Catatan tambahan bila diperlukan..."
                        class="mt-1.5 w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 shadow-xs focus:border-[#c49c4d] focus:outline-none focus:ring-1 focus:ring-[#c49c4d]">{{ old('notes', $qurban->notes) }}</textarea>
                </div>
            </div>

            {{-- 3. Bukti Gambar --}}
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm space-y-4"
                x-data="{
                    previewUrl: null,
                    fileName: '',
                    handleProofChange(event) {
                        const file = event.target.files[0];
                        if (!file) {
                            this.clearProof();
                            return;
                        }
                        if (this.previewUrl) {
                            URL.revokeObjectURL(this.previewUrl);
                        }
                        this.fileName = file.name;
                        this.previewUrl = URL.createObjectURL(file);
                    },
                    clearProof() {
                        if (this.previewUrl) {
                            URL.revokeObjectURL(this.previewUrl);
                        }
                        this.previewUrl = null;
                        this.fileName = '';
                        if (this.$refs.proofImageInput) {
                            this.$refs.proofImageInput.value = '';
                        }
                    }
                }">
                <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-start">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Bukti Gambar (Opsional)</h3>
                        <p class="text-xs text-gray-500">
                            Unggah gambar baru untuk mengganti bukti yang ada (JPG, JPEG, PNG, WEBP — maks. 4 MB). Kosongkan bila tidak ingin mengubah.
                        </p>
                    </div>
                    <button type="button" x-show="previewUrl" x-cloak @click="clearProof()"
                        class="inline-flex w-fit items-center gap-1 rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-100">
                        Batalkan Gambar Baru
                    </button>
                </div>

                @if ($existingProofUrl)
                    <div class="space-y-1.5">
                        <p class="text-xs font-semibold text-gray-600">Bukti Gambar Saat Ini:</p>
                        <div class="flex flex-col gap-2 rounded-xl border border-gray-200 bg-gray-50 p-3 sm:w-80">
                            <a href="{{ $existingProofUrl }}" target="_blank" rel="noopener noreferrer" class="block">
                                <img src="{{ $existingProofUrl }}" alt="Bukti Gambar Saat Ini — {{ $qurban->person_name }}"
                                    class="h-48 w-full rounded-lg object-cover">
                            </a>
                            <a href="{{ $existingProofUrl }}" target="_blank" rel="noopener noreferrer"
                                class="text-xs font-medium text-[#9c7832] hover:underline">
                                Lihat ukuran penuh
                            </a>
                        </div>
                    </div>
                @endif

                <div>
                    <label for="proof_image" class="sr-only">Bukti Gambar</label>
                    <input id="proof_image" type="file" name="proof_image"
                        accept="image/jpeg,image/png,image/webp"
                        x-ref="proofImageInput" @change="handleProofChange($event)"
                        class="block w-full text-xs text-gray-600 file:mr-4 file:rounded-xl file:border-0 file:bg-[#c49c4d]/15 file:px-4 file:py-2.5 file:text-xs file:font-semibold file:text-[#9c7832] hover:file:bg-[#c49c4d]/25">
                </div>

                <template x-if="previewUrl">
                    <div class="space-y-1.5">
                        <p class="text-xs font-semibold text-gray-600">Preview Gambar Baru:</p>
                        <div class="flex flex-col gap-2 rounded-xl border border-amber-200 bg-amber-50/40 p-3 sm:w-80">
                            <img :src="previewUrl" alt="Preview Bukti Baru" class="h-48 w-full rounded-lg object-cover">
                            <p class="truncate text-xs font-medium text-gray-600" x-text="fileName"></p>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Tombol Aksi --}}
            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('admin.idul-adha.index', ['hijri_year' => $hijriYear]) }}"
                    class="rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50">
                    Batal
                </a>
                <button type="submit"
                    class="rounded-xl bg-[#c49c4d] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#b08a3e]">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>

    @if (session('error'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Memperbarui',
                        text: @json(session('error')),
                        confirmButtonColor: '#c49c4d'
                    });
                }
            });
        </script>
    @endif

    <script>
        function idulAdhaEditForm(initial) {
            return {
                animalType: initial.animalType ?? '',
                procurementType: initial.procurementType ?? '{{ \App\Enums\ProcurementType::Masjid->value }}',
                agreedAmount: initial.agreedAmount ?? 0,
                slaughterCareFee: initial.slaughterCareFee ?? 0
            };
        }
    </script>
</x-layouts.admin>
