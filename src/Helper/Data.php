<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\PageCacheClean\Helper;

use Exception;
use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Category as CategoryHelper;
use Infrangible\Core\Helper\Database;
use Magento\CacheInvalidate\Model\PurgeCache;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\Product;
use Magento\Framework\Exception\LocalizedException;
use Magento\PageCache\Model\Cache\Type;
use Magento\PageCache\Model\Config;
use Psr\Log\LoggerInterface;

/**
 * Cleans the cached pages of products and categories, in Magento's built-in page cache or in Varnish.
 *
 * Products also clean the pages of their categories, categories those of the categories in their path. For a store,
 * only the pages that this module marks with the store (product and category pages) are cleaned; for the store ID 0,
 * all pages that show the products or categories.
 */
class Data
{
    /**
     * @param Variables $variables
     * @param LoggerInterface $logging
     * @param Config $config
     * @param CategoryHelper $categoryHelper
     * @param Database $databaseHelper
     * @param PurgeCache $purgeCache
     * @param Type $fullPageCache
     */
    public function __construct(
        protected Variables $variables,
        protected LoggerInterface $logging,
        protected Config $config,
        protected CategoryHelper $categoryHelper,
        protected Database $databaseHelper,
        protected PurgeCache $purgeCache,
        protected Type $fullPageCache
    ) {
    }

    /**
     * Cleans the cached pages of the products or categories in the store, or in all stores for the store ID 0.
     *
     * @param string $entityType "catalog_product" or "catalog_category"
     * @param array $entityIds
     * @param int $storeId
     * @param bool $isTest only logs the cleaning
     *
     * @phpstan-param array<int|string, int|string> $entityIds
     *
     * @return void
     * @throws LocalizedException
     * @throws Exception
     */
    public function cleanPageCache(string $entityType, array $entityIds, int $storeId, bool $isTest = false): void
    {
        $entityIds = $this->getUniqueIds($entityIds);

        $categoryIds = [];

        if ($entityType === Product::ENTITY) {
            $this->logging->debug(sprintf('Purging cache entries of %d articles', count($entityIds)));

            $this->cleanTags($this->getTags([Product::CACHE_TAG], $entityIds, $storeId), $isTest);

            $this->logging->info(sprintf('Purged cache entries of %d articles', count($entityIds)));

            $categoryIds = $this->getUniqueIds(
                $this->categoryHelper->getEntityIds($this->databaseHelper->getDefaultConnection(), $entityIds, false)
            );
        }

        if ($entityType === Category::ENTITY) {
            $categoryIds = $entityIds;
        }

        if (count($categoryIds) === 0) {
            return;
        }

        $pathCategoryIds = $this->categoryHelper->getPathEntityIds(
            $this->databaseHelper->getDefaultConnection(),
            $categoryIds
        );

        $categoryIds = $this->getUniqueIds(array_merge($categoryIds, ...array_values($pathCategoryIds)));

        $this->logging->debug(sprintf('Purging cache entries of %d categories', count($categoryIds)));

        $this->cleanTags(
            $this->getTags([Category::CACHE_TAG, Product::CACHE_PRODUCT_CATEGORY_TAG], $categoryIds, $storeId),
            $isTest
        );

        $this->logging->info(sprintf('Purged cache entries of %d categories', count($categoryIds)));
    }

    /**
     * Returns the given IDs as unique integers.
     *
     * @param array $ids
     *
     * @phpstan-param array<int|string, mixed> $ids
     *
     * @return list<int>
     */
    protected function getUniqueIds(array $ids): array
    {
        return array_values(array_unique(array_map($this->variables->intValue(...), array_values($ids))));
    }

    /**
     * Returns the cache tags of the entities: with the store if it is given, otherwise the tags that Magento uses.
     *
     * @param string[] $prefixes
     * @param int[] $entityIds
     * @param int $storeId
     *
     * @return list<string>
     */
    public function getTags(array $prefixes, array $entityIds, int $storeId): array
    {
        $tags = [];

        foreach ($entityIds as $entityId) {
            foreach ($prefixes as $prefix) {
                $tags[] = $storeId === 0 ?
                    sprintf('%s_%d', $prefix, $entityId) :
                    sprintf('%s_%d_%d', $prefix, $entityId, $storeId);
            }
        }

        return array_values(array_unique($tags));
    }

    /**
     * Cleans the pages with the tags in the page cache that the store uses.
     *
     * @param string[] $tags
     * @param bool $isTest
     *
     * @return void
     */
    protected function cleanTags(array $tags, bool $isTest): void
    {
        if ($isTest || count($tags) === 0 || ! $this->config->isEnabled()) {
            return;
        }

        $type = $this->variables->intValue($this->config->getType());

        if ($type === Config::BUILT_IN) {
            // Zend_Cache::CLEANING_MODE_MATCHING_ANY_TAG until Magento 2.4.8, CacheConstants since 2.4.9
            $this->fullPageCache->clean('matchingAnyTag', $tags);
        }

        if ($type === Config::VARNISH) {
            // Magento splits the patterns into several requests if they exceed the header size of Varnish
            $this->purgeCache->sendPurgeRequest(
                array_map(fn(string $tag): string => sprintf('((^|,)%s(,|$))', $tag), $tags)
            );
        }
    }
}
