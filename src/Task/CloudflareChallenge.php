<?php

declare(strict_types=1);

namespace SolverUno\Task;

/**
 * Cloudflare challenge page (WAF, interstitial, Under Attack mode, JS challenge).
 *
 * @see https://solver.uno/en/captcha/cloudflare-challenge
 */
final class CloudflareChallenge extends AbstractTask
{
    public const TYPE = 'cloudflare-challenge';

    public function __construct(
        public readonly string $websiteUrl,
        public readonly string $proxy,
        public readonly string $userAgent,
        public readonly ?string $variant = null,
        public readonly ?string $html = null,
        public readonly ?string $mode = null,
        public readonly ?string $websiteKey = null,
        public readonly ?string $pageAction = null,
        public readonly ?string $data = null,
        public readonly ?string $pageData = null,
        public readonly ?string $callbackUrl = null,
    ) {
    }

    protected function fields(): array
    {
        return [
            'websiteURL' => $this->websiteUrl,
            'proxy' => $this->proxy,
            'userAgent' => $this->userAgent,
            'variant' => $this->variant,
            'html' => $this->html,
            'mode' => $this->mode,
            'websiteKey' => $this->websiteKey,
            'pageAction' => $this->pageAction,
            'data' => $this->data,
            'pageData' => $this->pageData,
            'callbackUrl' => $this->callbackUrl,
        ];
    }
}
