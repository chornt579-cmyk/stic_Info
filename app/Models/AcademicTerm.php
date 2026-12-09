<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class AcademicTerm extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Explicit mass-assignable attributes.
     * Note: is_active is intentionally guarded and mutated via activateTerm().
     *
     * @var list<string>
     */
    protected $fillable = [
        'academic_year',
        'semester',
        'name',
        'name_kh',
        'start_date',
        'end_date',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'semester' => 'integer',
            'is_active' => 'boolean',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'academic_term_id');
    }

    /**
     * Retrieve the currently active academic term, if any.
     */
    public static function active(): ?self
    {
        return static::where('is_active', true)->first();
    }

    /**
     * Atomically activate the given academic term and deactivate all others.
     */
    public static function activateTerm(self $term): self
    {
        return DB::transaction(function () use ($term) {
            static::query()->lockForUpdate()->get();

            static::where('is_active', true)
                ->where('id', '!=', $term->id)
                ->update(['is_active' => false]);

            $term->is_active = true;
            $term->save();

            return $term->fresh();
        });
    }

    /**
     * Localized display label for the academic term.
     */
    public function getDisplayNameAttribute(): string
    {
        if (app()->getLocale() === 'km' && !empty($this->name_kh)) {
            return $this->name_kh;
        }

        if (!empty($this->name)) {
            return $this->name;
        }

        return "{$this->academic_year} — " . __('messages.semester_number', ['number' => $this->semester]);
    }
}
