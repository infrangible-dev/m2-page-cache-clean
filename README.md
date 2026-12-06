# Infrangible Page Cache Clean

Adds a "Clean Page Cache" button to the product and category edit pages, so the cached pages of just this product or
category are refreshed. Import routines and other modules can clean the cached pages of the products and categories
they changed the same way.

## Behavior

- The button **Clean Page Cache** in the form of a saved product cleans the cached pages of the product and of the
  categories it is assigned to (with the categories above them).
- The button in the form of a saved category cleans the cached pages of the category and of the categories above it.
- In the form of a store view, only the cached product and category pages of this store view are cleaned. For the
  default values, all cached pages that show the product or the categories are cleaned. Because categories appear in
  the top menu, that is often most of the store.
- Works with Magento's built-in page cache and with Varnish; a disabled page cache is left alone. Many tags are sent
  to Varnish in several requests, so that the header size of Varnish is not exceeded.

To make cleaning per store view possible, the module marks product and category pages with their store view when they
are cached. Pages cached before the installation are only cleaned with the default values.

## Use in code

`Infrangible\PageCacheClean\Model\PageCache` collects the entities of, for example, an import and cleans them at
once:

```php
$pageCache->addCacheEvent(\Magento\Catalog\Model\Product::ENTITY, $productId, $storeId); // store 0: all stores
$pageCache->addCacheEvent(\Magento\Catalog\Model\Category::ENTITY, $categoryId, $storeId);
$pageCache->clean();
```

`clean()` dispatches the event `page_cache_clean` per entity type and store, with the data `entity_type`,
`store_id`, `entity_ids` and `test`; the module cleans the pages in its observer, and other modules can react to the
event too. With `setTest()`, nothing is cleaned. `Infrangible\PageCacheClean\Helper\Data::cleanPageCache()` cleans
directly.

## Permissions

The buttons need the permissions to edit products (`Magento_Catalog::products`) or categories
(`Magento_Catalog::categories`).

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer

## Installation

```bash
composer require infrangible/m2-page-cache-clean
bin/magento module:enable Infrangible_PageCacheClean
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile`.

## License

Infrangible Page Cache Clean is licensed under the MIT License - see the LICENSE file for details.
