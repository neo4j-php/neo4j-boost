<?php

namespace Neo4j\LaravelBoost\Tests\Unit\ContainerGraph\Fixtures\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class User extends Model
{
    protected $table = 'users';

    protected $casts = [
        'is_admin' => 'bool',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }

    public function getDisplayNameAttribute(): string
    {
        return (string) $this->attributes['name'];
    }

    public function unrelatedHelper(): string
    {
        return 'not-a-relation';
    }
}
