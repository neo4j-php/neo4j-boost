# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- **Application Model Intelligence** in `container:graph`: discovers Eloquent models (table, source, file, casts/scopes/accessors) and statically extracts relationships (`hasOne` / `hasMany` / `belongsTo` / `belongsToMany` / through / morph variants) as `(:Abstract {is_eloquent_model})-[:ELOQUENT_RELATION {method,type,resolved}]->(:Abstract)`. Supports `static::class` / `self::class`, Concord-style `FooProxy::modelClass()`, and relations declared on parents/traits. Unresolved relations (e.g. `morphTo`, non-literal related classes) are recorded without inventing edges. Related models are expanded until the set stabilizes so targets also get `is_eloquent_model`. New MCP tool `get-eloquent-model-graph` returns relationships, related models, observers (`ModelEvent`), and `used_by` classes from the dependency graph. Requires `nikic/php-parser` (now a production dependency).
- `container:graph` fully replaces `:Event` and `:ModelEvent` nodes on each export so removed listeners/observers (and legacy `eloquent.*` Event nodes) do not linger. Eloquent model re-exports clear stale `unresolved_relations` properties.
- **Eloquent model events** in `container:graph`: `(:ModelEvent {lifecycle, source})-[:FOR_MODEL]->(:Abstract)` for model lifecycle wiring beyond ordinary dispatcher listeners. Class observers (live `eloquent.*` listeners and `#[ObservedBy]`) link via `HANDLED_BY`; `$dispatchesEvents` targets link via `DISPATCHES`. Closures are skipped. Eloquent lifecycle listeners are no longer exported as plain `:Event` nodes.
- **Service providers as hubs** in `container:graph`: every registered provider (loaded and still-deferred) exports as `(:ServiceProvider)` with `deferred`, `loaded` and `source` (`app`/`vendor`/`framework`), linked to the container keys it registers via `(:ServiceProvider)-[:REGISTERS {type, via}]->(:Abstract)`. Registrations come from `$bindings` / `$singletons`, deferred `provides()`, and literal-key `bind` / `singleton` / `scoped` / `instance` calls in `register()` (kept only when the key is bound). Re-export replaces each provider's `REGISTERS` edges.
- **Artisan command registry** in `container:graph`: every registered command exports as `(:ArtisanCommand)` (not only scheduled ones), with `description`, `hidden`, `aliases`, `kind` (`class`/`closure`) and `source` (`app`/`vendor`/`framework`). Class-based commands link via `(:ArtisanCommand)-[:HANDLED_BY {action}]->(:Abstract)`; closure commands export without `HANDLED_BY`. Re-export clears stale command `HANDLED_BY` edges.
- **Broadcasting** in `container:graph`: `(:BroadcastConnection)` from `config/broadcasting.php`, and `(:BroadcastChannel)-[:HANDLED_BY]->(:Abstract)` for class-based channel auth (`join()`). Closure channel callbacks export as BroadcastChannel nodes without `HANDLED_BY`. Re-export clears stale channel `HANDLED_BY` edges.
- **Mailers and mailables** in `container:graph`: `(:Mailer)` from `config/mail.php`, `(:Mailable)-[:HANDLED_BY]->(:Abstract)` from scanned mailable classes, optional `(:Mailable)-[:USES_MAILER]->(:Mailer)` and `(:Mailable)-[:USES_CONNECTION]->(:QueueConnection)`. Queued mailables are exported as Mailables (not Jobs). Re-export replaces stale mailer/connection edges when wiring changes.
- **Notifications** in `container:graph`: `(:Notification)-[:HANDLED_BY]->(:Abstract)` from scanned notification classes, plus `(:Notification)-[:USES_CHANNEL]->(:NotificationChannel)` from `via()` (string/class channels). Built-in and `Notification::extend()` channels are catalogued; queued notifications are excluded from `:Job` nodes. Re-export replaces stale `USES_CHANNEL` edges when channel lists change.
- **Authentication config** in `container:graph`: `(:AuthGuard)-[:USES_PROVIDER]->(:AuthProvider)`, optional `(:AuthProvider)-[:USES_MODEL]->(:Abstract)` for eloquent user models, and `(:PasswordBroker)-[:USES_PROVIDER]->(:AuthProvider)` from `config/auth.php`. Re-export replaces stale provider/model edges when wiring changes.
- **Authorization** in `container:graph`: `(:Policy)-[:HANDLED_BY]->(:Abstract)` and `(:Policy)-[:FOR_MODEL]->(:Abstract)` from Gate policy registrations, plus `(:GateAbility)-[:HANDLED_BY]->(:Abstract)` for class-based Gate abilities (closures export as `GateAbility` nodes without `HANDLED_BY`). Re-export replaces stale policy/ability edges when wiring changes.

