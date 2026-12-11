<?php

declare(strict_types=1);

namespace SolverUno\Task;

/**
 * reCAPTCHA v3, score based.
 *
 * @see https://solver.uno/en/captcha/recaptcha-v3
 */
final class RecaptchaV3 extends AbstractTask
{
    public const TYPE = 'recaptcha-v3';

    public function __construct(
        public readonly string $websiteUrl,
        public readonly string $websiteKey,
        public readonly string $pageAction,
        public readonly ?float $minScore = null,
        public readonly ?bool $isEnterprise = null,
        public readonly ?string $apiDomain = null,
        public readonly ?string $cookies = null,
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
            'pageAction' => $this->pageAction,
            'minScore' => $this->minScore,
            'isEnterprise' => $this->isEnterprise,
            'apiDomain' => $this->apiDomain,
            'cookies' => $this->cookies,
            'proxy' => $this->proxy,
            'userAgent' => $this->userAgent,
            'callbackUrl' => $this->callbackUrl,
        ];
    }
}
