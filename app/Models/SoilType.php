<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SoilType extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'is_global',
        'name',
        'code',
        'description',
        'characteristics',
        'ideal_ph_min',
        'ideal_ph_max',
        'ideal_ec_min',
        'ideal_ec_max',
        'ideal_moisture_min',
        'ideal_moisture_max',
        'recommended_crops',
    ];

    protected function casts(): array
    {
        return [
            'school_id' => 'integer',
            'is_global' => 'boolean',
            'ideal_ph_min' => 'decimal:2',
            'ideal_ph_max' => 'decimal:2',
            'ideal_ec_min' => 'decimal:2',
            'ideal_ec_max' => 'decimal:2',
            'ideal_moisture_min' => 'decimal:2',
            'ideal_moisture_max' => 'decimal:2',
            'recommended_crops' => 'array',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function scopeGlobal(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where('is_global', true)->orWhereNull('school_id');
        });
    }

    public function scopeForSchool(Builder $query, ?int $schoolId): Builder
    {
        if (! $schoolId) {
            return $query->where(function (Builder $q) {
                $q->where('is_global', true)->orWhereNull('school_id');
            });
        }

        return $query->where(function (Builder $q) use ($schoolId) {
            $q->where('is_global', true)
                ->orWhereNull('school_id')
                ->orWhere('school_id', $schoolId);
        });
    }
}
