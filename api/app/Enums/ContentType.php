<?php

namespace App\Enums;

enum ContentType: string
{
    case Instagram = 'instagram';
    case Blog = 'blog';
    case Email = 'email';
    case Banner = 'banner';
    case VideoScript = 'video_script';

    public function label(): string
    {
        return match ($this) {
            self::Instagram => 'Instagram',
            self::Blog => 'Blog',
            self::Email => 'E-posta',
            self::Banner => 'Banner',
            self::VideoScript => 'Video senaryosu',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
