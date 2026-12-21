<x-layouts.admin>
    <x-slot name="title">Laporan Kas & Pembangunan Masjid</x-slot>

    <div class="space-y-8">

        {{-- HEADER --}}
        <section class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2 text-sm text-gray-500">
                    <span>Administrasi</span>
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 0 1 .02-1.06L10.94 10 7.23 6.29a.75.75 0 1 1 1.06-1.06l4.24 4.24a.75.75 0 0 1 0 1.06l-4.24 4.24a.75.75 0 0 1-1.08 0Z" clip-rule="evenodd"/>
                    </svg>
                    <span class="font-medium text-gray-700">Laporan Pembangunan</span>
                </div>

                <h1 class="mt-2 text-2xl font-bold tracking-tight text-gray-900">
                    Laporan Kas & Pembangunan
                </h1>

                <p class="mt-1 max-w-2xl text-sm leading-6 text-gray-500">
                    Ringkasan saldo kas pembangunan, arus kas bulanan, dan cetak laporan PDF.
                </p>
            </div>

            <a
                href="{{ route('admin.pembangunan.export-pdf', [
                    'bulan' => $bulan,
                    'search' => $search,
                    'jenis' => $jenis,
                    'proyek' => $proyekId,
                ]) }}"
                class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50"
            >
                <svg class="h-5 w-5 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                Export PDF
            </a>
        </section>

        {{-- RINGKASAN KAS --}}
        <section class="space-y-4">
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Sisa Saldo Kas Pembangunan (Semua Waktu)
                        </p>
                        <p class="mt-2 text-3xl font-bold tracking-tight {{ (float) $saldoKas < 0 ? 'text-rose-600' : 'text-gray-900' }}">
                            Rp {{ number_format((float) $saldoKas, 0, ',', '.') }}
                        </p>
                        <p class="mt-1.5 text-xs text-gray-500">
                            Akumulasi seluruh pemasukan dikurangi pengeluaran dari awal hingga saat ini (tidak dipengaruhi filter bulan).
                        </p>
                    </div>

                    <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-[#c49c4d]">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                        </svg>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-5 flex flex-col gap-3 border-b border-gray-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-base font-bold text-gray-900">
                            Arus Kas Periode {{ $namaBulan }}
                        </h2>
                        <p class="mt-0.5 text-xs text-gray-500">
                            Ubah bulan untuk melihat pemasukan, pengeluaran, dan selisih khusus pada bulan tersebut.
                        </p>
                    </div>

                    <form action="{{ route('admin.pembangunan.laporan') }}" method="GET" class="flex items-center gap-2">
                        <input type="hidden" name="search" value="{{ $search }}">
                        <input type="hidden" name="jenis" value="{{ $jenis }}">
                        <input type="hidden" name="proyek" value="{{ $proyekId }}">
                        <input
                            type="month"
                            name="bulan"
                            value="{{ $bulan }}"
                            onchange="this.form.submit()"
                            class="rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 focus:border-[#c49c4d] focus:outline-none focus:ring-1 focus:ring-[#c49c4d]"
                        >
                    </form>
                </div>

                @php
                    $selisihBulanIni = (float) $pemasukanBulanIni - (float) $pengeluaranBulanIni;
                @endphp

                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">
                            Pemasukan ({{ $namaBulan }})
                        </p>
                        <p class="mt-2 text-2xl font-bold text-emerald-700">
                            + Rp {{ number_format((float) $pemasukanBulanIni, 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-rose-200 bg-rose-50/50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-rose-700">
                            Pengeluaran ({{ $namaBulan }})
                        </p>
                        <p class="mt-2 text-2xl font-bold text-rose-700">
                            - Rp {{ number_format((float) $pengeluaranBulanIni, 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="rounded-xl border {{ $selisihBulanIni < 0 ? 'border-amber-200 bg-amber-50/60' : 'border-blue-200 bg-blue-50/50' }} p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide {{ $selisihBulanIni < 0 ? 'text-amber-800' : 'text-blue-700' }}">
                            Selisih ({{ $namaBulan }})
                        </p>
                        <p class="mt-2 text-2xl font-bold {{ $selisihBulanIni < 0 ? 'text-amber-800' : 'text-blue-700' }}">
                            {{ $selisihBulanIni >= 0 ? '+' : '-' }} Rp {{ number_format(abs($selisihBulanIni), 0, ',', '.') }}
                        </p>
                        <p class="mt-1 text-xs {{ $selisihBulanIni < 0 ? 'text-amber-700' : 'text-blue-600' }}">
                            {{ $selisihBulanIni < 0 ? 'Defisit bulan ini (ditutup dari saldo sebelumnya)' : 'Surplus bulan ini' }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        {{-- TABEL REKAP TRANSAKSI (READ-ONLY) --}}
        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="flex flex-col gap-3 border-b border-gray-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h2 class="text-base font-bold text-gray-900">
                        Rincian Transaksi ({{ $namaBulan }})
                    </h2>
                    <p class="mt-1 text-sm text-gray-500">
                        Daftar transaksi yang masuk dalam laporan periode ini.
                    </p>
                </div>

                <span class="inline-flex w-fit items-center rounded-full bg-gray-100 px-3 py-1.5 text-xs font-semibold text-gray-600">
                    {{ $transaksiPembangunan->total() }} transaksi
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead class="border-y border-gray-100 bg-gray-50">
                        <tr class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <th class="whitespace-nowrap px-5 py-4">Tanggal</th>
                            <th class="px-5 py-4">Proyek / Kategori</th>
                            <th class="px-5 py-4">Jenis</th>
                            <th class="px-5 py-4">Sumber Dana</th>
                            <th class="px-5 py-4">Peruntukan</th>
                            <th class="whitespace-nowrap px-5 py-4 text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($transaksiPembangunan as $transaksi)
                            @php
                                $isPemasukan = $transaksi->type === \App\Enums\TransactionType::INCOME;
                            @endphp
                            <tr class="transition hover:bg-gray-50/80">
                                <td class="whitespace-nowrap px-5 py-4 font-semibold text-gray-800">
                                    {{ $transaksi->transaction_date?->translatedFormat('d M Y') ?? '-' }}
                                </td>
                                <td class="px-5 py-4 font-semibold text-gray-800">
                                    {{ $transaksi->project?->name ?? 'Kas Pembangunan Umum' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1.5 text-xs font-semibold {{ $isPemasukan ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                        {{ $transaksi->type?->label() ?? '-' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-gray-700">
                                    {{ $transaksi->donor_or_source ?: '-' }}
                                </td>
                                <td class="px-5 py-4 text-gray-600">
                                    {{ $transaksi->purpose ?: '-' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right font-bold {{ $isPemasukan ? 'text-emerald-700' : 'text-rose-700' }}">
                                    {{ $isPemasukan ? '+' : '-' }} Rp {{ number_format((float) $transaksi->amount, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-sm text-gray-500">
                                    Belum ada transaksi pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($transaksiPembangunan->hasPages())
                <div class="flex flex-col gap-3 border-t border-gray-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <p class="text-xs text-gray-500">
                        Halaman {{ $transaksiPembangunan->currentPage() }} dari {{ $transaksiPembangunan->lastPage() }}
                    </p>
                    <div>
                        {{ $transaksiPembangunan->links() }}
                    </div>
                </div>
            @endif
        </section>

    </div>
</x-layouts.admin>