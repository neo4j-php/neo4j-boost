<?php

namespace Neo4j\LaravelBoost\Tests\Integration\Support;

use Neo4j\LaravelBoost\ContainerGraphWriter;
use Neo4j\LaravelBoost\Tests\Integration\Support\Stubs\UnusedContainerGraphConnection;

/**
 * In-memory stand-in for Neo4j used by container:graph E2E tests.
 */
class RecordingContainerGraphWriter extends ContainerGraphWriter
{
    public function __construct()
    {
        parent::__construct(new UnusedContainerGraphConnection);
    }

    /** @var array<int, array{class: string}> */
    public array $instanceRows = [];

    /** @var array<int, array{abstract: string, abstractKind: string, concrete: string, concreteKind: string, shared: bool, type: string}> */
    public array $bindingRows = [];

    /** @var array<int, array{instance: string, dependency_key: string, access: string, identifier: string, identifier_kind: string, lifetime: string, injection_type: string, method: string, parameter: string, via: string, file: string, line: int, reason?: string}> */
    public array $dependencyChainRows = [];

    /** @var array<int, array{when: string, when_kind: string, needs: string, needs_kind: string, give: string, give_kind: string, reason: string}> */
    public array $contextualBindingRows = [];

    /** @var array<int, array{key: string, uri: string, methods: string, name: string, action: string, identifier: string, identifier_kind: string}> */
    public array $routeRows = [];

    /** @var array<int, array{route_key: string, middleware_key: string, identifier: string, identifier_kind: string, parameters: string, order: int}> */
    public array $routeMiddlewareRows = [];

    /** @var array<int, array{key: string, name: string, action: string, identifier: string, identifier_kind: string}> */
    public array $eventRows = [];

    /** @var array<int, array{key: string, name: string, action: string, identifier: string, identifier_kind: string, should_queue: bool, connection: string, queue: string, unique: bool}> */
    public array $jobRows = [];

    /** @var array<int, array{key: string, driver: string, default_queue: string, is_default: bool}> */
    public array $queueConnectionRows = [];

    /** @var array<int, array{key: string, name: string, expression: string, command: string, description: string, timezone: string, kind: string, without_overlapping: bool, on_one_server: bool, run_in_background: bool, even_in_maintenance_mode: bool, action: string, identifier: string, identifier_kind: string}> */
    public array $scheduledTaskRows = [];

    /** @var array<int, array{key: string, driver: string, model: string, model_kind: string, table: string}> */
    public array $authProviderRows = [];

    /** @var array<int, array{key: string, driver: string, provider: string, is_default: bool}> */
    public array $authGuardRows = [];

    /** @var array<int, array{key: string, provider: string, table: string, expire: int, throttle: int, is_default: bool}> */
    public array $passwordBrokerRows = [];

    /** @var array<int, array{key: string, name: string, model: string, model_kind: string, identifier: string, identifier_kind: string, action: string}> */
    public array $policyRows = [];

    /** @var array<int, array{key: string, name: string, handler_kind: string, identifier: string, identifier_kind: string, action: string}> */
    public array $gateAbilityRows = [];

    /** @var array<int, array{key: string, name: string, action: string, identifier: string, identifier_kind: string, should_queue: bool, connection: string, queue: string, unique: bool}> */
    public array $notificationRows = [];

    /** @var array<int, array{key: string, name: string, kind: string, resolved_class: string, resolved_class_kind: string, is_default: bool}> */
    public array $notificationChannelRows = [];

    /** @var array<int, array{notification_key: string, channel_key: string, channel_kind: string, resolved_class: string, resolved_class_kind: string, order: int}> */
    public array $notificationUsesChannelRows = [];

    /** @var array<int, array{key: string, transport: string, nested_mailers: string, is_default: bool}> */
    public array $mailerRows = [];

    /** @var array<int, array{key: string, name: string, action: string, identifier: string, identifier_kind: string, should_queue: bool, mailer: string, connection: string, queue: string, unique: bool}> */
    public array $mailableRows = [];

    /** @var array<int, array{key: string, driver: string, is_default: bool}> */
    public array $broadcastConnectionRows = [];

    /** @var array<int, array{key: string, name: string, guards: string, action: string, identifier: string, identifier_kind: string}> */
    public array $broadcastChannelRows = [];

