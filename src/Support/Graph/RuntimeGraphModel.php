<?php

namespace Neo4j\LaravelBoost\Support\Graph;

/**
 * Canonical runtime dependency graph labels, keys, and relationship types.
 *
 * Route -[:HANDLED_BY]-> Abstract -[:RESOLVES_TO]-> Instance
 *   -[:DEPENDS_ON]-> Dependency -[:IDENTIFIED_AS]-> Abstract
 * Route -[:USES_MIDDLEWARE]-> Middleware -[:IDENTIFIED_AS]-> Abstract
 * Event -[:HANDLED_BY]-> Abstract -[:RESOLVES_TO]-> Instance
 * Job -[:HANDLED_BY]-> Abstract -[:RESOLVES_TO]-> Instance
 * Job -[:USES_CONNECTION]-> QueueConnection
 * ScheduledTask -[:HANDLED_BY]-> Abstract -[:RESOLVES_TO]-> Instance
 * AuthGuard -[:USES_PROVIDER]-> AuthProvider -[:USES_MODEL]-> Abstract
 * PasswordBroker -[:USES_PROVIDER]-> AuthProvider
 * Policy -[:HANDLED_BY]-> Abstract
 * Policy -[:FOR_MODEL]-> Abstract
 * GateAbility -[:HANDLED_BY]-> Abstract
 * Notification -[:HANDLED_BY]-> Abstract -[:RESOLVES_TO]-> Instance
 * Notification -[:USES_CHANNEL]-> NotificationChannel -[:IDENTIFIED_AS]-> Abstract
 * Mailable -[:HANDLED_BY]-> Abstract -[:RESOLVES_TO]-> Instance
 * Mailable -[:USES_MAILER]-> Mailer
 * Mailable -[:USES_CONNECTION]-> QueueConnection
 * BroadcastChannel -[:HANDLED_BY]-> Abstract -[:RESOLVES_TO]-> Instance
 * ArtisanCommand -[:HANDLED_BY]-> Abstract -[:RESOLVES_TO]-> Instance
 * ServiceProvider -[:REGISTERS]-> Abstract -[:BINDS_TO]-> Abstract
 * ModelEvent -[:HANDLED_BY]-> Abstract (observer)
 * ModelEvent -[:FOR_MODEL]-> Abstract (Eloquent model)
 * ModelEvent -[:DISPATCHES]-> Abstract ($dispatchesEvents target)
 * Abstract {is_eloquent_model} -[:ELOQUENT_RELATION {method,type,resolved}]-> Abstract (related model)
 *
 * Abstract is the container lookup key (same concept as make($abstract) / bind($abstract)).
 * Kind is stored on the node as property `kind` (Class, Interface, or AbstractType).
 * Eloquent models reuse Abstract nodes with is_eloquent_model / table / source / file properties.
 */
final class RuntimeGraphModel
{
    public const LABEL_ROUTE = 'Route';

    public const LABEL_EVENT = 'Event';

    public const LABEL_MODEL_EVENT = 'ModelEvent';

    public const LABEL_JOB = 'Job';

    public const LABEL_QUEUE_CONNECTION = 'QueueConnection';

    public const LABEL_SCHEDULED_TASK = 'ScheduledTask';

    public const LABEL_AUTH_GUARD = 'AuthGuard';

    public const LABEL_AUTH_PROVIDER = 'AuthProvider';

    public const LABEL_PASSWORD_BROKER = 'PasswordBroker';

    public const LABEL_BROADCAST_CONNECTION = 'BroadcastConnection';

    public const LABEL_BROADCAST_CHANNEL = 'BroadcastChannel';

    public const LABEL_POLICY = 'Policy';

    public const LABEL_GATE_ABILITY = 'GateAbility';

    public const LABEL_NOTIFICATION = 'Notification';

    public const LABEL_NOTIFICATION_CHANNEL = 'NotificationChannel';

    public const LABEL_MAILER = 'Mailer';

    public const LABEL_MAILABLE = 'Mailable';

    public const LABEL_ARTISAN_COMMAND = 'ArtisanCommand';

    public const LABEL_SERVICE_PROVIDER = 'ServiceProvider';

    public const LABEL_INSTANCE = 'Instance';

    public const LABEL_DEPENDENCY = 'Dependency';

    public const LABEL_ABSTRACT = 'Abstract';

    public const LABEL_MIDDLEWARE = 'Middleware';

