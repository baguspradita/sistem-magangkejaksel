<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocumentType;
use App\Models\SubmissionCategory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DocumentSettingController extends Controller
{
    public const FILTER_SESSION_KEY = 'admin.documents.filters';

    /**
     * Display a listing of category requirements matrix.
     */
    public function index(Request $request): View
    {
        if ($request->session()->has(self::FILTER_SESSION_KEY)) {
            $filters = (array) $request->session()->get(self::FILTER_SESSION_KEY, []);
            $showInactive = (bool) ($filters['show_inactive'] ?? false);
        } else {
            $showInactive = $request->boolean('show_inactive')
                || strtolower(trim((string) $request->query('status', ''))) === 'all';
        }

        $documentTypes = DocumentType::with('categories')
            ->when(! $showInactive, fn ($query) => $query->where('is_active', true))
            ->orderBy('id', 'asc')
            ->get();

        $categories = SubmissionCategory::orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $matrix = [];
        foreach ($documentTypes as $doc) {
            $matrix[$doc->id] = [];
            $docCategoriesById = $doc->categories->keyBy('id');
            foreach ($categories as $cat) {
                $categoryDoc = $docCategoriesById->get($cat->id);
                if ($categoryDoc) {
                    $matrix[$doc->id][$cat->id] = $categoryDoc->pivot->is_required ? 'required' : 'optional';
                } else {
                    $matrix[$doc->id][$cat->id] = 'none';
                }
            }
        }

        $typeStats = DocumentType::query()
            ->selectRaw('
                COUNT(*) AS total_types,
                COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) AS active_types
            ')
            ->toBase()
            ->first();

        $totalTypes = (int) ($typeStats->total_types ?? 0);
        $activeTypes = (int) ($typeStats->active_types ?? 0);
        $inactiveTypes = max(0, $totalTypes - $activeTypes);

        $requirementStats = DB::table('category_documents')
            ->selectRaw('
                COUNT(*) AS total_requirements,
                COALESCE(SUM(CASE WHEN is_required = 1 THEN 1 ELSE 0 END), 0) AS required_count
            ')
            ->first();

        $totalRequirements = (int) ($requirementStats->total_requirements ?? 0);
        $requiredCount = (int) ($requirementStats->required_count ?? 0);

        return view('admin.documents.index', compact(
            'documentTypes',
            'categories',
            'matrix',
            'totalTypes',
            'activeTypes',
            'inactiveTypes',
            'showInactive',
            'totalRequirements',
            'requiredCount'
        ));
    }

    /**
     * Update requirements matrix for submission categories.
     */
    public function updateRequirements(Request $request): RedirectResponse
    {
        $matrixData = $request->input('matrix', $request->input('requirements', []));
        if (! is_array($matrixData)) {
            $matrixData = [];
        }

        [$docIds, $catIds] = $this->extractMatrixIds($matrixData);

        if ($docIds !== [] && $catIds !== []) {
            DB::transaction(function () use ($matrixData, $docIds, $catIds): void {
                $validDocIds = DocumentType::whereIn('id', $docIds)->pluck('id')->flip()->all();
                $validCatIds = SubmissionCategory::whereIn('id', $catIds)->pluck('id')->flip()->all();

                [$upsertRows, $deletePairs] = $this->buildMatrixOperations($matrixData, $validDocIds, $validCatIds);

                $this->applyMatrixOperations($upsertRows, $deletePairs);
            });
        }

        $request->session()->put(self::FILTER_SESSION_KEY, [
            'show_inactive' => $request->boolean('show_inactive'),
        ]);

        return redirect()->route('admin.documents.index')
            ->with('success', 'Matriks persyaratan dokumen per kategori berhasil diperbarui.');
    }

    /**
     * Kumpulkan daftar ID dokumen dan ID kategori unik dari payload matriks.
     *
     * @param  array<mixed, mixed>  $matrixData
     * @return array{0: list<int>, 1: list<int>}
     */
    private function extractMatrixIds(array $matrixData): array
    {
        $docIds = [];
        $catIds = [];

        foreach ($matrixData as $docId => $categorySettings) {
            if (! is_array($categorySettings)) {
                continue;
            }

            $normalizedDocId = filter_var($docId, FILTER_VALIDATE_INT);
            if ($normalizedDocId === false) {
                continue;
            }
            $docIds[] = $normalizedDocId;

            foreach ($categorySettings as $catId => $requirementStatus) {
                $normalizedCatId = filter_var($catId, FILTER_VALIDATE_INT);
                if ($normalizedCatId !== false) {
                    $catIds[] = $normalizedCatId;
                }
            }
        }

        return [array_values(array_unique($docIds)), array_values(array_unique($catIds))];
    }

    /**
     * Bangun daftar baris upsert dan pasangan delete setelah validasi pre-fetch ID.
     *
     * @param  array<mixed, mixed>  $matrixData
     * @param  array<int|string, mixed>  $validDocIds
     * @param  array<int|string, mixed>  $validCatIds
     * @return array{0: list<array<string, mixed>>, 1: list<array{category_id: int, document_type_id: int}>}
     */
    private function buildMatrixOperations(array $matrixData, array $validDocIds, array $validCatIds): array
    {
        $now = now();
        $upsertRows = [];
        $deletePairs = [];

        foreach ($matrixData as $docId => $categorySettings) {
            $normalizedDocId = filter_var($docId, FILTER_VALIDATE_INT);
            if (! is_array($categorySettings) || $normalizedDocId === false || ! isset($validDocIds[$normalizedDocId])) {
                continue;
            }

            foreach ($categorySettings as $catId => $requirementStatus) {
                $normalizedCatId = filter_var($catId, FILTER_VALIDATE_INT);
                if ($normalizedCatId === false || ! isset($validCatIds[$normalizedCatId])) {
                    continue;
                }

                $pairKey = "{$normalizedCatId}:{$normalizedDocId}";

                if ($requirementStatus === 'required' || $requirementStatus === 'wajib') {
                    unset($deletePairs[$pairKey]);
                    $upsertRows[$pairKey] = [
                        'category_id' => $normalizedCatId,
                        'document_type_id' => $normalizedDocId,
                        'is_required' => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                } elseif ($requirementStatus === 'optional' || $requirementStatus === 'opsional') {
                    unset($deletePairs[$pairKey]);
                    $upsertRows[$pairKey] = [
                        'category_id' => $normalizedCatId,
                        'document_type_id' => $normalizedDocId,
                        'is_required' => 0,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                } else {
                    // 'none' or 'tidak' or anything else
                    unset($upsertRows[$pairKey]);
                    $deletePairs[$pairKey] = [
                        'category_id' => $normalizedCatId,
                        'document_type_id' => $normalizedDocId,
                    ];
                }
            }
        }

        return [array_values($upsertRows), array_values($deletePairs)];
    }

    /**
     * Eksekusi batch upsert dan batch delete untuk tabel pivot category_documents.
     *
     * @param  list<array<string, mixed>>  $upsertRows
     * @param  list<array{category_id: int, document_type_id: int}>  $deletePairs
     */
    private function applyMatrixOperations(array $upsertRows, array $deletePairs): void
    {
        foreach (array_chunk($upsertRows, 100) as $chunk) {
            DB::table('category_documents')->upsert(
                $chunk,
                ['category_id', 'document_type_id'],
                ['is_required', 'updated_at']
            );
        }

        foreach (array_chunk($deletePairs, 200) as $chunk) {
            $grouped = [];
            foreach ($chunk as $pair) {
                $grouped[$pair['document_type_id']][] = $pair['category_id'];
            }

            DB::table('category_documents')
                ->where(function ($query) use ($grouped): void {
                    foreach ($grouped as $docId => $categoryIds) {
                        $query->orWhere(function ($subQuery) use ($docId, $categoryIds): void {
                            $subQuery->where('document_type_id', $docId)
                                ->whereIn('category_id', $categoryIds);
                        });
                    }
                })
                ->delete();
        }
    }

    /**
     * Simpan preferensi tampilan dokumen nonaktif di session (PRG privacy-first).
     */
    public function applyFilter(Request $request): RedirectResponse
    {
        $request->session()->put(self::FILTER_SESSION_KEY, [
            'show_inactive' => $request->boolean('show_inactive'),
        ]);

        return redirect()->route('admin.documents.index');
    }
}