    /** @var array<int, array{key: string, name: string, description: string, hidden: bool, aliases: string, kind: string, source: string, action: string, identifier: string, identifier_kind: string}> */
    public array $artisanCommandRows = [];

    /** @var array<int, array{key: string, name: string, deferred: bool, loaded: bool, source: string}> */
    public array $serviceProviderRows = [];

    /** @var array<int, array{provider_key: string, abstract: string, abstract_kind: string, type: string, via: string}> */
    public array $serviceProviderRegistersRows = [];

    /** @var array<int, array{key: string, name: string, lifecycle: string, source: string, model: string, model_kind: string, identifier: string, identifier_kind: string, action: string, event_class: string, event_class_kind: string}> */
    public array $modelEventRows = [];

    /** @var array<int, array{key: string, name: string, table: string, source: string, file: string, kind: string, casts: string, scopes: string, accessors: string}> */
    public array $eloquentModelRows = [];

    /** @var array<int, array{model: string, model_kind: string, method: string, type: string, related: string, related_kind: string, resolved: bool, reason: string, file: string, line: int}> */
    public array $eloquentRelationRows = [];

    public function connect(): void
    {
        // No Neo4j required in tests.
    }

    /**
     * @param  array<int, array{class: string}>  $instanceRows
     * @param  array<int, array{abstract: string, abstractKind: string, concrete: string, concreteKind: string, shared: bool, type: string}>  $bindingRows
     * @param  array<int, array{instance: string, dependency_key: string, access: string, identifier: string, identifier_kind: string, lifetime: string, injection_type: string, method: string, parameter: string, via: string, file: string, line: int}>  $dependencyChainRows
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
    public function write(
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
        $this->instanceRows = $instanceRows;
        $this->bindingRows = $bindingRows;
        $this->dependencyChainRows = $dependencyChainRows;
        $this->contextualBindingRows = $contextualBindingRows;
        $this->routeRows = $routeRows;
        $this->routeMiddlewareRows = $routeMiddlewareRows;
        $this->eventRows = $eventRows;
        $this->jobRows = $jobRows;
        $this->queueConnectionRows = $queueConnectionRows;
        $this->scheduledTaskRows = $scheduledTaskRows;
        $this->authProviderRows = $authProviderRows;
        $this->authGuardRows = $authGuardRows;
        $this->passwordBrokerRows = $passwordBrokerRows;
        $this->policyRows = $policyRows;
        $this->gateAbilityRows = $gateAbilityRows;
        $this->notificationRows = $notificationRows;
        $this->notificationChannelRows = $notificationChannelRows;
        $this->notificationUsesChannelRows = $notificationUsesChannelRows;
        $this->mailerRows = $mailerRows;
        $this->mailableRows = $mailableRows;
        $this->broadcastConnectionRows = $broadcastConnectionRows;
        $this->broadcastChannelRows = $broadcastChannelRows;
        $this->artisanCommandRows = $artisanCommandRows;
        $this->serviceProviderRows = $serviceProviderRows;
        $this->serviceProviderRegistersRows = $serviceProviderRegistersRows;
        $this->modelEventRows = $modelEventRows;
        $this->eloquentModelRows = $eloquentModelRows;
        $this->eloquentRelationRows = $eloquentRelationRows;
    }

    /**
     * @return null|array{abstract: string, abstractKind: string, concrete: string, concreteKind: string, shared: bool, type: string}
     */
    public function findBinding(string $abstract): ?array
    {
        foreach ($this->bindingRows as $row) {
            if ($row['abstract'] === $abstract) {
                return $row;
            }
        }

        return null;
    }

    public function hasBindsToEdge(string $abstract, string $concrete): bool
    {
        $binding = $this->findBinding($abstract);

        return $binding !== null && $binding['concrete'] === $concrete;
    }

    public function hasDependsOnEdge(string $class, string $dependency): bool
    {
        return $this->findDependencyChainRow($class, $dependency) !== null;
    }

