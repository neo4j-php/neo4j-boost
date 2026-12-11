<?php

namespace Neo4j\LaravelBoost\Tests\Unit\ContainerGraph\Fixtures\Services;

use Neo4j\LaravelBoost\Tests\Unit\ContainerGraph\Fixtures\Models\Order;

class OrderService
{
    public function __construct(
        private Order $order,
    ) {}
}
