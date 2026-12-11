<?php

declare(strict_types=1);

namespace SolverUno\Task;

/**
 * reCAPTCHA v2, checkbox or invisible.
 *
 * @see https://solver.uno/en/captcha/recaptcha-v2
 */
final class RecaptchaV2 extends AbstractTask
{
    public const TYPE = 'recaptcha-v2';

    /**
     * @param array<string, mixed>|null $enterprisePayload JSON object sent as is
     */
    public function __construct(
        public readonly string $websiteUrl,
        public readonly string $websiteKey,
        public readonly ?bool $isInvisible = null,
        public readonly ?bool $isEnterprise = null,
        public readonly ?array $enterprisePayload = null,
        public readonly ?string $dataS = null,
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
            'isInvisible' => $this->isInvisible,
            'isEnterprise' => $this->isEnterprise,
            'enterprisePayload' => $this->enterprisePayload === null ? null : (object) $this->enterprisePayload,
            'dataS' => $this->dataS,
            'apiDomain' => $this->apiDomain,
            'cookies' => $this->cookies,
            'proxy' => $this->proxy,
            'userAgent' => $this->userAgent,
            'callbackUrl' => $this->callbackUrl,
        ];
    }
}
