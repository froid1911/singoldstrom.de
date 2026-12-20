<?php

declare(strict_types=1);

namespace App\Api\Contract;

/**
 * Minimal JSON-schema validator for the OpenAPI subset used by ApiContract. It validates real provider output against
 * the generated schema instead of a parallel test expectation.
 */
final class ContractValidator
{
    /**
     * @param array<string, array<string, mixed>> $schemas
     */
    private function __construct(
        private readonly array $schemas,
    ) {}

    public static function fromContract(): self
    {
        return new self(ApiContract::schemas());
    }

    /**
     * @return list<string>
     */
    public function validate(mixed $value, string $schemaName, string $path = '$'): array
    {
        return $this->checkValue($value, ['$ref' => '#/components/schemas/' . $schemaName], $path);
    }

    /**
     * @param array<string, mixed> $schema
     *
     * @return list<string>
     */
    public function checkValue(mixed $value, array $schema, string $path): array
    {
        if (true === ($schema['nullable'] ?? false) && null === $value) {
            return [];
        }
        if (isset($schema['$ref']) && is_string($schema['$ref'])) {
            return $this->checkReference($value, $schema['$ref'], $path);
        }
        if (isset($schema['allOf']) && is_array($schema['allOf'])) {
            return $this->checkAllOf($value, $schema['allOf'], $path);
        }
        if (isset($schema['oneOf']) && is_array($schema['oneOf'])) {
            return $this->checkOneOf($value, $schema['oneOf'], $path);
        }
        $literalErrors = $this->checkLiteral($value, $schema, $path);
        if ([] !== $literalErrors) {
            return $literalErrors;
        }
        $type = $schema['type'] ?? null;

        return is_string($type) ? $this->checkType($value, $type, $schema, $path) : [];
    }

    /**
     * @return list<string>
     */
    private function checkReference(mixed $value, string $ref, string $path): array
    {
        $name = substr($ref, (int) strrpos($ref, '/') + 1);
        $resolved = $this->schemas[$name] ?? null;

        return (
            is_array($resolved) ? $this->checkValue($value, $resolved, $path) : [$path . ': unknown schema ' . $name]
        );
    }

    /**
     * @param array<array-key, mixed> $parts
     *
     * @return list<string>
     */
    private function checkAllOf(mixed $value, array $parts, string $path): array
    {
        $errors = [];
        foreach ($parts as $part) {
            $errors = [...$errors, ...$this->checkValue($value, Schema::asSchema($part), $path)];
        }

        return $errors;
    }

    /**
     * @param array<array-key, mixed> $schemas
     *
     * @return list<string>
     */
    private function checkOneOf(mixed $value, array $schemas, string $path): array
    {
        $matches = 0;
        foreach ($schemas as $schema) {
            if ([] === $this->checkValue($value, Schema::asSchema($schema), $path)) {
                ++$matches;
            }
        }

        return 1 === $matches ? [] : [$path . ': value matches ' . $matches . ' oneOf schemas'];
    }

    /**
     * @param array<string, mixed> $schema
     *
     * @return list<string>
     */
    private function checkLiteral(mixed $value, array $schema, string $path): array
    {
        if (array_key_exists('const', $schema) && $value !== $schema['const']) {
            return [$path . ': expected constant ' . var_export($schema['const'], true)];
        }
        if (isset($schema['enum']) && is_array($schema['enum']) && !in_array($value, $schema['enum'], true)) {
            return [$path . ': value not in enum'];
        }

        return [];
    }

    /**
     * @param array<string, mixed> $schema
     *
     * @return list<string>
     */
    private function checkType(mixed $value, string $type, array $schema, string $path): array
    {
        return match ($type) {
            'string' => ContractScalarValidator::checkString($value, $schema, $path),
            'number' => ContractScalarValidator::checkNumber($value, $path),
            'integer' => ContractScalarValidator::checkInteger($value, $path),
            'boolean' => ContractScalarValidator::checkBoolean($value, $path),
            'array' => new ContractArrayValidator($this)->check($value, $schema, $path),
            'object' => new ContractObjectValidator($this)->check($value, $schema, $path),
            default => [$path . ': unsupported schema type ' . $type],
        };
    }
}
