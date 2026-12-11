<?php

declare(strict_types=1);

namespace SolverUno\Task;

/**
 * GeeTest v4.
 *
 * @see https://solver.uno/en/captcha/geetest-v4
 */
final class GeetestV4 extends AbstractTask
{
    public const TYPE = 'geetest-v4';

    public function __construct(
        public readonly string $websiteUrl,
        public readonly string $captchaId,
        public readonly ?string $proxy = null,
        public readonly ?string $userAgent = null,
        public readonly ?string $callbackUrl = null,
    ) {
    }

    protected function fields(): array
    {
        return [
            'websiteURL' => $this->websiteUrl,
            'captchaId' => $this->captchaId,
            'proxy' => $this->proxy,
            'userAgent' => $this->userAgent,
            'callbackUrl' => $this->callbackUrl,
        ];
    }
}
