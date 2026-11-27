<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Enums\ContentType;
use App\Models\Scopes\ClientVisibleScope;
use Carbon\CarbonInterface;
use Database\Factories\ContentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['customer_id', 'title', 'type', 'brief', 'body', 'tone', 'due_date', 'assignee_id'])]
#[ScopedBy(ClientVisibleScope::class)]
class Content extends Model
{
    /** @use HasFactory<ContentFactory> */
    use HasFactory;

    public const TIMEZONE = 'Europe/Istanbul';

    protected $attributes = [
        'status' => 'draft',
        'version' => 0,
    ];

    protected function casts(): array
    {
        return [
            'type' => ContentType::class,
            'status' => ContentStatus::class,
            'due_date' => 'date:Y-m-d',
            'published_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /** Relative API path of an image of this content, or null. */
    public function imageUrl(?int $imageId): ?string
    {
        return $imageId ? "/api/contents/{$this->id}/images/{$imageId}" : null;
    }

    /** Subquery: the image of the content's last submission, which is what a client reviews or has approved. */
    public static function submittedImageQuery(): Builder
    {
        return ContentTransition::query()->select('image_id')
            ->whereColumn('content_transitions.content_id', 'contents.id')
            ->where('to_status', ContentStatus::InReview->value)
            ->orderByDesc('created_at')->orderByDesc('id')
            ->limit(1);
    }

    /** Adds `submitted_image_id` as one subquery, so client lists can show images without a query per row. */
    public function scopeWithSubmittedImage(Builder $query): void
    {
        $query->addSelect(['submitted_image_id' => self::submittedImageQuery()]);
    }

    /** @return HasMany<ContentTransition, $this> */
    public function transitions(): HasMany
    {
        return $this->hasMany(ContentTransition::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    /** Latest revision request that carried a note (for list cards). @return HasOne<ContentTransition, $this> */
    public function latestRevision(): HasOne
    {
        return $this->hasOne(ContentTransition::class)->ofMany(
            ['created_at' => 'max', 'id' => 'max'],
            fn ($q) => $q->where('to_status', ContentStatus::RevisionRequested->value)->whereNotNull('note'),
        );
    }

    public static function today(): string
    {
        return now(self::TIMEZONE)->toDateString();
    }

    /** Past due date (Istanbul calendar day) and not yet published. */
    public function scopeOverdue(Builder $query, ?CarbonInterface $today = null): void
    {
        $date = $today ? $today->copy()->setTimezone(self::TIMEZONE)->toDateString() : self::today();

        $query->where('due_date', '<', $date)
            ->where('status', '<>', ContentStatus::Published->value);
    }

    protected function isOverdue(): Attribute
    {
        return Attribute::get(fn (): bool => $this->status !== ContentStatus::Published
            && $this->due_date !== null
            && $this->due_date->toDateString() < self::today());
    }
}
