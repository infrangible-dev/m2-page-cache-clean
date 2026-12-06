<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\PageCacheClean\Plugin\Catalog\Block\Category;

use FeWeDev\Base\Variables;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\Product;

/**
 * Marks the cached category page with tags of the category in the store, so that it can be cleaned per store.
 */
class View
{
    /**
     * @param Variables $variables
     */
    public function __construct(protected Variables $variables)
    {
    }

    /**
     * Adds the tags of the category and its product list in the store.
     *
     * @param \Magento\Catalog\Block\Category\View $subject
     * @param string[] $result
     *
     * @return string[]
     */
    public function afterGetIdentities(\Magento\Catalog\Block\Category\View $subject, array $result): array
    {
        $category = $subject->getCurrentCategory();

        if (! $category instanceof Category) {
            return $result;
        }

        $categoryId = $this->variables->intValue($category->getId());
        $storeId = $this->variables->intValue($category->getStoreId());

        if ($categoryId > 0) {
            $result[] = sprintf('%s_%d_%d', Category::CACHE_TAG, $categoryId, $storeId);
            $result[] = sprintf('%s_%d_%d', Product::CACHE_PRODUCT_CATEGORY_TAG, $categoryId, $storeId);
        }

        return $result;
    }
}
