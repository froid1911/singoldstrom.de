<?php

declare(strict_types=1);

namespace App\Api\Contract;

/**
 * Validates JSON arrays against a list schema and delegates item checks back to the contract validator.
 */
final readonly class ContractArrayValidator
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
        if (!is_array($value) || !array_is_list($value)) {
            return [$path . ': expected array'];
        }
        if (isset($schema['minItems']) && is_int($schema['minItems']) && count($value) < $schema['minItems']) {
            return [$path . ': array too short'];
        }
        if (isset($schema['maxItems']) && is_int($schema['maxItems']) && count($value) > $schema['maxItems']) {
            return [$path . ': array too long'];
        }
        $items = Schema::asSchema($schema['items'] ?? null);
        if ([] === $items) {
            return [];
        }
        $errors = [];
        foreach ($value as $index => $item) {
            $errors = [...$errors, ...$this->validator->checkValue($item, $items, $path . '[' . $index . ']')];
        }

        return $errors;
    }
}
