<?php

namespace Neo4j\LaravelBoost\Tests\Unit\ContainerGraph\Fixtures\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Neo4j\LaravelBoost\Tests\Unit\ContainerGraph\Fixtures\Models\Concerns\HasTags;

class ShopOrder extends BaseOrder
{
    use HasTags;

    public function lines(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Helper that uses hasMany for persistence — must NOT become a relation edge.
     */
    public function seedDefaultLine(): void
    {
        $this->hasMany(OrderItem::class)->create(['sku' => 'default']);
    }
}
