<?php

declare(strict_types=1);

namespace App\Services\Sync\Mapping\Transformers;

/**
 * Concat Transformer
 *
 * Concatenates multiple fields with a separator.
 */
class ConcatTransformer implements TransformerInterface
{
    public function transform(mixed $value, array $options, array $context): string
    {
        $fields = $options['fields'] ?? [];
        $separator = $options['separator'] ?? ' ';

        $values = [];
        foreach ($fields as $field) {
            if (isset($context[$field]) && $context[$field] !== null) {
                $values[] = $context[$field];
            }
        }

        return implode($separator, $values);
    }

    public function getName(): string
    {
        return 'concat';
    }

    public function getDescription(): string
    {
        return 'Combines multiple fields into one with a separator';
    }
}
