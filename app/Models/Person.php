<?php

namespace App\Models;

use Database\Factories\PersonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable(['first_name', 'last_name', 'birth_year', 'parent_id'])]
class Person extends Model
{
    /** @use HasFactory<PersonFactory> */
    use HasFactory, LogsActivity;

    /**
     * Ids of the children captured just before a delete. The database clears their `parent_id`
     * (ON DELETE SET NULL) without Eloquent events, so this is the only place they can be recorded.
     *
     * @var list<int>
     */
    private array $childIdsBeforeDelete = [];

    protected static function booted(): void
    {
        static::deleting(function (Person $person): void {
            $person->childIdsBeforeDelete = $person->children()->pluck('id')->all();
        });
    }

    /**
     * Get the person's parent.
     *
     * @return BelongsTo<Person, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'parent_id');
    }

    /**
     * Get the person's children.
     *
     * @return HasMany<Person, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Person::class, 'parent_id');
    }

    /**
     * "Ana Horvat (1950)", or "Ana Horvat" when the birth year is unknown.
     */
    public function label(): string
    {
        $name = "{$this->first_name} {$this->last_name}";

        return $this->birth_year === null ? $name : "{$name} ({$this->birth_year})";
    }

    /**
     * Activity log: every create, update and delete, with the changed fields (old and new values).
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('people')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $eventName): string => match (true) {
                $eventName === 'created' => "Created {$this->label()}",
                $eventName === 'deleted' => "Deleted {$this->label()}",
                $this->wasChanged('parent_id') => "Moved {$this->label()} from {$this->parentLabel($this->getOriginal('parent_id'))} to {$this->parentLabel($this->parent_id)}",
                default => "Updated {$this->label()}",
            });
    }

    /**
     * Called by the activity log just before an activity is stored: marks a parent change as `moved`
     * and records which children were kept without a parent on delete.
     */
    public function beforeActivityLogged(Activity $activity, string $eventName): void
    {
        if ($eventName === 'updated' && $this->wasChanged('parent_id')) {
            $activity->event = 'moved';
        }

        if ($eventName === 'deleted' && $this->childIdsBeforeDelete !== []) {
            $activity->properties = collect($activity->properties)
                ->put('children_kept_without_parent', $this->childIdsBeforeDelete);
        }
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_year' => 'integer',
            'parent_id' => 'integer',
        ];
    }

    private function parentLabel(mixed $parentId): string
    {
        if ($parentId === null) {
            return 'no parent';
        }

        return Person::query()->find($parentId)?->label() ?? "person #{$parentId}";
    }
}
