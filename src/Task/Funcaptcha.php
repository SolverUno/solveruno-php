<?php

declare(strict_types=1);

namespace SolverUno\Task;

/**
 * Arkose Labs FunCaptcha.
 *
 * @see https://solver.uno/en/captcha/funcaptcha
 */
final class Funcaptcha extends AbstractTask
{
    public const TYPE = 'funcaptcha';

    public function __construct(
        public readonly string $websiteUrl,
        public readonly string $websitePublicKey,
        public readonly ?string $funcaptchaApiJsSubdomain = null,
        public readonly ?string $data = null,
        public readonly ?string $proxy = null,
        public readonly ?string $userAgent = null,
        public readonly ?string $callbackUrl = null,
    ) {
    }

    protected function fields(): array
    {
        return [
            'websiteURL' => $this->websiteUrl,
            'websitePublicKey' => $this->websitePublicKey,
            'funcaptchaApiJSSubdomain' => $this->funcaptchaApiJsSubdomain,
            'data' => $this->data,
            'proxy' => $this->proxy,
            'userAgent' => $this->userAgent,
            'callbackUrl' => $this->callbackUrl,
        ];
    }
}
