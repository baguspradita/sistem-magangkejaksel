<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StudyProgramRequest;
use App\Models\StudyProgram;
use App\Models\SubmissionCategory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StudyProgramController extends Controller
{
    public const FILTER_SESSION_KEY = 'admin.study_programs.filters';

    /**
     * Display a listing of study programs and vocational majors.
     */
    public function index(Request $request): View
    {
        $rawFilters = $request->session()->has(self::FILTER_SESSION_KEY)
            ? (array) $request->session()->get(self::FILTER_SESSION_KEY, [])
            : [
                'kategori' => $request->query('kategori', ''),
                'q' => $request->query('q', ''),
                'category_id' => $request->query('category_id', ''),
            ];

        $activeFilters = $this->normalizeFilters($rawFilters);
        $kategoriFilter = $activeFilters['kategori'];
        $search = $activeFilters['q'];
        $requestedCategoryId = $activeFilters['category_id'] !== '' ? (int) $activeFilters['category_id'] : null;

        $categories = SubmissionCategory::orderBy('sort_order')->orderBy('id')->get();
        $selectedCategory = $requestedCategoryId !== null
            ? $categories->firstWhere('id', $requestedCategoryId)
            : null;
        $selectedCategoryId = $selectedCategory?->id;

        $query = StudyProgram::with([
            'categories' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
        ])
            ->withCount('practiceDetails')
            ->orderByRaw("CASE kategori WHEN 'HUKUM' THEN 1 WHEN 'NON_HUKUM' THEN 2 WHEN 'SMA_SMK' THEN 3 ELSE 4 END")
            ->orderBy('name');

        if ($kategoriFilter !== '') {
            $query->where('kategori', $kategoriFilter);
        }

        if ($selectedCategoryId !== null) {
            $query->whereHas('categories', function ($q) use ($selectedCategoryId) {
                $q->where('submission_categories.id', $selectedCategoryId);
            });
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('faculty', 'like', "%{$search}%");
            });
        }

        $studyPrograms = $query->get();

        $programStats = StudyProgram::query()
            ->selectRaw('
                COUNT(*) AS total_count,
                COALESCE(SUM(CASE WHEN kategori = ? THEN 1 ELSE 0 END), 0) AS hukum_count,
                COALESCE(SUM(CASE WHEN kategori = ? THEN 1 ELSE 0 END), 0) AS non_hukum_count,
                COALESCE(SUM(CASE WHEN kategori = ? THEN 1 ELSE 0 END), 0) AS sma_smk_count
            ', [
                StudyProgram::KATEGORI_HUKUM,
                StudyProgram::KATEGORI_NON_HUKUM,
                StudyProgram::KATEGORI_SMA_SMK,
            ])
            ->toBase()
            ->first();

        $totalCount = (int) ($programStats->total_count ?? 0);
        $hukumCount = (int) ($programStats->hukum_count ?? 0);
        $nonHukumCount = (int) ($programStats->non_hukum_count ?? 0);
        $smaSmkCount = (int) ($programStats->sma_smk_count ?? 0);
        $kategoriLabels = StudyProgram::KATEGORI_LABELS;

        return view('admin.study-programs.index', compact(
            'studyPrograms',
            'categories',
            'selectedCategoryId',
            'selectedCategory',
            'totalCount',
            'hukumCount',
            'nonHukumCount',
            'smaSmkCount',
            'kategoriFilter',
            'search',
            'kategoriLabels',
            'activeFilters'
        ));
    }

    /**
     * Simpan filter program studi ke session (PRG privacy-first).
     */
    public function applyFilter(Request $request): RedirectResponse
    {
        $current = $this->normalizeFilters((array) $request->session()->get(self::FILTER_SESSION_KEY, []));

        if ($request->has('switch_kategori')) {
            $filters = $this->normalizeFilters([
                'kategori' => $request->input('switch_kategori', ''),
                'category_id' => $current['category_id'],
                'q' => $current['q'],
            ]);
        } elseif ($request->boolean('clear_category')) {
            $filters = $this->normalizeFilters([
                'kategori' => $current['kategori'],
                'category_id' => '',
                'q' => $current['q'],
            ]);
        } else {
            $filters = $this->normalizeFilters([
                'kategori' => $request->input('kategori', ''),
                'category_id' => $request->input('category_id', ''),
                'q' => $request->input('q', ''),
            ]);
        }

        $request->session()->put(self::FILTER_SESSION_KEY, $filters);

        return redirect()->route('admin.study-programs.index');
    }

    /**
     * Reset seluruh filter program studi.
     */
    public function resetFilter(Request $request): RedirectResponse
    {
        $request->session()->forget(self::FILTER_SESSION_KEY);

        return redirect()->route('admin.study-programs.index');
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{kategori: string, category_id: string, q: string}
     */
    private function normalizeFilters(array $input): array
    {
        $rawKategori = is_scalar($input['kategori'] ?? null)
            ? strtoupper(trim((string) $input['kategori']))
            : '';
        $kategori = in_array($rawKategori, array_keys(StudyProgram::KATEGORI_LABELS), true)
            ? $rawKategori
            : '';

        $rawCategoryId = is_scalar($input['category_id'] ?? null)
            ? trim((string) $input['category_id'])
            : '';
        $categoryId = ctype_digit($rawCategoryId) && (int) $rawCategoryId > 0 ? $rawCategoryId : '';

        $search = is_scalar($input['q'] ?? null) ? trim((string) $input['q']) : '';

        return [
            'kategori' => $kategori,
            'category_id' => $categoryId,
            'q' => $search,
        ];
    }

    /**
     * Show the form for creating a new study program.
     */
    public function create(): View
    {
        $categories = SubmissionCategory::withCount('studyPrograms')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
        $kategoriLabels = StudyProgram::KATEGORI_LABELS;
        $defaultCategoryMap = $this->buildDefaultCategoryMap();

        return view('admin.study-programs.create', compact(
            'categories',
            'kategoriLabels',
            'defaultCategoryMap'
        ));
    }

    /**
     * Store a newly created study program in storage.
     */
    public function store(StudyProgramRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $faculty = filled($validated['faculty'] ?? null)
            ? $validated['faculty']
            : ($validated['kategori'] === StudyProgram::KATEGORI_SMA_SMK ? 'SMA / SMK' : null);

        $studyProgram = StudyProgram::create([
            'name' => $validated['name'],
            'kategori' => $validated['kategori'],
            'faculty' => $faculty,
        ]);

        $this->syncProgramCategories($request, $studyProgram, $validated['kategori']);

        return redirect()->route('admin.study-programs.index')
            ->with('success', "Program studi / jurusan '{$studyProgram->name}' berhasil ditambahkan.");
    }

    /**
     * Show the form for editing the specified study program.
     */
    public function edit(StudyProgram $studyProgram): View
    {
        $studyProgram->load('categories');
        $selectedCategoryIds = $studyProgram->categories->pluck('id')->all();
        $categories = SubmissionCategory::withCount('studyPrograms')
            ->where(function ($q) use ($selectedCategoryIds) {
                $q->where('is_active', true);
                if (! empty($selectedCategoryIds)) {
                    $q->orWhereIn('id', $selectedCategoryIds);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
        $kategoriLabels = StudyProgram::KATEGORI_LABELS;
        $defaultCategoryMap = $this->buildDefaultCategoryMap();

        return view('admin.study-programs.edit', compact(
            'studyProgram',
            'categories',
            'kategoriLabels',
            'defaultCategoryMap',
            'selectedCategoryIds'
        ));
    }

    /**
     * Update the specified study program in storage.
     */
    public function update(StudyProgramRequest $request, StudyProgram $studyProgram): RedirectResponse
    {
        $validated = $request->validated();

        $faculty = filled($validated['faculty'] ?? null)
            ? $validated['faculty']
            : ($validated['kategori'] === StudyProgram::KATEGORI_SMA_SMK ? 'SMA / SMK' : null);

        $studyProgram->update([
            'name' => $validated['name'],
            'kategori' => $validated['kategori'],
            'faculty' => $faculty,
        ]);

        $this->syncProgramCategories($request, $studyProgram, $validated['kategori']);

        return redirect()->route('admin.study-programs.index')
            ->with('success', "Program studi / jurusan '{$studyProgram->name}' berhasil diperbarui.");
    }

    /**
     * Remove the specified study program from storage.
     */
    public function destroy(StudyProgram $studyProgram): RedirectResponse
    {
        if ($studyProgram->practiceDetails()->exists()) {
            return redirect()->route('admin.study-programs.index')
                ->with('error', 'Program studi / jurusan tidak dapat dihapus karena sedang digunakan pada data pendaftaran.');
        }

        $name = $studyProgram->name;
        $studyProgram->categories()->detach();
        $studyProgram->delete();

        return redirect()->route('admin.study-programs.index')
            ->with('success', "Program studi / jurusan '{$name}' berhasil dihapus.");
    }

    /**
     * Sinkronkan relasi kategori pengajuan atau terapkan pemetaan default berdasar kelompok.
     */
    protected function syncProgramCategories(StudyProgramRequest $request, StudyProgram $studyProgram, string $kategori): void
    {
        if ($request->has('category_ids') || $request->boolean('has_category_selector')) {
            $studyProgram->categories()->sync($request->input('category_ids', []));

            return;
        }

        $defaultMap = $this->buildDefaultCategoryMap();
        $studyProgram->categories()->sync($defaultMap[$kategori] ?? []);
    }

    /**
     * Pemetaan ID kategori pengajuan default berdasarkan kategori rumpun prodi/jurusan.
     *
     * @return array<string, array<int, int>>
     */
    protected function buildDefaultCategoryMap(): array
    {
        $categoryIdsBySlug = SubmissionCategory::whereIn('slug', [
            SubmissionCategory::SLUG_MAGANG_HUKUM,
            SubmissionCategory::SLUG_MAGANG_NON_HUKUM,
            SubmissionCategory::SLUG_PENELITIAN,
        ])
            ->where('is_active', true)
            ->pluck('id', 'slug');

        $magangHukumId = $categoryIdsBySlug->get(SubmissionCategory::SLUG_MAGANG_HUKUM);
        $magangNonHukumId = $categoryIdsBySlug->get(SubmissionCategory::SLUG_MAGANG_NON_HUKUM);
        $penelitianId = $categoryIdsBySlug->get(SubmissionCategory::SLUG_PENELITIAN);

        return [
            StudyProgram::KATEGORI_HUKUM => array_values(array_filter([$magangHukumId, $penelitianId])),
            StudyProgram::KATEGORI_NON_HUKUM => array_values(array_filter([$magangNonHukumId, $penelitianId])),
            StudyProgram::KATEGORI_SMA_SMK => array_values(array_filter([$magangNonHukumId])),
        ];
    }
}
