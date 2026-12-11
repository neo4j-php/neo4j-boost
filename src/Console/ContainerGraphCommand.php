<?php

namespace Neo4j\LaravelBoost\Console;

use Closure;
use Illuminate\Console\Command;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Neo4j\LaravelBoost\ContainerGraph\ArtisanCommandExtractor;
use Neo4j\LaravelBoost\ContainerGraph\AuthConfigExtractor;
use Neo4j\LaravelBoost\ContainerGraph\AuthorizationExtractor;
use Neo4j\LaravelBoost\ContainerGraph\BroadcastChannelExtractor;
use Neo4j\LaravelBoost\ContainerGraph\BroadcastConnectionExtractor;
use Neo4j\LaravelBoost\ContainerGraph\ContextualBindingExtractor;
use Neo4j\LaravelBoost\ContainerGraph\DependencyChainBuilder;
use Neo4j\LaravelBoost\ContainerGraph\DependencyEdgeMetadataResolver;
use Neo4j\LaravelBoost\ContainerGraph\EloquentModelEventExtractor;
use Neo4j\LaravelBoost\ContainerGraph\EloquentModelExtractor;
use Neo4j\LaravelBoost\ContainerGraph\EloquentRelationExtractor;
use Neo4j\LaravelBoost\ContainerGraph\EventListenerExtractor;
use Neo4j\LaravelBoost\ContainerGraph\JobHandlerExtractor;
use Neo4j\LaravelBoost\ContainerGraph\MailableExtractor;
use Neo4j\LaravelBoost\ContainerGraph\MailerConfigExtractor;
use Neo4j\LaravelBoost\ContainerGraph\MethodInjectionExtractor;
use Neo4j\LaravelBoost\ContainerGraph\NotificationChannelExtractor;
use Neo4j\LaravelBoost\ContainerGraph\NotificationHandlerExtractor;
use Neo4j\LaravelBoost\ContainerGraph\ParameterDependencyResolver;
use Neo4j\LaravelBoost\ContainerGraph\QueueConnectionExtractor;
use Neo4j\LaravelBoost\ContainerGraph\RouteHandlerExtractor;
use Neo4j\LaravelBoost\ContainerGraph\RouteMiddlewareExtractor;
use Neo4j\LaravelBoost\ContainerGraph\ScheduledTaskExtractor;
use Neo4j\LaravelBoost\ContainerGraph\ServiceProviderExtractor;
use Neo4j\LaravelBoost\ContainerGraphWriter;
use Neo4j\LaravelBoost\ResolutionCatalog\FacadeCatalogExporter;
use Neo4j\LaravelBoost\StaticAnalysis\FacadeEdgeFinder;
use Neo4j\LaravelBoost\StaticAnalysis\GlobalHelperEdgeFinder;
use Neo4j\LaravelBoost\StaticAnalysis\InstantiationEdgeFinder;
use Neo4j\LaravelBoost\StaticAnalysis\ServiceLocationEdgeFinder;
use Neo4j\LaravelBoost\Support\Graph\BindsToType;
use Neo4j\LaravelBoost\Support\Graph\DependsOnType;
use Neo4j\LaravelBoost\Support\Neo4jBoltClient;
use Neo4j\LaravelBoost\Support\Neo4jMcpHealth;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionFunction;
use ReflectionNamedType;
use Throwable;

class ContainerGraphCommand extends Command
{
    protected $signature = 'container:graph {--dry-run : Extract only, do not write to Neo4j} {--print-cypher : Print sample params, then the Cypher neo4j-laravel runs}';

    protected $description = 'Export Laravel container wiring into Neo4j for dependency debugging';

    public function __construct(
        private ServiceLocationEdgeFinder $serviceLocationEdgeFinder,
        private FacadeEdgeFinder $facadeEdgeFinder,
        private GlobalHelperEdgeFinder $globalHelperEdgeFinder,
        private InstantiationEdgeFinder $instantiationEdgeFinder,
        private DependencyChainBuilder $dependencyChainBuilder,
        private DependencyEdgeMetadataResolver $metadataResolver,
        private FacadeCatalogExporter $facadeCatalogExporter,
        private ContextualBindingExtractor $contextualBindingExtractor,
        private MethodInjectionExtractor $methodInjectionExtractor,
        private ParameterDependencyResolver $parameterDependencyResolver,
        private RouteHandlerExtractor $routeHandlerExtractor,
        private RouteMiddlewareExtractor $routeMiddlewareExtractor,
        private EventListenerExtractor $eventListenerExtractor,
        private JobHandlerExtractor $jobHandlerExtractor,
        private QueueConnectionExtractor $queueConnectionExtractor,
        private ScheduledTaskExtractor $scheduledTaskExtractor,
        private AuthConfigExtractor $authConfigExtractor,
        private AuthorizationExtractor $authorizationExtractor,
        private NotificationHandlerExtractor $notificationHandlerExtractor,
        private NotificationChannelExtractor $notificationChannelExtractor,
        private MailerConfigExtractor $mailerConfigExtractor,
        private MailableExtractor $mailableExtractor,
        private BroadcastConnectionExtractor $broadcastConnectionExtractor,
        private BroadcastChannelExtractor $broadcastChannelExtractor,
        private ArtisanCommandExtractor $artisanCommandExtractor,
        private ServiceProviderExtractor $serviceProviderExtractor,
        private EloquentModelEventExtractor $eloquentModelEventExtractor,
        private EloquentModelExtractor $eloquentModelExtractor,
        private EloquentRelationExtractor $eloquentRelationExtractor,
    ) {
        parent::__construct();
    }

