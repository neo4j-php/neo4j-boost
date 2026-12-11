<?php

namespace Neo4j\LaravelBoost\Boost\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use Neo4j\LaravelBoost\EloquentModelGraphReader;
use Neo4j\LaravelBoost\Support\Graph\GraphRelationshipGlossary;
use Throwable;

#[IsReadOnly]
final class GetEloquentModelGraphTool extends Tool
{
    protected string $name = 'get-eloquent-model-graph';

    protected string $description = 'Returns Application Model Intelligence for an Eloquent model: table, casts/scopes/accessors, Eloquent relationships (hasMany/belongsTo/…), unresolved relations, observers (via ModelEvent), related models, and application classes that depend on the model (used_by). Requires php artisan container:graph. Use for "what relates to Order?", "which models connect to User?", or "who uses the Order model?".'.GraphRelationshipGlossary::MCP_TOOL_DESCRIPTION_SUFFIX;

    public function __construct(
        private EloquentModelGraphReader $reader,
    ) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'class' => $schema->string()
                ->description('Fully-qualified Eloquent model class name, e.g. App\\Models\\Order')
                ->required(),
            'direction' => $schema->string()
                ->description('Relationship direction: outbound (this model defines), inbound (other models point here), or both')
                ->enum(['outbound', 'inbound', 'both'])
                ->default('both'),
        ];
    }

    public function handle(Request $request): Response
    {
        $validator = Validator::make($request->all(), [
            'class' => 'required|string|min:1',
            'direction' => 'sometimes|string|in:outbound,inbound,both',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $validated = $validator->validated();

        try {
            $payload = $this->reader->getModel(
                class: $validated['class'],
                direction: $validated['direction'] ?? 'both',
            );
        } catch (Throwable $e) {
            return Response::error('Failed to read Eloquent model graph: '.$e->getMessage());
        }

        return Response::text(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}');
    }
}
