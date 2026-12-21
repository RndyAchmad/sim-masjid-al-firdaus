<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penerimaan Zakat</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #1f2937;
            margin: 0;
            padding: 16px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #c49c4d;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header h1 {
            margin: 0;
            font-size: 16px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header p {
            margin: 3px 0 0;
            font-size: 10px;
            color: #4b5563;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .summary-table td {
            border: 1px solid #d1d5db;
            padding: 6px 8px;
            background: #f9fafb;
            width: 16.66%;
            vertical-align: top;
        }
        .summary-label {
            font-size: 8px;
            color: #6b7280;
            text-transform: uppercase;
        }
        .summary-value {
            font-size: 11px;
            font-weight: bold;
            margin-top: 2px;
            color: #111827;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
        }
        table.data th {
            background-color: #111827;
            color: #ffffff;
            font-size: 9px;
            padding: 6px;
            border: 1px solid #374151;
            text-align: left;
        }
        table.data td {
            padding: 5px 6px;
            border: 1px solid #d1d5db;
            vertical-align: top;
            font-size: 9px;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .muted { color: #6b7280; font-size: 8px; }
        tfoot td {
            font-weight: bold;
            background-color: #fef3c7;
        }
        .footer {
            margin-top: 18px;
            text-align: right;
            font-size: 9px;
            color: #4b5563;
        }
    </style>
</head>
<body>
    @php
        $totalSemuaUang = (int) $summary['total_fitrah_cash_amount']
            + (int) $summary['total_mal_cash_amount']
            + (int) $summary['total_fidyah_cash_amount']
            + (int) $summary['total_infaq_cash_amount'];
    @endphp

    <div class="header">
        <h1>Laporan Penerimaan Zakat — Masjid Al-Firdaus</h1>
        <p>
            Periode: {{ $hijriYear === 'all' ? 'Semua Tahun Hijriah' : $hijriYear . ' H' }}
            @if (!empty($date))
                | Tanggal: {{ \Carbon\Carbon::parse($date)->translatedFormat('d M Y') }}
            @endif
            | Dicetak: {{ now()->translatedFormat('d M Y H:i') }}
        </p>
    </div>

    <table class="summary-table">
        <tr>
            <td>
                <div class="summary-label">Total KK / Jiwa</div>
                <div class="summary-value">{{ $summary['total_registrations'] }} KK / {{ $summary['total_souls'] }} Jiwa</div>
            </td>
            <td>
                <div class="summary-label">Fitrah (Beras)</div>
                <div class="summary-value">{{ number_format((float) $summary['total_fitrah_rice_kg'], 2, ',', '.') }} Kg</div>
            </td>
            <td>
                <div class="summary-label">Fitrah (Uang)</div>
                <div class="summary-value">Rp {{ number_format((int) $summary['total_fitrah_cash_amount'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="summary-label">Zakat Maal (Harta)</div>
                <div class="summary-value">Rp {{ number_format((int) $summary['total_mal_cash_amount'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="summary-label">Fidyah ({{ $summary['total_fidyah_days'] }} hr)</div>
                <div class="summary-value">Rp {{ number_format((int) $summary['total_fidyah_cash_amount'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="summary-label">Infaq / Total Uang</div>
                <div class="summary-value">Rp {{ number_format((int) $summary['total_infaq_cash_amount'], 0, ',', '.') }}</div>
                <div class="muted">All: Rp {{ number_format($totalSemuaUang, 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th class="text-center" style="width: 4%;">No</th>
                <th style="width: 10%;">Tanggal</th>
                <th style="width: 7%;">Thn H</th>
                <th style="width: 18%;">Kepala Keluarga / Alamat</th>
                <th class="text-center" style="width: 6%;">Jiwa</th>
                <th class="text-right" style="width: 9%;">Fitrah (Kg)</th>
                <th class="text-right" style="width: 11%;">Fitrah (Rp)</th>
                <th class="text-right" style="width: 13%;">Zakat Maal</th>
                <th class="text-right" style="width: 11%;">Fidyah</th>
                <th class="text-right" style="width: 11%;">Infaq</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($registrations as $index => $registration)
                @php
                    $totalJiwa = $registration->transactions->count();
                    $fitrahKg = (float) $registration->transactions->sum('fitrah_rice_kg');
                    $fitrahRp = (int) $registration->transactions->sum('fitrah_cash_amount');
                    $malRp = (int) $registration->transactions->sum('mal_cash_amount');
                    $malTypes = $registration->transactions->pluck('mal_type')->filter()->unique()->implode(', ');
                    $fidyahDays = (int) $registration->transactions->sum('fidyah_days');
                    $fidyahRp = (int) $registration->transactions->sum('fidyah_cash_amount');
                    $infaqRp = (int) $registration->transactions->sum('infaq_cash_amount');
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $registration->received_date->translatedFormat('d M Y') }}</td>
                    <td>{{ $registration->hijri_year ? $registration->hijri_year . ' H' : '-' }}</td>
                    <td>
                        <strong>{{ $registration->head_of_family }}</strong>
                        @if ($registration->address)
                            <div class="muted">{{ $registration->address }}</div>
                        @endif
                    </td>
                    <td class="text-center">{{ $totalJiwa }}</td>
                    <td class="text-right">{{ number_format($fitrahKg, 2, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($fitrahRp, 0, ',', '.') }}</td>
                    <td class="text-right">
                        Rp {{ number_format($malRp, 0, ',', '.') }}
                        @if ($malTypes !== '')
                            <div class="muted">{{ $malTypes }}</div>
                        @endif
                    </td>
                    <td class="text-right">
                        Rp {{ number_format($fidyahRp, 0, ',', '.') }}
                        @if ($fidyahDays > 0)
                            <div class="muted">{{ $fidyahDays }} hari</div>
                        @endif
                    </td>
                    <td class="text-right">Rp {{ number_format($infaqRp, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center" style="padding: 16px;">Belum ada data pencatatan zakat pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4">TOTAL KESELURUHAN</td>
                <td class="text-center">{{ $summary['total_souls'] }}</td>
                <td class="text-right">{{ number_format((float) $summary['total_fitrah_rice_kg'], 2, ',', '.') }} Kg</td>
                <td class="text-right">Rp {{ number_format((int) $summary['total_fitrah_cash_amount'], 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format((int) $summary['total_mal_cash_amount'], 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format((int) $summary['total_fidyah_cash_amount'], 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format((int) $summary['total_infaq_cash_amount'], 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        Total Penerimaan Uang (Fitrah Uang + Zakat Maal + Fidyah + Infaq):
        <strong>Rp {{ number_format($totalSemuaUang, 0, ',', '.') }}</strong>
    </div>
</body>
</html>