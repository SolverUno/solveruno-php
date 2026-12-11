<?php

declare(strict_types=1);

namespace SolverUno\Task;

use SolverUno\TaskRequest;

/**
 * Shared behaviour of the captcha type builders.
 */
abstract class AbstractTask implements TaskRequest
{
    public const TYPE = '';

    public function getType(): string
    {
        return static::TYPE;
    }

    /** @return array<string, mixed> */
    public function toParams(): array
    {
        return array_filter($this->fields(), static fn (mixed $value): bool => $value !== null);
    }

    /**
     * Every field under its wire name, null for unset optionals.
     *
     * @return array<string, mixed>
     */
    abstract protected function fields(): array;
}
