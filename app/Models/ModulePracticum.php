<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ModulePracticum extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'is_global',
        'created_by',
        'meeting_number',
        'title',
        'subtitle',
        'duration_minutes',
        'badge',
        'capaian_pembelajaran',
        'tujuan_pembelajaran',
        'alat_bahan',
        'theory_summary',
        'wiring_pinout',
        'steps',
        'rubric',
        'lks_questions',
        'pdf_path',
    ];

    protected function casts(): array
    {
        return [
            'school_id' => 'integer',
            'is_global' => 'boolean',
            'created_by' => 'integer',
            'meeting_number' => 'integer',
            'duration_minutes' => 'integer',
            'tujuan_pembelajaran' => 'array',
            'alat_bahan' => 'array',
            'wiring_pinout' => 'array',
            'steps' => 'array',
            'rubric' => 'array',
            'lks_questions' => 'array',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function studentReports(): HasMany
    {
        return $this->hasMany(StudentReport::class, 'module_id');
    }

    public function activitySchedules(): HasMany
    {
        return $this->hasMany(ActivitySchedule::class, 'module_practicum_id');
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

    public function isCustom(): bool
    {
        return ! $this->is_global && $this->school_id !== null;
    }

    public function isGlobal(): bool
    {
        return (bool) $this->is_global || $this->school_id === null;
    }
}
