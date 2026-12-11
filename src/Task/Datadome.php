<?php

declare(strict_types=1);

namespace SolverUno\Task;

/**
 * DataDome.
 *
 * @see https://solver.uno/en/captcha/datadome
 */
final class Datadome extends AbstractTask
{
    public const TYPE = 'datadome';

    public function __construct(
        public readonly string $websiteUrl,
        public readonly string $captchaUrl,
        public readonly string $proxy,
        public readonly string $userAgent,
        public readonly ?string $callbackUrl = null,
    ) {
    }

    protected function fields(): array
    {
        return [
            'websiteURL' => $this->websiteUrl,
            'captchaUrl' => $this->captchaUrl,
            'proxy' => $this->proxy,
            'userAgent' => $this->userAgent,
            'callbackUrl' => $this->callbackUrl,
        ];
    }
}
