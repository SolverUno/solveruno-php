<?php

declare(strict_types=1);

namespace SolverUno\Task;

/**
 * Imperva (Incapsula).
 *
 * @see https://solver.uno/en/captcha/imperva
 */
final class Imperva extends AbstractTask
{
    public const TYPE = 'imperva';

    public function __construct(
        public readonly string $websiteUrl,
        public readonly string $scriptUrl,
        public readonly string $cookies,
        public readonly string $proxy,
        public readonly ?string $reese84Endpoint = null,
        public readonly ?string $userAgent = null,
        public readonly ?string $callbackUrl = null,
    ) {
    }

    protected function fields(): array
    {
        return [
            'websiteURL' => $this->websiteUrl,
            'scriptUrl' => $this->scriptUrl,
            'cookies' => $this->cookies,
            'proxy' => $this->proxy,
            'reese84Endpoint' => $this->reese84Endpoint,
            'userAgent' => $this->userAgent,
            'callbackUrl' => $this->callbackUrl,
        ];
    }
}
