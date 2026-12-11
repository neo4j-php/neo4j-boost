<?php

namespace Neo4j\LaravelBoost\Support\Graph;

/**
 * Documents known limitations and summarises how complete the exported
 * container dependency graph is for a class.
 */
final class GraphCompleteness
{
    /** @var list<string> */
    public const ACTIVE_DETECTORS = [
        DependsOnType::ConstructorInjection->value,
    ];

    /**
     * @return list<string>
     */
    public static function limitations(): array
    {
        return [
            'Dynamic service location, facade, and helper calls without literal arguments are skipped.',
            'Service-location make()/makeWith() on receivers that are neither named app nor declared as Application/Container are not exported.',
            'Static scan edges require NEO4J_CONTAINER_GRAPH_STATIC_SCAN_PATHS to be configured.',
            'Method injection entry points are detected via namespace and naming heuristics.',
            'Repeated direct instantiation of the same class may collapse to a single edge.',
            'config() and env() edges use literal keys only; confidence is medium.',
            'Closure-based routes without a controller class are not exported as Route nodes.',
            'Closure and wildcard event listeners are not exported as Event HANDLED_BY edges.',
            'Eloquent model-event closures are skipped; only class observers and $dispatchesEvents maps are exported as ModelEvent nodes.',
            '#[ObservedBy] is read from scanned model classes; observers registered only on unbooted models that are outside the scanned class list are not discovered.',
            'Job nodes are discovered via ShouldQueue / *Job / \\Jobs\\ heuristics from scanned classes; dispatch-time connection/queue overrides are not visible.',
            'Queued listeners (*Listener / \\Listeners\\) are not exported as Job nodes.',
            'Queued mailables (Mailable + ShouldQueue) are exported as Mailable nodes, not Job nodes.',
            'Mailable USES_MAILER / USES_CONNECTION edges use declared class properties only; send-time mailer() / onConnection() overrides are not visible.',
            'Failover/roundrobin nested mailers are stored as a nested_mailers property on Mailer nodes (no graph edges between mailers).',
            'Closure scheduled callbacks and unresolved shell/exec targets export as ScheduledTask nodes without HANDLED_BY.',
            'Closure Gate abilities export as GateAbility nodes without HANDLED_BY.',
            'Policy auto-discovery (guessing / UsePolicy attributes) and Gate before/after callbacks are not exported.',
            'Policy method inventories (view/update/delete/…) are not exported; only the model→policy class registration is.',
            'Dynamic Notification via() results that depend on notifiable state may be incomplete or empty.',
            'Notifiable routeNotificationFor* routing and on-demand Notification::route() sends are not exported.',
            'Closure notification channels are not exported as IDENTIFIED_AS targets.',
            'Broadcast channel closure callbacks export as BroadcastChannel nodes without HANDLED_BY; class-based channel auth uses join() (channel-binding parameters are not method injection).',
            'Closure Artisan commands (Artisan::command()) export as ArtisanCommand nodes without HANDLED_BY; aliases are stored as a property, not separate nodes.',
            'ServiceProvider REGISTERS edges come from $bindings / $singletons, deferred provides(), and literal-key bind/singleton/scoped/instance calls in register(); bindings with dynamic keys or made outside register() are not attributed to a provider.',
            'Eloquent relationships are discovered statically from returned method bodies ($this->hasMany(Order::class), static::class, Concord-style FooProxy::modelClass(), return types, parent/trait methods, etc.); other dynamic related expressions and morphTo targets are recorded as unresolved.',
            'Eloquent model casts() method bodies are not executed; only $casts defaults and the presence of casts() are recorded.',
            'Application classes that "use" a model are inferred from DEPENDS_ON / IDENTIFIED_AS edges, not from every type-hint or import in PHP sources.',
        ];
    }

    /**
     * @return array{status: string, limitations: list<string>}
     */
    public static function partial(): array
    {
        return [
            'status' => 'partial',
            'limitations' => self::limitations(),
        ];
    }

    /**
     * @return array{
     *     status: string,
     *     limitations: list<string>,
     *     declared_count: int,
     *     hidden_count: int,
     *     total_count: int,
     *     coverage: string,
     *     detectors_active: list<string>,
     *     detectors_pending: list<string>
     * }
     */
    public static function build(int $declaredCount, int $hiddenCount): array
    {
        $total = $declaredCount + $hiddenCount;

        return [
            'status' => 'partial',
            'limitations' => self::limitations(),
            'declared_count' => $declaredCount,
            'hidden_count' => $hiddenCount,
            'total_count' => $total,
            'coverage' => self::resolveCoverage($declaredCount, $hiddenCount, $total),
            'detectors_active' => self::ACTIVE_DETECTORS,
            'detectors_pending' => self::pendingDetectors(),
        ];
    }

    /**
     * @return array{
     *     status: string,
     *     limitations: list<string>,
     *     declared_count: int,
     *     hidden_count: int,
     *     total_count: int,
     *     coverage: string,
     *     detectors_active: list<string>,
     *     detectors_pending: list<string>
     * }
     */
    public static function empty(): array
    {
        return self::build(0, 0);
    }

    /**
     * @return array{
     *     status: string,
     *     limitations: list<string>,
     *     declared_count: int,
     *     hidden_count: int,
     *     total_count: int,
     *     coverage: string,
     *     detectors_active: list<string>,
     *     detectors_pending: list<string>
     * }
     */
    public static function unknown(): array
    {
        $block = self::empty();
        $block['coverage'] = 'unknown';

        return $block;
    }

    /**
     * @return list<string>
     */
    private static function pendingDetectors(): array
    {
        $pending = [];

        foreach (DependsOnType::cases() as $type) {
            if ($type === DependsOnType::ConstructorInjection) {
                continue;
            }

            $pending[] = $type->value;
        }

        return $pending;
    }

    private static function resolveCoverage(int $declaredCount, int $hiddenCount, int $total): string
    {
        if ($total === 0) {
            return 'empty';
        }

        if ($hiddenCount > 0 && $declaredCount > 0) {
            return 'mixed';
        }

        if ($hiddenCount > 0) {
            return 'hidden_only';
        }

        return self::pendingDetectors() === [] ? 'complete' : 'partial';
    }
}
