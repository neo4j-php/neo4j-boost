<?php

namespace Neo4j\LaravelBoost;

use Illuminate\Database\DatabaseManager;
use Illuminate\Support\ServiceProvider;
use Neo4j\LaravelBoost\Boost\Tools\ContributeGraphKnowledgeTool;
use Neo4j\LaravelBoost\Boost\Tools\GetClassDependencyGraphTool;
use Neo4j\LaravelBoost\Boost\Tools\GetEloquentModelGraphTool;
use Neo4j\LaravelBoost\Boost\Tools\GetSchemaTool;
use Neo4j\LaravelBoost\Boost\Tools\ListGdsProceduresTool;
use Neo4j\LaravelBoost\Boost\Tools\ReadCypherTool;
use Neo4j\LaravelBoost\Boost\Tools\WriteCypherTool;
use Neo4j\LaravelBoost\Console\ContainerGraphCommand;
use Neo4j\LaravelBoost\Console\CursorConfigCommand;
use Neo4j\LaravelBoost\Console\DoctorCommand;
use Neo4j\LaravelBoost\Console\InstallMcpCommand;
use Neo4j\LaravelBoost\Console\SetupCommand;
use Neo4j\LaravelBoost\Console\StartNeo4jCommand;
use Neo4j\LaravelBoost\Console\TestStdioCommand;
use Neo4j\LaravelBoost\ContainerGraph\ArtisanCommandExtractor;
use Neo4j\LaravelBoost\ContainerGraph\AuthConfigExtractor;
use Neo4j\LaravelBoost\ContainerGraph\AuthorizationExtractor;
use Neo4j\LaravelBoost\ContainerGraph\BindingLifetimeResolver;
use Neo4j\LaravelBoost\ContainerGraph\BroadcastChannelExtractor;
use Neo4j\LaravelBoost\ContainerGraph\BroadcastConnectionExtractor;
use Neo4j\LaravelBoost\ContainerGraph\ContextualBindingExtractor;
use Neo4j\LaravelBoost\ContainerGraph\ContextualGiveResolver;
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
use Neo4j\LaravelBoost\ContainerGraph\MethodInjectionTargetResolver;
use Neo4j\LaravelBoost\ContainerGraph\NotificationChannelExtractor;
use Neo4j\LaravelBoost\ContainerGraph\NotificationHandlerExtractor;
use Neo4j\LaravelBoost\ContainerGraph\ParameterDependencyResolver;
use Neo4j\LaravelBoost\ContainerGraph\QueueConnectionExtractor;
use Neo4j\LaravelBoost\ContainerGraph\RouteHandlerExtractor;
use Neo4j\LaravelBoost\ContainerGraph\RouteMiddlewareExtractor;
use Neo4j\LaravelBoost\ContainerGraph\ScheduledTaskExtractor;
use Neo4j\LaravelBoost\ContainerGraph\ServiceProviderExtractor;
use Neo4j\LaravelBoost\Contracts\BoltExecutorInterface;
use Neo4j\LaravelBoost\Contracts\Neo4jMcpClientInterface;
use Neo4j\LaravelBoost\ResolutionCatalog\AppFacadeAccessorResolver;
use Neo4j\LaravelBoost\ResolutionCatalog\ContainerBindingAbstractResolver;
use Neo4j\LaravelBoost\ResolutionCatalog\ContainerBindingLifetime;
use Neo4j\LaravelBoost\ResolutionCatalog\FacadeAccessorParser;
use Neo4j\LaravelBoost\ResolutionCatalog\FacadeCatalogExporter;
use Neo4j\LaravelBoost\ResolutionCatalog\GlobalHelperCatalog;
use Neo4j\LaravelBoost\ResolutionCatalog\LaravelFirstPartyFacadeCatalog;
use Neo4j\LaravelBoost\ResolutionCatalog\RealTimeFacadeResolver;
use Neo4j\LaravelBoost\ResolutionCatalog\ResolutionCatalog;
use Neo4j\LaravelBoost\StaticAnalysis\FacadeEdgeFinder;
use Neo4j\LaravelBoost\StaticAnalysis\GlobalHelperEdgeFinder;
use Neo4j\LaravelBoost\StaticAnalysis\InstantiationBuiltinFilter;
use Neo4j\LaravelBoost\StaticAnalysis\InstantiationEdgeFinder;
use Neo4j\LaravelBoost\StaticAnalysis\ServiceLocationEdgeFinder;
use Neo4j\LaravelBoost\Support\ContainerGraphConnection;
use Neo4j\LaravelBoost\Support\DevDependencyConfigPublisher;
use Neo4j\LaravelBoost\Support\Neo4jBoltClient;
use Neo4j\Neo4jLaravel\Neo4jConnection;

