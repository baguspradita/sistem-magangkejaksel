<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'registration_id',
    'document_type_id',
    'file_path',
    'original_name',
    'file_size_kb',
    'file_extension',
    'status',
    'keterangan',
    'verified_by',
    'verified_at',
])]
class RegistrationDocument extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (RegistrationDocument $document): void {
            if (empty($document->uuid)) {
                $document->uuid = (string) Str::uuid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected function casts(): array
    {
        return [
            'registration_id' => 'integer',
            'document_type_id' => 'integer',
            'file_size_kb' => 'integer',
            'verified_by' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by')->withTrashed();
    }

    public function verifier(): BelongsTo
    {
        return $this->verifiedBy();
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isSah(): bool
    {
        return $this->status === 'sah';
    }

    public function isDitolak(): bool
    {
        return $this->status === 'ditolak';
    }

    public const STATUS_LABELS = [
        'pending' => 'Menunggu Telaah',
        'sah' => 'Diterima',
        'ditolak' => 'Ditolak',
    ];

    public static function statusLabelFor(?string $status): string
    {
        return self::STATUS_LABELS[$status ?? ''] ?? 'Menunggu Telaah';
    }

    public function statusLabel(): string
    {
        return self::statusLabelFor($this->status);
    }

    public function isReuploaded(): bool
    {
        if ($this->status !== 'pending') {
            return false;
        }

        if ($this->created_at && $this->updated_at && $this->updated_at->gt($this->created_at)) {
            return true;
        }

        return false;
    }
}
