<?php

declare(strict_types=1);

namespace SolverUno\Task;

/**
 * MTCaptcha.
 *
 * @see https://solver.uno/en/captcha/mtcaptcha
 */
final class Mtcaptcha extends AbstractTask
{
    public const TYPE = 'mtcaptcha';

    public function __construct(
        public readonly string $websiteUrl,
        public readonly string $websiteKey,
        public readonly ?string $proxy = null,
        public readonly ?string $userAgent = null,
        public readonly ?string $callbackUrl = null,
    ) {
    }

    protected function fields(): array
    {
        return [
            'websiteURL' => $this->websiteUrl,
            'websiteKey' => $this->websiteKey,
            'proxy' => $this->proxy,
            'userAgent' => $this->userAgent,
            'callbackUrl' => $this->callbackUrl,
        ];
    }
}