class Neo4jBoostServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/neo4j-boost.php', 'neo4j-boost');

        $this->app->singleton(Neo4jBoltClient::class);
        $this->app->singleton(BoltExecutorInterface::class, Neo4jBoltExecutor::class);
        $this->registerEloquentConnection();

        $this->app->singleton(Neo4jMcpClientInterface::class, function ($app) {
            $driver = strtolower((string) config('neo4j-boost.neo4j_mcp.transport', 'driver'));

            return match ($driver) {
                'driver' => new Neo4jDriverClient($app->make(BoltExecutorInterface::class)),
                'stdio' => new Neo4jStdioClient,
                default => new Neo4jHttpClient,
            };
        });
        $this->app->singleton(ContainerGraphConnection::class);
        $this->app->singleton(ClassDependencyGraphReader::class);
        $this->app->singleton(GraphKnowledgeContributor::class);
        $this->app->singleton(ServiceLocationEdgeFinder::class);
        $this->app->singleton(FacadeEdgeFinder::class);
        $this->app->singleton(GlobalHelperCatalog::class);
        $this->app->singleton(GlobalHelperEdgeFinder::class);
        $this->app->singleton(InstantiationBuiltinFilter::class);
        $this->app->singleton(InstantiationEdgeFinder::class);
        $this->app->singleton(BindingLifetimeResolver::class);
        $this->app->singleton(ContextualGiveResolver::class);
        $this->app->singleton(ContextualBindingExtractor::class);
        $this->app->singleton(DependencyEdgeMetadataResolver::class);
        $this->app->singleton(DependencyChainBuilder::class);
        $this->app->singleton(ParameterDependencyResolver::class);
        $this->app->singleton(MethodInjectionTargetResolver::class);
        $this->app->singleton(MethodInjectionExtractor::class);
        $this->app->singleton(RouteHandlerExtractor::class);
        $this->app->singleton(RouteMiddlewareExtractor::class);
        $this->app->singleton(EventListenerExtractor::class);
        $this->app->singleton(EloquentModelEventExtractor::class);
        $this->app->singleton(EloquentModelExtractor::class);
        $this->app->singleton(EloquentRelationExtractor::class);
        $this->app->singleton(EloquentModelGraphReader::class);
        $this->app->singleton(JobHandlerExtractor::class);
        $this->app->singleton(QueueConnectionExtractor::class);
        $this->app->singleton(ScheduledTaskExtractor::class);
        $this->app->singleton(AuthConfigExtractor::class);
        $this->app->singleton(AuthorizationExtractor::class);
        $this->app->singleton(NotificationHandlerExtractor::class);
        $this->app->singleton(NotificationChannelExtractor::class);
        $this->app->singleton(MailerConfigExtractor::class);
        $this->app->singleton(MailableExtractor::class);
        $this->app->singleton(BroadcastConnectionExtractor::class);
        $this->app->singleton(BroadcastChannelExtractor::class);
        $this->app->singleton(ArtisanCommandExtractor::class);
        $this->app->singleton(ServiceProviderExtractor::class);
        $this->app->singleton(LaravelFirstPartyFacadeCatalog::class);
        $this->app->singleton(FacadeCatalogExporter::class);
        $this->app->singleton(FacadeAccessorParser::class);
        $this->app->singleton(ContainerBindingAbstractResolver::class);
        $this->app->singleton(ContainerBindingLifetime::class);
        $this->app->singleton(AppFacadeAccessorResolver::class);
        $this->app->singleton(RealTimeFacadeResolver::class);
        $this->app->singleton(ResolutionCatalog::class);
    }

    /**
     * Registers a named connection for Eloquent graph models that reuses the
     * package Bolt client, so apps need no extra config/database.php entry.
     * The driver name is deliberately not "neo4j": neo4j-laravel validates every
     * "neo4j" driver connection and requires the app default to be one of them.
     */
    private function registerEloquentConnection(): void
    {
        $name = Neo4jBoltClient::ELOQUENT_CONNECTION;

        if (config("database.connections.{$name}") === null) {
            config(["database.connections.{$name}" => ['driver' => 'neo4j-boost', 'database' => 'neo4j']]);
        }

        $this->callAfterResolving('db', function (DatabaseManager $db) use ($name): void {
            $db->extend($name, fn (array $config, string $connectionName): Neo4jConnection => new Neo4jConnection(
                $this->app->make(Neo4jBoltClient::class)->client(),
                (string) ($config['database'] ?? 'neo4j'),
                '',
                $config + ['name' => $connectionName],
            ));
        });
    }

    public function boot(): void
    {
        $configSource = __DIR__.'/../config/neo4j-boost.php';
        $configDestination = config_path('neo4j-boost.php');

        $this->publishes([
            $configSource => $configDestination,
        ], 'neo4j-boost-config');

        (new DevDependencyConfigPublisher)->publishIfMissing(
            $configSource,
            $configDestination,
            $this->app->basePath(),
        );

        $this->mergeBoostTools();

        if ($this->app->runningInConsole()) {
            $this->commands([
                ContainerGraphCommand::class,
                CursorConfigCommand::class,
                DoctorCommand::class,
                InstallMcpCommand::class,
                SetupCommand::class,
                StartNeo4jCommand::class,
                TestStdioCommand::class,
            ]);
        }
    }

    /**
     * Add Neo4j tools to boost.mcp.tools.include so one MCP server (boost:mcp)
     * exposes both Boost and official Neo4j tools.
     */
    private function mergeBoostTools(): void
    {
        $ourTools = [
            GetSchemaTool::class,
            GetClassDependencyGraphTool::class,
            GetEloquentModelGraphTool::class,
            ContributeGraphKnowledgeTool::class,
            ReadCypherTool::class,
            WriteCypherTool::class,
            ListGdsProceduresTool::class,
        ];

        $include = config('boost.mcp.tools.include', []);
        $merged = array_values(array_unique(array_merge($include, $ourTools)));
        config(['boost.mcp.tools.include' => $merged]);
    }
}
