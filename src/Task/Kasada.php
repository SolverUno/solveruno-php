<?php

declare(strict_types=1);

namespace SolverUno\Task;

/**
 * Kasada.
 *
 * @see https://solver.uno/en/captcha/kasada
 */
final class Kasada extends AbstractTask
{
    public const TYPE = 'kasada';

    public function __construct(
        public readonly string $websiteUrl,
        public readonly string $proxy,
        public readonly string $userAgent,
        public readonly ?string $scriptUrl = null,
        public readonly ?string $callbackUrl = null,
    ) {
    }

    protected function fields(): array
    {
        return [
            'websiteURL' => $this->websiteUrl,
            'proxy' => $this->proxy,
            'userAgent' => $this->userAgent,
            'scriptUrl' => $this->scriptUrl,
            'callbackUrl' => $this->callbackUrl,
        ];
    }
}
