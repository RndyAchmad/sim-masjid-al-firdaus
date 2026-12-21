<x-layouts.admin>
    <x-slot name="title">Detail Pencatatan Zakat</x-slot>
    <x-slot name="backUrl">{{ route('admin.zakat.index', $registration->hijri_year ? ['hijri_year' => $registration->hijri_year] : []) }}</x-slot>

    @php
        $transactions = $registration->transactions;
        $totalPeople = $transactions->count();
        $totalFitrahKg = (float) $transactions->sum('fitrah_rice_kg');
        $totalFitrahRp = (int) $transactions->sum('fitrah_cash_amount');
        $totalMalRp = (int) $transactions->sum('mal_cash_amount');
        $totalFidyahDays = (int) $transactions->sum('fidyah_days');
        $totalFidyahRp = (int) $transactions->sum('fidyah_cash_amount');
        $totalInfaqRp = (int) $transactions->sum('infaq_cash_amount');
        $totalCashRp = $totalFitrahRp + $totalMalRp + $totalFidyahRp + $totalInfaqRp;
        $proofImageUrl = $registration->proof_image
            ? \Illuminate\Support\Facades\Storage::disk('public')->url($registration->proof_image)
            : null;
    @endphp

    <div class="space-y-6">
        {{-- Header & Tombol Aksi --}}
        <div
            class="flex flex-col justify-between gap-4 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm sm:flex-row sm:items-center">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <p class="text-xs font-semibold uppercase tracking-wider text-[#c49c4d]">Informasi Pendaftaran</p>
                    @if ($registration->hijri_year)
                        <span class="inline-flex rounded-lg bg-[#c49c4d]/15 px-2.5 py-0.5 text-xs font-semibold text-[#9c7832]">
                            {{ $registration->hijri_year }} H
                        </span>
                    @endif
                </div>
                <h2 class="mt-1 text-xl font-bold text-gray-900">{{ $registration->head_of_family }}</h2>
                <p class="mt-1 text-xs text-gray-500">
                    Tanggal Penerimaan: <span class="font-semibold text-gray-700">{{ $registration->received_date->translatedFormat('d M Y') }}</span>
                    @if ($registration->address)
                        <span class="mx-1.5">•</span>
                        Alamat: <span class="font-semibold text-gray-700">{{ $registration->address }}</span>
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('admin.zakat.edit', $registration->id) }}"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-[#c49c4d] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#a8833e]">
                    Edit Data
                </a>

                <form action="{{ route('admin.zakat.destroy', $registration->id) }}" method="POST"
                    data-confirm-title="Hapus data zakat?"
                    data-confirm="Data pendaftaran atas nama {{ $registration->head_of_family }} beserta seluruh rinciannya akan dihapus.">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-sm font-semibold text-red-600 transition hover:bg-red-600 hover:text-white">
                        Hapus
                    </button>
                </form>
            </div>
        </div>

        {{-- Ringkasan Pendaftaran --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-medium text-gray-500">Fitrah (Beras)</p>
                <p class="mt-2 text-xl font-bold text-gray-900">
                    {{ number_format($totalFitrahKg, 2, ',', '.') }} <span class="text-xs font-normal text-gray-500">Kg</span>
                </p>
                <p class="mt-1 text-xs text-gray-400">{{ $totalPeople }} jiwa</p>
            </div>
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-medium text-gray-500">Fitrah (Uang)</p>
                <p class="mt-2 text-xl font-bold text-emerald-700">
                    Rp {{ number_format($totalFitrahRp, 0, ',', '.') }}
                </p>
            </div>
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-medium text-gray-500">Zakat Maal (Harta)</p>
                <p class="mt-2 text-xl font-bold text-[#c49c4d]">
                    Rp {{ number_format($totalMalRp, 0, ',', '.') }}
                </p>
            </div>
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-medium text-gray-500">Fidyah</p>
                <p class="mt-2 text-xl font-bold text-blue-700">
                    Rp {{ number_format($totalFidyahRp, 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-gray-400">{{ $totalFidyahDays }} hari</p>
            </div>
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-medium text-gray-500">Infaq / Lainnya</p>
                <p class="mt-2 text-xl font-bold text-gray-900">
                    Rp {{ number_format($totalInfaqRp, 0, ',', '.') }}
                </p>
            </div>
        </div>

        {{-- Tabel Rincian Per Jiwa / Per Orang --}}
        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-100 p-6">
                <h3 class="text-base font-bold text-gray-900">Rincian Per Jiwa / Per Orang</h3>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[950px] text-left text-sm text-gray-600">
                    <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="w-12 px-4 py-3 text-center">#</th>
                            <th class="px-4 py-3">Nama</th>
                            <th class="px-4 py-3">Fitrah (Beras)</th>
                            <th class="px-4 py-3">Fitrah (Uang)</th>
                            <th class="px-4 py-3">Zakat Maal (Harta)</th>
                            <th class="px-4 py-3">Fidyah</th>
                            <th class="px-4 py-3">Infaq</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($transactions as $index => $trx)
                            <tr class="hover:bg-gray-50/60">
                                <td class="px-4 py-3.5 text-center font-medium text-gray-500">{{ $index + 1 }}</td>
                                <td class="px-4 py-3.5 font-semibold text-gray-900">{{ $trx->person_name }}</td>
                                <td class="px-4 py-3.5 font-semibold text-emerald-700">
                                    {{ number_format((float) $trx->fitrah_rice_kg, 2, ',', '.') }} Kg
                                </td>
                                <td class="px-4 py-3.5 font-medium text-emerald-700">
                                    Rp {{ number_format((int) ($trx->fitrah_cash_amount ?? 0), 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="font-semibold text-[#c49c4d]">
                                        Rp {{ number_format((int) $trx->mal_cash_amount, 0, ',', '.') }}
                                    </p>
                                    @if ($trx->mal_type)
                                        <p class="text-[11px] text-gray-500">
                                            {{ $trx->mal_type }}
                                            @if ($trx->mal_asset_amount > 0)
                                                (Harta: Rp {{ number_format((int) $trx->mal_asset_amount, 0, ',', '.') }})
                                            @endif
                                        </p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="font-medium text-blue-700">
                                        Rp {{ number_format((int) ($trx->fidyah_cash_amount ?? 0), 0, ',', '.') }}
                                    </p>
                                    @if ($trx->fidyah_days > 0)
                                        <p class="text-[11px] text-gray-500">{{ $trx->fidyah_days }} hari</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 font-medium text-gray-900">
                                    Rp {{ number_format((int) $trx->infaq_cash_amount, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-sm text-gray-400">
                                    Tidak ada rincian transaksi pada pendaftaran ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="border-t border-gray-200 bg-[#c49c4d]/10 text-sm font-bold text-gray-900">
                        <tr>
                            <td colspan="2" class="px-4 py-3.5">Total ({{ $totalPeople }} orang)</td>
                            <td class="px-4 py-3.5 text-emerald-700">{{ number_format($totalFitrahKg, 2, ',', '.') }} Kg</td>
                            <td class="px-4 py-3.5 text-emerald-700">Rp {{ number_format($totalFitrahRp, 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5 text-[#c49c4d]">Rp {{ number_format($totalMalRp, 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5 text-blue-700">Rp {{ number_format($totalFidyahRp, 0, ',', '.') }} ({{ $totalFidyahDays }} hr)</td>
                            <td class="px-4 py-3.5">Rp {{ number_format($totalInfaqRp, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- Bukti Gambar --}}
            <div class="border-t border-gray-100 p-6">
                <h3 class="text-sm font-bold text-gray-900">Bukti Gambar</h3>
                @if ($proofImageUrl)
                    <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-start">
                        <a href="{{ $proofImageUrl }}" target="_blank" rel="noopener noreferrer"
                            class="group block overflow-hidden rounded-xl border border-gray-200 bg-gray-50 sm:w-80">
                            <img src="{{ $proofImageUrl }}" alt="Bukti Zakat {{ $registration->head_of_family }}"
                                class="h-56 w-full object-cover transition duration-200 group-hover:scale-[1.02]">
                        </a>
                        <div class="text-xs text-gray-500">
                            <p class="font-medium text-gray-700">Foto bukti penerimaan zakat / infaq</p>
                            <p class="mt-1">Klik gambar untuk melihat ukuran penuh di tab baru.</p>
                        </div>
                    </div>
                @else
                    <p class="mt-1.5 text-xs text-gray-400">Tidak ada bukti gambar yang diunggah.</p>
                @endif
            </div>

            <div class="flex flex-col justify-between gap-3 border-t border-gray-100 p-6 sm:flex-row sm:items-center">
                <p class="text-xs text-gray-500">
                    Total Semua Uang (Fitrah Uang + Maal + Fidyah + Infaq):
                    <span class="font-bold text-gray-900">Rp {{ number_format($totalCashRp, 0, ',', '.') }}</span>
                </p>
                <a href="{{ route('admin.zakat.index', $registration->hijri_year ? ['hijri_year' => $registration->hijri_year] : []) }}"
                    class="inline-flex items-center justify-center rounded-xl border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Kembali ke Daftar
                </a>
            </div>
        </div>
    </div>
</x-layouts.admin>