    /**
     * @return null|array{instance: string, dependency_key: string, access: string, identifier: string, identifier_kind: string, lifetime: string, via: string, file: string, line: int, reason?: string}
     */
    public function findDependencyChainRow(string $instance, string $identifier): ?array
    {
        foreach ($this->dependencyChainRows as $row) {
            if ($row['instance'] === $instance && $row['identifier'] === $identifier) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @return null|array{instance: string, dependency_key: string, access: string, identifier: string, identifier_kind: string, lifetime: string, via: string, file: string, line: int, reason?: string}
     */
    public function findFacadeCatalogChain(string $facadeClass): ?array
    {
        foreach ($this->dependencyChainRows as $row) {
            if (($row['instance'] ?? '') === ''
                && ($row['access'] ?? '') === 'facade'
                && ($row['via'] ?? '') === $facadeClass) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @return null|array{instance: string, dependency_key: string, access: string, identifier: string, identifier_kind: string, lifetime: string, injection_type: string, method: string, parameter: string, via: string, file: string, line: int, reason?: string}
     */
    public function findMethodInjectionChain(
        string $instance,
        string $identifier,
        string $method,
        string $parameter,
    ): ?array {
        foreach ($this->dependencyChainRows as $row) {
            if ($row['instance'] === $instance
                && $row['identifier'] === $identifier
                && ($row['method'] ?? '') === $method
                && ($row['parameter'] ?? '') === $parameter
            ) {
                return $row;
            }
        }

        return null;
    }

    public function hasInstanceNode(string $class): bool
    {
        foreach ($this->instanceRows as $row) {
            if ($row['class'] === $class) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return null|array{when: string, when_kind: string, needs: string, needs_kind: string, give: string, give_kind: string, reason: string}
     */
    public function findContextualBindingRow(string $when, string $needs, string $give): ?array
    {
        foreach ($this->contextualBindingRows as $row) {
            if ($row['when'] === $when && $row['needs'] === $needs && $row['give'] === $give) {
                return $row;
            }
        }

        return null;
    }

    public function hasContextualBindsEdge(string $when, string $needs, string $give): bool
    {
        return $this->findContextualBindingRow($when, $needs, $give) !== null;
    }

    public function hasRouteHandledBy(string $routeKey, string $identifier): bool
    {
        foreach ($this->routeRows as $row) {
            if ($row['key'] === $routeKey && $row['identifier'] === $identifier) {
                return true;
            }
        }

        return false;
    }

    public function hasRouteMiddleware(string $routeKey, string $middlewareKey, ?string $parameters = null): bool
    {
        foreach ($this->routeMiddlewareRows as $row) {
            if ($row['route_key'] !== $routeKey || $row['middleware_key'] !== $middlewareKey) {
                continue;
            }

            if ($parameters !== null && $row['parameters'] !== $parameters) {
                continue;
            }

            return true;
        }

        return false;
    }

    public function hasEventHandledBy(string $eventKey, string $identifier): bool
    {
        foreach ($this->eventRows as $row) {
            if ($row['key'] === $eventKey && $row['identifier'] === $identifier) {
                return true;
            }
        }

        return false;
    }

    public function hasModelEventHandledBy(string $eventKey, string $identifier): bool
    {
        foreach ($this->modelEventRows as $row) {
            if ($row['key'] === $eventKey && $row['identifier'] === $identifier) {
                return true;
            }
        }

        return false;
    }

    public function hasModelEventForModel(string $eventKey, string $model): bool
    {
        foreach ($this->modelEventRows as $row) {
            if ($row['key'] === $eventKey && $row['model'] === $model) {
                return true;
            }
        }

        return false;
    }

    public function hasModelEventDispatches(string $eventKey, string $eventClass): bool
    {
        foreach ($this->modelEventRows as $row) {
            if ($row['key'] === $eventKey && $row['event_class'] === $eventClass) {
                return true;
            }
        }

        return false;
    }

    public function hasJobHandledBy(string $jobKey, string $identifier): bool
    {
        foreach ($this->jobRows as $row) {
            if ($row['key'] === $jobKey && $row['identifier'] === $identifier) {
                return true;
            }
        }

        return false;
    }

    public function hasQueueConnection(string $key): bool
    {
        foreach ($this->queueConnectionRows as $row) {
            if ($row['key'] === $key) {
                return true;
            }
        }

        return false;
    }

    public function hasScheduledTaskHandledBy(string $identifier, ?string $kind = null): bool
    {
        foreach ($this->scheduledTaskRows as $row) {
            if ($row['identifier'] !== $identifier) {
                continue;
            }

            if ($kind !== null && $row['kind'] !== $kind) {
                continue;
            }

            return true;
        }

        return false;
    }

    public function hasAuthGuard(string $key, ?string $provider = null): bool
    {
        foreach ($this->authGuardRows as $row) {
            if ($row['key'] !== $key) {
                continue;
            }

            if ($provider !== null && $row['provider'] !== $provider) {
                continue;
            }

            return true;
        }

        return false;
    }

    public function hasAuthProvider(string $key, ?string $model = null): bool
    {
        foreach ($this->authProviderRows as $row) {
            if ($row['key'] !== $key) {
                continue;
            }

            if ($model !== null && $row['model'] !== $model) {
                continue;
            }

            return true;
        }

        return false;
    }

    public function hasPasswordBroker(string $key, ?string $provider = null): bool
    {
        foreach ($this->passwordBrokerRows as $row) {
            if ($row['key'] !== $key) {
                continue;
            }

            if ($provider !== null && $row['provider'] !== $provider) {
                continue;
            }

            return true;
        }

        return false;
    }

    public function hasPolicy(string $modelKey, ?string $policyClass = null): bool
    {
        foreach ($this->policyRows as $row) {
            if ($row['key'] !== $modelKey) {
                continue;
            }

            if ($policyClass !== null && $row['identifier'] !== $policyClass) {
                continue;
            }

            return true;
        }

        return false;
    }

    public function hasGateAbility(string $key, ?string $identifier = null): bool
    {
        foreach ($this->gateAbilityRows as $row) {
            if ($row['key'] !== $key) {
                continue;
            }

            if ($identifier !== null && $row['identifier'] !== $identifier) {
                continue;
            }

            return true;
        }

        return false;
    }

    public function hasNotification(string $key, ?string $channelKey = null): bool
    {
        $found = false;
        foreach ($this->notificationRows as $row) {
            if ($row['key'] === $key) {
                $found = true;
                break;
            }
        }

        if (! $found) {
            return false;
        }

        if ($channelKey === null) {
            return true;
        }

        foreach ($this->notificationUsesChannelRows as $row) {
            if ($row['notification_key'] === $key && $row['channel_key'] === $channelKey) {
                return true;
            }
        }

        return false;
    }

    public function hasNotificationChannel(string $key): bool
    {
        foreach ($this->notificationChannelRows as $row) {
            if ($row['key'] === $key) {
                return true;
            }
        }

        return false;
    }

    public function hasMailer(string $key): bool
    {
        foreach ($this->mailerRows as $row) {
            if ($row['key'] === $key) {
                return true;
            }
        }

        return false;
    }

    public function hasMailableHandledBy(string $mailableKey, string $identifier): bool
    {
        foreach ($this->mailableRows as $row) {
            if ($row['key'] === $mailableKey && $row['identifier'] === $identifier) {
                return true;
            }
        }

        return false;
    }

    public function hasBroadcastConnection(string $key): bool
    {
        foreach ($this->broadcastConnectionRows as $row) {
            if ($row['key'] === $key) {
                return true;
            }
        }

        return false;
    }

    public function hasBroadcastChannelHandledBy(string $channelKey, string $identifier): bool
    {
        foreach ($this->broadcastChannelRows as $row) {
            if ($row['key'] === $channelKey && $row['identifier'] === $identifier) {
                return true;
            }
        }

        return false;
    }

    public function hasBroadcastChannel(string $channelKey): bool
    {
        foreach ($this->broadcastChannelRows as $row) {
            if ($row['key'] === $channelKey) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return null|array{key: string, name: string, description: string, hidden: bool, aliases: string, kind: string, source: string, action: string, identifier: string, identifier_kind: string}
     */
    public function findArtisanCommand(string $commandKey): ?array
    {
        foreach ($this->artisanCommandRows as $row) {
            if ($row['key'] === $commandKey) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @return null|array{key: string, name: string, deferred: bool, loaded: bool, source: string}
     */
    public function findServiceProvider(string $providerKey): ?array
    {
        foreach ($this->serviceProviderRows as $row) {
            if ($row['key'] === $providerKey) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @return null|array{provider_key: string, abstract: string, abstract_kind: string, type: string, via: string}
     */
    public function findServiceProviderRegistration(string $providerKey, string $abstract): ?array
    {
        foreach ($this->serviceProviderRegistersRows as $row) {
            if ($row['provider_key'] === $providerKey && $row['abstract'] === $abstract) {
                return $row;
            }
        }

        return null;
    }
}
