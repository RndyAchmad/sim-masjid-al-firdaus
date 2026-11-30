<x-layouts.admin>
    <x-slot name="title">Edit Pencatatan Zakat</x-slot>
    <x-slot name="backUrl">{{ route('admin.zakat.index', $registration->hijri_year ? ['hijri_year' => $registration->hijri_year] : []) }}</x-slot>

    @php
        $defaultHijriYear = (string) ($registration->hijri_year ?: ($latestHijriYear ?? '1448'));
        $yearOptions = collect($availableHijriYears ?? [])
            ->prepend($defaultHijriYear)
            ->map(fn ($y) => (string) $y)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        $existingRows = $registration->transactions
            ->map(function ($trx) {
                return [
                    'nama' => $trx->person_name,
                    'fitrah_kg' => (float) $trx->fitrah_rice_kg,
                    'mal_rp' => (int) $trx->mal_cash_amount,
                    'infaq_rp' => (int) $trx->infaq_cash_amount,
                ];
            })
            ->values()
            ->all();

        $initialRows = old('items', !empty($existingRows) ? $existingRows : [
            ['nama' => '', 'fitrah_kg' => 2.5, 'mal_rp' => 0, 'infaq_rp' => 0],
        ]);

        $existingProofUrl = $registration->proof_image
            ? \Illuminate\Support\Facades\Storage::disk('public')->url($registration->proof_image)
            : null;
    @endphp

    <form action="{{ route('admin.zakat.update', $registration->id) }}" method="POST" enctype="multipart/form-data"
        data-confirm-title="Simpan perubahan zakat?"
        data-confirm="Pastikan nama jiwa/orang, beras fitrah (Kg), zakat mal (Rp), dan infaq (Rp) sudah sesuai."
        data-confirm-color="#c49c4d" data-confirm-icon="question" data-confirm-text="Ya, Perbarui"
        x-data="{
            kepalaKeluarga: @js(old('kepala_keluarga', $registration->head_of_family)),
            rows: @js($initialRows),
            previewUrl: null,
            fileName: '',
            addRow() {
                this.rows.push({ nama: '', fitrah_kg: 2.5, mal_rp: 0, infaq_rp: 0 });
            },
            removeRow(index) {
                if (this.rows.length > 1) {
                    this.rows.splice(index, 1);
                }
            },
            handleFileChange(event) {
                const file = event.target.files[0];
                if (!file) {
                    this.previewUrl = null;
                    this.fileName = '';
                    return;
                }
                this.fileName = file.name;
                this.previewUrl = URL.createObjectURL(file);
            },
            clearFile() {
                this.previewUrl = null;
                this.fileName = '';
                if (this.$refs.buktiInput) {
                    this.$refs.buktiInput.value = '';
                }
            },
            get totalFitrahKg() {
                return this.rows.reduce((sum, r) => sum + (parseFloat(r.fitrah_kg) || 0), 0).toFixed(2);
            },
            get totalMal() {
                return this.rows.reduce((sum, r) => sum + (parseFloat(r.mal_rp) || 0), 0);
            },
            get totalInfaq() {
                return this.rows.reduce((sum, r) => sum + (parseFloat(r.infaq_rp) || 0), 0);
            },
            formatRupiah(val) {
                return 'Rp ' + (Number(val) || 0).toLocaleString('id-ID');
            }
        }" class="space-y-6">
        @csrf
        @method('PUT')

        @if ($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                <p class="font-semibold">Periksa kembali isian form:</p>
                <ul class="mt-1.5 list-inside list-disc space-y-1 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Identitas Keluarga, Tanggal & Tahun Hijriah --}}
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-700">Kepala Keluarga / Pendaftar</label>
                    <input type="text" name="kepala_keluarga" x-model="kepalaKeluarga" required
                        placeholder="Contoh: Bapak Ahmad Fauzi"
                        class="mt-1.5 w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm focus:border-[#c49c4d] focus:outline-none focus:ring-2 focus:ring-[#c49c4d]/20">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700">Alamat</label>
                    <input type="text" name="alamat" value="{{ old('alamat', $registration->address) }}"
                        placeholder="Contoh: P-37 / RT 26"
                        class="mt-1.5 w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm focus:border-[#c49c4d] focus:outline-none focus:ring-2 focus:ring-[#c49c4d]/20">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700">Tanggal</label>
                    <input type="date" name="tanggal"
                        value="{{ old('tanggal', $registration->received_date->format('Y-m-d')) }}" required
                        class="mt-1.5 w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm focus:border-[#c49c4d] focus:outline-none focus:ring-2 focus:ring-[#c49c4d]/20">
                </div>
                <div>
                    <label for="edit_hijri_year" class="block text-xs font-semibold text-gray-700">Tahun Hijriah</label>
                    <input id="edit_hijri_year" type="text" list="edit-hijri-year-options" name="hijri_year"
                        value="{{ old('hijri_year', $defaultHijriYear) }}" required
                        inputmode="numeric" pattern="[0-9]{4}" maxlength="4"
                        placeholder="Contoh: {{ $defaultHijriYear }}"
                        class="mt-1.5 w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm font-semibold text-gray-900 focus:border-[#c49c4d] focus:outline-none focus:ring-2 focus:ring-[#c49c4d]/20">
                    <datalist id="edit-hijri-year-options">
                        @foreach ($yearOptions as $yr)
                            <option value="{{ $yr }}"></option>
                        @endforeach
                    </datalist>
                    <p class="mt-1 text-[11px] text-gray-400">Ketik tahun baru (4 angka) atau pilih dari daftar.</p>
                </div>
            </div>
        </div>

        {{-- Tabel Utama: Nama (Lebar) | Zakat Fitrah (Kg) | Mal (Rp) | Infaq (Rp) --}}
        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="flex flex-col justify-between gap-3 border-b border-gray-100 p-6 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-base font-bold text-gray-900">Rincian Per Jiwa / Per Orang</h2>
                    <p class="mt-0.5 text-xs text-gray-500">Zakat fitrah khusus beras (minimal <span class="font-semibold text-gray-700">2.5 Kg</span> per jiwa), sedangkan zakat mal dan infaq dalam rupiah (Rp).</p>
                </div>
                <button type="button" @click="addRow()"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-[#c49c4d] bg-[#c49c4d]/10 px-3.5 py-2 text-xs font-semibold text-[#c49c4d] transition hover:bg-[#c49c4d] hover:text-white">
                    + Tambah Baris
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-195 table-fixed text-left text-sm text-gray-600">
                    <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="w-auto px-4 py-3">Nama</th>
                            <th class="w-36 px-4 py-3">Zakat Fitrah (Kg)</th>
                            <th class="w-44 px-4 py-3">Mal (Rp)</th>
                            <th class="w-44 px-4 py-3">Infaq (Rp)</th>
                            <th class="w-14 px-4 py-3 text-right"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <template x-for="(row, index) in rows" :key="index">
                            <tr class="hover:bg-gray-50/60">
                                <td class="px-4 py-3">
                                    <input type="text" :name="'items[' + index + '][nama]'" x-model="row.nama" required
                                        placeholder="Nama lengkap"
                                        class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm focus:border-[#c49c4d] focus:outline-none focus:ring-2 focus:ring-[#c49c4d]/20">
                                </td>
                                <td class="px-4 py-3">
                                    <input type="number" step="0.1" min="2.5" :name="'items[' + index + '][fitrah_kg]'"
                                        x-model="row.fitrah_kg"
                                        class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm focus:border-[#c49c4d] focus:outline-none focus:ring-2 focus:ring-[#c49c4d]/20">
                                </td>
                                <td class="px-4 py-3">
                                    <input type="number" min="0" step="1000" :name="'items[' + index + '][mal_rp]'"
                                        x-model="row.mal_rp"
                                        class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm focus:border-[#c49c4d] focus:outline-none focus:ring-2 focus:ring-[#c49c4d]/20">
                                </td>
                                <td class="px-4 py-3">
                                    <input type="number" min="0" step="1000" :name="'items[' + index + '][infaq_rp]'"
                                        x-model="row.infaq_rp"
                                        class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm focus:border-[#c49c4d] focus:outline-none focus:ring-2 focus:ring-[#c49c4d]/20">
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button type="button" @click="removeRow(index)" :disabled="rows.length === 1"
                                        :class="rows.length === 1 ? 'opacity-40 cursor-not-allowed' : 'text-red-500 hover:bg-red-50'"
                                        title="Hapus baris"
                                        class="inline-flex rounded-xl border border-gray-200 bg-white p-2 text-gray-500 transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                    <tfoot class="border-t border-gray-200 bg-[#c49c4d]/10 text-sm font-bold text-gray-900">
                        <tr>
                            <td class="px-4 py-3">Total (<span x-text="rows.length"></span> orang)</td>
                            <td class="px-4 py-3 text-[#c49c4d]"><span x-text="totalFitrahKg"></span> Kg</td>
                            <td class="px-4 py-3 text-[#c49c4d]" x-text="formatRupiah(totalMal)"></td>
                            <td class="px-4 py-3" x-text="formatRupiah(totalInfaq)"></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- Bukti Gambar --}}
            <div class="border-t border-gray-100 p-6">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Bukti Gambar</h3>
                        <p class="mt-0.5 text-xs text-gray-500">
                            Opsional. Unggah gambar baru untuk mengganti bukti saat ini (JPG, JPEG, PNG, WEBP — maks. 4 MB).
                        </p>
                    </div>
                    <button type="button" x-show="previewUrl" x-cloak @click="clearFile()"
                        class="inline-flex items-center gap-1 rounded-xl border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-100">
                        Batalkan Gambar Baru
                    </button>
                </div>

                <div class="mt-4">
                    <input type="file" name="bukti_gambar" accept="image/jpeg,image/png,image/webp"
                        x-ref="buktiInput" @change="handleFileChange($event)"
                        class="block w-full text-xs text-gray-600 file:mr-4 file:rounded-xl file:border-0 file:bg-[#c49c4d]/15 file:px-4 file:py-2.5 file:text-xs file:font-semibold file:text-[#9c7832] hover:file:bg-[#c49c4d]/25">
                </div>

                <div class="mt-4 flex flex-wrap gap-4">
                    @if ($existingProofUrl)
                        <div class="flex flex-col gap-2 rounded-xl border border-gray-200 bg-gray-50 p-3 sm:w-72">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Bukti Saat Ini</p>
                            <a href="{{ $existingProofUrl }}" target="_blank" rel="noopener noreferrer">
                                <img src="{{ $existingProofUrl }}" alt="Bukti Saat Ini" class="h-44 w-full rounded-lg object-cover">
                            </a>
                        </div>
                    @endif

                    <template x-if="previewUrl">
                        <div class="flex flex-col gap-2 rounded-xl border border-[#c49c4d]/40 bg-[#c49c4d]/5 p-3 sm:w-72">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#9c7832]">Preview Gambar Baru</p>
                            <img :src="previewUrl" alt="Preview Bukti Baru" class="h-44 w-full rounded-lg object-cover">
                            <p class="truncate text-xs font-medium text-gray-600" x-text="fileName"></p>
                        </div>
                    </template>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-gray-100 p-6">
                <a href="{{ route('admin.zakat.index', $registration->hijri_year ? ['hijri_year' => $registration->hijri_year] : []) }}"
                    class="rounded-xl border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Batal
                </a>
                <button type="submit"
                    class="rounded-xl bg-[#c49c4d] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#a8833e]">
                    Simpan Perubahan
                </button>
            </div>
        </div>
    </form>
</x-layouts.admin>
