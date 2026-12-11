<?php

namespace Neo4j\LaravelBoost;

use Neo4j\LaravelBoost\Support\ContainerGraphConnection;
use Neo4j\LaravelBoost\Support\Graph\EloquentRelationType;
use Neo4j\LaravelBoost\Support\Graph\GraphCompleteness;

/**
 * Reads Application Model Intelligence data previously exported by container:graph.
 */
class EloquentModelGraphReader
{
    public function __construct(
        private ContainerGraphConnection $connection,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function getModel(string $class, string $direction = 'both'): array
    {
        $class = ltrim($class, '\\');

        if (! $this->modelExistsInGraph($class)) {
            return [
                'class' => $class,
                'found' => false,
                'graph_export_required' => true,
                'message' => 'No Eloquent model data for this class. Run: php artisan container:graph',
                'limitations' => GraphCompleteness::limitations(),
            ];
        }

        $model = $this->fetchModelNode($class);
        $relations = $this->fetchRelations($class, $direction);
        $observers = $this->fetchObservers($class);
        $usedBy = $this->fetchUsedBy($class);

        $unresolved = [];
        if (is_string($model['unresolved_relations'] ?? null) && $model['unresolved_relations'] !== '') {
            $unresolved = array_values(array_filter(explode('|', $model['unresolved_relations'])));
        }

        return [
            'class' => $class,
            'found' => true,
            'graph_export_required' => false,
            'model' => [
                'name' => $model['name'] ?? class_basename($class),
                'table' => $model['table'] ?? '',
                'source' => $model['source'] ?? '',
                'file' => $model['file'] ?? '',
                'casts' => $this->splitCsv($model['casts'] ?? ''),
                'scopes' => $this->splitCsv($model['scopes'] ?? ''),
                'accessors' => $this->splitCsv($model['accessors'] ?? ''),
            ],
            'relationships' => $relations,
            'unresolved_relationships' => $unresolved,
            'observers' => $observers,
            'used_by' => $usedBy,
            'related_models' => $this->uniqueRelatedModels($relations),
        ];
    }

    private function modelExistsInGraph(string $class): bool
    {
        $result = $this->connection->run(
            <<<'CYPHER'
MATCH (n:Abstract {name: $class, is_eloquent_model: true})
RETURN count(n) AS total
CYPHER,
            ['class' => $class],
        );

        $record = $result->first();

        return $record !== null && (int) $record->get('total') > 0;
    }

    /**
     * @return array<string, mixed>
     */
    private function fetchModelNode(string $class): array
    {
        $result = $this->connection->run(
            <<<'CYPHER'
MATCH (m:Abstract {name: $class, is_eloquent_model: true})
RETURN m.name AS name, m.table AS table, m.source AS source, m.file AS file,
       m.casts AS casts, m.scopes AS scopes, m.accessors AS accessors,
       m.unresolved_relations AS unresolved_relations
CYPHER,
            ['class' => $class],
        );

        $record = $result->first();
        if ($record === null) {
            return [];
        }

        return [
            'name' => class_basename((string) $record->get('name')),
            'table' => (string) ($record->get('table') ?? ''),
            'source' => (string) ($record->get('source') ?? ''),
            'file' => (string) ($record->get('file') ?? ''),
            'casts' => (string) ($record->get('casts') ?? ''),
            'scopes' => (string) ($record->get('scopes') ?? ''),
            'accessors' => (string) ($record->get('accessors') ?? ''),
            'unresolved_relations' => (string) ($record->get('unresolved_relations') ?? ''),
        ];
    }

    /**
     * @return list<array{method: string, type: string, label: string, related: string, direction: string, resolved: bool, reason: string}>
     */
    private function fetchRelations(string $class, string $direction): array
    {
        $rows = [];

        if ($direction === 'outbound' || $direction === 'both') {
            $result = $this->connection->run(
                <<<'CYPHER'
MATCH (m:Abstract {name: $class})-[r:ELOQUENT_RELATION]->(related:Abstract)
RETURN r.method AS method, r.type AS type, related.name AS related,
       r.resolved AS resolved, r.reason AS reason
ORDER BY r.method
CYPHER,
                ['class' => $class],
            );

            foreach ($result as $record) {
                $type = (string) ($record->get('type') ?? '');
                $rows[] = [
                    'method' => (string) ($record->get('method') ?? ''),
                    'type' => $type,
                    'label' => EloquentRelationType::tryFrom($type)?->label() ?? $type,
                    'related' => (string) ($record->get('related') ?? ''),
                    'direction' => 'outbound',
                    'resolved' => (bool) ($record->get('resolved') ?? true),
                    'reason' => (string) ($record->get('reason') ?? ''),
                ];
            }
        }

        if ($direction === 'inbound' || $direction === 'both') {
            $result = $this->connection->run(
                <<<'CYPHER'
MATCH (related:Abstract)-[r:ELOQUENT_RELATION]->(m:Abstract {name: $class})
RETURN r.method AS method, r.type AS type, related.name AS related,
       r.resolved AS resolved, r.reason AS reason
ORDER BY related.name, r.method
CYPHER,
                ['class' => $class],
            );

            foreach ($result as $record) {
                $type = (string) ($record->get('type') ?? '');
                $rows[] = [
                    'method' => (string) ($record->get('method') ?? ''),
                    'type' => $type,
                    'label' => EloquentRelationType::tryFrom($type)?->label() ?? $type,
                    'related' => (string) ($record->get('related') ?? ''),
                    'direction' => 'inbound',
                    'resolved' => (bool) ($record->get('resolved') ?? true),
                    'reason' => (string) ($record->get('reason') ?? ''),
                ];
            }
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    private function fetchObservers(string $class): array
    {
        $result = $this->connection->run(
            <<<'CYPHER'
MATCH (e:ModelEvent)-[:FOR_MODEL]->(:Abstract {name: $class})
OPTIONAL MATCH (e)-[:HANDLED_BY]->(observer:Abstract)
RETURN collect(DISTINCT observer.name) AS observers
CYPHER,
            ['class' => $class],
        );

        $record = $result->first();
        if ($record === null) {
            return [];
        }

        $observers = $record->get('observers');
        if (! is_array($observers)) {
            return [];
        }

        return array_values(array_filter(array_map(
            static fn (mixed $name): string => is_string($name) ? $name : '',
            $observers,
        )));
    }

    /**
     * Application classes that depend on this model via the container graph.
     *
     * @return list<string>
     */
    private function fetchUsedBy(string $class): array
    {
        $result = $this->connection->run(
            <<<'CYPHER'
MATCH (user:Instance)-[:DEPENDS_ON]->(:Dependency)-[:IDENTIFIED_AS]->(:Abstract {name: $class})
RETURN collect(DISTINCT user.name) AS used_by
CYPHER,
            ['class' => $class],
        );

        $record = $result->first();
        if ($record === null) {
            return [];
        }

        $usedBy = $record->get('used_by');
        if (! is_array($usedBy)) {
            return [];
        }

        return array_values(array_filter(array_map(
            static fn (mixed $name): string => is_string($name) ? $name : '',
            $usedBy,
        )));
    }

    /**
     * @param  list<array{related: string, direction: string}>  $relations
     * @return list<string>
     */
    private function uniqueRelatedModels(array $relations): array
    {
        $names = [];
        foreach ($relations as $relation) {
            if ($relation['related'] !== '') {
                $names[$relation['related']] = $relation['related'];
            }
        }

        return array_values($names);
    }

    /**
     * @return list<string>
     */
    private function splitCsv(string $value): array
    {
        if ($value === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $value))));
    }
}
