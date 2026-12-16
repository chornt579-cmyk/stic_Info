<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     * Sensitive fields like role, status, and approved_at are guarded.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'department_id',
        'class_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Always normalize email addresses to trimmed lowercase to prevent case-only duplicate accounts.
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value !== null ? mb_strtolower(trim($value)) : null,
        );
    }

    // Role Helpers
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isTeacher(): bool
    {
        return $this->role === 'teacher';
    }

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    public function isApproved(): bool
    {
        return $this->status === 'active';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function approve(): void
    {
        $this->status = 'active';
        $this->approved_at = now();
        $this->save();
    }

    public function reject(): void
    {
        $this->status = 'rejected';
        $this->save();
    }

    public function suspend(): void
    {
        $this->status = 'suspended';
        $this->save();
    }

    public function activate(): void
    {
        $this->status = 'active';
        $this->save();
    }

    /**
     * Validation rules shared by student and teacher profile updates.
     *
     * @return array<string, mixed>
     */
    public static function profileUpdateRules(): array
    {
        return [
            'phone' => ['nullable', 'string', 'regex:/^[0-9+\s-]{8,20}$/'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'avatar_data' => ['nullable', 'string', 'max:350000', 'regex:/^data:image\/(jpeg|png|webp);base64,[A-Za-z0-9+\/=]+$/'],
            'remove_avatar' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Apply or clear the user's profile avatar from an uploaded file or pre-resized data URI.
     *
     * @return 'updated'|'removed'|null
     */
    public function applyAvatarUpdate(?UploadedFile $file, ?string $dataUri, bool $remove = false): ?string
    {
        if ($remove) {
            if ($this->avatar !== null) {
                $this->avatar = null;

                return 'removed';
            }

            return null;
        }

        if ($file && $file->isValid()) {
            $raw = @file_get_contents($file->getRealPath());
            if ($raw === false || @getimagesizefromstring($raw) === false) {
                return null;
            }

            $mime = $file->getMimeType() ?: 'image/jpeg';
            if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                $mime = 'image/jpeg';
            }

            $this->avatar = 'data:' . $mime . ';base64,' . base64_encode($raw);

            return 'updated';
        }

        if (is_string($dataUri) && $dataUri !== '') {
            if (preg_match('/^data:image\/(jpeg|png|webp);base64,([A-Za-z0-9+\/=]+)$/', $dataUri, $matches)) {
                $binary = base64_decode($matches[2], true);
                if ($binary !== false && @getimagesizefromstring($binary) !== false) {
                    $this->avatar = 'data:image/' . $matches[1] . ';base64,' . base64_encode($binary);

                    return 'updated';
                }
            }
        }

        return null;
    }

    // Relationships
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function teachingClasses(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'teacher_classes', 'teacher_id', 'class_id')
            ->withPivot('subject')
            ->withTimestamps();
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'teacher_id');
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class, 'author_id');
    }
}
