<?php

declare(strict_types=1);

namespace App\Api\Dto;

use ArrayAccess;
use JsonSerializable;
use LogicException;
use Override;

/**
 * Base class for generated response DTOs. Only properties actually present in the source payload are emitted, so
 * optional schema fields keep their original absence semantics.
 */
/**
 * @implements ArrayAccess<string, mixed>
 */
abstract class AbstractDto implements JsonSerializable, ArrayAccess
{
    /** @var array<string, true> */
    protected array $presentKeys = [];

    /**
     * @param array<array-key, string> $keys
     */
    public function markPresent(array $keys): void
    {
        $present = [];
        foreach ($keys as $key) {
            if (is_string($key)) {
                $present[$key] = true;
            }
        }
        $this->presentKeys = $present;
    }

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function jsonSerialize(): array
    {
        $result = [];
        foreach (get_object_vars($this) as $key => $value) {
            if ('presentKeys' === $key || !isset($this->presentKeys[$key])) {
                continue;
            }
            $result[$key] = self::normalize($value);
        }

        /** @var array<string, mixed> $result */

        return $result;
    }

    #[Override]
    public function offsetExists(mixed $offset): bool
    {
        return is_string($offset) && array_key_exists($offset, $this->jsonSerialize());
    }

    #[Override]
    public function offsetGet(mixed $offset): mixed
    {
        return is_string($offset) ? $this->jsonSerialize()[$offset] ?? null : null;
    }

    #[Override]
    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new LogicException('DTOs are immutable.');
    }

    #[Override]
    public function offsetUnset(mixed $offset): void
    {
        throw new LogicException('DTOs are immutable.');
    }

    private static function normalize(mixed $value): mixed
    {
        if ($value instanceof JsonSerializable) {
            return $value->jsonSerialize();
        }
        if (is_array($value)) {
            $normalized = [];
            foreach ($value as $key => $item) {
                $normalized[$key] = self::normalize($item);
            }

            return $normalized;
        }

        return $value;
    }
}
