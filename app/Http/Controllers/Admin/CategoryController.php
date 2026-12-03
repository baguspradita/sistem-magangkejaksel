<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\StudyProgram;
use App\Models\SubmissionCategory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CategoryController extends Controller
{
    /**
     * Display a listing of submission categories.
     */
    public function index(): View
    {
        $categories = SubmissionCategory::with([
            'studyPrograms' => function ($query) {
                $query->orderByRaw("CASE kategori WHEN 'HUKUM' THEN 1 WHEN 'NON_HUKUM' THEN 2 WHEN 'SMA_SMK' THEN 3 ELSE 4 END")
                    ->orderBy('name');
            },
        ])
            ->withCount(['registrations', 'quotas'])
            ->latest('id')
            ->get();

        return view('admin.categories.index', compact('categories'));
    }

    /**
     * Show the form for creating a new submission category.
     */
    public function create(): View
    {
        return view('admin.categories.create', $this->buildStudyProgramFormContext());
    }

    /**
     * Store a newly created submission category in storage.
     */
    public function store(CategoryRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $category = SubmissionCategory::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'required_document_items' => $this->sanitizeRequiredDocumentItems($validated['required_document_items'] ?? null),
            'has_abstract' => (bool) ($validated['has_abstract'] ?? false),
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        if ($request->has('study_program_ids') || $request->boolean('has_study_program_selector')) {
            $category->studyPrograms()->sync($request->input('study_program_ids', []));
        }

        return redirect()->route('admin.categories.index')
            ->with('success', "Kategori '{$category->name}' berhasil ditambahkan.");
    }

    /**
     * Show the form for editing the specified submission category.
     */
    public function edit(SubmissionCategory $category): View
    {
        $category->load('studyPrograms');
        $selectedProgramIds = $category->studyPrograms->pluck('id')->all();

        return view('admin.categories.edit', array_merge(
            compact('category', 'selectedProgramIds'),
            $this->buildStudyProgramFormContext($category)
        ));
    }

    /**
     * Bangun data master program studi yang dikelompokkan berdasar rumpun kategori.
     *
     * @return array<string, mixed>
     */
    protected function buildStudyProgramFormContext(?SubmissionCategory $category = null): array
    {
        $studyPrograms = StudyProgram::orderByRaw("CASE kategori WHEN 'HUKUM' THEN 1 WHEN 'NON_HUKUM' THEN 2 WHEN 'SMA_SMK' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get();

        $studyProgramsByKategori = [];
        foreach (StudyProgram::KATEGORI_LABELS as $kategoriKey => $kategoriLabel) {
            $groupPrograms = $studyPrograms->where('kategori', $kategoriKey)->values();
            if ($groupPrograms->isNotEmpty()) {
                $studyProgramsByKategori[$kategoriKey] = [
                    'label' => $kategoriLabel,
                    'programs' => $groupPrograms,
                ];
            }
        }

        $recommendedProgramIds = match ($category?->slug) {
            SubmissionCategory::SLUG_MAGANG_HUKUM => $studyPrograms
                ->where('kategori', StudyProgram::KATEGORI_HUKUM)
                ->pluck('id')
                ->all(),
            SubmissionCategory::SLUG_MAGANG_NON_HUKUM => $studyPrograms
                ->whereIn('kategori', [StudyProgram::KATEGORI_NON_HUKUM, StudyProgram::KATEGORI_SMA_SMK])
                ->pluck('id')
                ->all(),
            SubmissionCategory::SLUG_PENELITIAN => $studyPrograms
                ->whereIn('kategori', [StudyProgram::KATEGORI_HUKUM, StudyProgram::KATEGORI_NON_HUKUM])
                ->pluck('id')
                ->all(),
            default => $studyPrograms->pluck('id')->all(),
        };

        return compact('studyPrograms', 'studyProgramsByKategori', 'recommendedProgramIds');
    }

    /**
     * Update the specified submission category in storage.
     */
    public function update(CategoryRequest $request, SubmissionCategory $category): RedirectResponse
    {
        $validated = $request->validated();

        $category->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'required_document_items' => $this->sanitizeRequiredDocumentItems($validated['required_document_items'] ?? null),
            'has_abstract' => (bool) ($validated['has_abstract'] ?? false),
            'is_active' => (bool) ($validated['is_active'] ?? $category->is_active),
            'sort_order' => (int) ($validated['sort_order'] ?? $category->sort_order),
        ]);

        $category->studyPrograms()->sync($request->input('study_program_ids', []));

        return redirect()->route('admin.categories.index')
            ->with('success', "Kategori '{$category->name}' berhasil diperbarui.");
    }

    /**
     * Bersihkan daftar rincian berkas persyaratan (trim, buang kosong, kembalikan null bila kosong).
     *
     * @param  array<int|string, mixed>|null  $items
     * @return list<string>|null
     */
    protected function sanitizeRequiredDocumentItems(?array $items): ?array
    {
        if ($items === null) {
            return null;
        }

        $cleaned = array_values(array_filter(
            array_map(
                fn (mixed $item): string => is_scalar($item) ? trim((string) $item) : '',
                $items
            ),
            fn (string $item): bool => $item !== ''
        ));

        return $cleaned === [] ? null : $cleaned;
    }

    /**
     * Remove the specified submission category from storage.
     */
    public function destroy(SubmissionCategory $category): RedirectResponse
    {
        if ($category->registrations()->exists()) {
            return redirect()->route('admin.categories.index')
                ->with('error', "Kategori '{$category->name}' tidak dapat dihapus karena sudah memiliki data pendaftaran terkait.");
        }

        $name = $category->name;
        $category->studyPrograms()->detach();
        $category->delete();

        return redirect()->route('admin.categories.index')
            ->with('success', "Kategori '{$name}' berhasil dihapus.");
    }

    /**
     * Toggle the active status of the specified submission category.
     */
    public function toggleStatus(SubmissionCategory $category): RedirectResponse
    {
        $category->is_active = ! $category->is_active;
        $category->save();

        $statusText = $category->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->back(fallback: route('admin.categories.index'))
            ->with('success', "Status kategori '{$category->name}' berhasil {$statusText}.");
    }
}
