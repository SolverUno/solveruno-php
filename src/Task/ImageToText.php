<?php

declare(strict_types=1);

namespace SolverUno\Task;

/**
 * Text in an image.
 *
 * @see https://solver.uno/en/captcha/image-to-text
 */
final class ImageToText extends AbstractTask
{
    public const TYPE = 'image-to-text';

    public function __construct(
        public readonly string $body,
        public readonly ?bool $caseSensitive = null,
        public readonly ?int $minLength = null,
        public readonly ?int $maxLength = null,
        public readonly ?string $comment = null,
        public readonly ?string $callbackUrl = null,
    ) {
    }

    /**
     * Builds the task from raw image bytes (PNG, JPEG or GIF), Base64-encoding them.
     */
    public static function fromBytes(string $bytes): self
    {
        return new self(base64_encode($bytes));
    }

    protected function fields(): array
    {
        return [
            'body' => $this->body,
            'case' => $this->caseSensitive,
            'minLength' => $this->minLength,
            'maxLength' => $this->maxLength,
            'comment' => $this->comment,
            'callbackUrl' => $this->callbackUrl,
        ];
    }
}
