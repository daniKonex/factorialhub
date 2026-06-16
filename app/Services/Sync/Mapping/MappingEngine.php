<?php

declare(strict_types=1);

namespace App\Services\Sync\Mapping;

use App\Models\Tenant\EntityMapping;
use App\Services\Sync\Mapping\Transformers\TransformerFactory;
use InvalidArgumentException;

/**
 * Mapping Engine
 *
 * Transforms entity data according to field mappings.
 * Supports various transformation types and custom adapters.
 */
class MappingEngine
{
    public function __construct(
        private TransformerFactory $transformerFactory,
    ) {
    }

    /**
     * Transform entity data according to mapping configuration.
     */
    public function transform(array $data, EntityMapping $mapping, string $direction = 'push'): array
    {
        $result = [];

        foreach ($mapping->field_mappings as $fieldMapping) {
            try {
                $transformedValue = $this->transformField($data, $fieldMapping, $direction);

                if ($direction === 'push') {
                    $targetField = $fieldMapping['target_field'];
                    $result[$targetField] = $transformedValue;
                } else {
                    $sourceField = $fieldMapping['source_field'];
                    $result[$sourceField] = $transformedValue;
                }
            } catch (\Exception $e) {
                // Log transformation error but continue with other fields
                \Log::warning('Field transformation failed', [
                    'mapping_id' => $mapping->id,
                    'field' => $fieldMapping,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $result;
    }

    /**
     * Transform a single field.
     */
    private function transformField(array $data, array $fieldMapping, string $direction): mixed
    {
        $sourceField = $direction === 'push'
            ? $fieldMapping['source_field']
            : $fieldMapping['target_field'];

        $transformerType = $fieldMapping['transformer'] ?? 'direct';
        $transformerOptions = $fieldMapping['transformer_options'] ?? [];

        // Get source value
        $sourceValue = $data[$sourceField] ?? null;

        // Apply transformer
        $transformer = $this->transformerFactory->make($transformerType);

        return $transformer->transform($sourceValue, $transformerOptions, $data);
    }

    /**
     * Validate that data conforms to mapping schema.
     */
    public function validate(array $data, EntityMapping $mapping): array
    {
        $errors = [];

        foreach ($mapping->field_mappings as $fieldMapping) {
            $sourceField = $fieldMapping['source_field'];
            $isRequired = $fieldMapping['is_required'] ?? false;

            if ($isRequired && (!isset($data[$sourceField]) || $data[$sourceField] === null)) {
                $errors[] = "Required field '{$sourceField}' is missing";
            }
        }

        return $errors;
    }

    /**
     * Get preview of how data would be transformed.
     */
    public function preview(array $data, EntityMapping $mapping, string $direction = 'push'): array
    {
        $transformed = $this->transform($data, $mapping, $direction);

        return [
            'original' => $data,
            'transformed' => $transformed,
            'mapping_id' => $mapping->id,
            'direction' => $direction,
            'validation_errors' => $this->validate($data, $mapping),
        ];
    }

    /**
     * Reverse a field mapping (swap source/target).
     */
    public function reverseMapping(array $fieldMapping): array
    {
        return [
            'source_field' => $fieldMapping['target_field'],
            'target_field' => $fieldMapping['source_field'],
            'transformer' => $fieldMapping['transformer_reverse'] ?? 'direct',
            'transformer_options' => $fieldMapping['transformer_options_reverse'] ?? [],
            'is_required' => $fieldMapping['is_required'] ?? false,
        ];
    }
}
