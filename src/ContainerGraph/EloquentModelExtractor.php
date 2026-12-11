<?php

namespace Neo4j\LaravelBoost\ContainerGraph;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use ReflectionClass;
use ReflectionNamedType;
use Throwable;

/**
 * Discovers Eloquent models from a candidate class list without instantiating them.
 *
 * @phpstan-type ModelRow array{
 *     key: string,
 *     name: string,
 *     table: string,
 *     source: string,
 *     file: string,
 *     kind: string,
 *     casts: string,
 *     scopes: string,
 *     accessors: string
 * }
 */
final class EloquentModelExtractor
{
    /**
     * @param  array<int, string>  $classes
     * @return list<ModelRow>
     */
    public function extract(array $classes): array
    {
        $rows = [];
        $seen = [];

        foreach ($classes as $className) {
            if (! is_string($className) || $className === '' || isset($seen[$className])) {
                continue;
            }

            try {
                $reflection = new ReflectionClass($className);
            } catch (Throwable) {
                continue;
            }

            if (! $this->isEloquentModel($reflection)) {
                continue;
            }

            $seen[$className] = true;
            $file = (string) ($reflection->getFileName() ?: '');

            $rows[] = [
                'key' => $className,
                'name' => $reflection->getShortName(),
                'table' => $this->resolveTable($reflection),
                'source' => CodeSource::forFile($file),
                'file' => $file,
                'kind' => 'Class',
                'casts' => $this->encodeList($this->discoverCasts($reflection)),
                'scopes' => $this->encodeList($this->discoverScopes($reflection)),
                'accessors' => $this->encodeList($this->discoverAccessors($reflection)),
            ];
        }

        return $rows;
    }

    /**
     * @param  ReflectionClass<object>  $reflection
     */
    private function isEloquentModel(ReflectionClass $reflection): bool
    {
        if ($reflection->isAbstract() || $reflection->isInterface() || $reflection->isTrait() || $reflection->isAnonymous()) {
            return false;
        }

        return $reflection->isSubclassOf(Model::class);
    }

    /**
     * @param  ReflectionClass<object>  $reflection
     */
    private function resolveTable(ReflectionClass $reflection): string
    {
        if ($reflection->hasProperty('table')) {
            $property = $reflection->getProperty('table');
            if ($property->hasDefaultValue()) {
                $default = $property->getDefaultValue();
                if (is_string($default) && $default !== '') {
                    return $default;
                }
            }
        }

        return Str::snake(Str::pluralStudly($reflection->getShortName()));
    }

    /**
     * @param  ReflectionClass<object>  $reflection
     * @return list<string>
     */
    private function discoverCasts(ReflectionClass $reflection): array
    {
        $casts = [];

        if ($reflection->hasProperty('casts')) {
            $property = $reflection->getProperty('casts');
            if ($property->hasDefaultValue()) {
                $default = $property->getDefaultValue();
                if (is_array($default)) {
                    foreach ($default as $attribute => $cast) {
                        if (is_string($attribute) && (is_string($cast) || $cast instanceof \BackedEnum || is_object($cast))) {
                            $casts[] = $attribute.':'.(is_string($cast) ? $cast : $cast::class);
                        }
                    }
                }
            }
        }

        if ($reflection->hasMethod('casts')) {
            $method = $reflection->getMethod('casts');
            if ($method->getDeclaringClass()->getName() === $reflection->getName()
                && $method->getNumberOfRequiredParameters() === 0) {
                // Declared casts() exists; body is not executed — note presence only.
                $casts[] = '@casts()';
            }
        }

        return array_values(array_unique($casts));
    }

    /**
     * @param  ReflectionClass<object>  $reflection
     * @return list<string>
     */
    private function discoverScopes(ReflectionClass $reflection): array
    {
        $scopes = [];

        foreach ($reflection->getMethods() as $method) {
            if ($method->getDeclaringClass()->getName() !== $reflection->getName()) {
                continue;
            }

            $name = $method->getName();
            if (str_starts_with($name, 'scope') && strlen($name) > 5 && $method->isPublic()) {
                $scopes[] = lcfirst(substr($name, 5));
            }
        }

        return $scopes;
    }

    /**
     * @param  ReflectionClass<object>  $reflection
     * @return list<string>
     */
    private function discoverAccessors(ReflectionClass $reflection): array
    {
        $accessors = [];

        foreach ($reflection->getMethods() as $method) {
            if ($method->getDeclaringClass()->getName() !== $reflection->getName()) {
                continue;
            }

            $name = $method->getName();

            if (preg_match('/^get([A-Z].*)Attribute$/', $name, $matches) === 1) {
                $accessors[] = Str::snake($matches[1]);

                continue;
            }

            if (preg_match('/^set([A-Z].*)Attribute$/', $name, $matches) === 1) {
                $accessors[] = Str::snake($matches[1]).':mutator';

                continue;
            }

            $returnType = $method->getReturnType();
            if ($returnType instanceof ReflectionNamedType
                && $returnType->getName() === 'Illuminate\\Database\\Eloquent\\Casts\\Attribute'
                && $method->getNumberOfRequiredParameters() === 0) {
                $accessors[] = Str::snake($name);
            }
        }

        return array_values(array_unique($accessors));
    }

    /**
     * @param  list<string>  $items
     */
    private function encodeList(array $items): string
    {
        if ($items === []) {
            return '';
        }

        return implode(',', $items);
    }
}
