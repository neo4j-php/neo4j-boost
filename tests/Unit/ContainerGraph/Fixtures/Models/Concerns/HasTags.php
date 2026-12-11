<?php

namespace Neo4j\LaravelBoost\Tests\Unit\ContainerGraph\Fixtures\Models\Concerns;

use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Neo4j\LaravelBoost\Tests\Unit\ContainerGraph\Fixtures\Models\Tag;

trait HasTags
{
    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }
}
