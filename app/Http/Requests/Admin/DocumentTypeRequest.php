<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class DocumentTypeRequest extends FormRequest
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
        $extensions = $this->input('allowed_extensions');
        if (is_array($extensions)) {
            $extensions = implode(',', array_map('trim', array_filter($extensions)));
        } elseif (is_string($extensions)) {
            $extensions = strtolower(str_replace(' ', '', $extensions));
        }

        $maxSizeKb = 2048;
        if ($this->filled('max_size_kb')) {
            $rawMaxSizeKb = $this->input('max_size_kb');
            if (is_int($rawMaxSizeKb)) {
                $maxSizeKb = $rawMaxSizeKb;
            } elseif (is_string($rawMaxSizeKb) && preg_match('/^-?\d+$/', trim($rawMaxSizeKb)) === 1) {
                $maxSizeKb = (int) trim($rawMaxSizeKb);
            } else {
                $maxSizeKb = $rawMaxSizeKb;
            }
        }

        $this->merge([
            'allowed_extensions' => $extensions,
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : true,
            'max_size_kb' => $maxSizeKb,
        ]);
    }

    private const ALLOWED_SAFE_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'zip', 'rar'];

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'allowed_extensions' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $items = array_values(array_filter(array_map(
                        fn (string $ext): string => ltrim(strtolower(trim($ext)), '.'),
                        explode(',', (string) $value)
                    )));

                    if ($items === []) {
                        $fail('Ekstensi file yang diizinkan wajib diisi.');

                        return;
                    }

                    $invalid = array_diff($items, self::ALLOWED_SAFE_EXTENSIONS);
                    if ($invalid !== []) {
                        $fail('Ekstensi file tidak diizinkan demi keamanan: '.implode(', ', $invalid).'.');
                    }
                },
            ],
            'max_size_kb' => ['required', 'integer', 'min:100', 'max:20480'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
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
            'name.required' => 'Nama jenis dokumen wajib diisi.',
            'name.max' => 'Nama jenis dokumen maksimal 255 karakter.',
            'allowed_extensions.required' => 'Ekstensi file yang diizinkan wajib diisi.',
            'max_size_kb.required' => 'Ukuran maksimal berkas wajib diisi.',
            'max_size_kb.integer' => 'Ukuran maksimal berkas harus berupa angka KB.',
            'max_size_kb.min' => 'Ukuran maksimal berkas minimal 100 KB.',
            'max_size_kb.max' => 'Ukuran maksimal berkas tidak boleh melebihi 20480 KB (20 MB).',
            'description.max' => 'Deskripsi jenis dokumen maksimal 2000 karakter.',
        ];
    }
}
