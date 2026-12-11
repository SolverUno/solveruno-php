<?php

declare(strict_types=1);

namespace SolverUno\Task;

/**
 * AWS WAF captcha.
 *
 * @see https://solver.uno/en/captcha/aws-waf
 */
final class AwsWaf extends AbstractTask
{
    public const TYPE = 'aws-waf';

    public function __construct(
        public readonly string $websiteUrl,
        public readonly string $websiteKey,
        public readonly string $iv,
        public readonly string $context,
        public readonly ?string $challengeScript = null,
        public readonly ?string $captchaScript = null,
        public readonly ?string $proxy = null,
        public readonly ?string $callbackUrl = null,
    ) {
    }

    protected function fields(): array
    {
        return [
            'websiteURL' => $this->websiteUrl,
            'websiteKey' => $this->websiteKey,
            'iv' => $this->iv,
            'context' => $this->context,
            'challengeScript' => $this->challengeScript,
            'captchaScript' => $this->captchaScript,
            'proxy' => $this->proxy,
            'callbackUrl' => $this->callbackUrl,
        ];
    }
}
