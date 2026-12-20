<?php

declare(strict_types=1);

namespace App\Api\Dto;

use App\Api\Contract\ApiContract;
use App\Api\Contract\Schema;

/**
 * Hydrates generated DTO classes from provider arrays using the canonical contract schema.
 */
final class DtoHydrator
{
    /**
     * @param array<string, mixed> $data
     */
    public static function hydrate(string $schemaName, array $data): AbstractDto
    {
        $schema = ApiContract::schemas()[$schemaName] ?? null;
        if (!is_array($schema)) {
            throw new \InvalidArgumentException('Unknown DTO schema ' . $schemaName);
        }
        /** @var class-string<AbstractDto> $class */
        $class = 'App\\Api\\Dto\\' . $schemaName . 'Dto';
        if (!class_exists($class) || !is_subclass_of($class, AbstractDto::class)) {
            throw new \InvalidArgumentException('Missing DTO class ' . $class);
        }
        $dto = new $class();
        $properties = is_array($schema['properties'] ?? null) ? $schema['properties'] : [];
        foreach ($properties as $key => $propertySchema) {
            if (!is_string($key) || !array_key_exists($key, $data)) {
                continue;
            }
            $dto->{$key} = self::value(Schema::asSchema($propertySchema), $data[$key]);
        }
        $dto->markPresent(array_keys($data));

        return $dto;
    }

    /**
     * @param array<string, mixed> $schema
     */
    private static function value(array $schema, mixed $value): mixed
    {
        if (null === $value) {
            return null;
        }
        $ref = DtoSchemaHelper::reference($schema);
        if (null !== $ref) {
            return DtoSchemaHelper::isDto($ref) && is_array($value)
                ? self::hydrate($ref, Schema::asSchema($value))
                : $value;
        }
        if ('array' !== ($schema['type'] ?? null) || !is_array($value)) {
            return $value;
        }
        $itemRef = DtoSchemaHelper::reference(Schema::asSchema($schema['items'] ?? null));
        if (null === $itemRef || !DtoSchemaHelper::isDto($itemRef)) {
            return $value;
        }
        $items = [];
        foreach ($value as $item) {
            $items[] = is_array($item) ? self::hydrate($itemRef, Schema::asSchema($item)) : $item;
        }

        return $items;
    }
}
