<?php

declare(strict_types=1);

namespace SolverUno\Task;

/**
 * Akamai Bot Manager.
 *
 * @see https://solver.uno/en/captcha/akamai
 */
final class Akamai extends AbstractTask
{
    public const TYPE = 'akamai';

    public function __construct(
        public readonly string $websiteUrl,
        public readonly string $proxy,
        public readonly string $userAgent,
        public readonly ?string $scriptUrl = null,
        public readonly ?string $cookies = null,
        public readonly ?string $version = null,
        public readonly ?string $acceptLanguage = null,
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
            'cookies' => $this->cookies,
            'version' => $this->version,
            'acceptLanguage' => $this->acceptLanguage,
            'callbackUrl' => $this->callbackUrl,
        ];
    }
}
