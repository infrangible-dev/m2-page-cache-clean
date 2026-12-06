<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\PageCacheClean\Plugin\Catalog\Block\Product;

use FeWeDev\Base\Variables;
use Magento\Catalog\Model\Product;

/**
 * Marks the cached product page with a tag of the product in the store, so that it can be cleaned per store.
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
     * Adds the tag of the product in the store.
     *
     * @param \Magento\Catalog\Block\Product\View $subject
     * @param string[] $result
     *
     * @return string[]
     */
    public function afterGetIdentities(\Magento\Catalog\Block\Product\View $subject, array $result): array
    {
        $product = $subject->getProduct();
        $productId = $this->variables->intValue($product->getId());

        if ($productId > 0) {
            $result[] = sprintf(
                '%s_%d_%d',
                Product::CACHE_TAG,
                $productId,
                $this->variables->intValue($product->getStoreId())
            );
        }

        return $result;
    }
}
