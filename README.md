# Plandalf for Sylius

Place a Buy button, Checkout on the page or Deadline timer in a Sylius storefront. Manage elements separately for each channel. Purchases through Plandalf leave Sylius carts, checkout, orders and prices unchanged.

Sellers need a [Plandalf account](https://plandalf.com). Checkouts are [Free for your first $2k in sales](https://plandalf.com/pricing). The plugin is free under the [MIT licence](LICENSE).

## Install v1.0.0

Use [Sylius 2.2 LTS or 2.3](https://docs.sylius.com/public/open-source/release-cycle) with the PHP and Symfony versions required by your installed Sylius patch. The plugin uses the default Doctrine connection and the Sylius admin and shop bundles.

From the shop root, install the [v1.0.0 release](https://github.com/plandalf/plandalf-sylius/releases/tag/v1.0.0) through Composer.

```sh
composer config repositories.plandalf vcs https://github.com/plandalf/plandalf-sylius.git
composer require plandalf/sylius-plandalf-plugin:^1.0
```

For an installation from the [tagged source ZIP](https://github.com/plandalf/plandalf-sylius/archive/refs/tags/v1.0.0.zip), unpack it outside the public directory at `packages/plandalf-sylius-1.0.0`. Use these commands instead.

```sh
composer config repositories.plandalf '{"type":"path","url":"packages/plandalf-sylius-1.0.0","options":{"versions":{"plandalf/sylius-plandalf-plugin":"1.0.0"}}}'
composer require plandalf/sylius-plandalf-plugin:1.0.0
```

Ensure this entry appears once inside the array in `config/bundles.php`.

```php
Plandalf\SyliusPlugin\PlandalfPlugin::class => ['all' => true],
```

Create `config/routes/plandalf.yaml`.

```yaml
plandalf: { resource: "@PlandalfPlugin/config/routes.yaml" }
```

Review pending migrations, then run these commands in the shop's environment.

```sh
php bin/console cache:clear
php bin/console doctrine:migrations:migrate
```

## Configure a channel

In the admin, choose **Configuration → Plandalf**, then select a channel. Enter a subdomain of plandalf.dev without a protocol, port or path. The default is `admin.plandalf.dev`. Deadline timers need your shop's own Plandalf host. Choose **Live** (default) or **Test** and save.

**Add your site's address in Plandalf under Settings > Advanced > Test domains and connect a Stripe test account. Without both the checkout is live even when you choose Test.** Check for the yellow [Test mode](https://plandalf.com/docs/get-started/test-mode) strip before entering any test card.

## Add an element

Under **Elements**, choose the type first.

- **Buy button**. Enter a Checkout slug or link and button text. Choose a mode, opening style and alignment. Choose a size, and enter a Deadline timer slug to charge its current price.
- **Checkout on the page**. Enter a Checkout slug or link and choose a mode. For both Checkout types the last link path segment supplies the slug.
- **Deadline timer**. Enter a Deadline timer slug and choose In the page, Floating bar or Strip at the top of the page.

Choose **Home page**, **Product page** or **Above the footer**. On product pages, buttons and Deadline timers go under Add to cart, and a Checkout goes below the product details. Leave Product code blank for every product or enter the exact code for one product. For a custom position choose **Twig template**, save and copy the displayed include into your template before the JavaScript hook. Keep `ignore missing` so the page can render after removal. Automatic positions use [Twig hooks](https://stack.sylius.com/twig-hooks) and require no template edits.

Save, then check the signed-out page. Changes appear on the next uncached request. If needed, purge page or proxy caches and run `php bin/console cache:clear`. Choose **Edit** and clear **Enabled** to switch an element off. **Delete** asks for confirmation. Before launch, review all mode overrides and check the item and amount.

## Browser requests

The shopper's browser loads one async script from `https://<host>/js/plandalf-sdk.js` on pages containing a rendered element. **Load on every page** includes it across the storefront and defaults to off. The script contacts Plandalf to display Checkouts and Deadline timers. The plugin makes no server requests to Plandalf and requires no API key. For shops with a content security policy, review the [required sources](https://plandalf.com/docs/help/troubleshooting#csp).

## Remove

Back up the database. The following command deletes all Plandalf settings and elements across channels. Run it while the plugin is installed.

```sh
php bin/console doctrine:migrations:execute 'PlandalfMigrations\Version20261223000000' --down
```

Remove the route file, bundle entry and any optional includes. Run `php bin/console cache:clear`, then `composer remove plandalf/sylius-plandalf-plugin`. Purge external caches.

## Tests

With the plugin installed by path in Sylius Standard including development dependencies, run `SYLIUS_VENDOR=/absolute/path/to/shop/vendor ./test.sh`. The isolated storage test needs PDO SQLite.
