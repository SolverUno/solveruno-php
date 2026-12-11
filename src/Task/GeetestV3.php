<?php

declare(strict_types=1);

namespace SolverUno\Task;

/**
 * GeeTest v3.
 *
 * @see https://solver.uno/en/captcha/geetest-v3
 */
final class GeetestV3 extends AbstractTask
{
    public const TYPE = 'geetest-v3';

    public function __construct(
        public readonly string $websiteUrl,
        public readonly string $gt,
        public readonly string $challenge,
        public readonly ?string $geetestApiServerSubdomain = null,
        public readonly ?string $proxy = null,
        public readonly ?string $userAgent = null,
        public readonly ?string $callbackUrl = null,
    ) {
    }

    protected function fields(): array
    {
        return [
            'websiteURL' => $this->websiteUrl,
            'gt' => $this->gt,
            'challenge' => $this->challenge,
            'geetestApiServerSubdomain' => $this->geetestApiServerSubdomain,
            'proxy' => $this->proxy,
            'userAgent' => $this->userAgent,
            'callbackUrl' => $this->callbackUrl,
        ];
    }
}