    public const REL_HANDLED_BY = 'HANDLED_BY';

    public const REL_RESOLVES_TO = 'RESOLVES_TO';

    public const REL_DEPENDS_ON = 'DEPENDS_ON';

    public const REL_IDENTIFIED_AS = 'IDENTIFIED_AS';

    public const REL_USES_MIDDLEWARE = 'USES_MIDDLEWARE';

    public const REL_USES_CONNECTION = 'USES_CONNECTION';

    public const REL_USES_PROVIDER = 'USES_PROVIDER';

    public const REL_USES_MODEL = 'USES_MODEL';

    public const REL_FOR_MODEL = 'FOR_MODEL';

    public const REL_USES_CHANNEL = 'USES_CHANNEL';

    public const REL_USES_MAILER = 'USES_MAILER';

    public const REL_REGISTERS = 'REGISTERS';

    public const REL_DISPATCHES = 'DISPATCHES';

    /**
     * Eloquent relationship between two model Abstract nodes.
     * Properties: method, type (hasMany/…), resolved, reason, file, line.
     */
    public const REL_ELOQUENT_RELATION = 'ELOQUENT_RELATION';

    /** Unique property on Route nodes (method + URI). */
    public const ROUTE_KEY = 'key';

    /** Unique property on Event nodes (registered event name / FQCN). */
    public const EVENT_KEY = 'key';

    /** Unique property on ModelEvent nodes (eloquent.{lifecycle}: {Model}). */
    public const MODEL_EVENT_KEY = 'key';

    /** Unique property on Job nodes (FQCN). */
    public const JOB_KEY = 'key';

    /** Unique property on QueueConnection nodes (connection name). */
    public const QUEUE_CONNECTION_KEY = 'key';

    /** Unique property on ScheduledTask nodes. */
    public const SCHEDULED_TASK_KEY = 'key';

    /** Unique property on AuthGuard nodes (guard name). */
    public const AUTH_GUARD_KEY = 'key';

    /** Unique property on AuthProvider nodes (provider name). */
    public const AUTH_PROVIDER_KEY = 'key';

    /** Unique property on PasswordBroker nodes (broker name). */
    public const PASSWORD_BROKER_KEY = 'key';

    public const BROADCAST_CONNECTION_KEY = 'key';

    /** Unique property on BroadcastChannel nodes (channel pattern). */
    public const BROADCAST_CHANNEL_KEY = 'key';

    /** Unique property on Policy nodes (model FQCN). */
    public const POLICY_KEY = 'key';

    /** Unique property on GateAbility nodes (ability name). */
    public const GATE_ABILITY_KEY = 'key';

    /** Unique property on Notification nodes (FQCN). */
    public const NOTIFICATION_KEY = 'key';

    /** Unique property on NotificationChannel nodes (driver name or FQCN). */
    public const NOTIFICATION_CHANNEL_KEY = 'key';

    /** Unique property on Mailer nodes (mailer name). */
    public const MAILER_KEY = 'key';

    /** Unique property on Mailable nodes (FQCN). */
    public const MAILABLE_KEY = 'key';

    /** Unique property on ArtisanCommand nodes (command name). */
    public const ARTISAN_COMMAND_KEY = 'key';

    /** Unique property on ServiceProvider nodes (FQCN). */
    public const SERVICE_PROVIDER_KEY = 'key';

    /** Unique property on Instance / Abstract nodes. */
    public const NAME_KEY = 'name';

    /** Unique property on Dependency / Middleware nodes. */
    public const DEPENDENCY_KEY = 'key';

    /** Unique property on Middleware nodes. */
    public const MIDDLEWARE_KEY = 'key';

