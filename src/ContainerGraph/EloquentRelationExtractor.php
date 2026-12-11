<?php

namespace Neo4j\LaravelBoost\ContainerGraph;

use Illuminate\Database\Eloquent\Model;
use Neo4j\LaravelBoost\Support\Graph\EloquentRelationType;
use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\Stmt\Trait_;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\Parser;
use PhpParser\ParserFactory;
use PhpParser\PhpVersion;
use ReflectionClass;
use ReflectionMethod;
use RuntimeException;
use Throwable;

/**
 * Statically discovers Eloquent relationship methods on model classes.
 *
 * Does not instantiate models or invoke relationship methods. Scans methods
 * declared on the concrete class, parent classes, and traits (excluding the
 * Illuminate Eloquent Model hierarchy itself).
 *
 * @phpstan-type RelationRow array{
 *     model: string,
 *     model_kind: string,
 *     method: string,
 *     type: string,
 *     related: string,
 *     related_kind: string,
 *     resolved: bool,
 *     reason: string,
 *     file: string,
 *     line: int
 * }
 */
final class EloquentRelationExtractor
{
    private ?Parser $parser = null;

    /** @var array<string, list<Node>> */
    private array $parsedFiles = [];

    /**
     * @param  array<int, string>  $modelClasses  FQCNs known to be Eloquent models
     * @return list<RelationRow>
     */
    public function extract(array $modelClasses): array
    {
        $rows = [];
        $seen = [];

        foreach ($modelClasses as $className) {
            if (! is_string($className) || $className === '') {
                continue;
            }

            try {
                $reflection = new ReflectionClass($className);
            } catch (Throwable) {
                continue;
            }

            if ($reflection->isInterface() || $reflection->isTrait() || $reflection->isAnonymous()) {
                continue;
            }

            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $methodReflection) {
                if ($methodReflection->isStatic() || $methodReflection->isConstructor() || $methodReflection->isDestructor()) {
                    continue;
                }

                if (str_starts_with($methodReflection->getName(), '__')) {
                    continue;
                }

                if ($this->isFrameworkModelMethod($methodReflection)) {
                    continue;
                }

                $declaring = $methodReflection->getDeclaringClass();
                // Prefer the method file: trait methods report the using class as declaring
                // class, so ReflectionClass::getFileName() points at the consumer, not the trait.
                $file = $methodReflection->getFileName() ?: $declaring->getFileName();
                if (! is_string($file) || $file === '' || ! is_file($file)) {
                    continue;
                }

                try {
                    $ast = $this->parse($file);
                } catch (Throwable) {
                    continue;
                }

                $methodNode = $this->findMethodNode($ast, $declaring->getName(), $methodReflection->getName());
                // Trait methods: declaring class name is the consumer; AST lives under the trait FQCN.
                if ($methodNode === null) {
                    $methodNode = $this->findMethodNodeInAst($ast, $methodReflection->getName());
                }
                if ($methodNode === null) {
                    continue;
                }

                $relation = $this->discoverRelation($methodNode, $className);
                if ($relation === null) {
                    continue;
                }

                $dedupe = $className."\0".$methodReflection->getName();
                if (isset($seen[$dedupe])) {
                    continue;
                }
                $seen[$dedupe] = true;

                $related = $relation['related'];
                $resolved = $related !== '';
                $reason = $relation['reason'];

                if (! $resolved && $reason === '') {
                    $reason = $relation['type'] === EloquentRelationType::MorphTo->value
                        ? 'morphTo related type is runtime-resolved'
                        : 'related model class could not be resolved statically';
                }

                $rows[] = [
                    'model' => $className,
                    'model_kind' => 'Class',
                    'method' => $methodReflection->getName(),
                    'type' => $relation['type'],
                    'related' => $related,
                    'related_kind' => $related !== '' ? 'Class' : '',
                    'resolved' => $resolved,
                    'reason' => $reason,
                    'file' => $file,
                    'line' => $methodReflection->getStartLine() ?: 0,
                ];
            }
        }

