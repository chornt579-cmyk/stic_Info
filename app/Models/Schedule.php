<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Schedule extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'academic_term_id',
        'class_id',
        'teacher_id',
        'room_id',
        'subject',
        'day_of_week',
        'shift',
        'room',
        'start_time',
        'end_time',
    ];

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class, 'academic_term_id');
    }

    public function scopeForTerm($query, ?int $termId)
    {
        if ($termId !== null) {
            return $query->where('academic_term_id', $termId);
        }

        return $query;
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function roomRelation(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    /**
     * Format a stored 24-hour HH:MM(:SS) string as 12-hour AM/PM (e.g. 13:00 -> 1:00 PM).
     */
    public static function formatTime12h(?string $time): string
    {
        if (!$time) {
            return '';
        }

        $clean = substr(trim($time), 0, 5);
        try {
            return \Illuminate\Support\Carbon::createFromFormat('H:i', $clean)->format('g:i A');
        } catch (\Throwable) {
            return $clean;
        }
    }

    /**
     * Get 12-hour formatted start/end range (e.g. 12:00 PM - 1:00 PM).
     */
    public function getFormattedTimeRangeAttribute(): string
    {
        if ($this->start_time && $this->end_time) {
            return self::formatTime12h($this->start_time) . ' - ' . self::formatTime12h($this->end_time);
        }

        return '';
    }

    /**
     * Get display room name from either formal Room entity or legacy string.
     */
    public function getDisplayRoomAttribute(): string
    {
        if ($this->roomRelation) {
            return $this->roomRelation->display_name;
        }

        return $this->room ?? 'N/A';
    }
}
