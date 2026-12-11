<?php

declare(strict_types=1);

namespace SolverUno;

use SolverUno\Internal\Read;

/**
 * The solution of a ready task. The fields depend on the captcha type; a sandbox key returns only a token.
 * Every field the API sent is in $raw.
 */
final class Solution
{
    /** reCAPTCHA, hCaptcha, Turnstile, FunCaptcha, MTCaptcha, Cloudflare in token mode; every type in the sandbox. */
    public readonly ?string $token;
    /** Reuse this User-Agent with the same proxy when it is sent. */
    public readonly ?string $userAgent;
    /** GeeTest v3. */
    public readonly ?string $challenge;
    /** GeeTest v3. */
    public readonly ?string $validate;
    /** GeeTest v3. */
    public readonly ?string $seccode;
    /** GeeTest v4 (wire name captcha_id). */
    public readonly ?string $captchaId;
    /** GeeTest v4 (wire name lot_number). */
    public readonly ?string $lotNumber;
    /** GeeTest v4 (wire name pass_token). */
    public readonly ?string $passToken;
    /** GeeTest v4 (wire name gen_time). */
    public readonly ?string $genTime;
    /** GeeTest v4 (wire name captcha_output). */
    public readonly ?string $captchaOutput;
    /** DataDome (datadome cookie value) and AWS WAF (aws-waf-token). */
    public readonly ?string $cookie;
    /** @var array<string, string>|null Cloudflare challenge, Akamai, Imperva, Kasada. */
    public readonly ?array $cookies;
    /** @var array<string, string>|null Kasada request headers. */
    public readonly ?array $headers;
    /** Image to text. */
    public readonly ?string $text;

    /** @param array<string, mixed> $raw */
    public function __construct(public readonly array $raw)
    {
        $this->token = Read::optionalString($raw, 'token');
        $this->userAgent = Read::optionalString($raw, 'userAgent');
        $this->challenge = Read::optionalString($raw, 'challenge');
        $this->validate = Read::optionalString($raw, 'validate');
        $this->seccode = Read::optionalString($raw, 'seccode');
        $this->captchaId = Read::optionalString($raw, 'captcha_id');
        $this->lotNumber = Read::optionalString($raw, 'lot_number');
        $this->passToken = Read::optionalString($raw, 'pass_token');
        $this->genTime = Read::optionalString($raw, 'gen_time');
        $this->captchaOutput = Read::optionalString($raw, 'captcha_output');
        $this->cookie = Read::optionalString($raw, 'cookie');
        $this->cookies = Read::stringMap($raw, 'cookies');
        $this->headers = Read::stringMap($raw, 'headers');
        $this->text = Read::optionalString($raw, 'text');
    }
}
