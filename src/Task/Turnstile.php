<?php

declare(strict_types=1);

namespace SolverUno\Task;

/**
 * Cloudflare Turnstile.
 *
 * @see https://solver.uno/en/captcha/turnstile
 */
final class Turnstile extends AbstractTask
{
    public const TYPE = 'turnstile';

    public function __construct(
        public readonly string $websiteUrl,
        public readonly string $websiteKey,
        public readonly ?string $action = null,
        public readonly ?string $data = null,
        public readonly ?string $pageData = null,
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
            'action' => $this->action,
            'data' => $this->data,
            'pageData' => $this->pageData,
            'proxy' => $this->proxy,
            'userAgent' => $this->userAgent,
            'callbackUrl' => $this->callbackUrl,
        ];
    }
}
