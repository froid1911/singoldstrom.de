<?php

declare(strict_types=1);

namespace App\Api\Contract;

/**
 * Validates JSON objects against properties, required keys and additionalProperties.
 */
final readonly class ContractObjectValidator
{
    public function __construct(
        private ContractValidator $validator,
    ) {}

    /**
     * @param array<string, mixed> $schema
     *
     * @return list<string>
     */
    public function check(mixed $value, array $schema, string $path): array
    {
        if (!is_array($value) || [] !== $value && array_is_list($value)) {
            return [$path . ': expected object'];
        }
        $properties = is_array($schema['properties'] ?? null) ? $schema['properties'] : [];
        $required = is_array($schema['required'] ?? null) ? $schema['required'] : [];
        $errors = [];
        foreach ($required as $key) {
            if (!is_string($key)) {
                continue;
            }
            if (!array_key_exists($key, $value)) {
                $errors[] = $path . ': missing required property ' . $key;
            }
        }
        foreach ($value as $key => $item) {
            if (!is_string($key)) {
                $errors[] = $path . ': object key must be a string';
                continue;
            }
            $errors = [...$errors, ...$this->propertyErrors($item, $key, $properties, $schema, $path)];
        }

        return $errors;
    }

    /**
     * @param array<array-key, mixed> $properties
     * @param array<string, mixed> $schema
     *
     * @return list<string>
     */
    private function propertyErrors(mixed $item, string $key, array $properties, array $schema, string $path): array
    {
        if (isset($properties[$key]) && is_array($properties[$key])) {
            return $this->validator->checkValue($item, Schema::asSchema($properties[$key]), $path . '.' . $key);
        }
        if (false === ($schema['additionalProperties'] ?? true)) {
            return [$path . ': unexpected property ' . $key];
        }
        if (is_array($schema['additionalProperties'] ?? null)) {
            return $this->validator->checkValue(
                $item,
                Schema::asSchema($schema['additionalProperties']),
                $path . '.' . $key,
            );
        }

        return [];
    }
}
