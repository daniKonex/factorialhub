<?php

declare(strict_types=1);

namespace App\Services\Sync\Mapping\Transformers;

/**
 * Direct Transformer
 *
 * Returns the value unchanged.
 */
class DirectTransformer implements TransformerInterface
{
    public function transform(mixed $value, array $options, array $context): mixed
    {
        return $value;
    }

    public function getName(): string
    {
        return 'direct';
    }

    public function getDescription(): string
    {
        return 'Maps field directly without transformation';
    }
}
