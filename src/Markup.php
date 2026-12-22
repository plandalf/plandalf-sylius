<?php

declare(strict_types=1);

namespace Plandalf\SyliusPlugin;

final class Markup
{
    public const HOST = 'admin.plandalf.dev';

    private const SIZES = ['compact', 'standard', 'wide', 'fullscreen'];

    public const HOST_ERROR = 'Enter a valid Plandalf host such as admin.plandalf.dev, without a protocol, port or path.';

    public static function validHost(mixed $host): bool
    {
        return is_string($host) && strlen($host) <= 253 &&
            preg_match('/\A(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+plandalf\.dev\z/i', $host) === 1;
    }

    public static function slug(mixed $value): string
    {
        $value = is_string($value) ? trim($value) : '';
        if (filter_var($value, \FILTER_VALIDATE_URL) && preg_match('~^https?://~i', $value)) {
            $path = rtrim((string) parse_url($value, \PHP_URL_PATH), '/');
            $value = substr($path, strrpos($path, '/') + 1);
        }

        return preg_match('/\A[a-zA-Z0-9_-]+\z/', $value) ? $value : '';
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
    }

    /** @param array<string,string|bool> $params */
    public static function render(string $type, array $params, string $defaultMode, bool $wide = true): string
    {
        $params = array_filter($params, 'is_string');
        $slug = self::slug($params['slug'] ?? '');
        if ($slug === '') {
            return '';
        }

        $mode = $params['mode'] ?? '';
        if (!in_array($mode, ['live', 'test'], true)) {
            $mode = $defaultMode === 'test' ? 'test' : 'live';
        }

        $frame = $params[$type === 'timer' ? 'show' : 'frame'] ?? '';
        if (!in_array($type, ['button', 'checkout', 'timer'], true)) {
            return '';
        }
        $attrs = match ($type) {
            'button' => [
                'present' => $slug, 'mode' => $mode,
                'frame' => in_array($frame, ['modal', 'slideout', 'bottom', 'fullscreen'], true) ? $frame : 'modal',
                'size' => in_array($params['size'] ?? '', self::SIZES, true) ? $params['size'] : '',
                'apply-promo' => self::slug($params['timer'] ?? ''),
            ],
            'checkout' => ['mount' => $slug, 'mode' => $mode],
            'timer' => [
                'promo' => $slug,
                'frame' => in_array($frame, ['inline', 'bar', 'banner'], true) ? $frame : 'inline',
            ],
        };

        $html = '';
        foreach ($attrs as $key => $value) {
            if ($value !== '') {
                $html .= ' data-plandalf-' . $key . '="' . self::escape($value) . '"';
            }
        }

        // Sylius redraws the price area when a buyer picks a variant. data-live-ignore keeps our part as it is.
        $box = $wide ? 'class="container my-3' : 'data-live-ignore class="my-3';
        if ($type === 'button') {
            $align = $params['align'] ?? '';
            $align = in_array($align, ['start', 'center', 'end'], true) ? $align : 'start';

            return '<div ' . $box . ' text-' . $align . '"><button type="button" class="btn btn-primary"' . $html . '>' . self::escape($params['label'] ?? 'Buy now') . '</button></div>';
        }

        $div = '<div' . ($type === 'checkout' ? ' style="isolation: isolate"' : '') . $html . '></div>';

        return $type === 'timer' && $frame !== 'inline' ? $div : '<div ' . $box . '">' . $div . '</div>';
    }
}
