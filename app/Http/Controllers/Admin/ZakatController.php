<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ZakatRegistration;
use App\Models\ZakatTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\View\View;

class ZakatController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $date = trim((string) $request->query('date', ''));

        $availableHijriYears = ZakatRegistration::query()
            ->whereNotNull('hijri_year')
            ->where('hijri_year', '!=', '')
            ->distinct()
            ->pluck('hijri_year')
            ->sortByDesc(fn($year) => (int) $year)
            ->values();

        // Ambil tahun Hijriah tertinggi yang ada di database, fallback ke '1448' jika tabel masih kosong
        $latestHijriYear = (string) ($availableHijriYears->first() ?? '1448');

        $hijriYear = $request->has('hijri_year')
            ? trim((string) $request->query('hijri_year'))
            : $latestHijriYear;

        if ($hijriYear === '') {
            $hijriYear = $latestHijriYear;
        }

        $baseQuery = ZakatRegistration::query()
            ->when($hijriYear !== 'all', function ($query) use ($hijriYear) {
                $query->where('hijri_year', $hijriYear);
            })
            ->when($search !== '', function ($query) use ($search) {
                $like = "%{$search}%";
                $query->where(function ($q) use ($like) {
                    $q->where('head_of_family', 'like', $like)
                        ->orWhere('address', 'like', $like)
                        ->orWhere('hijri_year', 'like', $like)
                        ->orWhereHas('transactions', function ($t) use ($like) {
                            $t->where('person_name', 'like', $like);
                        });
                });
            })
            ->when($date !== '', function ($query) use ($date) {
                $query->whereDate('received_date', $date);
            });

        $registrations = (clone $baseQuery)
            ->with('transactions')
            ->orderByDesc('received_date')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $registrationIds = (clone $baseQuery)->select('id');

        $trxStats = ZakatTransaction::query()
            ->whereIn('zakat_registration_id', $registrationIds)
            ->selectRaw('
                COUNT(*) as total_souls,
                COALESCE(SUM(fitrah_rice_kg), 0) as total_fitrah_rice_kg,
                COALESCE(SUM(fitrah_cash_amount), 0) as total_fitrah_cash_amount,
                COALESCE(SUM(mal_cash_amount), 0) as total_mal_cash_amount,
                COALESCE(SUM(infaq_cash_amount), 0) as total_infaq_cash_amount,
                COALESCE(SUM(fidyah_days), 0) as total_fidyah_days,
                COALESCE(SUM(fidyah_cash_amount), 0) as total_fidyah_cash_amount
            ')
            ->first();

        $summary = [
            'total_fitrah_rice_kg' => (float) ($trxStats->total_fitrah_rice_kg ?? 0),
            'total_fitrah_cash_amount' => (int) ($trxStats->total_fitrah_cash_amount ?? 0),
            'total_registrations' => (int) (clone $baseQuery)->count(),
            'total_souls' => (int) ($trxStats->total_souls ?? 0),
            'total_mal_cash_amount' => (int) ($trxStats->total_mal_cash_amount ?? 0),
            'total_infaq_cash_amount' => (int) ($trxStats->total_infaq_cash_amount ?? 0),
            'total_fidyah_days' => (int) ($trxStats->total_fidyah_days ?? 0),
            'total_fidyah_cash_amount' => (int) ($trxStats->total_fidyah_cash_amount ?? 0),
        ];

        return view('admin.zakat.index', compact(
            'registrations',
            'summary',
            'search',
            'date',
            'hijriYear',
            'availableHijriYears',
            'latestHijriYear'
        ));
    }

    public function create(): View
    {
        $availableHijriYears = ZakatRegistration::query()
            ->whereNotNull('hijri_year')
            ->where('hijri_year', '!=', '')
            ->distinct()
            ->orderByDesc('hijri_year')
            ->pluck('hijri_year');

        $latestHijriYear = (string) ($availableHijriYears->first() ?? '1448');

        $previousNames = ZakatTransaction::query()
            ->whereNotNull('person_name')
            ->where('person_name', '!=', '')
            ->distinct()
            ->orderBy('person_name')
            ->pluck('person_name');

        $previousHeads = ZakatRegistration::query()
            ->with('transactions')
            ->whereNotNull('head_of_family')
            ->where('head_of_family', '!=', '')
            ->orderByDesc('received_date')
            ->orderByDesc('id')
            ->get(['id', 'head_of_family', 'address', 'received_date'])
            ->unique(fn($item) => mb_strtolower(trim($item->head_of_family)))
            ->values()
            ->map(function ($item) {
                $members = $item->transactions
                    ->pluck('person_name')
                    ->map(fn($name) => trim((string) $name))
                    ->filter()
                    ->values()
                    ->all();

                return [
                    'name' => trim($item->head_of_family),
                    'address' => $item->address ? trim($item->address) : '',
                    'members' => $members,
                ];
            });

        return view('admin.zakat.create', compact(
            'latestHijriYear',
            'availableHijriYears',
            'previousNames',
            'previousHeads'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateZakatRequest($request);
        $proofImagePath = null;

        try {
            $rowsToInsert = $this->extractTransactionRows($validated['items']);

            $hijriYear = trim((string) ($validated['hijri_year'] ?? ''));
            if ($hijriYear === '') {
                $hijriYear = (string) (ZakatRegistration::query()
                    ->whereNotNull('hijri_year')
                    ->where('hijri_year', '!=', '')
                    ->orderByDesc('hijri_year')
                    ->value('hijri_year') ?? '1448');
            }

            if ($request->hasFile('bukti_gambar')) {
                $proofImagePath = $request->file('bukti_gambar')->store("zakat/{$hijriYear}", 'public');
            }

            DB::transaction(function () use ($validated, $rowsToInsert, $hijriYear, $proofImagePath) {
                $registration = ZakatRegistration::create([
                    'head_of_family' => trim($validated['kepala_keluarga']),
                    'address' => isset($validated['alamat']) && trim($validated['alamat']) !== ''
                        ? trim($validated['alamat'])
                        : null,
                    'received_date' => $validated['tanggal'],
                    'hijri_year' => $hijriYear,
                    'proof_image' => $proofImagePath,
                ]);

                $registration->transactions()->createMany($rowsToInsert);
            });

            return redirect()
                ->route('admin.zakat.index', ['hijri_year' => $hijriYear])
                ->with('success', 'Data pencatatan zakat berhasil disimpan.');
        } catch (\RuntimeException $e) {
            if ($proofImagePath && Storage::disk('public')->exists($proofImagePath)) {
                Storage::disk('public')->delete($proofImagePath);
            }

            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            if ($proofImagePath && Storage::disk('public')->exists($proofImagePath)) {
                Storage::disk('public')->delete($proofImagePath);
            }

            Log::error('Gagal menyimpan data zakat: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            return back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan saat menyimpan data zakat. Silakan coba lagi.');
        }
    }

    public function show(int|string $id): View
    {
        $registration = ZakatRegistration::query()
            ->with('transactions')
            ->findOrFail($id);

        return view('admin.zakat.show', compact('registration'));
    }

    public function edit(int|string $id): View
    {
        $registration = ZakatRegistration::query()
            ->with('transactions')
            ->findOrFail($id);

        return view('admin.zakat.edit', compact('registration'));
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        $registration = ZakatRegistration::query()->findOrFail($id);
        $validated = $this->validateZakatRequest($request);
        $newProofImagePath = null;
        $oldProofImagePath = $registration->proof_image;

        try {
            $rowsToInsert = $this->extractTransactionRows($validated['items']);
            $hijriYear = trim((string) ($validated['hijri_year'] ?? ($registration->hijri_year ?: '1448')));

            if ($request->hasFile('bukti_gambar')) {
                $newProofImagePath = $request->file('bukti_gambar')->store("zakat/{$hijriYear}", 'public');
            }

            DB::transaction(function () use ($validated, $registration, $rowsToInsert, $hijriYear, $newProofImagePath) {
                $payload = [
                    'head_of_family' => trim($validated['kepala_keluarga']),
                    'address' => isset($validated['alamat']) && trim($validated['alamat']) !== ''
                        ? trim($validated['alamat'])
                        : null,
                    'received_date' => $validated['tanggal'],
                    'hijri_year' => $hijriYear,
                ];

                if ($newProofImagePath !== null) {
                    $payload['proof_image'] = $newProofImagePath;
                }

                $registration->update($payload);

                $registration->transactions()->delete();
                $registration->transactions()->createMany($rowsToInsert);
            });

            if ($newProofImagePath !== null && $oldProofImagePath && $oldProofImagePath !== $newProofImagePath) {
                Storage::disk('public')->delete($oldProofImagePath);
            }

            return redirect()
                ->route('admin.zakat.index', ['hijri_year' => $hijriYear])
                ->with('success', 'Data pencatatan zakat berhasil diperbarui.');
        } catch (\RuntimeException $e) {
            if ($newProofImagePath && Storage::disk('public')->exists($newProofImagePath)) {
                Storage::disk('public')->delete($newProofImagePath);
            }

            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            if ($newProofImagePath && Storage::disk('public')->exists($newProofImagePath)) {
                Storage::disk('public')->delete($newProofImagePath);
            }

            Log::error('Gagal memperbarui data zakat: ' . $e->getMessage(), [
                'registration_id' => $registration->id,
                'exception' => $e,
            ]);

            return back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan saat memperbarui data zakat.');
        }
    }

    public function destroy(int|string $id): RedirectResponse
    {
        $registration = ZakatRegistration::query()->findOrFail($id);
        $hijriYear = $registration->hijri_year;
        $proofImagePath = $registration->proof_image;

        try {
            DB::transaction(function () use ($registration) {
                $registration->delete();
            });

            if ($proofImagePath) {
                Storage::disk('public')->delete($proofImagePath);
            }

            return redirect()
                ->route('admin.zakat.index', $hijriYear ? ['hijri_year' => $hijriYear] : [])
                ->with('success', 'Data zakat berhasil dihapus.');
        } catch (\Throwable $e) {
            Log::error('Gagal menghapus data zakat: ' . $e->getMessage(), [
                'registration_id' => $registration->id,
                'exception' => $e,
            ]);

            return back()
                ->with('error', 'Terjadi kesalahan saat menghapus data zakat.');
        }
    }

    private function validateZakatRequest(Request $request): array
    {
        return $request->validate(
            [
                'kepala_keluarga' => ['required', 'string', 'max:255'],
                'alamat' => ['nullable', 'string', 'max:255'],
                'tanggal' => ['required', 'date'],
                'items' => ['required', 'array', 'min:1'],
                'items.*.nama' => ['required', 'string', 'max:255'],
                'items.*.fitrah_kg' => ['nullable', 'numeric', 'min:0', 'max:9999.99'],
                'items.*.fitrah_rp' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
                'items.*.mal_type' => ['nullable', 'string', 'max:100'],
                'items.*.mal_asset_rp' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
                'items.*.mal_rp' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
                'items.*.infaq_rp' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
                'items.*.fidyah_days' => ['nullable', 'integer', 'min:0', 'max:366'],
                'items.*.fidyah_rp' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
                'hijri_year' => ['required', 'regex:/^[0-9]{4}$/'],
                'bukti_gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            ],
            [
                'kepala_keluarga.required' => 'Nama kepala keluarga / pendaftar wajib diisi.',
                'tanggal.required' => 'Tanggal penerimaan wajib diisi.',
                'tanggal.date' => 'Format tanggal tidak valid.',
                'items.required' => 'Minimal harus ada 1 baris rincian jiwa / orang.',
                'items.min' => 'Minimal harus ada 1 baris rincian jiwa / orang.',
                'items.*.nama.required' => 'Nama pada setiap baris rincian wajib diisi.',
                'items.*.fitrah_kg.numeric' => 'Zakat fitrah beras harus berupa angka (Kg).',
                'items.*.fitrah_kg.min' => 'Zakat fitrah beras tidak boleh kurang dari 0.',
                'items.*.fitrah_rp.numeric' => 'Zakat fitrah uang harus berupa angka.',
                'items.*.fitrah_rp.min' => 'Zakat fitrah uang tidak boleh kurang dari 0.',
                'items.*.mal_rp.numeric' => 'Nominal zakat mal harus berupa angka.',
                'items.*.mal_rp.min' => 'Nominal zakat mal tidak boleh kurang dari 0.',
                'items.*.infaq_rp.numeric' => 'Nominal infaq harus berupa angka.',
                'items.*.infaq_rp.min' => 'Nominal infaq tidak boleh kurang dari 0.',
                'items.*.fidyah_days.integer' => 'Jumlah hari fidyah harus berupa angka bulat.',
                'items.*.fidyah_days.min' => 'Jumlah hari fidyah tidak boleh kurang dari 0.',
                'items.*.fidyah_rp.numeric' => 'Nominal fidyah harus berupa angka.',
                'items.*.fidyah_rp.min' => 'Nominal fidyah tidak boleh kurang dari 0.',
                'hijri_year.required' => 'Tahun Hijriah wajib diisi.',
                'hijri_year.regex' => 'Tahun Hijriah harus berupa 4 digit angka (contoh: 1448).',
                'bukti_gambar.image' => 'File bukti harus berupa gambar.',
                'bukti_gambar.mimes' => 'Format gambar bukti harus JPG, JPEG, PNG, atau WEBP.',
                'bukti_gambar.max' => 'Ukuran gambar bukti maksimal 4 MB.',
            ]
        );
    }

    private function extractTransactionRows(array $items): array
    {
        $rows = collect($items)
            ->map(function (array $item) {
                $malType = isset($item['mal_type']) ? trim((string) $item['mal_type']) : null;

                return [
                    'person_name' => trim($item['nama']),
                    'fitrah_rice_kg' => round((float) ($item['fitrah_kg'] ?? 0), 2),
                    'fitrah_cash_amount' => (int) round((float) ($item['fitrah_rp'] ?? 0)),
                    'mal_type' => $malType !== '' ? $malType : null,
                    'mal_asset_amount' => (int) round((float) ($item['mal_asset_rp'] ?? 0)),
                    'mal_cash_amount' => (int) round((float) ($item['mal_rp'] ?? 0)),
                    'infaq_cash_amount' => (int) round((float) ($item['infaq_rp'] ?? 0)),
                    'fidyah_days' => (int) ($item['fidyah_days'] ?? 0),
                    'fidyah_cash_amount' => (int) round((float) ($item['fidyah_rp'] ?? 0)),
                ];
            })
            ->filter(function (array $row) {
                return $row['person_name'] !== ''
                    && (
                        $row['fitrah_rice_kg'] > 0
                        || $row['fitrah_cash_amount'] > 0
                        || $row['mal_cash_amount'] > 0
                        || $row['infaq_cash_amount'] > 0
                        || $row['fidyah_cash_amount'] > 0
                    );
            })
            ->values()
            ->all();

        if (empty($rows)) {
            throw new \RuntimeException('Minimal satu orang harus memiliki nilai Fitrah (Kg/Rp), Zakat Mal (Rp), Infaq (Rp), atau Fidyah (Rp) lebih dari 0.');
        }

        return $rows;
    }
    public function exportPdf(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $date = trim((string) $request->query('date', ''));

        $availableHijriYears = ZakatRegistration::query()
            ->whereNotNull('hijri_year')
            ->where('hijri_year', '!=', '')
            ->distinct()
            ->pluck('hijri_year')
            ->sortByDesc(fn($year) => (int) $year)
            ->values();

        $latestHijriYear = (string) ($availableHijriYears->first() ?? '1448');

        $hijriYear = $request->has('hijri_year')
            ? trim((string) $request->query('hijri_year'))
            : $latestHijriYear;

        if ($hijriYear === '') {
            $hijriYear = $latestHijriYear;
        }

        $baseQuery = ZakatRegistration::query()
            ->when($hijriYear !== 'all', function ($query) use ($hijriYear) {
                $query->where('hijri_year', $hijriYear);
            })
            ->when($search !== '', function ($query) use ($search) {
                $like = "%{$search}%";
                $query->where(function ($q) use ($like) {
                    $q->where('head_of_family', 'like', $like)
                        ->orWhere('address', 'like', $like)
                        ->orWhere('hijri_year', 'like', $like)
                        ->orWhereHas('transactions', function ($t) use ($like) {
                            $t->where('person_name', 'like', $like);
                        });
                });
            })
            ->when($date !== '', function ($query) use ($date) {
                $query->whereDate('received_date', $date);
            });

        $registrations = (clone $baseQuery)
            ->with('transactions')
            ->orderByDesc('received_date')
            ->orderByDesc('id')
            ->get();

        $registrationIds = (clone $baseQuery)->select('id');

        $trxStats = ZakatTransaction::query()
            ->whereIn('zakat_registration_id', $registrationIds)
            ->selectRaw('
                COUNT(*) as total_souls,
                COALESCE(SUM(fitrah_rice_kg), 0) as total_fitrah_rice_kg,
                COALESCE(SUM(fitrah_cash_amount), 0) as total_fitrah_cash_amount,
                COALESCE(SUM(mal_cash_amount), 0) as total_mal_cash_amount,
                COALESCE(SUM(infaq_cash_amount), 0) as total_infaq_cash_amount,
                COALESCE(SUM(fidyah_days), 0) as total_fidyah_days,
                COALESCE(SUM(fidyah_cash_amount), 0) as total_fidyah_cash_amount
            ')
            ->first();

        $summary = [
            'total_fitrah_rice_kg' => (float) ($trxStats->total_fitrah_rice_kg ?? 0),
            'total_fitrah_cash_amount' => (int) ($trxStats->total_fitrah_cash_amount ?? 0),
            'total_registrations' => (int) $registrations->count(),
            'total_souls' => (int) ($trxStats->total_souls ?? 0),
            'total_mal_cash_amount' => (int) ($trxStats->total_mal_cash_amount ?? 0),
            'total_infaq_cash_amount' => (int) ($trxStats->total_infaq_cash_amount ?? 0),
            'total_fidyah_days' => (int) ($trxStats->total_fidyah_days ?? 0),
            'total_fidyah_cash_amount' => (int) ($trxStats->total_fidyah_cash_amount ?? 0),
        ];

        $pdf = Pdf::loadView('admin.zakat.pdf', compact(
            'registrations',
            'summary',
            'hijriYear',
            'search',
            'date'
        ))->setPaper('a4', 'landscape');

        $fileLabel = $hijriYear === 'all' ? 'semua-tahun' : $hijriYear . 'H';
        return $pdf->stream("laporan-zakat-{$fileLabel}.pdf");
    }
}