    /**
     * Cypher constraints that keep MERGE identities unique.
     *
     * @return list<string>
     */
    public static function constraintStatements(): array
    {
        return [
            'CREATE CONSTRAINT route_key IF NOT EXISTS FOR (n:Route) REQUIRE n.key IS UNIQUE',
            'CREATE CONSTRAINT event_key IF NOT EXISTS FOR (n:Event) REQUIRE n.key IS UNIQUE',
            'CREATE CONSTRAINT model_event_key IF NOT EXISTS FOR (n:ModelEvent) REQUIRE n.key IS UNIQUE',
            'CREATE CONSTRAINT job_key IF NOT EXISTS FOR (n:Job) REQUIRE n.key IS UNIQUE',
            'CREATE CONSTRAINT queue_connection_key IF NOT EXISTS FOR (n:QueueConnection) REQUIRE n.key IS UNIQUE',
            'CREATE CONSTRAINT scheduled_task_key IF NOT EXISTS FOR (n:ScheduledTask) REQUIRE n.key IS UNIQUE',
            'CREATE CONSTRAINT auth_guard_key IF NOT EXISTS FOR (n:AuthGuard) REQUIRE n.key IS UNIQUE',
            'CREATE CONSTRAINT auth_provider_key IF NOT EXISTS FOR (n:AuthProvider) REQUIRE n.key IS UNIQUE',
            'CREATE CONSTRAINT password_broker_key IF NOT EXISTS FOR (n:PasswordBroker) REQUIRE n.key IS UNIQUE',
            'CREATE CONSTRAINT broadcast_connection_key IF NOT EXISTS FOR (n:BroadcastConnection) REQUIRE n.key IS UNIQUE',
            'CREATE CONSTRAINT broadcast_channel_key IF NOT EXISTS FOR (n:BroadcastChannel) REQUIRE n.key IS UNIQUE',
            'CREATE CONSTRAINT policy_key IF NOT EXISTS FOR (n:Policy) REQUIRE n.key IS UNIQUE',
            'CREATE CONSTRAINT gate_ability_key IF NOT EXISTS FOR (n:GateAbility) REQUIRE n.key IS UNIQUE',
            'CREATE CONSTRAINT notification_key IF NOT EXISTS FOR (n:Notification) REQUIRE n.key IS UNIQUE',
            'CREATE CONSTRAINT notification_channel_key IF NOT EXISTS FOR (n:NotificationChannel) REQUIRE n.key IS UNIQUE',
            'CREATE CONSTRAINT mailer_key IF NOT EXISTS FOR (n:Mailer) REQUIRE n.key IS UNIQUE',
            'CREATE CONSTRAINT mailable_key IF NOT EXISTS FOR (n:Mailable) REQUIRE n.key IS UNIQUE',
            'CREATE CONSTRAINT artisan_command_key IF NOT EXISTS FOR (n:ArtisanCommand) REQUIRE n.key IS UNIQUE',
            'CREATE CONSTRAINT service_provider_key IF NOT EXISTS FOR (n:ServiceProvider) REQUIRE n.key IS UNIQUE',
            'CREATE CONSTRAINT instance_name IF NOT EXISTS FOR (n:Instance) REQUIRE n.name IS UNIQUE',
            'CREATE CONSTRAINT dependency_key IF NOT EXISTS FOR (n:Dependency) REQUIRE n.key IS UNIQUE',
            'CREATE CONSTRAINT abstract_name IF NOT EXISTS FOR (n:Abstract) REQUIRE n.name IS UNIQUE',
            'CREATE CONSTRAINT middleware_key IF NOT EXISTS FOR (n:Middleware) REQUIRE n.key IS UNIQUE',
        ];
    }

    /**
     * Recursive path from a Route through resolved dependency chains and middleware.
     */
    public static function routeTraversalCypher(): string
    {
        return <<<'CYPHER'
MATCH (r:Route {key: $routeKey})-[:HANDLED_BY]->(:Abstract)-[:RESOLVES_TO]->(root:Instance)
OPTIONAL MATCH path = (root)-[:DEPENDS_ON|IDENTIFIED_AS|RESOLVES_TO*0..8]->(n)
OPTIONAL MATCH mwPath = (r)-[:USES_MIDDLEWARE]->(:Middleware)-[:IDENTIFIED_AS]->(:Abstract)
RETURN r AS route, root AS rootInstance, collect(DISTINCT path) AS paths, collect(DISTINCT mwPath) AS middlewarePaths
CYPHER;
    }

    /**
     * Recursive path from an Event through resolved listener dependency chains.
     */
    public static function eventTraversalCypher(): string
    {
        return <<<'CYPHER'
MATCH (e:Event {key: $eventKey})-[:HANDLED_BY]->(:Abstract)-[:RESOLVES_TO]->(root:Instance)
OPTIONAL MATCH path = (root)-[:DEPENDS_ON|IDENTIFIED_AS|RESOLVES_TO*0..8]->(n)
RETURN e AS event, root AS rootInstance, collect(DISTINCT path) AS paths
CYPHER;
    }

