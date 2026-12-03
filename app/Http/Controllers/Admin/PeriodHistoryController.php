<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Period;
use App\Models\PeriodHistory;
use App\Services\PeriodArchiveService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PeriodHistoryController extends Controller
{
    public const FILTER_SESSION_KEY = 'admin.period_histories.filters';

    /**
     * Tampilkan daftar histori arsip gelombang magang beserta akses export PDF.
     */
    public function index(Request $request, PeriodArchiveService $archiveService): View
    {
        $archiveService->archiveExpiredCompletedPeriods();

        $periods = Period::orderByDesc('is_active')
            ->orderByDesc('registration_start_at')
            ->orderBy('id')
            ->get();

        $rawFilters = $request->session()->has(self::FILTER_SESSION_KEY)
            ? (array) $request->session()->get(self::FILTER_SESSION_KEY, [])
            : [
                'period_id' => $request->query('period_id', ''),
                'q' => $request->query('q', ''),
            ];

        $activeFilters = $this->normalizeFilters($rawFilters);
        $selectedPeriodId = $activeFilters['period_id'] !== '' ? (int) $activeFilters['period_id'] : null;
        $search = $activeFilters['q'];

        $historiesQuery = PeriodHistory::with(['period', 'resetBy'])
            ->when($selectedPeriodId, fn ($query, int $periodId) => $query->where('period_id', $periodId))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('label', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->latest('reset_at')
            ->latest('id');

        $histories = $historiesQuery->paginate(12);

        $archiveTotals = PeriodHistory::query()
            ->selectRaw(
                'COUNT(*) AS total_archives, '
                .'COALESCE(SUM(total_registrations), 0) AS total_registrations, '
                .'COALESCE(SUM(filled_hukum), 0) + COALESCE(SUM(filled_non_hukum_sma), 0) AS total_filled'
            )
            ->toBase()
            ->first();

        $totalArchives = (int) ($archiveTotals->total_archives ?? 0);
        $totalArchivedRegistrations = (int) ($archiveTotals->total_registrations ?? 0);
        $totalArchivedFilled = (int) ($archiveTotals->total_filled ?? 0);

        return view('admin.period-histories.index', compact(
            'histories',
            'periods',
            'selectedPeriodId',
            'search',
            'totalArchives',
            'totalArchivedRegistrations',
            'totalArchivedFilled',
            'activeFilters'
        ));
    }

    /**
     * Simpan filter histori periode ke session (PRG privacy-first).
     */
    public function applyFilter(Request $request): RedirectResponse
    {
        $request->session()->put(self::FILTER_SESSION_KEY, $this->normalizeFilters([
            'period_id' => $request->input('period_id', ''),
            'q' => $request->input('q', ''),
        ]));

        return redirect()->route('admin.period-histories.index');
    }

    /**
     * Reset filter histori periode.
     */
    public function resetFilter(Request $request): RedirectResponse
    {
        $request->session()->forget(self::FILTER_SESSION_KEY);

        return redirect()->route('admin.period-histories.index');
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{period_id: string, q: string}
     */
    private function normalizeFilters(array $input): array
    {
        $rawPeriodId = is_scalar($input['period_id'] ?? null)
            ? trim((string) $input['period_id'])
            : '';
        $periodId = ctype_digit($rawPeriodId) && (int) $rawPeriodId > 0 ? $rawPeriodId : '';
        $search = is_scalar($input['q'] ?? null) ? trim((string) $input['q']) : '';

        return [
            'period_id' => $periodId,
            'q' => $search,
        ];
    }
}
