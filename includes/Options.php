<?php

declare(strict_types=1);

namespace EstroLogin;

if (!defined('ABSPATH')) {
    exit;
}

final class Options
{
    public const LAYOUTS = ['centered', 'split', 'minimal'];
    public const RADII = [0, 8, 16];

    /**
     * Return default plugin options.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        $base = [
            'layout'                 => 'centered',
            'logo_id'                => 0,
            'logo_height'            => 64,
            'bg_color'               => '#f1f5f9',
            'bg_color_end'           => '',
            'bg_image_id'            => 0,
            'bg_overlay'             => 45,
            'card_bg_color'          => '#ffffff',
            'primary_color'          => '#0f172a',
            'card_radius'            => 8,
            'welcome_text'           => '',
            'footer_text'            => '',
            'hide_language_switcher' => true,
            'hide_back_to_blog'      => false,
            'generic_login_errors'   => true,
            'custom_css'             => '',
        ];

        $filtered = apply_filters('estro_login_defaults', $base);

        return is_array($filtered) ? array_merge($base, $filtered) : $base;
    }

    /**
     * Retrieve sanitized plugin options merged with defaults.
     *
     * @return array<string, mixed>
     */
    public static function get(): array
    {
        $saved = get_option(ESTRO_LOGIN_OPTION, null);
        $options = (is_array($saved) && $saved !== []) ? self::sanitize($saved) : self::defaults();
        $filtered = apply_filters('estro_login_options', $options);

        if (is_array($filtered) && $filtered !== $options) {
            return self::sanitize($filtered);
        }

        return $options;
    }

    /**
     * Sanitize and normalize plugin options.
     *
     * @return array<string, mixed>
     */
    public static function sanitize(mixed $input): array
    {
        $defaults = self::defaults();

        if (!is_array($input)) {
            return $defaults;
        }

        $layout = self::sanitizeEnum($input['layout'] ?? null, self::LAYOUTS, (string) $defaults['layout']);

        $cardRadius = isset($input['card_radius']) && is_scalar($input['card_radius'])
            ? absint($input['card_radius'])
            : (int) $defaults['card_radius'];
        if (!in_array($cardRadius, self::RADII, true)) {
            $cardRadius = (int) $defaults['card_radius'];
        }

        $bgColorEndRaw = trim(self::scalarString($input['bg_color_end'] ?? null));
        $bgColorEnd = $bgColorEndRaw === '' ? '' : Styles::normalizeHex($bgColorEndRaw, '');

        return [
            'layout'                 => $layout,
            'logo_id'                => is_scalar($input['logo_id'] ?? null) ? absint($input['logo_id']) : 0,
            'logo_height'            => self::clampInt($input['logo_height'] ?? null, 24, 160, (int) $defaults['logo_height']),
            'bg_color'               => Styles::normalizeHex(self::scalarString($input['bg_color'] ?? null), (string) $defaults['bg_color']),
            'bg_color_end'           => $bgColorEnd,
            'bg_image_id'            => is_scalar($input['bg_image_id'] ?? null) ? absint($input['bg_image_id']) : 0,
            'bg_overlay'             => self::clampInt($input['bg_overlay'] ?? null, 0, 90, (int) $defaults['bg_overlay']),
            'card_bg_color'          => Styles::normalizeHex(self::scalarString($input['card_bg_color'] ?? null), (string) $defaults['card_bg_color']),
            'primary_color'          => Styles::normalizeHex(self::scalarString($input['primary_color'] ?? null), (string) $defaults['primary_color']),
            'card_radius'            => $cardRadius,
            'welcome_text'           => self::sanitizeText($input['welcome_text'] ?? null, 160),
            'footer_text'            => self::sanitizeText($input['footer_text'] ?? null, 160),
            'hide_language_switcher' => self::sanitizeBool($input, 'hide_language_switcher', (bool) $defaults['hide_language_switcher']),
            'hide_back_to_blog'      => self::sanitizeBool($input, 'hide_back_to_blog', (bool) $defaults['hide_back_to_blog']),
            'generic_login_errors'   => self::sanitizeBool($input, 'generic_login_errors', (bool) $defaults['generic_login_errors']),
            'custom_css'             => Styles::sanitizeCss(self::scalarString($input['custom_css'] ?? null)),
        ];
    }

    public static function sanitizeCss(string $css): string
    {
        return Styles::sanitizeCss($css);
    }

    public static function contrastColor(string $hexColor, string $light = '#ffffff', string $dark = '#0f172a'): string
    {
        return Styles::contrastColor($hexColor, $light, $dark);
    }

    /**
     * @param array<mixed, mixed> $input
     */
    private static function sanitizeBool(array $input, string $key, bool $default): bool
    {
        return array_key_exists($key, $input) ? !empty($input[$key]) : $default;
    }

    private static function sanitizeText(mixed $value, int $maxLen): string
    {
        return mb_substr(sanitize_text_field(self::scalarString($value)), 0, $maxLen);
    }

    /**
     * @param array<int, string> $allowed
     */
    private static function sanitizeEnum(mixed $value, array $allowed, string $fallback): string
    {
        $candidate = self::scalarString($value, $fallback);

        return in_array($candidate, $allowed, true) ? $candidate : $fallback;
    }

    private static function clampInt(mixed $value, int $min, int $max, int $fallback): int
    {
        if (!is_scalar($value)) {
            return $fallback;
        }

        $str = trim((string) $value);
        if ($str === '' || !is_numeric($str)) {
            return $fallback;
        }

        return max($min, min($max, (int) $str));
    }

    private static function scalarString(mixed $value, string $fallback = ''): string
    {
        return is_scalar($value) ? (string) $value : $fallback;
    }
}