    /**
     * Model lifecycle event through its observer (and optional dispatched event class).
     */
    public static function modelEventTraversalCypher(): string
    {
        return <<<'CYPHER'
MATCH (e:ModelEvent {key: $eventKey})-[:FOR_MODEL]->(model:Abstract)
OPTIONAL MATCH (e)-[:HANDLED_BY]->(:Abstract)-[:RESOLVES_TO]->(root:Instance)
OPTIONAL MATCH path = (root)-[:DEPENDS_ON|IDENTIFIED_AS|RESOLVES_TO*0..8]->(n)
OPTIONAL MATCH dispatched = (e)-[:DISPATCHES]->(:Abstract)
RETURN e AS modelEvent, model AS eloquentModel, root AS rootInstance, collect(DISTINCT path) AS paths, collect(DISTINCT dispatched) AS dispatchedEvents
CYPHER;
    }

    /**
     * Recursive path from a Job through resolved handler dependency chains and queue connection.
     */
    public static function jobTraversalCypher(): string
    {
        return <<<'CYPHER'
MATCH (j:Job {key: $jobKey})-[:HANDLED_BY]->(:Abstract)-[:RESOLVES_TO]->(root:Instance)
OPTIONAL MATCH path = (root)-[:DEPENDS_ON|IDENTIFIED_AS|RESOLVES_TO*0..8]->(n)
OPTIONAL MATCH conn = (j)-[:USES_CONNECTION]->(:QueueConnection)
RETURN j AS job, root AS rootInstance, collect(DISTINCT path) AS paths, collect(DISTINCT conn) AS connections
CYPHER;
    }

    /**
     * Recursive path from a ScheduledTask through its handler dependency chain.
     */
    public static function scheduledTaskTraversalCypher(): string
    {
        return <<<'CYPHER'
MATCH (t:ScheduledTask {key: $taskKey})-[:HANDLED_BY]->(:Abstract)-[:RESOLVES_TO]->(root:Instance)
OPTIONAL MATCH path = (root)-[:DEPENDS_ON|IDENTIFIED_AS|RESOLVES_TO*0..8]->(n)
RETURN t AS scheduledTask, root AS rootInstance, collect(DISTINCT path) AS paths
CYPHER;
    }

    /**
     * Auth guard through its provider and optional eloquent user model.
     */
    public static function authGuardTraversalCypher(): string
    {
        return <<<'CYPHER'
MATCH (g:AuthGuard {key: $guardKey})-[:USES_PROVIDER]->(p:AuthProvider)
OPTIONAL MATCH model = (p)-[:USES_MODEL]->(:Abstract)-[:RESOLVES_TO]->(root:Instance)
OPTIONAL MATCH path = (root)-[:DEPENDS_ON|IDENTIFIED_AS|RESOLVES_TO*0..8]->(n)
RETURN g AS authGuard, p AS authProvider, root AS rootInstance, collect(DISTINCT model) AS models, collect(DISTINCT path) AS paths
CYPHER;
    }

    /**
     * Recursive path from a BroadcastChannel through its channel-auth handler chain.
     */
    public static function broadcastChannelTraversalCypher(): string
    {
        return <<<'CYPHER'
MATCH (c:BroadcastChannel {key: $channelKey})-[:HANDLED_BY]->(:Abstract)-[:RESOLVES_TO]->(root:Instance)
OPTIONAL MATCH path = (root)-[:DEPENDS_ON|IDENTIFIED_AS|RESOLVES_TO*0..8]->(n)
RETURN c AS broadcastChannel, root AS rootInstance, collect(DISTINCT path) AS paths
CYPHER;
    }

    /**
     * Container keys a ServiceProvider registers, with the concrete each key binds to.
     */
    public static function serviceProviderRegistrationsCypher(): string
    {
        return <<<'CYPHER'
MATCH (p:ServiceProvider {key: $providerKey})-[r:REGISTERS]->(a:Abstract)
OPTIONAL MATCH (a)-[b:BINDS_TO]->(c:Abstract)
RETURN p AS serviceProvider, a AS abstract, r AS registers, b AS binding, c AS concrete
ORDER BY a.name
CYPHER;
    }

