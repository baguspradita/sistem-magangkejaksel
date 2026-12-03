<?php

namespace App\Http\Requests\Admin;

use App\Models\SubmissionCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $routeCategory = $this->route('category');
        $category = $routeCategory instanceof SubmissionCategory ? $routeCategory : null;

        $payload = [
            'has_abstract' => $this->boolean('has_abstract'),
            'is_active' => $this->has('is_active')
                ? $this->boolean('is_active')
                : ($category?->is_active ?? true),
        ];

        if ($this->filled('sort_order')) {
            $rawSortOrder = $this->input('sort_order');
            if (is_scalar($rawSortOrder) && preg_match('/^-?\d+$/', trim((string) $rawSortOrder)) === 1) {
                $payload['sort_order'] = (int) trim((string) $rawSortOrder);
            }
        } elseif (! $category) {
            $payload['sort_order'] = 0;
        }

        $this->merge($payload);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'required_document_items' => ['nullable', 'array'],
            'required_document_items.*' => ['nullable', 'string', 'max:255'],
            'has_abstract' => ['boolean'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'study_program_ids' => ['nullable', 'array'],
            'study_program_ids.*' => ['exists:study_programs,id'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.max' => 'Nama kategori maksimal 255 karakter.',
            'description.max' => 'Deskripsi kategori maksimal 5000 karakter.',
            'required_document_items.array' => 'Daftar rincian berkas persyaratan tidak valid.',
            'required_document_items.*.string' => 'Setiap item berkas persyaratan harus berupa teks.',
            'required_document_items.*.max' => 'Setiap item berkas persyaratan maksimal 255 karakter.',
            'sort_order.integer' => 'Urutan tampil harus berupa angka.',
            'study_program_ids.*.exists' => 'Program studi yang dipilih tidak valid.',
        ];
    }
}
