<?php

namespace Neo4j\LaravelBoost\Tests\Unit\ContainerGraph\Fixtures\Models;

/**
 * Concord-style proxy stub for static modelClass() resolution tests.
 */
class OrderItemProxy
{
    public static function modelClass(): string
    {
        return OrderItem::class;
    }
}
