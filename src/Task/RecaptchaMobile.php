<?php

declare(strict_types=1);

namespace SolverUno\Task;

/**
 * reCAPTCHA in an Android or iOS app.
 *
 * @see https://solver.uno/en/captcha/recaptcha-mobile
 */
final class RecaptchaMobile extends AbstractTask
{
    public const TYPE = 'recaptcha-mobile';

    public function __construct(
        public readonly string $appPackageName,
        public readonly string $appKey,
        public readonly string $appAction,
        public readonly ?string $appDevice = null,
        public readonly ?string $proxy = null,
        public readonly ?string $callbackUrl = null,
    ) {
    }

    protected function fields(): array
    {
        return [
            'appPackageName' => $this->appPackageName,
            'appKey' => $this->appKey,
            'appAction' => $this->appAction,
            'appDevice' => $this->appDevice,
            'proxy' => $this->proxy,
            'callbackUrl' => $this->callbackUrl,
        ];
    }
}
