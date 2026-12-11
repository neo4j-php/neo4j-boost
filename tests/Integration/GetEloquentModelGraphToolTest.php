<?php

namespace Neo4j\LaravelBoost\Tests\Integration;

use Laravel\Mcp\Request;
use Neo4j\LaravelBoost\Boost\Tools\GetEloquentModelGraphTool;
use Neo4j\LaravelBoost\ContainerGraphWriter;
use Neo4j\LaravelBoost\EloquentModelGraphReader;
use Neo4j\LaravelBoost\Tests\Integration\Support\RecordingContainerGraphWriter;
use Neo4j\LaravelBoost\Tests\TestCase;
use Neo4j\LaravelBoost\Tests\Unit\ContainerGraph\Fixtures\Models\Order;
use Neo4j\LaravelBoost\Tests\Unit\ContainerGraph\Fixtures\Models\User;
use Neo4j\LaravelBoost\Tests\Unit\ContainerGraph\Fixtures\Services\OrderService;

class GetEloquentModelGraphToolTest extends TestCase
{
    private RecordingContainerGraphWriter $writer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->bind(Order::class, Order::class);
        $this->app->bind(OrderService::class, OrderService::class);

        $this->writer = new RecordingContainerGraphWriter;
        $this->app->instance(ContainerGraphWriter::class, $this->writer);

        $this->artisan('container:graph')->assertExitCode(0);

        $this->app->instance(EloquentModelGraphReader::class, new class($this->writer) extends EloquentModelGraphReader
        {
            public function __construct(private RecordingContainerGraphWriter $export)
            {
                // Skip parent Neo4j connection.
            }

            public function getModel(string $class, string $direction = 'both'): array
            {
                $class = ltrim($class, '\\');
                $modelRow = null;
                foreach ($this->export->eloquentModelRows as $row) {
                    if ($row['key'] === $class) {
                        $modelRow = $row;
                        break;
                    }
                }

                if ($modelRow === null) {
                    return [
                        'class' => $class,
                        'found' => false,
                        'graph_export_required' => true,
                        'message' => 'No Eloquent model data for this class. Run: php artisan container:graph',
                    ];
                }

                $relationships = [];
                $relatedModels = [];
                $unresolved = [];

                foreach ($this->export->eloquentRelationRows as $row) {
                    if ($direction !== 'inbound' && $row['model'] === $class) {
                        if ($row['resolved']) {
                            $relationships[] = [
                                'method' => $row['method'],
                                'type' => $row['type'],
                                'related' => $row['related'],
                                'direction' => 'outbound',
                                'resolved' => true,
                                'reason' => $row['reason'],
                            ];
                            $relatedModels[$row['related']] = $row['related'];
                        } else {
                            $unresolved[] = $row['method'].':'.$row['type'];
                        }
                    }

                    if ($direction !== 'outbound' && $row['related'] === $class && $row['resolved']) {
                        $relationships[] = [
                            'method' => $row['method'],
                            'type' => $row['type'],
                            'related' => $row['model'],
                            'direction' => 'inbound',
                            'resolved' => true,
                            'reason' => $row['reason'],
                        ];
                        $relatedModels[$row['model']] = $row['model'];
                    }
                }

                $usedBy = [];
                foreach ($this->export->dependencyChainRows as $chain) {
                    if (($chain['identifier'] ?? '') === $class) {
                        $usedBy[$chain['instance']] = $chain['instance'];
                    }
                }

                return [
                    'class' => $class,
                    'found' => true,
                    'graph_export_required' => false,
                    'model' => [
                        'name' => $modelRow['name'],
                        'table' => $modelRow['table'],
                        'source' => $modelRow['source'],
                        'file' => $modelRow['file'],
                    ],
                    'relationships' => $relationships,
                    'unresolved_relationships' => $unresolved,
                    'observers' => [],
                    'used_by' => array_values($usedBy),
                    'related_models' => array_values($relatedModels),
                ];
            }
        });
    }

    public function test_tool_is_registered_in_boost_include_list(): void
    {
        $this->assertContains(
            GetEloquentModelGraphTool::class,
            config('boost.mcp.tools.include', []),
        );
    }

    public function test_container_graph_exports_eloquent_models_and_relations(): void
    {
        $modelKeys = array_column($this->writer->eloquentModelRows, 'key');
        $this->assertContains(User::class, $modelKeys);
        $this->assertContains(Order::class, $modelKeys);

        $hasOrders = false;
        foreach ($this->writer->eloquentRelationRows as $row) {
            if ($row['model'] === User::class && $row['method'] === 'orders' && $row['related'] === Order::class) {
                $hasOrders = true;
            }
        }

        $this->assertTrue($hasOrders);
    }

    public function test_tool_returns_order_model_intelligence(): void
    {
        $tool = $this->app->make(GetEloquentModelGraphTool::class);
        $response = $tool->handle(new Request([
            'class' => Order::class,
            'direction' => 'both',
        ]));

        $this->assertFalse($response->isError());
        $text = $response->content()->toArray()['text'] ?? '';
        /** @var array<string, mixed> $payload */
        $payload = json_decode((string) $text, true, 512, JSON_THROW_ON_ERROR);

        $this->assertTrue($payload['found']);
        $this->assertSame('orders', $payload['model']['table']);
        $this->assertNotEmpty($payload['relationships']);
        $this->assertContains(User::class, $payload['related_models']);
    }
}
