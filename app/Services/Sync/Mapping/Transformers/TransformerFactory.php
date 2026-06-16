<?php

declare(strict_types=1);

namespace App\Services\Sync\Mapping\Transformers;

use InvalidArgumentException;

/**
 * Transformer Factory
 *
 * Creates transformer instances by type.
 */
class TransformerFactory
{
    private array $transformers = [];

    public function __construct()
    {
        $this->registerDefaultTransformers();
    }

    public function make(string $type): TransformerInterface
    {
        if (isset($this->transformers[$type])) {
            return $this->transformers[$type];
        }

        throw new InvalidArgumentException("Unknown transformer type: {$type}");
    }

    public function register(string $type, TransformerInterface $transformer): void
    {
        $this->transformers[$type] = $transformer;
    }

    private function registerDefaultTransformers(): void
    {
        $this->register('direct', new DirectTransformer());
        $this->register('concat', new ConcatTransformer());
        $this->register('lookup', new LookupTransformer());
    }
}
