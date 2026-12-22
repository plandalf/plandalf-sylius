<?php

declare(strict_types=1);

namespace Plandalf\SyliusPlugin;

use Sylius\Component\Channel\Context\ChannelContextInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class Shop extends AbstractExtension
{
    public function __construct(private readonly Store $store, private readonly ChannelContextInterface $context, private readonly RequestStack $requests)
    {
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('plandalf_place', $this->render(...), ['is_safe' => ['html']])];
    }

    public function render(string $place, ?string $target = null, ?bool $inline = null): string
    {
        $request = $this->requests->getMainRequest();
        if ($request === null) {
            return '';
        }
        $channel = $this->context->getChannel()->getId();
        if (!is_int($channel)) {
            return '';
        }
        $key = '_plandalf_' . $channel;
        $attrs = $request->attributes;
        if (!$attrs->has($key)) {
            $attrs->set($key, $this->store->read($channel));
        }
        /** @var array<string, array<string, string|bool>> $rows */
        $rows = $attrs->get($key);
        $settings = $rows['settings'] ?? [];
        $host = (string) ($settings['host'] ?? Markup::HOST);
        if (!Markup::validHost($host)) {
            return '';
        }
        if ($place === 'script') {
            if ($attrs->has('_plandalf_sent') || (!$attrs->has('_plandalf_used') && empty($settings['sitewide']))) {
                return '';
            }
            $attrs->set('_plandalf_sent', true);

            return '<script async src="https://' . htmlspecialchars($host, \ENT_QUOTES) . '/js/plandalf-sdk.js"></script>';
        }
        $html = '';
        foreach ($rows as $id => $row) {
            if (empty($row['enabled']) || $row['place'] !== $place) {
                continue;
            }
            if (($place === 'twig' && (string) $id !== $target) || ($place === 'product' && $row['product'] !== '' && $row['product'] !== $target)) {
                continue;
            }
            // On product pages, checkouts go below the details and everything else goes beside the price.
            if ($inline !== null && $inline !== ($row['kind'] === 'checkout')) {
                continue;
            }
            $html .= Markup::render((string) $row['kind'], $row, (string) ($settings['mode'] ?? 'live'), $inline !== false);
        }
        if ($html !== '') {
            $attrs->set('_plandalf_used', true);
        }

        return $html;
    }
}
