<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Visible;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property int $id
 * @property string $name
 * @property string $username
 * @property string $email
 * @property UserRole $role
 * @property bool $is_active
 * @property int $total_points
 * @property int $current_streak
 * @property int $longest_streak
 * @property CarbonImmutable|null $last_login_date
 * @property CarbonImmutable|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'name',
    'username',
    'email',
    'password',
    'role',
    'is_active',
    'total_points',
    'current_streak',
    'longest_streak',
    'last_login_date',
])]
// Allow-list: users are nested in JSON answers that every student can read.
#[Visible(['id', 'name', 'username'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'total_points' => 'integer',
            'current_streak' => 'integer',
            'longest_streak' => 'integer',
            'last_login_date' => 'immutable_date',
            'email_verified_at' => 'immutable_datetime',
            'password' => 'hashed',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return HasOne<StudentProfile, $this>
     */
    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    /**
     * @return HasMany<AccessLog, $this>
     */
    public function accessLogs(): HasMany
    {
        return $this->hasMany(AccessLog::class);
    }

    /**
     * @return HasMany<UserBadge, $this>
     */
    public function userBadges(): HasMany
    {
        return $this->hasMany(UserBadge::class);
    }

    /**
     * @return HasMany<UserEventCounter, $this>
     */
    public function eventCounters(): HasMany
    {
        return $this->hasMany(UserEventCounter::class);
    }

    /**
     * @return HasMany<CourseEnrollment, $this>
     */
    public function courseEnrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    /**
     * @return BelongsToMany<Course, $this>
     */
    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_enrollments')
            ->withPivot(['is_elective', 'enrolled_at'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<StoredFile, $this>
     */
    public function storedFiles(): HasMany
    {
        return $this->hasMany(StoredFile::class, 'uploader_id');
    }

    /**
     * @return HasMany<Material, $this>
     */
    public function materials(): HasMany
    {
        return $this->hasMany(Material::class, 'author_id');
    }

    /**
     * @return HasMany<StudyPlan, $this>
     */
    public function studyPlans(): HasMany
    {
        return $this->hasMany(StudyPlan::class, 'author_id');
    }

    /**
     * @return HasMany<StudyPlanProgress, $this>
     */
    public function studyPlanProgresses(): HasMany
    {
        return $this->hasMany(StudyPlanProgress::class);
    }

    /**
     * @return HasMany<QuizAttempt, $this>
     */
    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    /**
     * @return HasMany<QuestionReport, $this>
     */
    public function questionReports(): HasMany
    {
        return $this->hasMany(QuestionReport::class, 'reporter_id');
    }

    /**
     * @return HasMany<Thread, $this>
     */
    public function threads(): HasMany
    {
        return $this->hasMany(Thread::class, 'author_id');
    }

    /**
     * @return HasMany<Reply, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(Reply::class, 'author_id');
    }

    /**
     * @return BelongsToMany<Badge, $this>
     */
    public function badges(): BelongsToMany
    {
        return $this->belongsToMany(Badge::class, 'user_badges')
            ->withPivot(['points_awarded', 'awarded_at', 'notified_at'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<GamificationTransaction, $this>
     */
    public function gamificationTransactions(): HasMany
    {
        return $this->hasMany(GamificationTransaction::class);
    }

    /**
     * @return HasMany<SystemEventLog, $this>
     */
    public function systemEventLogs(): HasMany
    {
        return $this->hasMany(SystemEventLog::class, 'actor_user_id');
    }

    /**
     * @return HasMany<SystemParameter, $this>
     */
    public function updatedSystemParameters(): HasMany
    {
        return $this->hasMany(SystemParameter::class, 'updated_by_user_id');
    }

    /**
     * @return HasMany<CourseArchive, $this>
     */
    public function archivedCourses(): HasMany
    {
        return $this->hasMany(CourseArchive::class, 'archived_by_user_id');
    }

    /**
     * @return HasMany<MaterialReview, $this>
     */
    public function materialReviews(): HasMany
    {
        return $this->hasMany(MaterialReview::class);
    }

    /**
     * @return HasMany<DailyMission, $this>
     */
    public function dailyMissions(): HasMany
    {
        return $this->hasMany(DailyMission::class);
    }

    /**
     * The streak to display: 0 once a whole Europe/Rome day has passed without access.
     * The stored value stays, because the engine compares the last access with yesterday itself.
     */
    public function activeStreak(): int
    {
        $yesterday = CarbonImmutable::now('Europe/Rome')->subDay()->toDateString();

        return $this->last_login_date?->toDateString() >= $yesterday ? $this->current_streak : 0;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isStudent(): bool
    {
        return $this->role === UserRole::Student;
    }

    public function firstName(): string
    {
        $first = explode(' ', trim($this->name), 2)[0];

        return $first !== '' ? $first : $this->username;
    }

    /**
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function students(Builder $query): void
    {
        $query->where('role', UserRole::Student->value);
    }
}