        return $rows;
    }

    private function isFrameworkModelMethod(ReflectionMethod $method): bool
    {
        $declaring = $method->getDeclaringClass()->getName();

        return $declaring === Model::class
            || str_starts_with($declaring, 'Illuminate\\Database\\Eloquent\\');
    }

    /**
     * @param  list<Node>  $ast
     */
    private function findMethodNode(array $ast, string $declaringFqcn, string $methodName): ?ClassMethod
    {
        $finder = new NodeFinder;
        /** @var list<ClassLike> $likes */
        $likes = $finder->findInstanceOf($ast, ClassLike::class);

        foreach ($likes as $like) {
            if (! $like instanceof Class_ && ! $like instanceof Trait_) {
                continue;
            }

            if ($like->namespacedName === null || $like->namespacedName->toString() !== ltrim($declaringFqcn, '\\')) {
                continue;
            }

            foreach ($like->getMethods() as $method) {
                if ($method->name->toString() === $methodName) {
                    return $method;
                }
            }
        }

        return null;
    }

    /**
     * @param  list<Node>  $ast
     */
    private function findMethodNodeInAst(array $ast, string $methodName): ?ClassMethod
    {
        $finder = new NodeFinder;
        /** @var list<ClassLike> $likes */
        $likes = $finder->findInstanceOf($ast, ClassLike::class);

        foreach ($likes as $like) {
            if (! $like instanceof Class_ && ! $like instanceof Trait_) {
                continue;
            }

            foreach ($like->getMethods() as $method) {
                if ($method->name->toString() === $methodName) {
                    return $method;
                }
            }
        }

        return null;
    }

    /**
     * @return null|array{type: string, related: string, reason: string}
     */
    private function discoverRelation(ClassMethod $method, string $currentModel): ?array
    {
        $returnTypeName = $this->relationTypeFromReturnType($method);
        $call = $this->findEloquentRelationCall($method, $currentModel);

        if ($call === null && $returnTypeName === null) {
            return null;
        }

        $type = $call['type'] ?? $returnTypeName;
        if ($type === null || EloquentRelationType::tryFromMethod($type) === null) {
            return null;
        }

        $related = '';
        $reason = '';

        if ($call !== null) {
            $related = $call['related'];
            if ($type === EloquentRelationType::MorphTo->value) {
                $related = '';
                $reason = 'morphTo related type is runtime-resolved';
            }
        } elseif ($type === EloquentRelationType::MorphTo->value) {
            $reason = 'morphTo related type is runtime-resolved';
        } else {
            $reason = 'relationship call not found in method body';
        }

        return [
            'type' => $type,
            'related' => $related,
            'reason' => $reason,
        ];
    }

    private function relationTypeFromReturnType(ClassMethod $method): ?string
    {
        $returnType = $method->getReturnType();
        if (! $returnType instanceof Name) {
            return null;
        }

        $name = $returnType->toString();
        $short = str_contains($name, '\\') ? substr($name, strrpos($name, '\\') + 1) : $name;

        return match ($short) {
            'HasOne' => EloquentRelationType::HasOne->value,
            'HasMany' => EloquentRelationType::HasMany->value,
            'BelongsTo' => EloquentRelationType::BelongsTo->value,
            'BelongsToMany' => EloquentRelationType::BelongsToMany->value,
            'HasManyThrough' => EloquentRelationType::HasManyThrough->value,
            'HasOneThrough' => EloquentRelationType::HasOneThrough->value,
            'MorphOne' => EloquentRelationType::MorphOne->value,
            'MorphMany' => EloquentRelationType::MorphMany->value,
            'MorphTo' => EloquentRelationType::MorphTo->value,
            'MorphToMany' => EloquentRelationType::MorphToMany->value,
            'MorphedByMany' => EloquentRelationType::MorphedByMany->value,
            default => null,
        };
    }

    /**
     * Only returned relation calls (including `$rel = $this->hasMany(...); return $rel`).
     * Does not scan arbitrary helper MethodCalls that invent fake edges.
     *
     * @return null|array{type: string, related: string}
     */
    private function findEloquentRelationCall(ClassMethod $method, string $currentModel): ?array
    {
        $finder = new NodeFinder;
        /** @var list<Return_> $returns */
        $returns = $finder->findInstanceOf($method->stmts ?? [], Return_::class);

        foreach ($returns as $return) {
            $expr = $return->expr;
            if ($expr === null) {
                continue;
            }

            $call = $this->unwrapRelationCall($expr, $currentModel);
            if ($call !== null) {
                return $call;
            }

            if ($expr instanceof Variable && is_string($expr->name)) {
                $assigned = $this->findAssignedRelationCall($method, $expr->name, $currentModel);
                if ($assigned !== null) {
                    return $assigned;
                }
            }
        }

        return null;
    }

    /**
     * @return null|array{type: string, related: string}
     */
    private function findAssignedRelationCall(ClassMethod $method, string $variableName, string $currentModel): ?array
    {
        $finder = new NodeFinder;
        /** @var list<Assign> $assigns */
        $assigns = $finder->findInstanceOf($method->stmts ?? [], Assign::class);

        foreach ($assigns as $assign) {
            if (! $assign->var instanceof Variable || $assign->var->name !== $variableName) {
                continue;
            }

            $call = $this->unwrapRelationCall($assign->expr, $currentModel);
            if ($call !== null) {
                return $call;
            }
        }

        return null;
    }

    /**
     * @return null|array{type: string, related: string}
     */
    private function unwrapRelationCall(Node\Expr $expr, string $currentModel): ?array
    {
        // Allow chained calls: $this->hasMany(...)->latest()
        while ($expr instanceof MethodCall) {
            $asRelation = $this->asEloquentRelationCall($expr, $currentModel);
            if ($asRelation !== null) {
                return $asRelation;
            }

            $expr = $expr->var;
        }

        return null;
    }

    /**
     * @return null|array{type: string, related: string}
     */
    private function asEloquentRelationCall(MethodCall $call, string $currentModel): ?array
    {
        if (! $call->var instanceof Variable || $call->var->name !== 'this') {
            return null;
        }

        if (! $call->name instanceof Identifier) {
            return null;
        }

        $type = $call->name->toString();
        if (EloquentRelationType::tryFromMethod($type) === null) {
            return null;
        }

        $related = '';
        if ($type !== EloquentRelationType::MorphTo->value && isset($call->args[0])) {
            $related = $this->resolveClassArgument($call->args[0]->value, $currentModel) ?? '';
        }

        return [
            'type' => $type,
            'related' => ltrim($related, '\\'),
        ];
    }

    private function resolveClassArgument(Node\Expr $expr, string $currentModel): ?string
    {
        // Order::class / static::class / self::class (NameResolver expands imports)
        if ($expr instanceof Node\Expr\ClassConstFetch
            && $expr->class instanceof Name
            && $expr->name instanceof Identifier
            && $expr->name->toLowerString() === 'class') {
            $name = $expr->class->toString();

            if (in_array(strtolower($name), ['static', 'self'], true)) {
                return ltrim($currentModel, '\\');
            }

            return $name;
        }

        if ($expr instanceof String_) {
            return $expr->value;
        }

        // Concord / Bagisto style: ProductProxy::modelClass()
        if ($expr instanceof Node\Expr\StaticCall
            && $expr->class instanceof Name
            && $expr->name instanceof Identifier
            && $expr->name->toString() === 'modelClass'
            && $expr->args === []) {
            return $this->resolveProxyModelClass($expr->class->toString());
        }

        return null;
    }

    /**
     * Map FooProxy → Foo when that model class exists (Concord ModelProxy convention).
     */
    private function resolveProxyModelClass(string $proxyClass): ?string
    {
        $proxyClass = ltrim($proxyClass, '\\');
        if (! str_ends_with($proxyClass, 'Proxy')) {
            return null;
        }

        $candidate = substr($proxyClass, 0, -strlen('Proxy'));
        if ($candidate === '' || ! class_exists($candidate)) {
            return null;
        }

        $reflection = new ReflectionClass($candidate);
        if (! $reflection->isSubclassOf(Model::class)) {
            return null;
        }

        return $candidate;
    }

    /**
     * @return list<Node>
     */
    private function parse(string $file): array
    {
        if (isset($this->parsedFiles[$file])) {
            return $this->parsedFiles[$file];
        }

        $source = file_get_contents($file);
        if ($source === false) {
            throw new RuntimeException("Cannot read model file {$file}");
        }

        $this->parser ??= (new ParserFactory)->createForVersion(PhpVersion::fromString('8.2'));
        $traverser = new NodeTraverser;
        $traverser->addVisitor(new NameResolver);

        return $this->parsedFiles[$file] = $traverser->traverse($this->parser->parse($source) ?? []);
    }
}
