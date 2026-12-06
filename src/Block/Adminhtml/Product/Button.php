<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\PageCacheClean\Block\Adminhtml\Product;

/**
 * The button "Clean Page Cache" in the product form.
 */
class Button extends \Infrangible\PageCacheClean\Block\Adminhtml\Button
{
    /**
     * Returns the path of the action that cleans the cache of the product.
     *
     * @return string
     */
    protected function getRoutePath(): string
    {
        return 'infrangible_page_cache_clean/clean/product';
    }

    /**
     * Returns the product, its attribute set and the store of the form.
     *
     * @param int $entityId
     *
     * @return array<string, int>
     */
    protected function getUrlParams(int $entityId): array
    {
        return ['id' => $entityId, 'set' => $this->getParam('set'), 'store' => $this->getParam('store')];
    }
}
