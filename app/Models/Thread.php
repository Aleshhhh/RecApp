<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ThreadStatus;
use Carbon\CarbonImmutable;
use Database\Factories\ThreadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $course_id
 * @property int|null $author_id
 * @property int|null $stored_file_id
 * @property string $title
 * @property string $body
 * @property ThreadStatus $status
 * @property int $views_count
 * @property CarbonImmutable|null $closed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'course_id',
    'author_id',
    'stored_file_id',
    'title',
    'body',
    'status',
    'views_count',
    'closed_at',
])]
class Thread extends Model
{
    /** @use HasFactory<ThreadFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'course_id' => 'integer',
            'author_id' => 'integer',
            'stored_file_id' => 'integer',
            'status' => ThreadStatus::class,
            'views_count' => 'integer',
            'closed_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'thread_tag')->orderBy('tags.name');
    }

    /**
     * @return list<string>
     */
    public function tagNames(): array
    {
        return $this->tags
            ->pluck('name')
            ->map(static fn (mixed $name): string => (string) $name)
            ->values()
            ->all();
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @return BelongsTo<StoredFile, $this>
     */
    public function storedFile(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class);
    }

    /**
     * @return HasMany<Reply, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(Reply::class)
            ->orderByDesc('is_correct')
            ->orderBy('created_at')
            ->orderBy('id');
    }

    /**
     * @return HasOne<Reply, $this>
     */
    public function correctReply(): HasOne
    {
        return $this->hasOne(Reply::class)->where('is_correct', true);
    }

    public function isOpen(): bool
    {
        return $this->status === ThreadStatus::Open;
    }

    /**
     * Closed without a solution the author may still choose one; once chosen on a closed thread it is final.
     */
    public function acceptsSolution(): bool
    {
        return $this->isOpen() || ! $this->replies()->where('is_correct', true)->exists();
    }

    public function isClosed(): bool
    {
        return $this->status === ThreadStatus::Closed;
    }

    /**
     * @param  Builder<Thread>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->where('status', ThreadStatus::Open->value);
    }

    /**
     * @param  Builder<Thread>  $query
     */
    #[Scope]
    protected function closed(Builder $query): void
    {
        $query->where('status', ThreadStatus::Closed->value);
    }

    /**
     * @param  Builder<Thread>  $query
     */
    #[Scope]
    protected function forCourse(Builder $query, int $courseId): void
    {
        $query->where('course_id', $courseId);
    }

    /**
     * @param  Builder<Thread>  $query
     */
    #[Scope]
    protected function unresolved(Builder $query): void
    {
        $query->where('status', ThreadStatus::Open->value)
            ->whereDoesntHave('replies', static fn (Builder $replyQuery): Builder => $replyQuery->where('is_correct', true));
    }
}
