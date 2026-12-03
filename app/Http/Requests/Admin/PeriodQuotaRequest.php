<?php

namespace App\Http\Requests\Admin;

use App\Models\SubmissionCategory;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PeriodQuotaRequest extends FormRequest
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
        $period = $this->route('period');
        $quotas = $this->input('quotas', []);

        $magangHukumId = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_HUKUM)->value('id');
        $magangNonHukumId = SubmissionCategory::where('slug', SubmissionCategory::SLUG_MAGANG_NON_HUKUM)->value('id');

        $categoryQuotaHukum = ($magangHukumId && is_array($quotas) && array_key_exists($magangHukumId, $quotas) && $quotas[$magangHukumId] !== null && $quotas[$magangHukumId] !== '')
            ? $this->castStrictIntegerOrRaw($quotas[$magangHukumId])
            : null;

        $categoryQuotaNonHukum = ($magangNonHukumId && is_array($quotas) && array_key_exists($magangNonHukumId, $quotas) && $quotas[$magangNonHukumId] !== null && $quotas[$magangNonHukumId] !== '')
            ? $this->castStrictIntegerOrRaw($quotas[$magangNonHukumId])
            : null;

        $defaultHukum = $period?->kuota_hukum ?? SubmissionCategory::MAX_MAGANG_QUOTA;
        $defaultNonHukum = $period?->kuota_non_hukum_sma ?? SubmissionCategory::MAX_MAGANG_QUOTA;

        $this->merge([
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : true,
            'kuota_hukum' => $this->filled('kuota_hukum')
                ? $this->castStrictIntegerOrRaw($this->input('kuota_hukum'))
                : ($categoryQuotaHukum ?? $defaultHukum),
            'kuota_non_hukum_sma' => $this->filled('kuota_non_hukum_sma')
                ? $this->castStrictIntegerOrRaw($this->input('kuota_non_hukum_sma'))
                : ($categoryQuotaNonHukum ?? $defaultNonHukum),
        ]);
    }

    /**
     * Cast string/nilai ke integer hanya jika merupakan integer murni; selain itu biarkan mentah agar ditolak validator.
     */
    private function castStrictIntegerOrRaw(mixed $value): mixed
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && preg_match('/^-?\d+$/', trim($value)) === 1) {
            return (int) trim($value);
        }

        return $value;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'registration_start_at' => ['required', 'date'],
            'registration_end_at' => ['required', 'date', 'after_or_equal:registration_start_at'],
            'internship_start_date' => [
                'required',
                'date',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $regEndRaw = $this->input('registration_end_at');
                    if (blank($regEndRaw) || blank($value)) {
                        return;
                    }

                    try {
                        $internStartDate = Carbon::parse((string) $value)->startOfDay();
                        $regEndDate = Carbon::parse((string) $regEndRaw)->startOfDay();
                        if ($internStartDate->lt($regEndDate)) {
                            $fail('Tanggal mulai magang tidak boleh sebelum tanggal tutup pendaftaran.');
                        }
                    } catch (\Throwable) {
                        // Format tanggal ditangani oleh rule 'date'.
                    }
                },
            ],
            'internship_end_date' => ['required', 'date', 'after_or_equal:internship_start_date'],
            'is_active' => ['boolean'],
            'kuota_hukum' => ['required', 'integer', 'min:0', 'max:'.SubmissionCategory::MAX_MAGANG_QUOTA],
            'kuota_non_hukum_sma' => ['required', 'integer', 'min:0', 'max:'.SubmissionCategory::MAX_MAGANG_QUOTA],
            'quotas' => ['nullable', 'array'],
            'quotas.*' => ['nullable', 'integer', 'min:0'],
        ];

        $magangIds = SubmissionCategory::whereIn('slug', SubmissionCategory::MAGANG_SLUGS)->pluck('id');
        foreach ($magangIds as $magangId) {
            $rules["quotas.{$magangId}"] = ['nullable', 'integer', 'min:0', 'max:'.SubmissionCategory::MAX_MAGANG_QUOTA];
        }

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [
            'name.required' => 'Nama periode/gelombang wajib diisi.',
            'name.max' => 'Nama periode maksimal 255 karakter.',
            'registration_start_at.required' => 'Waktu mulai pendaftaran wajib diisi.',
            'registration_start_at.date' => 'Format waktu mulai pendaftaran tidak valid.',
            'registration_end_at.required' => 'Waktu selesai pendaftaran wajib diisi.',
            'registration_end_at.after_or_equal' => 'Waktu selesai pendaftaran harus sama atau setelah waktu mulai.',
            'internship_start_date.required' => 'Tanggal mulai magang wajib diisi.',
            'internship_start_date.after_or_equal' => 'Tanggal mulai magang harus sama atau setelah penutupan pendaftaran.',
            'internship_end_date.required' => 'Tanggal selesai magang wajib diisi.',
            'internship_end_date.after_or_equal' => 'Tanggal selesai magang harus sama atau setelah tanggal mulai magang.',
            'kuota_hukum.required' => 'Kuota Magang Hukum wajib diisi.',
            'kuota_hukum.integer' => 'Kuota Magang Hukum harus berupa angka.',
            'kuota_hukum.min' => 'Kuota Magang Hukum minimal 0.',
            'kuota_hukum.max' => 'Kuota Magang Hukum maksimal 25 peserta.',
            'kuota_non_hukum_sma.required' => 'Kuota Non-Hukum & SMA/SMK wajib diisi.',
            'kuota_non_hukum_sma.integer' => 'Kuota Non-Hukum & SMA/SMK harus berupa angka.',
            'kuota_non_hukum_sma.min' => 'Kuota Non-Hukum & SMA/SMK minimal 0.',
            'kuota_non_hukum_sma.max' => 'Kuota Magang/PKL Non-Hukum & SMA/SMK maksimal 25 peserta.',
            'quotas.*.integer' => 'Kapasitas kuota harus berupa angka.',
            'quotas.*.min' => 'Kapasitas kuota tidak boleh kurang dari 0.',
        ];

        $magangCategories = SubmissionCategory::whereIn('slug', SubmissionCategory::MAGANG_SLUGS)->get();
        foreach ($magangCategories as $cat) {
            $messages["quotas.{$cat->id}.max"] = "Kuota {$cat->name} maksimal 25 peserta.";
        }

        return $messages;
    }
}