    public function handle(ContainerGraphWriter $writer): int
    {
        [$bindingRows, $concreteClasses] = $this->extractBindingRows();
        $bindings = app()->getBindings();
        $concreteClasses = $this->mergeClassLists($concreteClasses, $this->extractCustomClassNames());
        $routeRows = $this->routeHandlerExtractor->extract();
        $routeMiddlewareRows = $this->routeMiddlewareExtractor->extract();
        $eventRows = $this->eventListenerExtractor->extract();
        $queueConnectionRows = $this->queueConnectionExtractor->extract();
        $jobRows = $this->jobHandlerExtractor->extract($concreteClasses);
        $notificationExtracted = $this->notificationHandlerExtractor->extract($concreteClasses);
        $notificationRows = $notificationExtracted['notifications'];
        $notificationUsesChannelRows = $notificationExtracted['uses_channel'];
        $notificationChannelRows = $this->notificationChannelExtractor->extract();
        $scheduledTaskRows = $this->scheduledTaskExtractor->extract();
        $authConfig = $this->authConfigExtractor->extract();
        $authProviderRows = $authConfig['providers'];
        $authGuardRows = $authConfig['guards'];
        $passwordBrokerRows = $authConfig['password_brokers'];
        $authorization = $this->authorizationExtractor->extract();
        $policyRows = $authorization['policies'];
        $gateAbilityRows = $authorization['abilities'];
        $mailerRows = $this->mailerConfigExtractor->extract();
        $mailableRows = $this->mailableExtractor->extract($concreteClasses);
        $broadcastConnectionRows = $this->broadcastConnectionExtractor->extract();
        $broadcastChannelRows = $this->broadcastChannelExtractor->extract();
        $artisanCommandRows = $this->artisanCommandExtractor->extract();
        $serviceProviders = $this->serviceProviderExtractor->extract();
        $serviceProviderRows = $serviceProviders['providers'];
        $serviceProviderRegistersRows = $serviceProviders['registers'];
        $concreteClasses = $this->mergeClassLists(
            $concreteClasses,
            $this->classNamesFromRouteRows($routeRows),
        );
        $concreteClasses = $this->mergeClassLists(
            $concreteClasses,
            $this->classNamesFromRouteMiddlewareRows($routeMiddlewareRows),
        );
        $concreteClasses = $this->mergeClassLists(
            $concreteClasses,
            $this->classNamesFromEventRows($eventRows),
        );
        $concreteClasses = $this->mergeClassLists(
            $concreteClasses,
            $this->classNamesFromJobRows($jobRows),
        );
        $concreteClasses = $this->mergeClassLists(
            $concreteClasses,
            $this->classNamesFromNotificationRows($notificationRows),
        );
        $concreteClasses = $this->mergeClassLists(
            $concreteClasses,
            $this->classNamesFromNotificationChannelRows($notificationChannelRows, $notificationUsesChannelRows),
        );
        $concreteClasses = $this->mergeClassLists(
            $concreteClasses,
            $this->classNamesFromScheduledTaskRows($scheduledTaskRows),
        );
        $concreteClasses = $this->mergeClassLists(
            $concreteClasses,
            $this->classNamesFromAuthProviderRows($authProviderRows),
        );
        $concreteClasses = $this->mergeClassLists(
            $concreteClasses,
            $this->classNamesFromPolicyRows($policyRows),
        );
        $concreteClasses = $this->mergeClassLists(
            $concreteClasses,
            $this->classNamesFromGateAbilityRows($gateAbilityRows),
        );
        $concreteClasses = $this->mergeClassLists(
            $concreteClasses,
            $this->classNamesFromMailableRows($mailableRows),
        );
        $concreteClasses = $this->mergeClassLists(
            $concreteClasses,
            $this->classNamesFromBroadcastChannelRows($broadcastChannelRows),
        );
        $concreteClasses = $this->mergeClassLists(
            $concreteClasses,
            $this->classNamesFromArtisanCommandRows($artisanCommandRows),
        );
        $modelEventRows = $this->eloquentModelEventExtractor->extract($concreteClasses);
        $concreteClasses = $this->mergeClassLists(
            $concreteClasses,
            $this->classNamesFromModelEventRows($modelEventRows),
        );
        // Expand related Eloquent models until the class set stabilizes so every
        // related target that is itself a model gets is_eloquent_model.
        $eloquentModelRows = [];
        $eloquentRelationRows = [];
        do {
            $classCountBefore = count($concreteClasses);
            $eloquentModelRows = $this->eloquentModelExtractor->extract($concreteClasses);
            $eloquentRelationRows = $this->eloquentRelationExtractor->extract(
                array_map(static fn (array $row): string => $row['key'], $eloquentModelRows),
            );
            $concreteClasses = $this->mergeClassLists(
                $concreteClasses,
                $this->classNamesFromEloquentRelationRows($eloquentRelationRows),
            );
        } while (count($concreteClasses) > $classCountBefore);

        $eloquentModelRows = $this->eloquentModelExtractor->extract($concreteClasses);
        $eloquentRelationRows = $this->eloquentRelationExtractor->extract(
            array_map(static fn (array $row): string => $row['key'], $eloquentModelRows),
        );
        [$constructorDependencyRows, $constructorUnresolvedRows] = $this->extractConstructorDependencyRows($concreteClasses);
        [$methodInjectionRows, $methodInjectionUnresolvedRows] = $this->methodInjectionExtractor->extract($concreteClasses);
        $dependencyRows = $this->uniqueRows(array_merge($constructorDependencyRows, $methodInjectionRows));
        $unresolvedRows = $this->uniqueRows(array_merge($constructorUnresolvedRows, $methodInjectionUnresolvedRows));
        $staticServiceLocationRows = $this->extractStaticServiceLocationRows();
        $staticFacadeRows = $this->extractStaticFacadeRows();
        $staticGlobalHelperRows = $this->extractStaticGlobalHelperRows();
        $staticInstantiationRows = $this->extractStaticInstantiationRows();
        $staticDependencyRows = $this->uniqueRows(array_merge(
            $staticServiceLocationRows,
            $staticFacadeRows,
            $staticGlobalHelperRows,
            $staticInstantiationRows,
        ));
        $dependencyRows = $this->uniqueRows(array_merge($dependencyRows, $staticDependencyRows));
        $concreteClasses = $this->mergeClassLists(
            $concreteClasses,
            $this->classNamesFromDependencyRows($staticDependencyRows),
        );
        $contextualExport = $this->contextualBindingExtractor->extract(app());
        $contextualBindingRows = $contextualExport['rows'];
        $concreteClasses = $this->mergeClassLists($concreteClasses, $contextualExport['when_classes']);
        $instanceRows = array_map(
            static fn (string $className): array => ['class' => $className],
            $concreteClasses
        );
        $facadeCatalogRows = $this->facadeCatalogExporter->rowsForAppClasses($concreteClasses);
        $dependencyChainRows = $this->buildDependencyChainRows(
            $dependencyRows,
            $unresolvedRows,
            $bindings,
            $facadeCatalogRows,
        );

        $this->line('Container graph summary:');
        $this->line('- Bindings: '.count($bindingRows));
        $this->line('- Facade catalog entries: '.count($facadeCatalogRows));
        $this->line('- Concrete classes inspected: '.count($concreteClasses));
        $this->line('- Instance nodes: '.count($instanceRows));
        $this->line('- Dependency chains: '.count($dependencyChainRows));
        $this->line('- Route handlers: '.count($routeRows));
        $this->line('- Route middleware links: '.count($routeMiddlewareRows));
        $this->line('- Event listeners: '.count($eventRows));
        $this->line('- Model events: '.count($modelEventRows));
        $this->line('- Eloquent models: '.count($eloquentModelRows));
        $this->line('- Eloquent relations: '.count($eloquentRelationRows));
        $this->line('- Jobs: '.count($jobRows));
        $this->line('- Queue connections: '.count($queueConnectionRows));
        $this->line('- Scheduled tasks: '.count($scheduledTaskRows));
        $this->line('- Auth guards: '.count($authGuardRows));
        $this->line('- Auth providers: '.count($authProviderRows));
        $this->line('- Password brokers: '.count($passwordBrokerRows));
        $this->line('- Policies: '.count($policyRows));
        $this->line('- Gate abilities: '.count($gateAbilityRows));
        $this->line('- Notifications: '.count($notificationRows));
        $this->line('- Notification channels: '.count($notificationChannelRows));
        $this->line('- Notification channel links: '.count($notificationUsesChannelRows));
        $this->line('- Mailers: '.count($mailerRows));
        $this->line('- Mailables: '.count($mailableRows));
        $this->line('- Broadcast connections: '.count($broadcastConnectionRows));
        $this->line('- Broadcast channels: '.count($broadcastChannelRows));
        $this->line('- Artisan commands: '.count($artisanCommandRows));
        $this->line('- Service providers: '.count($serviceProviderRows));
        $this->line('- Service provider registrations: '.count($serviceProviderRegistersRows));
        $this->line('- Contextual bindings: '.count($contextualBindingRows));
        $this->line('- Method injection edges: '.count($methodInjectionRows));
        $this->line('- Static service_location edges: '.count($staticServiceLocationRows));
        $this->line('- Static facade edges: '.count($staticFacadeRows));
        $this->line('- Static global_helper edges: '.count($staticGlobalHelperRows));
        $this->line('- Static instantiation edges: '.count($staticInstantiationRows));
        $this->line('- Unresolved dependencies: '.count($unresolvedRows));

        if ($this->option('print-cypher')) {
            $this->printSampleParams($instanceRows, $bindingRows, $dependencyChainRows, $contextualBindingRows, $routeRows, $routeMiddlewareRows, $eventRows, $jobRows, $queueConnectionRows, $scheduledTaskRows, $authProviderRows, $authGuardRows, $passwordBrokerRows, $policyRows, $gateAbilityRows, $notificationRows, $notificationChannelRows, $notificationUsesChannelRows, $mailerRows, $mailableRows, $broadcastConnectionRows, $broadcastChannelRows, $artisanCommandRows, $serviceProviderRows, $serviceProviderRegistersRows, $modelEventRows, $eloquentModelRows, $eloquentRelationRows);
        }

        if ($this->option('dry-run')) {
            if ($this->option('print-cypher')) {
                $this->line('Cypher is generated by neo4j-laravel while writing; run without --dry-run to print it.');
            }
            $this->info('Dry run complete. No data written to Neo4j.');

            return self::SUCCESS;
        }

        /** @var array<string, true> $statements */
        $statements = [];
        if ($this->option('print-cypher')) {
            DB::listen(static function (QueryExecuted $query) use (&$statements): void {
                if ($query->connectionName === Neo4jBoltClient::ELOQUENT_CONNECTION) {
                    $statements[$query->sql] = true;
                }
            });
        }

        try {
            $writer->connect();
            $writer->write($instanceRows, $bindingRows, $dependencyChainRows, $contextualBindingRows, $routeRows, $routeMiddlewareRows, $eventRows, $jobRows, $queueConnectionRows, $scheduledTaskRows, $authProviderRows, $authGuardRows, $passwordBrokerRows, $policyRows, $gateAbilityRows, $notificationRows, $notificationChannelRows, $notificationUsesChannelRows, $mailerRows, $mailableRows, $broadcastConnectionRows, $broadcastChannelRows, $artisanCommandRows, $serviceProviderRows, $serviceProviderRegistersRows, $modelEventRows, $eloquentModelRows, $eloquentRelationRows);
        } catch (Throwable $e) {
            $this->warn(Neo4jMcpHealth::noInstanceFoundMessage());
            $this->error('Failed to write container graph: '.$e->getMessage());

            return self::FAILURE;
        }

        if ($statements !== []) {
            $this->line('');
            $this->line('Cypher run by neo4j-laravel ('.count($statements).' distinct statements):');
            foreach (array_keys($statements) as $statement) {
                $this->line($statement);
            }
            $this->line('');
        }

        $this->info('Container graph written to Neo4j successfully.');

        return self::SUCCESS;
    }

