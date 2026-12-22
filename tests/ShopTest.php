<?php

declare(strict_types=1);

use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use Plandalf\SyliusPlugin\Shop;
use Plandalf\SyliusPlugin\Store;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Channel\Model\ChannelInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

final class ShopTest extends TestCase
{
    public function testTemplatePlacementAndRemoval(): void
    {
        $db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $db->executeStatement('CREATE TABLE plandalf_element (channel_id INT, slot TEXT, payload TEXT)');
        $store = new Store($db);
        $store->save(1, 'example', ['place' => 'twig', 'enabled' => true, 'kind' => 'button', 'slug' => 'book']);
        $channel = $this->createStub(ChannelInterface::class);
        $channel->method('getId')->willReturn(1);
        $context = $this->createStub(ChannelContextInterface::class);
        $context->method('getChannel')->willReturn($channel);
        $requests = new RequestStack();
        $requests->push(new Request());
        $shop = new Shop($store, $context, $requests);
        $loader = new FilesystemLoader();
        $loader->addPath(dirname(__DIR__) . '/templates', 'PlandalfPlugin');
        $twig = new Environment($loader);
        $twig->addExtension($shop);
        $include = "{% include '@PlandalfPlugin/element.html.twig' ignore missing with {id:'example'} %}";
        self::assertSame('', $shop->render('home'));
        self::assertStringContainsString('data-plandalf-present="book"', $twig->createTemplate($include)->render());
        self::assertStringContainsString('admin.plandalf.dev/js/plandalf-sdk.js', $shop->render('script'));
        self::assertSame('', $shop->render('script'));

        $withoutPlugin = new Environment(new FilesystemLoader());
        self::assertSame('', $withoutPlugin->createTemplate($include)->render());
    }
}
