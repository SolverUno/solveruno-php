<?php

declare(strict_types=1);

namespace SolverUno\Tests;

use PHPUnit\Framework\TestCase;
use SolverUno\Task;
use SolverUno\TaskRequest;
use SolverUno\TaskType;

/** T16 */
final class TaskBuildersTest extends TestCase
{
    private const URL = 'https://example.com/login';
    private const PROXY = 'http://user:pass@203.0.113.10:8080';
    private const UA = 'Mozilla/5.0';

    /** @return array<string, array{TaskRequest, string, array<string, mixed>}> */
    public static function builders(): array
    {
        $u = self::URL;
        $p = self::PROXY;
        $a = self::UA;

        return [
            'recaptcha-v2' => [new Task\RecaptchaV2($u, 'k'), 'recaptcha-v2', ['websiteURL' => $u, 'websiteKey' => 'k']],
            'recaptcha-v3' => [new Task\RecaptchaV3($u, 'k', 'login'), 'recaptcha-v3', ['websiteURL' => $u, 'websiteKey' => 'k', 'pageAction' => 'login']],
            'recaptcha-mobile' => [new Task\RecaptchaMobile('com.example.app', 'k', 'login'), 'recaptcha-mobile', ['appPackageName' => 'com.example.app', 'appKey' => 'k', 'appAction' => 'login']],
            'hcaptcha' => [new Task\Hcaptcha($u, 'k'), 'hcaptcha', ['websiteURL' => $u, 'websiteKey' => 'k']],
            'turnstile' => [new Task\Turnstile($u, 'k'), 'turnstile', ['websiteURL' => $u, 'websiteKey' => 'k']],
            'geetest-v3' => [new Task\GeetestV3($u, 'gt', 'ch'), 'geetest-v3', ['websiteURL' => $u, 'gt' => 'gt', 'challenge' => 'ch']],
            'geetest-v4' => [new Task\GeetestV4($u, 'id'), 'geetest-v4', ['websiteURL' => $u, 'captchaId' => 'id']],
            'funcaptcha' => [new Task\Funcaptcha($u, 'pk'), 'funcaptcha', ['websiteURL' => $u, 'websitePublicKey' => 'pk']],
            'datadome' => [new Task\Datadome($u, 'https://geo.captcha-delivery.com/captcha/', $p, $a), 'datadome', ['websiteURL' => $u, 'captchaUrl' => 'https://geo.captcha-delivery.com/captcha/', 'proxy' => $p, 'userAgent' => $a]],
            'cloudflare-challenge' => [new Task\CloudflareChallenge($u, $p, $a), 'cloudflare-challenge', ['websiteURL' => $u, 'proxy' => $p, 'userAgent' => $a]],
            'aws-waf' => [new Task\AwsWaf($u, 'k', 'iv', 'ctx'), 'aws-waf', ['websiteURL' => $u, 'websiteKey' => 'k', 'iv' => 'iv', 'context' => 'ctx']],
            'mtcaptcha' => [new Task\Mtcaptcha($u, 'k'), 'mtcaptcha', ['websiteURL' => $u, 'websiteKey' => 'k']],
            'akamai' => [new Task\Akamai($u, $p, $a), 'akamai', ['websiteURL' => $u, 'proxy' => $p, 'userAgent' => $a]],
            'imperva' => [new Task\Imperva($u, 'https://example.com/s.js', 'a=1', $p), 'imperva', ['websiteURL' => $u, 'scriptUrl' => 'https://example.com/s.js', 'cookies' => 'a=1', 'proxy' => $p]],
            'kasada' => [new Task\Kasada($u, $p, $a), 'kasada', ['websiteURL' => $u, 'proxy' => $p, 'userAgent' => $a]],
            'image-to-text' => [new Task\ImageToText('aGVsbG8='), 'image-to-text', ['body' => 'aGVsbG8=']],
        ];
    }

    /** @dataProvider builders */
    #[\PHPUnit\Framework\Attributes\DataProvider('builders')]
    public function testBuilders(TaskRequest $task, string $type, array $params): void
    {
        self::assertSame($type, $task->getType());
        self::assertSame($params, $task->toParams());
    }

    public function testEveryTypeHasABuilder(): void
    {
        $slugs = array_map(static fn (TaskType $type): string => $type->value, TaskType::cases());
        self::assertCount(16, $slugs);
        self::assertSame($slugs, array_map(static fn (array $row): string => $row[1], array_values(self::builders())));
    }

    public function testWireNameTraps(): void
    {
        self::assertSame(
            '{"websiteURL":"https://example.com/login","websiteKey":"k","isInvisible":true,"enterprisePayload":{"s":"x"},"dataS":"d"}',
            json_encode((new Task\RecaptchaV2(self::URL, 'k', isInvisible: true, enterprisePayload: ['s' => 'x'], dataS: 'd'))->toParams(), JSON_UNESCAPED_SLASHES),
        );
        self::assertSame(
            ['websiteURL' => self::URL, 'websitePublicKey' => 'pk', 'funcaptchaApiJSSubdomain' => 'client-api.arkoselabs.com'],
            (new Task\Funcaptcha(self::URL, 'pk', funcaptchaApiJsSubdomain: 'client-api.arkoselabs.com'))->toParams(),
        );
        self::assertSame(
            ['body' => 'aGVsbG8=', 'case' => true, 'minLength' => 4],
            (new Task\ImageToText('aGVsbG8=', caseSensitive: true, minLength: 4))->toParams(),
        );
        self::assertSame(
            ['websiteURL' => self::URL, 'scriptUrl' => 's', 'cookies' => 'c', 'proxy' => self::PROXY, 'reese84Endpoint' => 'r'],
            (new Task\Imperva(self::URL, 's', 'c', self::PROXY, reese84Endpoint: 'r'))->toParams(),
        );
        self::assertSame(
            ['websiteURL' => self::URL, 'gt' => 'g', 'challenge' => 'c', 'geetestApiServerSubdomain' => 'api.geetest.com'],
            (new Task\GeetestV3(self::URL, 'g', 'c', geetestApiServerSubdomain: 'api.geetest.com'))->toParams(),
        );
        self::assertSame(
            ['websiteURL' => self::URL, 'websiteKey' => 'k', 'pageAction' => 'login', 'minScore' => 0.7],
            (new Task\RecaptchaV3(self::URL, 'k', 'login', minScore: 0.7))->toParams(),
        );
        self::assertSame(
            '{"websiteURL":"https://example.com/login","websiteKey":"k","enterprisePayload":{}}',
            json_encode((new Task\Hcaptcha(self::URL, 'k', enterprisePayload: []))->toParams(), JSON_UNESCAPED_SLASHES),
        );
        self::assertSame(['body' => base64_encode("\x89PNG")], Task\ImageToText::fromBytes("\x89PNG")->toParams());
    }
}
