<?php

namespace Neo4j\LaravelBoost\Tests\Unit;

use Laudis\Neo4j\Databags\DatabaseInfo;
use Laudis\Neo4j\Databags\ResultSummary;
use Laudis\Neo4j\Databags\ServerInfo;
use Laudis\Neo4j\Databags\Statement;
use Laudis\Neo4j\Databags\SummarizedResult;
use Laudis\Neo4j\Databags\SummaryCounters;
use Laudis\Neo4j\Enum\ConnectionProtocol;
use Laudis\Neo4j\Enum\QueryTypeEnum;
use Laudis\Neo4j\Types\CypherList;
use Laudis\Neo4j\Types\CypherMap;
use Neo4j\LaravelBoost\EloquentModelGraphReader;
use Neo4j\LaravelBoost\Support\ContainerGraphConnection;
use Neo4j\LaravelBoost\Tests\TestCase;
use Neo4j\LaravelBoost\Tests\Unit\ContainerGraph\Fixtures\Models\Order;
use Neo4j\LaravelBoost\Tests\Unit\ContainerGraph\Fixtures\Models\User;
use Neo4j\LaravelBoost\Tests\Unit\ContainerGraph\Fixtures\Services\OrderService;
use Psr\Http\Message\UriInterface;

class EloquentModelGraphReaderTest extends TestCase
{
    public function test_returns_export_required_when_model_missing(): void
    {
        $connection = new class extends ContainerGraphConnection
        {
            public function connect(): void {}

            public function run(string $statement, array $parameters = []): SummarizedResult
            {
                return EloquentModelGraphReaderTest::summarized([['total' => 0]]);
            }
        };

        $payload = (new EloquentModelGraphReader($connection))->getModel(Order::class);

        $this->assertFalse($payload['found']);
        $this->assertTrue($payload['graph_export_required']);
    }

    public function test_assembles_model_intelligence_payload(): void
    {
        $queue = [
            [['total' => 1]],
            [[
                'name' => Order::class,
                'table' => 'orders',
                'source' => 'app',
                'file' => '/app/Order.php',
                'casts' => '',
                'scopes' => '',
                'accessors' => '',
                'unresolved_relations' => 'owner:morphTo (morphTo related type is runtime-resolved)',
            ]],
            [
                [
                    'method' => 'user',
                    'type' => 'belongsTo',
                    'related' => User::class,
                    'resolved' => true,
                    'reason' => '',
                ],
                [
                    'method' => 'items',
                    'type' => 'hasMany',
                    'related' => 'Neo4j\\LaravelBoost\\Tests\\Unit\\ContainerGraph\\Fixtures\\Models\\OrderItem',
                    'resolved' => true,
                    'reason' => '',
                ],
            ],
            [
                [
                    'method' => 'orders',
                    'type' => 'hasMany',
                    'related' => User::class,
                    'resolved' => true,
                    'reason' => '',
                ],
            ],
            [['observers' => ['App\\Observers\\OrderObserver']]],
            [['used_by' => [OrderService::class]]],
        ];

        $connection = new class($queue) extends ContainerGraphConnection
        {
            /** @param list<list<array<string, mixed>>> $queue */
            public function __construct(private array $queue) {}

            public function connect(): void {}

            public function run(string $statement, array $parameters = []): SummarizedResult
            {
                $rows = array_shift($this->queue) ?? [];

                return EloquentModelGraphReaderTest::summarized($rows);
            }
        };

        $payload = (new EloquentModelGraphReader($connection))->getModel(Order::class, 'both');

        $this->assertTrue($payload['found']);
        $this->assertSame('orders', $payload['model']['table']);
        $this->assertCount(3, $payload['relationships']);
        $this->assertContains(User::class, $payload['related_models']);
        $this->assertContains(OrderService::class, $payload['used_by']);
        $this->assertContains('App\\Observers\\OrderObserver', $payload['observers']);
        $this->assertNotEmpty($payload['unresolved_relationships']);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public static function summarized(array $rows): SummarizedResult
    {
        $counters = new SummaryCounters;
        $summary = new ResultSummary(
            $counters,
            new DatabaseInfo('neo4j'),
            new CypherList,
            null,
            null,
            new Statement('RETURN 1', []),
            QueryTypeEnum::fromCounters($counters),
            0,
            0,
            new ServerInfo(
                (new class implements UriInterface
                {
                    public function getScheme(): string
                    {
                        return 'bolt';
                    }

                    public function getAuthority(): string
                    {
                        return '';
                    }

                    public function getUserInfo(): string
                    {
                        return '';
                    }

                    public function getHost(): string
                    {
                        return 'localhost';
                    }

                    public function getPort(): ?int
                    {
                        return 7687;
                    }

                    public function getPath(): string
                    {
                        return '';
                    }

                    public function getQuery(): string
                    {
                        return '';
                    }

                    public function getFragment(): string
                    {
                        return '';
                    }

                    public function withScheme(string $scheme): UriInterface
                    {
                        return $this;
                    }

                    public function withUserInfo(string $user, ?string $password = null): UriInterface
                    {
                        return $this;
                    }

                    public function withHost(string $host): UriInterface
                    {
                        return $this;
                    }

                    public function withPort(?int $port): UriInterface
                    {
                        return $this;
                    }

                    public function withPath(string $path): UriInterface
                    {
                        return $this;
                    }

                    public function withQuery(string $query): UriInterface
                    {
                        return $this;
                    }

                    public function withFragment(string $fragment): UriInterface
                    {
                        return $this;
                    }

                    public function __toString(): string
                    {
                        return 'bolt://localhost:7687';
                    }
                }),
                ConnectionProtocol::BOLT_V5(),
                'test',
            ),
        );

        $records = array_map(
            static fn (array $row): CypherMap => new CypherMap($row),
            $rows,
        );

        $keys = $rows === [] ? [] : array_keys($rows[0]);

        return new SummarizedResult($summary, $records, $keys);
    }
}