    /**
     * @param  array<int, array{class: string, dependency: string, dependencyKind: string, type: string, source?: string, via?: string, file?: string, line?: int}>  $dependencyRows
     * @param  array<int, array{class: string, name: string, reason: string, type: string}>  $unresolvedRows
     * @param  array<string, array{concrete: mixed, shared: bool}>  $bindings
     * @param  array<int, array{facade_class: string, abstract: string, abstractKind: string, binding_key: string, source: string, binds_to_type: string}>  $facadeCatalogRows
     * @return array<int, array{instance: string, dependency_key: string, access: string, identifier: string, identifier_kind: string, lifetime: string, injection_type: string, method: string, parameter: string, via: string, file: string, line: int, source: string, confidence: string, provenance: string, remarks: string, catalog_source: string}>
     */
    private function buildDependencyChainRows(
        array $dependencyRows,
        array $unresolvedRows,
        array $bindings,
        array $facadeCatalogRows = [],
    ): array {
        $chains = [];

        foreach ($dependencyRows as $row) {
            $chains[] = $this->dependencyChainBuilder->fromExtractedDependencyRow($row, $bindings);
        }

        foreach ($unresolvedRows as $row) {
            $chains[] = $this->dependencyChainBuilder->fromUnresolvedRow($row, $bindings);
        }

        foreach ($facadeCatalogRows as $row) {
            $chains[] = $this->dependencyChainBuilder->fromFacadeExportRow($row);
        }

        return $this->uniqueRows($chains);
    }

