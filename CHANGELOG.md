# Changelog

## 2.0.0

### Breaking changes

- Requires Magento 2.4.6 or newer and PHP 8.1 or newer. Older versions of Magento and PHP 7.1 to 8.0 are no longer
  supported; use version 1.x for these.
- Requires `infrangible/m2-foundation` 3.0.
- The methods have native parameter and return types; classes that extend them need the same types.
- The buttons implement `ButtonProviderInterface` directly instead of extending
  `Magento\Catalog\Block\Adminhtml\Product\Edit\Button\Generic`, and read the entity from the request instead of the
  deprecated registry. The actions extend `Magento\Backend\App\Action` instead of the product and category actions of
  Magento.
- `PageCache::addCacheEvent()` throws an `InvalidArgumentException` instead of an `Exception` without entity type.

### Fixed

- Varnish got all tags in one purge request, which fails when the header gets larger than Varnish allows, for example
  after an import of many products. The tags are now passed to Magento, which splits them into several requests.

### Changed

- The texts are translated into 24 locales.
- A failure while cleaning is shown as a message instead of an error page.
- The module is loaded after the modules it uses, and it requires them in composer.json.
- Checks with PHPStan level 9, the Magento coding standard and unit tests on every push.
