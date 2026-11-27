<?php

namespace App\Domain\Ai;

use InvalidArgumentException;

/** A decoded image data URL. Only raster types: SVG can carry scripts. */
final readonly class ImageData
{
    public const MAX_BYTES = 3 * 1024 * 1024;

    private const MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    private function __construct(public string $bytes, public string $mime) {}

    /** @throws InvalidArgumentException */
    public static function fromDataUrl(string $url): self
    {
        if (! preg_match('#^data:([a-z/+.-]+);base64,(.*)$#s', $url, $m) || ! in_array($m[1], self::MIMES, true)) {
            throw new InvalidArgumentException('Görsel JPEG, PNG ya da WebP olmalı.');
        }

        $bytes = base64_decode($m[2], true);
        if ($bytes === false || $bytes === '') {
            throw new InvalidArgumentException('Görsel okunamadı.');
        }
        if (strlen($bytes) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Görsel en fazla 3 MB olabilir.');
        }

        // The declared type is only a hint: the bytes must parse as an allowed raster image,
        // and the stored (and later served) MIME comes from the bytes themselves.
        $info = @getimagesizefromstring($bytes);
        if ($info === false || ! in_array($info['mime'], self::MIMES, true) || $info[0] < 1 || $info[1] < 1) {
            throw new InvalidArgumentException('Görsel JPEG, PNG ya da WebP olmalı.');
        }

        return new self($bytes, $info['mime']);
    }
}
