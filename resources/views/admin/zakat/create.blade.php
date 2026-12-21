<x-layouts.admin>
    <x-slot name="title">Catat Zakat</x-slot>
    <x-slot name="backUrl">{{ route('admin.zakat.index') }}</x-slot>

    @php
        $defaultHijriYear =$latestHijriYear ?? '1448';
        $yearOptions = collect($availableHijriYears ?? [])
            ->prepend($defaultHijriYear)
            ->map(fn ($y) => (string)$y)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        $nameSuggestions = collect($previousNames ?? [])
            ->map(fn ($n) => trim((string)$n))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $headSuggestions = collect($previousHeads ?? [])
            ->map(fn ($h) => [
                'name' => trim((string) data_get($h, 'name', '')),
                'address' => trim((string) data_get($h, 'address', '')),
                'members' => collect(data_get($h, 'members', []))
                    ->map(fn ($m) => trim((string) $m))
                    ->filter()
                    ->values()
                    ->all(),
            ])
            ->filter(fn ($h) =>$h['name'] !== '')
            ->values()
            ->all();

        $initialRows = old('items', [
            [
                'nama' => '',
                'fitrah_kg' => 2.5,
                'fitrah_rp' => 0,
                'mal_type' => '',
                'mal_asset_rp' => 0,
                'mal_rp' => 0,
                'fidyah_days' => 0,
                'fidyah_rp' => 0,
                'infaq_rp' => 0,
            ],
        ]);

        $malTypeOptions = [
            'Emas / Perak',
            'Penghasilan / Profesi',
            'Perdagangan / Usaha',
            'Tabungan / Deposito',
            'Pertanian / Peternakan',
            'Lainnya',
        ];
    @endphp

    <form action="{{ route('admin.zakat.store') }}" method="POST" enctype="multipart/form-data"
        data-confirm-title="Simpan data zakat?"
        data-confirm="Pastikan rincian Fitrah (Beras/Uang), Zakat Maal (Harta), Fidyah, dan Infaq sudah sesuai."
        data-confirm-color="#c49c4d"
        data-confirm-icon="question"
        data-confirm-text="Ya, Simpan"
        x-data="{
            kepalaKeluarga: @js(old('kepala_keluarga', '')),
            alamat: @js(old('alamat', '')),
            alamatManual: false,
            headOpen: false,
            headSuggestions: @js($headSuggestions),
            nameSuggestions: @js($nameSuggestions),
            rows: @js($initialRows),
            previewUrl: null,
            fileName: '',
            addRow() {
                this.rows.push({
                    nama: '',
                    fitrah_kg: 2.5,
                    fitrah_rp: 0,
                    mal_type: '',
                    mal_asset_rp: 0,
                    mal_rp: 0,
                    fidyah_days: 0,
                    fidyah_rp: 0,
                    infaq_rp: 0,
                });
            },
            removeRow(index) {
                if (this.rows.length > 1) {
                    this.rows.splice(index, 1);
                }
            },
            hitungMal(row) {
                const asset = parseFloat(row.mal_asset_rp) || 0;
                row.mal_rp = asset > 0 ? Math.round(asset * 0.025) : 0;
            },
            filteredHeads(query) {
                const q = (query || '').trim().toLowerCase();
                if (q.length < 3) return [];
                return this.headSuggestions
                    .filter(item => item.name.toLowerCase().includes(q))
                    .slice(0, 8);
            },
            selectHead(item) {
                this.kepalaKeluarga = item.name;
                this.alamat = item.address || '';
                this.alamatManual = false;

                if (Array.isArray(item.members) && item.members.length > 0) {
                    this.rows = item.members.map(nama => ({
                        nama: nama,
                        fitrah_kg: 2.5,
                        fitrah_rp: 0,
                        mal_type: '',
                        mal_asset_rp: 0,
                        mal_rp: 0,
                        fidyah_days: 0,
                        fidyah_rp: 0,
                        infaq_rp: 0,
                    }));
                }

                this.headOpen = false;
            },
            filteredNames(query) {
                const q = (query || '').trim().toLowerCase();
                if (q.length < 3) return [];
                return this.nameSuggestions
                    .filter(name => name.toLowerCase().includes(q))
                    .slice(0, 8);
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
                if (this.$refs.buktiInput) this.$refs.buktiInput.value = '';
            },
            get totalFitrahKg() {
                return this.rows.reduce((sum, r) => sum + (parseFloat(r.fitrah_kg) || 0), 0).toFixed(2);
            },
            get totalFitrahRp() {
                return this.rows.reduce((sum, r) => sum + (parseFloat(r.fitrah_rp) || 0), 0);
            },
            get totalMal() {
                return this.rows.reduce((sum, r) => sum + (parseFloat(r.mal_rp) || 0), 0);
            },
            get totalFidyahDays() {
                return this.rows.reduce((sum, r) => sum + (parseInt(r.fidyah_days) || 0), 0);
            },
            get totalFidyahRp() {
                return this.rows.reduce((sum, r) => sum + (parseFloat(r.fidyah_rp) || 0), 0);
            },
            get totalInfaq() {
                return this.rows.reduce((sum, r) => sum + (parseFloat(r.infaq_rp) || 0), 0);
            },
            get totalSemuaUang() {
                return this.totalFitrahRp + this.totalMal + this.totalFidyahRp + this.totalInfaq;
            },
            formatRupiah(val) {
                return 'Rp ' + (Number(val) || 0).toLocaleString('id-ID');
            }
        }"
        class="space-y-6">
        @csrf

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
                <div class="relative" @click.outside="headOpen = false">
                    <label class="block text-xs font-semibold text-gray-700">Kepala Keluarga / Pendaftar</label>
                    <input type="text" name="kepala_keluarga" x-model="kepalaKeluarga" required
                        autocomplete="off"
                        @input="headOpen = (kepalaKeluarga || '').trim().length >= 3"
                        @focus="headOpen = (kepalaKeluarga || '').trim().length >= 3"
                        placeholder="Contoh: Bapak Ahmad Fauzi"
                        class="mt-1.5 w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm focus:border-[#c49c4d] focus:outline-none focus:ring-2 focus:ring-[#c49c4d]/20">

                    <div x-show="headOpen && filteredHeads(kepalaKeluarga).length > 0" x-cloak
                        class="absolute left-0 right-0 top-full z-30 mt-1 max-h-48 overflow-y-auto rounded-xl border border-gray-200 bg-white py-1 shadow-lg">
                        <p class="px-3 py-1 text-[10px] font-semibold uppercase tracking-wider text-gray-400">
                            Riwayat Kepala Keluarga
                        </p>
                        <template x-for="headItem in filteredHeads(kepalaKeluarga)" :key="headItem.name">
                            <button type="button"
                                @mousedown.prevent="selectHead(headItem)"
                                class="flex w-full items-center justify-between gap-2 px-3.5 py-2 text-left text-xs transition hover:bg-[#c49c4d]/10 hover:text-[#9c7832]">
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-gray-800" x-text="headItem.name"></p>
                                    <p class="truncate text-[11px] text-gray-400">
                                        <span x-show="headItem.address" x-text="headItem.address"></span>
                                        <span x-show="headItem.address && headItem.members.length"> • </span>
                                        <span x-show="headItem.members.length" x-text="headItem.members.length + ' anggota'"></span>
                                    </p>
                                </div>
                                <span class="shrink-0 text-[10px] text-gray-400">Pilih</span>
                            </button>
                        </template>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700">Alamat</label>
                    <input type="text" name="alamat" x-model="alamat"
                        @input="alamatManual = true"
                        placeholder="Contoh: P-37 / RT 26"
                        class="mt-1.5 w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm focus:border-[#c49c4d] focus:outline-none focus:ring-2 focus:ring-[#c49c4d]/20">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700">Tanggal</label>
                    <input type="date" name="tanggal" value="{{ old('tanggal', date('Y-m-d')) }}" required
                        class="mt-1.5 w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm focus:border-[#c49c4d] focus:outline-none focus:ring-2 focus:ring-[#c49c4d]/20">
                </div>
                <div>
                    <label for="hijri_year" class="block text-xs font-semibold text-gray-700">Tahun Hijriah</label>
                    <input id="hijri_year" type="text" list="hijri-year-options" name="hijri_year"
                        value="{{ old('hijri_year', $defaultHijriYear) }}" required
                        inputmode="numeric" pattern="[0-9]{4}" maxlength="4"
                        placeholder="Contoh: {{ $defaultHijriYear }}"
                        class="mt-1.5 w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm font-semibold text-gray-900 focus:border-[#c49c4d] focus:outline-none focus:ring-2 focus:ring-[#c49c4d]/20">
                    <datalist id="hijri-year-options">
                        @foreach ($yearOptions as $yr)
                            <option value="{{ $yr }}"></option>
                        @endforeach
                    </datalist>
                </div>
            </div>
        </div>

        {{-- Rincian Per Jiwa / Per Orang (Card List) --}}
        <div class="rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="flex flex-col justify-between gap-3 border-b border-gray-100 p-6 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-base font-bold text-gray-900">Rincian Per Jiwa / Per Orang</h2>
                    <p class="mt-0.5 text-xs text-gray-500">
                        Isi sesuai kategori yang dibayarkan (Fitrah Beras atau Uang, Zakat Maal/Harta dengan hitung otomatis 2,5%, Fidyah, atau Infaq).
                    </p>
                </div>
                <button type="button" @click="addRow()"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-[#c49c4d] bg-[#c49c4d]/10 px-3.5 py-2 text-xs font-semibold text-[#c49c4d] transition hover:bg-[#c49c4d] hover:text-white">
                    + Tambah Orang
                </button>
            </div>

            <div class="divide-y divide-gray-200 p-4 sm:p-6 space-y-5">
                <template x-for="(row, index) in rows" :key="index">
                    <div x-data="{ suggestionOpen: false }" @click.outside="suggestionOpen = false"
                        class="rounded-2xl border border-gray-200 bg-gray-50/50 p-4 sm:p-5 space-y-4">

                        {{-- Baris Header Orang --}}
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="relative flex-1">
                                <label class="block text-xs font-semibold text-gray-700">
                                    Nama Orang #<span x-text="index + 1"></span>
                                </label>
                                <input type="text" :name="'items[' + index + '][nama]'" x-model="row.nama" required
                                    autocomplete="off"
                                    @input="suggestionOpen = (row.nama || '').trim().length >= 3"
                                    @focus="suggestionOpen = (row.nama || '').trim().length >= 3"
                                    placeholder="Nama lengkap (min. 3 huruf untuk saran)"
                                    class="mt-1 w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm focus:border-[#c49c4d] focus:outline-none focus:ring-2 focus:ring-[#c49c4d]/20">

                                <div x-show="suggestionOpen && filteredNames(row.nama).length > 0" x-cloak
                                    class="absolute left-0 right-0 top-full z-30 mt-1 max-h-48 overflow-y-auto rounded-xl border border-gray-200 bg-white py-1 shadow-lg">
                                    <p class="px-3 py-1 text-[10px] font-semibold uppercase tracking-wider text-gray-400">
                                        Riwayat Nama Sebelumnya
                                    </p>
                                    <template x-for="nameOption in filteredNames(row.nama)" :key="nameOption">
                                        <button type="button"
                                            @mousedown.prevent="row.nama = nameOption; suggestionOpen = false;"
                                            class="flex w-full items-center justify-between px-3.5 py-2 text-left text-xs font-medium text-gray-700 transition hover:bg-[#c49c4d]/10 hover:text-[#9c7832]">
                                            <span x-text="nameOption"></span>
                                            <span class="text-[10px] text-gray-400">Pilih</span>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            <button type="button" @click="removeRow(index)" :disabled="rows.length === 1"
                                :class="rows.length === 1 ? 'opacity-40 cursor-not-allowed' : 'text-red-600 hover:bg-red-50 border-red-200'"
                                class="mt-4 inline-flex items-center justify-center gap-1.5 self-start rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs font-semibold transition sm:self-end">
                                Hapus
                            </button>
                        </div>

                        {{-- Grid Kategori Zakat --}}
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            {{-- 1. Zakat Fitrah --}}
                            <div class="rounded-xl border border-emerald-200 bg-white p-3.5 space-y-3">
                                <p class="text-xs font-bold uppercase tracking-wide text-emerald-700">1. Zakat Fitrah</p>
                                <div>
                                    <label class="block text-[11px] font-medium text-gray-600">Beras (Kg)</label>
                                    <input type="number" step="0.1" min="0" :name="'items[' + index + '][fitrah_kg]'" x-model="row.fitrah_kg"
                                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-1.5 text-sm focus:border-[#c49c4d] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-gray-600">Atau Uang (Rp)</label>
                                    <input type="number" min="0" step="1000" :name="'items[' + index + '][fitrah_rp]'" x-model="row.fitrah_rp"
                                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-1.5 text-sm focus:border-[#c49c4d] focus:outline-none">
                                </div>
                            </div>

                            {{-- 2. Zakat Maal (Harta) --}}
                            <div class="rounded-xl border border-[#c49c4d]/40 bg-white p-3.5 space-y-3">
                                <p class="text-xs font-bold uppercase tracking-wide text-[#9c7832]">2. Zakat Maal (Harta)</p>
                                <div>
                                    <label class="block text-[11px] font-medium text-gray-600">Jenis Harta</label>
                                    <select :name="'items[' + index + '][mal_type]'" x-model="row.mal_type"
                                        class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm focus:border-[#c49c4d] focus:outline-none">
                                        <option value="">-- Pilih Jenis --</option>
                                        @foreach ($malTypeOptions as $type)
                                            <option value="{{ $type }}">{{ $type }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-gray-600">Total Harta (Rp) — otomatis 2,5%</label>
                                    <input type="number" min="0" step="10000" :name="'items[' + index + '][mal_asset_rp]'"
                                        x-model="row.mal_asset_rp" @input="hitungMal(row)"
                                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-1.5 text-sm focus:border-[#c49c4d] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-gray-600">Nominal Zakat Maal (Rp)</label>
                                    <input type="number" min="0" step="1000" :name="'items[' + index + '][mal_rp]'" x-model="row.mal_rp"
                                        class="mt-1 w-full rounded-lg border border-[#c49c4d] bg-amber-50/40 px-3 py-1.5 text-sm font-semibold text-gray-900 focus:border-[#c49c4d] focus:outline-none">
                                </div>
                            </div>

                            {{-- 3. Fidyah & Infaq --}}
                            <div class="rounded-xl border border-blue-200 bg-white p-3.5 space-y-3">
                                <p class="text-xs font-bold uppercase tracking-wide text-blue-700">3. Fidyah & Infaq</p>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[11px] font-medium text-gray-600">Fidyah (Hari)</label>
                                        <input type="number" min="0" :name="'items[' + index + '][fidyah_days]'" x-model="row.fidyah_days"
                                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-1.5 text-sm focus:border-[#c49c4d] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-medium text-gray-600">Nominal (Rp)</label>
                                        <input type="number" min="0" step="1000" :name="'items[' + index + '][fidyah_rp]'" x-model="row.fidyah_rp"
                                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-1.5 text-sm focus:border-[#c49c4d] focus:outline-none">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-gray-600">Infaq / Sedekah Lainnya (Rp)</label>
                                    <input type="number" min="0" step="1000" :name="'items[' + index + '][infaq_rp]'" x-model="row.infaq_rp"
                                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-1.5 text-sm focus:border-[#c49c4d] focus:outline-none">
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Ringkasan Total Otomatis --}}
            <div class="grid grid-cols-2 gap-3 border-t border-gray-200 bg-[#c49c4d]/10 p-5 sm:grid-cols-3 lg:grid-cols-6">
                <div>
                    <p class="text-[11px] font-medium text-gray-600">Total Orang</p>
                    <p class="text-sm font-bold text-gray-900"><span x-text="rows.length"></span> Jiwa</p>
                </div>
                <div>
                    <p class="text-[11px] font-medium text-gray-600">Fitrah Beras</p>
                    <p class="text-sm font-bold text-emerald-700"><span x-text="totalFitrahKg"></span> Kg</p>
                </div>
                <div>
                    <p class="text-[11px] font-medium text-gray-600">Fitrah Uang</p>
                    <p class="text-sm font-bold text-emerald-700" x-text="formatRupiah(totalFitrahRp)"></p>
                </div>
                <div>
                    <p class="text-[11px] font-medium text-gray-600">Zakat Maal</p>
                    <p class="text-sm font-bold text-[#9c7832]" x-text="formatRupiah(totalMal)"></p>
                </div>
                <div>
                    <p class="text-[11px] font-medium text-gray-600">Fidyah (<span x-text="totalFidyahDays"></span> hr)</p>
                    <p class="text-sm font-bold text-blue-700" x-text="formatRupiah(totalFidyahRp)"></p>
                </div>
                <div>
                    <p class="text-[11px] font-medium text-gray-600">Total Semua Uang</p>
                    <p class="text-sm font-bold text-gray-900" x-text="formatRupiah(totalSemuaUang)"></p>
                </div>
            </div>

            {{-- Bukti Pembayaran / Penyerahan (Gambar) --}}
            <div class="border-t border-gray-100 p-6">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Bukti Gambar</h3>
                        <p class="mt-0.5 text-xs text-gray-500">
                            Opsional. Unggah foto bukti serah terima beras/uang/transfer (JPG, JPEG, PNG, WEBP — maks. 4 MB).
                        </p>
                    </div>
                    <button type="button" x-show="previewUrl" x-cloak @click="clearFile()"
                        class="inline-flex items-center gap-1 rounded-xl border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-100">
                        Hapus Gambar
                    </button>
                </div>

                <div class="mt-4">
                    <input type="file" name="bukti_gambar" accept="image/jpeg,image/png,image/webp"
                        x-ref="buktiInput" @change="handleFileChange($event)"
                        class="block w-full text-xs text-gray-600 file:mr-4 file:rounded-xl file:border-0 file:bg-[#c49c4d]/15 file:px-4 file:py-2.5 file:text-xs file:font-semibold file:text-[#9c7832] hover:file:bg-[#c49c4d]/25">
                </div>

                <template x-if="previewUrl">
                    <div class="mt-4 flex flex-col gap-2 rounded-xl border border-gray-200 bg-gray-50 p-3 sm:w-80">
                        <img :src="previewUrl" alt="Preview Bukti Zakat" class="h-48 w-full rounded-lg object-cover">
                        <p class="truncate text-xs font-medium text-gray-600" x-text="fileName"></p>
                    </div>
                </template>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-gray-100 p-6">
                <a href="{{ route('admin.zakat.index') }}"
                    class="rounded-xl border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Batal
                </a>
                <button type="submit"
                    class="rounded-xl bg-[#c49c4d] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#a8833e]">
                    Simpan Data
                </button>
            </div>
        </div>
    </form>
</x-layouts.admin>