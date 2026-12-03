<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DocumentTypeRequest;
use App\Models\DocumentType;
use App\Models\RegistrationDocument;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DocumentTypeController extends Controller
{
    public const FILTER_SESSION_KEY = 'admin.document_types.filters';

    /**
     * Display a listing of master document types.
     */
    public function index(Request $request): View
    {
        $rawFilters = $request->session()->has(self::FILTER_SESSION_KEY)
            ? (array) $request->session()->get(self::FILTER_SESSION_KEY, [])
            : [
                'status' => $request->query('status', 'active'),
                'q' => $request->query('q', ''),
            ];

        $activeFilters = $this->normalizeFilters($rawFilters);
        $status = $activeFilters['status'];
        $search = $activeFilters['q'];

        $query = DocumentType::withCount(['categories', 'registrationDocuments']);

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('allowed_extensions', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $documentTypes = $query->orderBy('id', 'asc')->paginate(10);

        $typeStats = DocumentType::query()
            ->selectRaw('
                COUNT(*) AS total_types,
                COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) AS active_types,
                COALESCE(SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END), 0) AS inactive_types
            ')
            ->toBase()
            ->first();

        $totalTypes = (int) ($typeStats->total_types ?? 0);
        $activeTypes = (int) ($typeStats->active_types ?? 0);
        $inactiveTypes = (int) ($typeStats->inactive_types ?? 0);
        $totalRegistrations = RegistrationDocument::count();

        return view('admin.document-types.index', compact(
            'documentTypes',
            'status',
            'search',
            'totalTypes',
            'activeTypes',
            'inactiveTypes',
            'totalRegistrations',
            'activeFilters'
        ));
    }

    /**
     * Simpan filter jenis dokumen ke session (PRG privacy-first).
     */
    public function applyFilter(Request $request): RedirectResponse
    {
        $current = $this->normalizeFilters((array) $request->session()->get(self::FILTER_SESSION_KEY, []));

        if ($request->has('switch_status')) {
            $filters = $this->normalizeFilters([
                'status' => $request->input('switch_status', 'active'),
                'q' => $current['q'],
            ]);
        } else {
            $filters = $this->normalizeFilters([
                'status' => $request->input('status', 'active'),
                'q' => $request->input('q', ''),
            ]);
        }

        $request->session()->put(self::FILTER_SESSION_KEY, $filters);

        return redirect()->route('admin.document-types.index');
    }

    /**
     * Reset filter jenis dokumen.
     */
    public function resetFilter(Request $request): RedirectResponse
    {
        $request->session()->forget(self::FILTER_SESSION_KEY);

        return redirect()->route('admin.document-types.index');
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{status: string, q: string}
     */
    private function normalizeFilters(array $input): array
    {
        $rawStatus = is_scalar($input['status'] ?? null)
            ? strtolower(trim((string) $input['status']))
            : '';
        $status = in_array($rawStatus, ['active', 'inactive', 'all'], true)
            ? $rawStatus
            : 'active';

        $search = is_scalar($input['q'] ?? null) ? trim((string) $input['q']) : '';

        return [
            'status' => $status,
            'q' => $search,
        ];
    }

    /**
     * Show the form for creating a new document type.
     */
    public function create(): View
    {
        return view('admin.document-types.create');
    }

    /**
     * Store a newly created document type in storage.
     */
    public function store(DocumentTypeRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $documentType = DocumentType::create($validated);

        return redirect()->route('admin.document-types.index')
            ->with('success', "Jenis dokumen '{$documentType->name}' berhasil ditambahkan.");
    }

    /**
     * Show the form for editing the specified document type.
     */
    public function edit(DocumentType $documentType): View
    {
        return view('admin.document-types.edit', compact('documentType'));
    }

    /**
     * Update the specified document type in storage.
     */
    public function update(DocumentTypeRequest $request, DocumentType $documentType): RedirectResponse
    {
        $validated = $request->validated();

        $documentType->update($validated);

        return redirect()->route('admin.document-types.index')
            ->with('success', "Jenis dokumen '{$documentType->name}' berhasil diperbarui.");
    }

    /**
     * Toggle the active status of the specified document type.
     */
    public function toggleStatus(DocumentType $documentType): RedirectResponse
    {
        $documentType->is_active = ! $documentType->is_active;
        $documentType->save();

        $statusText = $documentType->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->back(fallback: route('admin.document-types.index'))
            ->with('success', "Status jenis dokumen '{$documentType->name}' berhasil {$statusText}.");
    }

    /**
     * Remove the specified document type from storage.
     */
    public function destroy(DocumentType $documentType): RedirectResponse
    {
        if ($documentType->registrationDocuments()->exists()) {
            return redirect()->route('admin.document-types.index')
                ->with('error', "Jenis dokumen '{$documentType->name}' tidak dapat dihapus karena sudah ada berkas pemohon yang mengunggah dokumen ini.");
        }

        $name = $documentType->name;
        $documentType->categories()->detach();
        $documentType->delete();

        return redirect()->route('admin.document-types.index')
            ->with('success', "Jenis dokumen '{$name}' berhasil dihapus.");
    }
}
