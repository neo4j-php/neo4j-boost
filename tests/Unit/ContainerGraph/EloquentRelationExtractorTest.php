<?php

namespace Neo4j\LaravelBoost\Tests\Unit\ContainerGraph;

use Neo4j\LaravelBoost\ContainerGraph\EloquentRelationExtractor;
use Neo4j\LaravelBoost\Support\Graph\EloquentRelationType;
use Neo4j\LaravelBoost\Tests\TestCase;
use Neo4j\LaravelBoost\Tests\Unit\ContainerGraph\Fixtures\Models\Comment;
use Neo4j\LaravelBoost\Tests\Unit\ContainerGraph\Fixtures\Models\Order;
use Neo4j\LaravelBoost\Tests\Unit\ContainerGraph\Fixtures\Models\OrderItem;
use Neo4j\LaravelBoost\Tests\Unit\ContainerGraph\Fixtures\Models\Product;
use Neo4j\LaravelBoost\Tests\Unit\ContainerGraph\Fixtures\Models\ShopOrder;
use Neo4j\LaravelBoost\Tests\Unit\ContainerGraph\Fixtures\Models\Tag;
use Neo4j\LaravelBoost\Tests\Unit\ContainerGraph\Fixtures\Models\User;

class EloquentRelationExtractorTest extends TestCase
{
    public function test_discovers_standard_eloquent_relationships(): void
    {
        $rows = (new EloquentRelationExtractor)->extract([
            User::class,
            Order::class,
            OrderItem::class,
            Product::class,
            Comment::class,
        ]);

        $userOrders = $this->find($rows, User::class, 'orders');
        $this->assertNotNull($userOrders);
        $this->assertSame(EloquentRelationType::HasMany->value, $userOrders['type']);
        $this->assertSame(Order::class, $userOrders['related']);
        $this->assertTrue($userOrders['resolved']);

        $orderUser = $this->find($rows, Order::class, 'user');
        $this->assertNotNull($orderUser);
        $this->assertSame(EloquentRelationType::BelongsTo->value, $orderUser['type']);
        $this->assertSame(User::class, $orderUser['related']);

        $orderItems = $this->find($rows, Order::class, 'items');
        $this->assertNotNull($orderItems);
        $this->assertSame(OrderItem::class, $orderItems['related']);
        $this->assertTrue($orderItems['resolved']);

        $itemProduct = $this->find($rows, OrderItem::class, 'product');
        $this->assertNotNull($itemProduct);
        $this->assertSame(Product::class, $itemProduct['related']);
    }

    public function test_marks_morph_to_and_variable_related_as_unresolved(): void
    {
        $rows = (new EloquentRelationExtractor)->extract([Order::class, Comment::class]);

        $owner = $this->find($rows, Order::class, 'owner');
        $this->assertNotNull($owner);
        $this->assertSame(EloquentRelationType::MorphTo->value, $owner['type']);
        $this->assertFalse($owner['resolved']);
        $this->assertSame('', $owner['related']);

        $broken = $this->find($rows, Order::class, 'brokenRelation');
        $this->assertNotNull($broken);
        $this->assertFalse($broken['resolved']);

        $commentable = $this->find($rows, Comment::class, 'commentable');
        $this->assertNotNull($commentable);
        $this->assertFalse($commentable['resolved']);
    }

    public function test_ignores_unrelated_public_methods(): void
    {
        $rows = (new EloquentRelationExtractor)->extract([User::class]);

        $this->assertNull($this->find($rows, User::class, 'unrelatedHelper'));
        $this->assertNull($this->find($rows, User::class, 'scopeActive'));
        $this->assertNull($this->find($rows, User::class, 'getDisplayNameAttribute'));
    }

    public function test_resolves_static_class_and_proxy_model_class_calls(): void
    {
        $rows = (new EloquentRelationExtractor)->extract([Product::class]);

        $variants = $this->find($rows, Product::class, 'variants');
        $this->assertNotNull($variants);
        $this->assertTrue($variants['resolved']);
        $this->assertSame(Product::class, $variants['related']);

        $proxied = $this->find($rows, Product::class, 'proxiedItems');
        $this->assertNotNull($proxied);
        $this->assertTrue($proxied['resolved']);
        $this->assertSame(OrderItem::class, $proxied['related']);
    }

    public function test_discovers_parent_and_trait_relations_on_concrete_models(): void
    {
        $rows = (new EloquentRelationExtractor)->extract([ShopOrder::class]);

        $customer = $this->find($rows, ShopOrder::class, 'customer');
        $this->assertNotNull($customer);
        $this->assertSame(User::class, $customer['related']);

        $tags = $this->find($rows, ShopOrder::class, 'tags');
        $this->assertNotNull($tags);
        $this->assertSame(EloquentRelationType::MorphToMany->value, $tags['type']);
        $this->assertSame(Tag::class, $tags['related']);

        $lines = $this->find($rows, ShopOrder::class, 'lines');
        $this->assertNotNull($lines);
        $this->assertSame(OrderItem::class, $lines['related']);
    }

    public function test_does_not_invent_relations_from_helper_has_many_calls(): void
    {
        $rows = (new EloquentRelationExtractor)->extract([ShopOrder::class]);

        $this->assertNull($this->find($rows, ShopOrder::class, 'seedDefaultLine'));
    }

    /**
     * @param  list<array{model: string, method: string}>  $rows
     * @return null|array{model: string, method: string, type: string, related: string, resolved: bool, reason: string}
     */
    private function find(array $rows, string $model, string $method): ?array
    {
        foreach ($rows as $row) {
            if ($row['model'] === $model && $row['method'] === $method) {
                return $row;
            }
        }

        return null;
    }
}