### Changed

- `container:graph` writes the whole graph through the `neo4j-php/neo4j-laravel` query builder and Eloquent models (`^0.0.1` from Packagist) instead of hand-written Cypher. `--print-cypher` now prints the statements neo4j-laravel ran after the write.
- Route `USES_MIDDLEWARE` edges are replaced on each export, so removed middleware no longer lingers.
- The writer no longer strips the `Interface`, `Class` and `AbstractType` labels left on `Abstract` nodes by exports older than 1.2.0.

### Fixed

- Broadcast channel extraction no longer swallows broadcaster resolution failures; unexpected exceptions propagate instead of silently returning no channels.
- Detect notifications by type (extends `Illuminate\Notifications\Notification`, or exposes `via()`) instead of by class name or `\Notifications\` namespace, so mailables, events, and models named `*Notification` are no longer exported as `:Notification` nodes and mailables keep `build()` / `envelope()` / `content()` method-injection scanning.
- Broadcast channel `join()` parameters are not exported as method injection (Laravel passes the user and channel bindings, not container-resolved deps).
- Mailable HANDLED_BY actions prefer app-declared `build` / `envelope` / `content` / `attachments` (never inherited `Mailable::send` or a fabricated `@build`); method injection scans those methods including ones inherited from an app base class.
- Notification `via()` extraction now handles a concrete notifiable typehint and a single-string return value (not only `array`).
- Replace stale `Event` `HANDLED_BY` edges on re-export so removed listeners no longer linger in Neo4j.

## [1.2.0] - 2026-09-15

### Added

- **Event listeners** in `container:graph`: `(:Event)-[:HANDLED_BY]->(:Abstract)` from the live dispatcher (class-based listeners; closures and wildcards skipped). (#54)
- **Jobs and queue connections**: `(:Job)-[:HANDLED_BY]->(:Abstract)` from scanned job classes, plus optional `(:Job)-[:USES_CONNECTION]->(:QueueConnection)` from `config/queue.php`. Re-export replaces stale `USES_CONNECTION` edges when a job’s connection changes or is cleared. (#55)
- **Scheduled (cron) tasks**: `(:ScheduledTask)-[:HANDLED_BY]->(:Abstract)` from the live `Schedule`. `Schedule::job()` handlers resolve from the bound Closure `$job` so `name()` / `displayName()` overrides do not break `HANDLED_BY`; `call()->name(SomeClass::class)` keeps the real callable as the handler. (#56)

### Changed

- Stop applying secondary `:Class` / `:Interface` / `:AbstractType` labels on `:Abstract` nodes; kind remains on the `kind` property. Re-running `container:graph` strips legacy secondary labels from existing Abstract nodes. (#57)

### Fixed

- Detect `make()` / `makeWith()` service-location edges on Application/Container-typed receivers with any name (for example `$cte` / `$this->cte`), not only `$app` / `$this->app`. (#59)

## [1.1.2] - 2026-08-29

### Fixed

- Merge `:Abstract` nodes on `name` alone before applying `Interface` / `Class` / `AbstractType` labels, so shared lookup keys (for example `auth`) no longer trip Neo4j’s unique `Abstract.name` constraint during `container:graph`.

## [1.1.1] - 2026-08-28

### Changed

- Unified graph lookup names onto `:Abstract` (removed separate `:Identifier`). Routes, middleware, and dependencies now hook into the same container abstract nodes as `BINDS_TO`, so the graph stays continuously traversable. Re-running `container:graph` drops legacy `:Identifier` nodes.

## [1.1.0] - 2026-08-14

### Added

- **Runtime dependency graph** for `container:graph`: `(:Route)-[:HANDLED_BY]->(:Identifier)-[:RESOLVES_TO]->(:Instance)-[:DEPENDS_ON]->(:Dependency)-[:IDENTIFIED_AS]->(:Identifier)`.
- **Route middleware export**: `(:Route)-[:USES_MIDDLEWARE {order,parameters}]->(:Middleware)-[:IDENTIFIED_AS]->(:Identifier)`, expanding middleware groups and aliases from the live Laravel router.
- Tutorials, architecture diagrams, copy-paste prompt library, dedicated troubleshooting guide, and README GIF demos under `docs/`.

### Changed

- README onboarding now leads with Installation and a 5-minute Quick Start.
- Boost guidelines and container-graph docs describe the runtime Route / Middleware / Identifier model (including `Middleware.name` for Neo4j Browser captions).

## [1.0.1] - 2026-07-13

### Added

- Auto-publish `config/neo4j-boost.php` on first install when the package is required as a dev dependency (`DevDependencyConfigPublisher`).

### Changed

- Default `NEO4J_MCP_TRANSPORT` is now **`driver`** (in-process Bolt) instead of `stdio`. Set `NEO4J_MCP_TRANSPORT=stdio` explicitly to use the `neo4j-mcp` binary.
- Moved `laravel/mcp` from production `require` to `require-dev` (applications typically receive it via `laravel/boost`).
- `neo4j-boost:setup` messaging updated for driver-first installs; MCP binary installation is optional unless STDIO transport is selected.
- README restructured with a table of contents and anchor links; Boost guidelines document driver as the default transport.

## [1.0.0] - 2026-07-06

### Added

- **Three-node container dependency model** for `container:graph`: `Instance → DEPENDS_ON → Dependency → RESOLVES_TO → Identifier`, replacing direct class-to-class dependency edges.
- **Static scan** (opt-in via `NEO4J_CONTAINER_GRAPH_STATIC_SCAN_PATHS`) for hidden dependencies:
  - Service location (`app()`, `resolve()`, `App::make()` with literal class arguments; extended locators and dynamic-call handling).
  - Facade static calls (`Cache::put`, custom `Facade::method`, real-time `\Facades\...` references), resolved via the resolution catalog with `catalog_source` metadata (`laravel_facade`, `auto_discovered_facade`).
  - Global helper usage (`cache`, `auth`, `view`, `response`, `redirect`, `route`, `event`, `dispatch`, `logger`, `session`, `config`, `env`).
  - Direct class instantiation (`new ClassName()`), skipping PHP internal classes, anonymous classes, and dynamic expressions.
- **Method injection detection** for controllers, jobs, commands, listeners, and middleware. Exports `DEPENDS_ON` edges with `type: method_injection`, `method`, and `parameter` (includes Form Request types on controller actions).
- **Contextual bindings** export: Laravel `when()->needs()->give()` overrides as `Instance-[:CONTEXTUAL_BINDS]->Identifier` edges.
- **Facade resolution catalog** export and runtime resolution (first-party Laravel facades, custom app facades via `getFacadeAccessor()`, and real-time facades).
- **Edge metadata** on every `DEPENDS_ON` and `BINDS_TO` relationship: `source`, `confidence`, `provenance`, and `remarks`.
- **Enhanced `get-class-dependency-graph` MCP tool**: `declared_dependencies` and `hidden_dependencies` buckets, per-dependency `visibility`, and a richer `graph_completeness` block (`coverage`, declared/hidden counts, active/pending detectors).
- **`contribute-graph-knowledge` MCP tool** to add dependency or binding edges when static analysis cannot infer them (with user confirmation for medium/low confidence).
- Neo4j PHP driver User-Agent set to `Neo4j/Laravel-Boost`.

### Changed

- `container:graph` summary now reports method injection, static scan, contextual binding, and facade catalog counts.
- MCP tool descriptions and Boost guidelines updated for the new graph model and metadata fields.

## [0.1.0] - 2026-04-29

### Added

- Neo4j MCP tools for Laravel Boost: `get-schema`, `read-cypher`, `write-cypher`, `list-gds-procedures`.
- HTTP and STDIO transport to the official Neo4j MCP server; `neo4j-boost:cursor-config` for `.cursor/mcp.json`.
- Laravel 12 and 13 support (PHP 8.2+).
- GitHub Actions: Pint, PHPStan with Larastan, PHPUnit on PHP 8.2–8.5.
- PHPUnit suite and package dev tooling (Pint, Larastan, Orchestra Testbench).

### Changed

- First public semver release under `neo4j/laravel-boost` (previously `1.0.0` placeholder in `composer.json`).

[1.2.0]: https://github.com/neo4j-php/neo4j-boost/releases/tag/v1.2.0
[1.1.2]: https://github.com/neo4j-php/neo4j-boost/releases/tag/v1.1.2
[1.1.1]: https://github.com/neo4j-php/neo4j-boost/releases/tag/v1.1.1
[1.1.0]: https://github.com/neo4j-php/neo4j-boost/releases/tag/v1.1.0
[1.0.1]: https://github.com/neo4j-php/neo4j-boost/releases/tag/v1.0.1
[1.0.0]: https://github.com/neo4j-php/neo4j-boost/releases/tag/v1.0.0
[0.1.0]: https://github.com/neo4j-php/neo4j-boost/releases/tag/v0.1.0
