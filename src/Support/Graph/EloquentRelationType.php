<?php

namespace Neo4j\LaravelBoost\Support\Graph;

/**
 * Eloquent relationship method names discovered by static analysis.
 */
enum EloquentRelationType: string
{
    case HasOne = 'hasOne';
    case HasMany = 'hasMany';
    case BelongsTo = 'belongsTo';
    case BelongsToMany = 'belongsToMany';
    case HasManyThrough = 'hasManyThrough';
    case HasOneThrough = 'hasOneThrough';
    case MorphOne = 'morphOne';
    case MorphMany = 'morphMany';
    case MorphTo = 'morphTo';
    case MorphToMany = 'morphToMany';
    case MorphedByMany = 'morphedByMany';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $case): string => $case->value,
            self::cases(),
        );
    }

    public static function tryFromMethod(string $method): ?self
    {
        return self::tryFrom($method);
    }

    /**
     * Human label for MCP / docs (e.g. "Has many").
     */
    public function label(): string
    {
        return match ($this) {
            self::HasOne => 'Has one',
            self::HasMany => 'Has many',
            self::BelongsTo => 'Belongs to',
            self::BelongsToMany => 'Belongs to many',
            self::HasManyThrough => 'Has many through',
            self::HasOneThrough => 'Has one through',
            self::MorphOne => 'Morph one',
            self::MorphMany => 'Morph many',
            self::MorphTo => 'Morph to',
            self::MorphToMany => 'Morph to many',
            self::MorphedByMany => 'Morphed by many',
        };
    }
}
