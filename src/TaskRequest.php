<?php

declare(strict_types=1);

namespace SolverUno;

/**
 * A captcha task: the type slug plus its parameters. Implemented by the builders in SolverUno\Task.
 */
interface TaskRequest
{
    /** The type slug, for example "turnstile". */
    public function getType(): string;

    /**
     * The parameters with their wire names, unset optionals left out.
     *
     * @return array<string, mixed>
     */
    public function toParams(): array;
}
