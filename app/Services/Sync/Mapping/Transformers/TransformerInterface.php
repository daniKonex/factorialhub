<?php

declare(strict_types=1);

namespace App\Services\Sync\Mapping\Transformers;

/**
 * Transformer Interface
 *
 * Defines the contract for field value transformers.
 */
interface TransformerInterface
{
    /**
     * Transform a value.
     *
     * @param mixed $value The input value
     * @param array $options Transformer-specific options
     * @param array $context The full entity data for context
     * @return mixed The transformed value
     */
    public function transform(mixed $value, array $options, array $context): mixed;

    /**
     * Get the transformer name.
     */
    public function getName(): string;

    /**
     * Get the transformer description.
     */
    public function getDescription(): string;
}
