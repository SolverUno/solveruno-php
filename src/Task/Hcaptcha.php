<?php

declare(strict_types=1);

namespace SolverUno\Task;

/**
 * hCaptcha, including Enterprise.
 *
 * @see https://solver.uno/en/captcha/hcaptcha
 */
final class Hcaptcha extends AbstractTask
{
    public const TYPE = 'hcaptcha';

    /**
     * @param array<string, mixed>|null $enterprisePayload JSON object sent as is
     */
    public function __construct(
        public readonly string $websiteUrl,
        public readonly string $websiteKey,
        public readonly ?bool $isInvisible = null,
        public readonly ?bool $isEnterprise = null,
        public readonly ?array $enterprisePayload = null,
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
            'proxy' => $this->proxy,
            'userAgent' => $this->userAgent,
            'callbackUrl' => $this->callbackUrl,
        ];
    }
}