    /**
     * @return array{0: array<int, array{abstract: string, abstractKind: string, concrete: string, concreteKind: string, shared: bool, type: string, source: string, confidence: string, provenance: string, remarks: string}>, 1: array<int, string>}
     */
    private function extractBindingRows(): array
    {
        /** @var array<string, array{concrete: mixed, shared: bool}> $bindings */
        $bindings = app()->getBindings();
        $rows = [];
        $concreteClasses = [];

        foreach ($bindings as $abstract => $binding) {
            $resolved = $this->resolveConcreteDescriptor($abstract, $binding['concrete'] ?? null);
            if ($resolved === null) {
                continue;
            }

            $shared = (bool) ($binding['shared'] ?? false);

            $rows[] = array_merge([
                'abstract' => $abstract,
                'abstractKind' => $this->kindForTypeName($abstract),
                'concrete' => $resolved['name'],
                'concreteKind' => $resolved['kind'],
                'shared' => $shared,
                'type' => BindsToType::fromShared($shared)->value,
            ], $this->metadataResolver->forContainerBinding());

            if ($resolved['kind'] === 'Class' && class_exists($resolved['name']) && ! interface_exists($resolved['name'])) {
                $concreteClasses[$resolved['name']] = $resolved['name'];
            }
        }

        return [$rows, array_values($concreteClasses)];
    }

    /**
     * @return array<int, string>
     */
    private function extractCustomClassNames(): array
    {
        $composerJson = base_path('composer.json');
        if (! is_file($composerJson)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($composerJson), true);
        if (! is_array($decoded)) {
            return [];
        }

        // Production autoload only: autoload-dev often maps tests/ and Pest bootstrap
        // files (e.g. Tests\Pest) that fatal when class_exists() runs outside ./vendor/bin/pest.
        $autoload = $decoded['autoload']['psr-4'] ?? [];

        $classes = [];

        foreach ($autoload as $namespacePrefix => $paths) {
            if (! is_string($namespacePrefix)) {
                continue;
            }

            $pathList = is_array($paths) ? $paths : [$paths];
            foreach ($pathList as $path) {
                if (! is_string($path) || str_starts_with($path, 'vendor/')) {
                    continue;
                }

                $baseDir = base_path(trim($path, '/'));
                if (! is_dir($baseDir)) {
                    continue;
                }

                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($baseDir, RecursiveDirectoryIterator::SKIP_DOTS)
                );

                foreach ($iterator as $file) {
                    if (! $file->isFile() || $file->getExtension() !== 'php') {
                        continue;
                    }

                    $relativePath = ltrim(str_replace($baseDir, '', $file->getPathname()), DIRECTORY_SEPARATOR);
                    $classSuffix = str_replace(
                        [DIRECTORY_SEPARATOR, '.php'],
                        ['\\', ''],
                        $relativePath
                    );
                    $className = rtrim($namespacePrefix, '\\').'\\'.$classSuffix;

                    if (class_exists($className) && ! interface_exists($className) && ! trait_exists($className)) {
                        $classes[$className] = $className;
                    }
                }
            }
        }