    /**
     * Recursive path from an ArtisanCommand through its command class dependency chain.
     */
    public static function artisanCommandTraversalCypher(): string
    {
        return <<<'CYPHER'
MATCH (c:ArtisanCommand {key: $commandKey})-[:HANDLED_BY]->(:Abstract)-[:RESOLVES_TO]->(root:Instance)
OPTIONAL MATCH path = (root)-[:DEPENDS_ON|IDENTIFIED_AS|RESOLVES_TO*0..8]->(n)
RETURN c AS artisanCommand, root AS rootInstance, collect(DISTINCT path) AS paths
CYPHER;
    }

    /**
     * Policy through its policy class and subject model.
     */
    public static function policyTraversalCypher(): string
    {
        return <<<'CYPHER'
MATCH (p:Policy {key: $policyKey})-[:HANDLED_BY]->(:Abstract)-[:RESOLVES_TO]->(root:Instance)
OPTIONAL MATCH model = (p)-[:FOR_MODEL]->(:Abstract)
OPTIONAL MATCH path = (root)-[:DEPENDS_ON|IDENTIFIED_AS|RESOLVES_TO*0..8]->(n)
RETURN p AS policy, root AS rootInstance, collect(DISTINCT model) AS models, collect(DISTINCT path) AS paths
CYPHER;
    }

    /**
     * Gate ability through its class handler dependency chain.
     */
    public static function gateAbilityTraversalCypher(): string
    {
        return <<<'CYPHER'
MATCH (a:GateAbility {key: $abilityKey})
OPTIONAL MATCH (a)-[:HANDLED_BY]->(:Abstract)-[:RESOLVES_TO]->(root:Instance)
OPTIONAL MATCH path = (root)-[:DEPENDS_ON|IDENTIFIED_AS|RESOLVES_TO*0..8]->(n)
RETURN a AS gateAbility, root AS rootInstance, collect(DISTINCT path) AS paths
CYPHER;
    }

    /**
     * Notification through its class dependency chain and delivery channels.
     */
    public static function notificationTraversalCypher(): string
    {
        return <<<'CYPHER'
MATCH (n:Notification {key: $notificationKey})-[:HANDLED_BY]->(:Abstract)-[:RESOLVES_TO]->(root:Instance)
OPTIONAL MATCH path = (root)-[:DEPENDS_ON|IDENTIFIED_AS|RESOLVES_TO*0..8]->(x)
OPTIONAL MATCH ch = (n)-[:USES_CHANNEL]->(:NotificationChannel)
RETURN n AS notification, root AS rootInstance, collect(DISTINCT path) AS paths, collect(DISTINCT ch) AS channels
CYPHER;
    }

    /**
     * Recursive path from a Mailable through resolved handler dependency chains,
     * optional mailer, and optional queue connection.
     */
    public static function mailableTraversalCypher(): string
    {
        return <<<'CYPHER'
MATCH (m:Mailable {key: $mailableKey})-[:HANDLED_BY]->(:Abstract)-[:RESOLVES_TO]->(root:Instance)
OPTIONAL MATCH path = (root)-[:DEPENDS_ON|IDENTIFIED_AS|RESOLVES_TO*0..8]->(n)
OPTIONAL MATCH mailer = (m)-[:USES_MAILER]->(:Mailer)
OPTIONAL MATCH conn = (m)-[:USES_CONNECTION]->(:QueueConnection)
RETURN m AS mailable, root AS rootInstance, collect(DISTINCT path) AS paths, collect(DISTINCT mailer) AS mailers, collect(DISTINCT conn) AS connections
CYPHER;
    }

    /**
     * Eloquent model through its typed relations, observers, and inbound DI users.
     */
    public static function eloquentModelTraversalCypher(): string
    {
        return <<<'CYPHER'
MATCH (m:Abstract {name: $model, is_eloquent_model: true})
OPTIONAL MATCH (m)-[rel:ELOQUENT_RELATION]->(related:Abstract)
OPTIONAL MATCH (e:ModelEvent)-[:FOR_MODEL]->(m)
OPTIONAL MATCH (e)-[:HANDLED_BY]->(observer:Abstract)
OPTIONAL MATCH (user:Instance)-[:DEPENDS_ON]->(:Dependency)-[:IDENTIFIED_AS]->(m)
RETURN m AS model,
       collect(DISTINCT {method: rel.method, type: rel.type, related: related.name, resolved: rel.resolved, reason: rel.reason}) AS relations,
       collect(DISTINCT observer.name) AS observers,
       collect(DISTINCT user.name) AS used_by
CYPHER;
    }
}
