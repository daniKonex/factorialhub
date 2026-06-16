<?php

declare(strict_types=1);

namespace App\Services\Sync\Mapping\Transformers;

/**
 * Lookup Transformer
 *
 * Maps values using a lookup table.
 */
class LookupTransformer implements TransformerInterface
{
    public function transform(mixed $value, array $options, array $context): mixed
    {
        $values = $options['values'] ?? [];
        $default = $options['default'] ?? null;

        if (isset($values[$value])) {
            return $values[$value];
        }

        return $default ?? $value;
    }

    public function getName(): string
    {
        return 'lookup';
    }

    public function getDescription(): string
    {
        return 'Maps values using a lookup table';
    }
}
