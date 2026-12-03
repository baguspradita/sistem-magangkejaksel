<?php

namespace App\Http\Requests\Admin;

use App\Models\StudyProgram;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudyProgramRequest extends FormRequest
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
        $this->merge([
            'name' => trim((string) $this->input('name', '')),
            'kategori' => strtoupper(trim((string) $this->input('kategori', ''))),
            'faculty' => $this->filled('faculty') ? trim((string) $this->input('faculty')) : null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $studyProgram = $this->route('studyProgram');
        $studyProgramId = $studyProgram instanceof StudyProgram ? $studyProgram->id : $studyProgram;

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('study_programs', 'name')
                    ->where(fn ($query) => $query->where('kategori', $this->input('kategori')))
                    ->ignore($studyProgramId),
            ],
            'kategori' => [
                'required',
                'string',
                Rule::in([
                    StudyProgram::KATEGORI_HUKUM,
                    StudyProgram::KATEGORI_NON_HUKUM,
                    StudyProgram::KATEGORI_SMA_SMK,
                ]),
            ],
            'faculty' => ['nullable', 'string', 'max:255'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:submission_categories,id'],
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
            'name.required' => 'Nama program studi / jurusan wajib diisi.',
            'name.max' => 'Nama program studi / jurusan maksimal 255 karakter.',
            'name.unique' => 'Program studi / jurusan dengan nama tersebut sudah terdaftar pada kelompok yang sama.',
            'kategori.required' => 'Kelompok / kategori program studi wajib dipilih.',
            'kategori.in' => 'Kelompok program studi tidak valid.',
            'faculty.max' => 'Nama fakultas / sekolah maksimal 255 karakter.',
            'category_ids.array' => 'Format kategori pengajuan tidak valid.',
            'category_ids.*.exists' => 'Kategori pengajuan yang dipilih tidak terdaftar.',
        ];
    }
}
