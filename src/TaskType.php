<?php

declare(strict_types=1);

namespace SolverUno;

/**
 * The captcha types the API accepts.
 */
enum TaskType: string
{
    case RecaptchaV2 = 'recaptcha-v2';
    case RecaptchaV3 = 'recaptcha-v3';
    case RecaptchaMobile = 'recaptcha-mobile';
    case Hcaptcha = 'hcaptcha';
    case Turnstile = 'turnstile';
    case GeetestV3 = 'geetest-v3';
    case GeetestV4 = 'geetest-v4';
    case Funcaptcha = 'funcaptcha';
    case Datadome = 'datadome';
    case CloudflareChallenge = 'cloudflare-challenge';
    case AwsWaf = 'aws-waf';
    case Mtcaptcha = 'mtcaptcha';
    case Akamai = 'akamai';
    case Imperva = 'imperva';
    case Kasada = 'kasada';
    case ImageToText = 'image-to-text';
}
