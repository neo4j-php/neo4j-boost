<?php

namespace Neo4j\LaravelBoost\ContainerGraph\Models;

use Neo4j\LaravelBoost\Support\Graph\RuntimeGraphModel;
use Neo4j\LaravelBoost\Support\Neo4jBoltClient;
use Neo4j\Neo4jLaravel\Neo4jModel;
use Neo4j\Neo4jLaravel\Relations\MatchRelationship;

/**
 * (:Abstract {name, kind}) — container lookup key shared by every graph section.
 *
 * Eloquent models reuse the same node with is_eloquent_model / table / source / file.
 *
 * @property string $name
 * @property string $kind
 * @property bool|null $is_eloquent_model
 * @property string|null $table
 * @property string|null $source
 * @property string|null $file
 * @property string|null $casts
 * @property string|null $scopes
 * @property string|null $accessors
 */
final class AbstractNode extends Neo4jModel
{
    protected $connection = Neo4jBoltClient::ELOQUENT_CONNECTION;

    protected $table = RuntimeGraphModel::LABEL_ABSTRACT;

    protected $primaryKey = RuntimeGraphModel::NAME_KEY;

    public $timestamps = false;

    protected $guarded = [];

    /**
     * Creates the Abstract node, or updates the kind of the existing one.
     */
    public static function ensure(string $name, string $kind): self
    {
        return self::updateOrCreate(['name' => $name], ['kind' => $kind]);
    }

    /**
     * @return MatchRelationship<AbstractNode, $this>
     */
    public function eloquentRelations(): MatchRelationship
    {
        return $this->matchRelationship(self::class, RuntimeGraphModel::REL_ELOQUENT_RELATION.'>', 'name', 'name');
    }
}
