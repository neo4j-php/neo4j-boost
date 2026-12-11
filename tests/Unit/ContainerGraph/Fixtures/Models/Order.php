<?php

namespace Neo4j\LaravelBoost\Tests\Unit\ContainerGraph\Fixtures\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Order extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        $relation = $this->hasMany(OrderItem::class);

        return $relation;
    }

    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    public function brokenRelation(): HasMany
    {
        $related = OrderItem::class;

        return $this->hasMany($related);
    }
}
