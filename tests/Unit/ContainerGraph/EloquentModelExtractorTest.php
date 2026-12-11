<?php

namespace Neo4j\LaravelBoost\Tests\Unit\ContainerGraph;

use Neo4j\LaravelBoost\ContainerGraph\EloquentModelExtractor;
use Neo4j\LaravelBoost\Tests\TestCase;
use Neo4j\LaravelBoost\Tests\Unit\ContainerGraph\Fixtures\Models\Order;
use Neo4j\LaravelBoost\Tests\Unit\ContainerGraph\Fixtures\Models\User;
use Neo4j\LaravelBoost\Tests\Unit\ContainerGraph\Fixtures\Services\OrderService;

class EloquentModelExtractorTest extends TestCase
{
    public function test_discovers_application_models_and_skips_non_models(): void
    {
        $rows = (new EloquentModelExtractor)->extract([
            User::class,
            Order::class,
            OrderService::class,
            'App\\Does\\Not\\Exist',
        ]);

        $keys = array_column($rows, 'key');
        $this->assertContains(User::class, $keys);
        $this->assertContains(Order::class, $keys);
        $this->assertNotContains(OrderService::class, $keys);
    }

    public function test_resolves_explicit_and_conventional_tables(): void
    {
        $rows = (new EloquentModelExtractor)->extract([User::class, Order::class]);
        $byKey = [];
        foreach ($rows as $row) {
            $byKey[$row['key']] = $row;
        }

        $this->assertSame('users', $byKey[User::class]['table']);
        $this->assertSame('orders', $byKey[Order::class]['table']);
        $this->assertSame('app', $byKey[User::class]['source']);
        $this->assertNotSame('', $byKey[User::class]['file']);
    }

    public function test_discovers_casts_scopes_and_accessors(): void
    {
        $rows = (new EloquentModelExtractor)->extract([User::class]);
        $user = $rows[0];

        $this->assertStringContainsString('is_admin:bool', $user['casts']);
        $this->assertStringContainsString('active', $user['scopes']);
        $this->assertStringContainsString('display_name', $user['accessors']);
    }
}
