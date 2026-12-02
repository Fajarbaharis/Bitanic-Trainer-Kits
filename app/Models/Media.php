<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Media extends Model
{
    use HasFactory;

    protected $table = 'media';

    protected $fillable = [
        'school_id',
        'name',
        'device_id',
        'media_slot',
        'planted_at',
        'soil_type_id',
        'activity_schedule_id',
        'plants',
        'plants_condition',
        'file_path',
        'file_name',
        'file_type',
        'file_size',
        'caption',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'media_slot' => 'integer',
            'planted_at' => 'date',
            'soil_type_id' => 'integer',
            'plants' => 'array',
            'plants_condition' => 'array',
            'file_size' => 'integer',
        ];
    }

    public function getSlotLabelAttribute(): ?string
    {
        return $this->media_slot ? "Media {$this->media_slot}" : null;
    }

    public function getHstAttribute(): ?int
    {
        if (! $this->planted_at) {
            return null;
        }

        return max(0, (int) $this->planted_at->startOfDay()->diffInDays(now()->startOfDay(), false));
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function soilType(): BelongsTo
    {
        return $this->belongsTo(SoilType::class);
    }

    public function activitySchedule(): BelongsTo
    {
        return $this->belongsTo(ActivitySchedule::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