        return array_values($classes);
    }

    /**
     * @param  array<int, string>  $left
     * @param  array<int, string>  $right
     * @return array<int, string>
     */
    private function mergeClassLists(array $left, array $right): array
    {
        $merged = [];

        foreach ([$left, $right] as $list) {
            foreach ($list as $className) {
                if (! is_string($className) || $className === '') {
                    continue;
                }
                $merged[$className] = $className;
            }
        }

        return array_values($merged);
    }

    /**
     * @param  array<int, string>  $classes
     * @return array{0: array<int, array{class: string, dependency: string, dependencyKind: string, type: string, source: string, via: string, file: string, line: int}>, 1: array<int, array{class: string, name: string, reason: string, type: string}>}
     */
    private function extractConstructorDependencyRows(array $classes): array
    {
        $dependencyRows = [];
        $unresolvedRows = [];

        foreach ($classes as $className) {
            try {
                $reflection = new ReflectionClass($className);
            } catch (Throwable) {
                continue;
            }

            $constructor = $reflection->getConstructor();
            if ($constructor === null) {
                continue;
            }

            foreach ($constructor->getParameters() as $parameter) {
                [$name, $kind] = $this->parameterDependencyResolver->resolve($parameter);
                if ($name === null) {
                    continue;
                }

                $dependencyRows[] = [
                    'class' => $className,
                    'dependency' => $name,
                    'dependencyKind' => $kind,
                    'type' => DependsOnType::ConstructorInjection->value,
                    ...$this->emptyStaticMetadata(),
                ];
            }
        }

        return [$this->uniqueRows($dependencyRows), $this->uniqueRows($unresolvedRows)];
    }

    /**
     * @return array<int, array{class: string, dependency: string, dependencyKind: string, type: string, source: string, via: string, file: string, line: int}>
     */
    private function extractStaticServiceLocationRows(): array
    {
        $paths = $this->staticScanPaths();
        if ($paths === []) {
            return [];
        }

        $rows = [];
        foreach ($this->serviceLocationEdgeFinder->scanPaths($paths) as $edge) {
            $rows[] = $edge->toDependencyRow();
        }

        return $this->uniqueRows($rows);
    }

    /**
     * @return array<int, array{class: string, dependency: string, dependencyKind: string, type: string, source: string, via: string, file: string, line: int, catalog_source: string}>
     */
    private function extractStaticFacadeRows(): array
    {
        $paths = $this->staticScanPaths();
        if ($paths === []) {
            return [];
        }

        $rows = [];
        foreach ($this->facadeEdgeFinder->scanPaths($paths) as $edge) {
            $rows[] = $edge->toDependencyRow();
        }

        return $this->uniqueRows($rows);
    }

    /**
     * @return array<int, array{class: string, dependency: string, dependencyKind: string, type: string, source: string, via: string, file: string, line: int, helper: string}>
     */
    private function extractStaticGlobalHelperRows(): array
    {
        $paths = $this->staticScanPaths();
        if ($paths === []) {
            return [];
        }

        $rows = [];
        foreach ($this->globalHelperEdgeFinder->scanPaths($paths) as $edge) {
            $rows[] = $edge->toDependencyRow();
        }

        return $this->uniqueRows($rows);
    }

    /**
     * @return array<int, array{class: string, dependency: string, dependencyKind: string, type: string, source: string, via: string, file: string, line: int}>
     */
    private function extractStaticInstantiationRows(): array
    {
        $paths = $this->staticScanPaths();
        if ($paths === []) {
            return [];
        }

        $rows = [];
        foreach ($this->instantiationEdgeFinder->scanPaths($paths) as $edge) {
            $rows[] = $edge->toDependencyRow();
        }

        return $this->uniqueRows($rows);
    }

    /**
     * @return array<int, string>
     */
    private function staticScanPaths(): array
    {
        $paths = array_merge(
            config('neo4j-boost.container_graph.static_scan_paths', []),
            config('neo4j-boost.container_graph.static_scan_provider_paths', []),
        );

        $normalized = [];
        foreach ($paths as $path) {
            if (! is_string($path) || $path === '') {
                continue;
            }
            $normalized[$path] = $path;
        }

        return array_values($normalized);
    }

    /**
     * @param  array<int, array{class: string, dependency: string}>  $rows
     * @return array<int, string>
     */
    private function classNamesFromDependencyRows(array $rows): array
    {
        $classes = [];

        foreach ($rows as $row) {
            $classes[] = $row['class'];
            if (($row['dependencyKind'] ?? '') !== 'Unresolved') {
                $classes[] = $row['dependency'];
            }
        }

        return array_values(array_unique($classes));
    }

    /**
     * @param  array<int, array{key: string, uri: string, methods: string, name: string, action: string, identifier: string, identifier_kind: string}>  $routeRows
     * @return array<int, string>
     */
    private function classNamesFromRouteRows(array $routeRows): array
    {
        $classes = [];

        foreach ($routeRows as $row) {
            if (($row['identifier_kind'] ?? '') === 'Class' && class_exists($row['identifier'])) {
                $classes[] = $row['identifier'];
            }
        }

        return array_values(array_unique($classes));
    }

    /**
     * @param  array<int, array{route_key: string, middleware_key: string, identifier: string, identifier_kind: string, parameters: string, order: int}>  $routeMiddlewareRows
     * @return array<int, string>
     */
    private function classNamesFromRouteMiddlewareRows(array $routeMiddlewareRows): array
    {
        $classes = [];

        foreach ($routeMiddlewareRows as $row) {
            if (($row['identifier_kind'] ?? '') === 'Class' && class_exists($row['identifier'])) {
                $classes[] = $row['identifier'];
            }
        }

        return array_values(array_unique($classes));
    }

    /**
     * @param  array<int, array{key: string, name: string, action: string, identifier: string, identifier_kind: string}>  $eventRows
     * @return array<int, string>
     */
    private function classNamesFromEventRows(array $eventRows): array
    {
        $classes = [];

        foreach ($eventRows as $row) {
            if (($row['identifier_kind'] ?? '') === 'Class' && class_exists($row['identifier'])) {
                $classes[] = $row['identifier'];
            }
        }

        return array_values(array_unique($classes));
    }

    /**
     * @param  array<int, array{key: string, name: string, action: string, identifier: string, identifier_kind: string, should_queue: bool, connection: string, queue: string, unique: bool}>  $jobRows
     * @return array<int, string>
     */
    private function classNamesFromJobRows(array $jobRows): array
    {
        $classes = [];

        foreach ($jobRows as $row) {
            if (($row['identifier_kind'] ?? '') === 'Class' && class_exists($row['identifier'])) {
                $classes[] = $row['identifier'];
            }
        }

        return array_values(array_unique($classes));
    }

    /**
     * @param  array<int, array{key: string, name: string, expression: string, command: string, description: string, timezone: string, kind: string, without_overlapping: bool, on_one_server: bool, run_in_background: bool, even_in_maintenance_mode: bool, action: string, identifier: string, identifier_kind: string}>  $scheduledTaskRows
     * @return array<int, string>
     */
    private function classNamesFromScheduledTaskRows(array $scheduledTaskRows): array
    {
        $classes = [];

        foreach ($scheduledTaskRows as $row) {
            if (($row['identifier_kind'] ?? '') === 'Class' && class_exists($row['identifier'])) {
                $classes[] = $row['identifier'];
            }
        }

        return array_values(array_unique($classes));
    }

    /**
     * @param  array<int, array{key: string, driver: string, model: string, model_kind: string, table: string}>  $authProviderRows
     * @return array<int, string>
     */
    private function classNamesFromAuthProviderRows(array $authProviderRows): array
    {
        $classes = [];

        foreach ($authProviderRows as $row) {
            $model = $row['model'] ?? '';
            if (($row['model_kind'] ?? '') === 'Class' && $model !== '' && class_exists($model)) {
                $classes[] = $model;
            }
        }

        return array_values(array_unique($classes));
    }

    /**
     * @param  array<int, array{key: string, name: string, guards: string, action: string, identifier: string, identifier_kind: string}>  $broadcastChannelRows
     * @return array<int, string>
     */
    private function classNamesFromBroadcastChannelRows(array $broadcastChannelRows): array
    {
        $classes = [];

        foreach ($broadcastChannelRows as $row) {
            if (($row['identifier_kind'] ?? '') === 'Class' && class_exists($row['identifier'])) {
                $classes[] = $row['identifier'];
            }
        }

        return array_values(array_unique($classes));
    }

    /**
     * @param  array<int, array{key: string, name: string, description: string, hidden: bool, aliases: string, kind: string, source: string, action: string, identifier: string, identifier_kind: string}>  $artisanCommandRows
     * @return array<int, string>
     */
    private function classNamesFromArtisanCommandRows(array $artisanCommandRows): array
    {
        $classes = [];

        foreach ($artisanCommandRows as $row) {
            if (($row['identifier_kind'] ?? '') === 'Class' && class_exists($row['identifier'])) {
                $classes[] = $row['identifier'];
            }
        }

        return array_values(array_unique($classes));
    }

    /**
     * @param  array<int, array{key: string, name: string, lifecycle: string, source: string, model: string, model_kind: string, identifier: string, identifier_kind: string, action: string, event_class: string, event_class_kind: string}>  $modelEventRows
     * @return array<int, string>
     */
    private function classNamesFromModelEventRows(array $modelEventRows): array
    {
        $classes = [];

        foreach ($modelEventRows as $row) {
            if (($row['identifier_kind'] ?? '') === 'Class' && ($row['identifier'] ?? '') !== '' && class_exists($row['identifier'])) {
                $classes[] = $row['identifier'];
            }

            $model = $row['model'] ?? '';
            if (($row['model_kind'] ?? '') === 'Class' && $model !== '' && class_exists($model)) {
                $classes[] = $model;
            }

            $eventClass = $row['event_class'] ?? '';
            if (($row['event_class_kind'] ?? '') === 'Class' && $eventClass !== '' && class_exists($eventClass)) {
                $classes[] = $eventClass;
            }
        }

        return array_values(array_unique($classes));
    }

    /**
     * @param  array<int, array{model: string, related: string, resolved: bool}>  $eloquentRelationRows
     * @return array<int, string>
     */
    private function classNamesFromEloquentRelationRows(array $eloquentRelationRows): array
    {
        $classes = [];

        foreach ($eloquentRelationRows as $row) {
            if (($row['resolved'] ?? false) && ($row['related'] ?? '') !== '' && class_exists($row['related'])) {
                $classes[] = $row['related'];
            }
        }

        return array_values(array_unique($classes));
    }

    /**
     * @param  array<int, array{key: string, name: string, model: string, model_kind: string, identifier: string, identifier_kind: string, action: string}>  $policyRows
     * @return array<int, string>
     */
    private function classNamesFromPolicyRows(array $policyRows): array
    {
        $classes = [];

        foreach ($policyRows as $row) {
            if (($row['identifier_kind'] ?? '') === 'Class' && class_exists($row['identifier'])) {
                $classes[] = $row['identifier'];
            }

            $model = $row['model'] ?? '';
            if (($row['model_kind'] ?? '') === 'Class' && $model !== '' && class_exists($model)) {
                $classes[] = $model;
            }
        }

        return array_values(array_unique($classes));
    }

    /**
     * @param  array<int, array{key: string, name: string, handler_kind: string, identifier: string, identifier_kind: string, action: string}>  $gateAbilityRows
     * @return array<int, string>
     */
    private function classNamesFromGateAbilityRows(array $gateAbilityRows): array
    {
        $classes = [];

        foreach ($gateAbilityRows as $row) {
            if (($row['identifier_kind'] ?? '') === 'Class' && ($row['identifier'] ?? '') !== '' && class_exists($row['identifier'])) {
                $classes[] = $row['identifier'];
            }
        }

        return array_values(array_unique($classes));
    }

    /**
     * @param  array<int, array{key: string, name: string, action: string, identifier: string, identifier_kind: string, should_queue: bool, connection: string, queue: string, unique: bool}>  $notificationRows
     * @return array<int, string>
     */
    private function classNamesFromNotificationRows(array $notificationRows): array
    {
        $classes = [];

        foreach ($notificationRows as $row) {
            $identifier = $row['identifier'] ?? '';
            if (is_string($identifier) && $identifier !== '' && class_exists($identifier)) {
                $classes[] = $identifier;
            }
        }

        return array_values(array_unique($classes));
    }

    /**
     * @param  array<int, array{key: string, name: string, kind: string, resolved_class: string, resolved_class_kind: string, is_default: bool}>  $notificationChannelRows
     * @param  array<int, array{notification_key: string, channel_key: string, channel_kind: string, resolved_class: string, resolved_class_kind: string, order: int}>  $notificationUsesChannelRows
     * @return array<int, string>
     */
    private function classNamesFromNotificationChannelRows(array $notificationChannelRows, array $notificationUsesChannelRows): array
    {
        $classes = [];

        foreach (array_merge($notificationChannelRows, $notificationUsesChannelRows) as $row) {
            $resolved = $row['resolved_class'] ?? '';
            if (is_string($resolved) && $resolved !== '' && class_exists($resolved)) {
                $classes[] = $resolved;
            }
        }

        return array_values(array_unique($classes));
    }

    /**
     * @param  array<int, array{key: string, name: string, action: string, identifier: string, identifier_kind: string, should_queue: bool, mailer: string, connection: string, queue: string, unique: bool}>  $mailableRows
     * @return array<int, string>
     */
    private function classNamesFromMailableRows(array $mailableRows): array
    {
        $classes = [];

        foreach ($mailableRows as $row) {
            if (($row['identifier_kind'] ?? '') === 'Class' && class_exists($row['identifier'])) {
                $classes[] = $row['identifier'];
            }
        }

        return array_values(array_unique($classes));
    }

    /**
     * @return array{source: string, via: string, file: string, line: int}
     */
    private function emptyStaticMetadata(): array
    {
        return [
            'source' => '',
            'via' => '',
            'file' => '',
            'line' => 0,
        ];
    }

    /**
     * @return null|array{name: string, kind: string}
     */
    private function resolveConcreteDescriptor(string $abstract, mixed $concrete): ?array
    {
        if (is_string($concrete)) {
            $name = trim($concrete);

            return $name === ''
                ? null
                : ['name' => $name, 'kind' => $this->kindForTypeName($name)];
        }

        if ($concrete instanceof Closure) {
            try {
                $reflection = new ReflectionFunction($concrete);
                $static = $reflection->getStaticVariables();
                if (isset($static['concrete']) && is_string($static['concrete'])) {
                    return [
                        'name' => $static['concrete'],
                        'kind' => $this->kindForTypeName($static['concrete']),
                    ];
                }
                if (isset($static['abstract']) && is_string($static['abstract'])) {
                    return [
                        'name' => $static['abstract'],
                        'kind' => $this->kindForTypeName($static['abstract']),
                    ];
                }

                $returnType = $reflection->getReturnType();
                if ($returnType instanceof ReflectionNamedType && ! $returnType->isBuiltin()) {
                    return [
                        'name' => $returnType->getName(),
                        'kind' => $this->kindForTypeName($returnType->getName()),
                    ];
                }
            } catch (Throwable) {
                return null;
            }

            return ['name' => 'closure@'.$abstract, 'kind' => 'Closure'];
        }

        if (is_object($concrete)) {
            return ['name' => get_debug_type($concrete), 'kind' => 'Object'];
        }

        return null;
    }

    private function kindForTypeName(string $name): string
    {
        if (interface_exists($name)) {
            return 'Interface';
        }

        if (class_exists($name)) {
            return 'Class';
        }

        return 'Alias';
    }

    /**
     * @template T of array<string, mixed>
     *
     * @param  array<int, T>  $rows
     * @return array<int, T>
     */
    private function uniqueRows(array $rows): array
    {
        $seen = [];
        $result = [];

        foreach ($rows as $row) {
            $key = json_encode($row);
            if ($key === false || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $result[] = $row;
        }

        return $result;
    }

    /**
     * @param  array<int, array{class: string}>  $instanceRows
     * @param  array<int, array{abstract: string, abstractKind: string, concrete: string, concreteKind: string, shared: bool, type: string, source: string, confidence: string, provenance: string, remarks: string}>  $bindingRows
     * @param  array<int, array{instance: string, dependency_key: string, access: string, identifier: string, identifier_kind: string, lifetime: string, injection_type: string, method: string, parameter: string, via: string, file: string, line: int, source: string, confidence: string, provenance: string, remarks: string}>  $dependencyChainRows
     * @param  array<int, array{when: string, when_kind: string, needs: string, needs_kind: string, give: string, give_kind: string, reason: string}>  $contextualBindingRows
     * @param  array<int, array{key: string, uri: string, methods: string, name: string, action: string, identifier: string, identifier_kind: string}>  $routeRows
     * @param  array<int, array{route_key: string, middleware_key: string, identifier: string, identifier_kind: string, parameters: string, order: int}>  $routeMiddlewareRows
     * @param  array<int, array{key: string, name: string, action: string, identifier: string, identifier_kind: string}>  $eventRows
     * @param  array<int, array{key: string, name: string, action: string, identifier: string, identifier_kind: string, should_queue: bool, connection: string, queue: string, unique: bool}>  $jobRows
     * @param  array<int, array{key: string, driver: string, default_queue: string, is_default: bool}>  $queueConnectionRows
     * @param  array<int, array{key: string, name: string, expression: string, command: string, description: string, timezone: string, kind: string, without_overlapping: bool, on_one_server: bool, run_in_background: bool, even_in_maintenance_mode: bool, action: string, identifier: string, identifier_kind: string}>  $scheduledTaskRows
     * @param  array<int, array{key: string, driver: string, model: string, model_kind: string, table: string}>  $authProviderRows
     * @param  array<int, array{key: string, driver: string, provider: string, is_default: bool}>  $authGuardRows
     * @param  array<int, array{key: string, provider: string, table: string, expire: int, throttle: int, is_default: bool}>  $passwordBrokerRows
     * @param  array<int, array{key: string, name: string, model: string, model_kind: string, identifier: string, identifier_kind: string, action: string}>  $policyRows
     * @param  array<int, array{key: string, name: string, handler_kind: string, identifier: string, identifier_kind: string, action: string}>  $gateAbilityRows
     * @param  array<int, array{key: string, name: string, action: string, identifier: string, identifier_kind: string, should_queue: bool, connection: string, queue: string, unique: bool}>  $notificationRows
     * @param  array<int, array{key: string, name: string, kind: string, resolved_class: string, resolved_class_kind: string, is_default: bool}>  $notificationChannelRows
     * @param  array<int, array{notification_key: string, channel_key: string, channel_kind: string, resolved_class: string, resolved_class_kind: string, order: int}>  $notificationUsesChannelRows
     * @param  array<int, array{key: string, transport: string, nested_mailers: string, is_default: bool}>  $mailerRows
     * @param  array<int, array{key: string, name: string, action: string, identifier: string, identifier_kind: string, should_queue: bool, mailer: string, connection: string, queue: string, unique: bool}>  $mailableRows
     * @param  array<int, array{key: string, driver: string, is_default: bool}>  $broadcastConnectionRows
     * @param  array<int, array{key: string, name: string, guards: string, action: string, identifier: string, identifier_kind: string}>  $broadcastChannelRows
     * @param  array<int, array{key: string, name: string, description: string, hidden: bool, aliases: string, kind: string, source: string, action: string, identifier: string, identifier_kind: string}>  $artisanCommandRows
     * @param  array<int, array{key: string, name: string, deferred: bool, loaded: bool, source: string}>  $serviceProviderRows
     * @param  array<int, array{provider_key: string, abstract: string, abstract_kind: string, type: string, via: string}>  $serviceProviderRegistersRows
     * @param  array<int, array{key: string, name: string, lifecycle: string, source: string, model: string, model_kind: string, identifier: string, identifier_kind: string, action: string, event_class: string, event_class_kind: string}>  $modelEventRows
     * @param  array<int, array{key: string, name: string, table: string, source: string, file: string, kind: string, casts: string, scopes: string, accessors: string}>  $eloquentModelRows
     * @param  array<int, array{model: string, model_kind: string, method: string, type: string, related: string, related_kind: string, resolved: bool, reason: string, file: string, line: int}>  $eloquentRelationRows
     */
    private function printSampleParams(
        array $instanceRows,
        array $bindingRows,
        array $dependencyChainRows,
        array $contextualBindingRows = [],
        array $routeRows = [],
        array $routeMiddlewareRows = [],
        array $eventRows = [],
        array $jobRows = [],
        array $queueConnectionRows = [],
        array $scheduledTaskRows = [],
        array $authProviderRows = [],
        array $authGuardRows = [],
        array $passwordBrokerRows = [],
        array $policyRows = [],
        array $gateAbilityRows = [],
        array $notificationRows = [],
        array $notificationChannelRows = [],
        array $notificationUsesChannelRows = [],
        array $mailerRows = [],
        array $mailableRows = [],
        array $broadcastConnectionRows = [],
        array $broadcastChannelRows = [],
        array $artisanCommandRows = [],
        array $serviceProviderRows = [],
        array $serviceProviderRegistersRows = [],
        array $modelEventRows = [],
        array $eloquentModelRows = [],
        array $eloquentRelationRows = [],
    ): void {
        $this->line('');
        $this->line('Sample params:');
        $this->line('- instances: '.json_encode(array_slice($instanceRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- bindings: '.json_encode(array_slice($bindingRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- dependency_chains: '.json_encode(array_slice($dependencyChainRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- contextual_bindings: '.json_encode(array_slice($contextualBindingRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- routes: '.json_encode(array_slice($routeRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- route_middleware: '.json_encode(array_slice($routeMiddlewareRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- events: '.json_encode(array_slice($eventRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- model_events: '.json_encode(array_slice($modelEventRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- eloquent_models: '.json_encode(array_slice($eloquentModelRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- eloquent_relations: '.json_encode(array_slice($eloquentRelationRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- jobs: '.json_encode(array_slice($jobRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- queue_connections: '.json_encode(array_slice($queueConnectionRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- scheduled_tasks: '.json_encode(array_slice($scheduledTaskRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- auth_providers: '.json_encode(array_slice($authProviderRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- auth_guards: '.json_encode(array_slice($authGuardRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- password_brokers: '.json_encode(array_slice($passwordBrokerRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- policies: '.json_encode(array_slice($policyRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- gate_abilities: '.json_encode(array_slice($gateAbilityRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- notifications: '.json_encode(array_slice($notificationRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- notification_channels: '.json_encode(array_slice($notificationChannelRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- notification_uses_channel: '.json_encode(array_slice($notificationUsesChannelRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- mailers: '.json_encode(array_slice($mailerRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- mailables: '.json_encode(array_slice($mailableRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- broadcast_connections: '.json_encode(array_slice($broadcastConnectionRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- broadcast_channels: '.json_encode(array_slice($broadcastChannelRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- artisan_commands: '.json_encode(array_slice($artisanCommandRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- service_providers: '.json_encode(array_slice($serviceProviderRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('- service_provider_registers: '.json_encode(array_slice($serviceProviderRegistersRows, 0, 2), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('');
    }
}
