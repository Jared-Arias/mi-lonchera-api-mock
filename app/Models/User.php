<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'institution_id',
        'institution_name',
        'bar_id',
        'course',
        'parallel',
        'shift',
        'purchase_status',
        'is_active',
        'daily_limit',
        'available_balance',
        'restrictions',
        'allowed_slots',
        'low_balance_threshold',
        'notify_on_purchase',
        'guardian_id',
        'api_token',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'api_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'restrictions' => 'array',
            'allowed_slots' => 'array',
            'low_balance_threshold' => 'float',
            'notify_on_purchase' => 'boolean',
            'is_active' => 'boolean',
            'daily_limit' => 'float',
            'available_balance' => 'float',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->role === 'super_admin' && $this->is_active !== false;
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class, 'institution_id');
    }

    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class, 'user_id');
    }

    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'guardian_student', 'student_id', 'guardian_id')
            ->withPivot(['relationship', 'is_primary'])
            ->withTimestamps();
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'guardian_student', 'guardian_id', 'student_id')
            ->withPivot(['relationship', 'is_primary'])
            ->withTimestamps();
    }

    public function allergens(): BelongsToMany
    {
        return $this->belongsToMany(Allergen::class, 'student_allergens', 'student_id', 'allergen_id')
            ->withPivot(['consented_by', 'consented_at'])
            ->withTimestamps();
    }

    public function pushTokens(): HasMany
    {
        return $this->hasMany(DevicePushToken::class);
    }

    /**
     * Keep the normalized 3FN student_profiles & pivot tables in sync on every student write.
     */
    public function syncNormalizedStudentData(?int $consentedById = null): void
    {
        if ($this->role !== 'student') {
            return;
        }

        if (Schema::hasTable('student_profiles')) {
            StudentProfile::updateOrCreate(
                ['user_id' => $this->id],
                [
                    'course' => $this->course,
                    'parallel' => $this->parallel,
                    'shift' => $this->shift,
                    'purchase_status' => $this->purchase_status ?? 'enabled',
                    'daily_limit' => (float) ($this->daily_limit ?? 12.00),
                    'available_balance' => (float) ($this->available_balance ?? 0.00),
                    'low_balance_threshold' => (float) ($this->low_balance_threshold ?? 5.00),
                    'notify_on_purchase' => (bool) ($this->notify_on_purchase ?? true),
                ]
            );
        }

        if ($this->guardian_id && Schema::hasTable('guardian_student')) {
            DB::table('guardian_student')->insertOrIgnore([
                'guardian_id' => $this->guardian_id,
                'student_id' => $this->id,
                'relationship' => 'representante',
                'is_primary' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (Schema::hasTable('allergens') && Schema::hasTable('student_allergens')) {
            $names = collect($this->restrictions ?? [])
                ->map(fn ($v) => trim((string) $v))
                ->filter()
                ->unique()
                ->values();

            $allergenIds = [];
            foreach ($names as $name) {
                $allergen = Allergen::firstOrCreate(['name' => $name]);
                $allergenIds[$allergen->id] = [
                    'consented_by' => $consentedById ?? $this->guardian_id,
                    'consented_at' => now(),
                ];
            }

            $this->allergens()->sync($allergenIds);
        }
    }
}
