<?php

namespace App\Models;

use App\Http\Controllers\StorageFileController;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KycSubmission extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'nationality',
        'citizenship_type',
        'country',
        'phone',
        'date_of_birth',
        'address',
        'occupation',
        'id_number',
        'id_front',
        'id_back',
        'selfie',
        'status',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    protected function idFrontUrl(): Attribute
    {
        return $this->buildFileUrl('id_front');
    }

    protected function idBackUrl(): Attribute
    {
        return $this->buildFileUrl('id_back');
    }

    protected function selfieUrl(): Attribute
    {
        return $this->buildFileUrl('selfie');
    }

    private function buildFileUrl(string $column)
    {
        return Attribute::make(
            get: function () use ($column): ?string {
                if (! $this->{$column}) {
                    return null;
                }

                // Private uploads resolve to the authenticated /secure-files/ route
                return StorageFileController::url($this->{$column});
            },
        );
    }
}
