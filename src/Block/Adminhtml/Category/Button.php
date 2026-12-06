<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\PageCacheClean\Block\Adminhtml\Category;

/**
 * The button "Clean Page Cache" in the category form.
 */
class Button extends \Infrangible\PageCacheClean\Block\Adminhtml\Button
{
    /**
     * Returns the path of the action that cleans the cache of the category.
     *
     * @return string
     */
    protected function getRoutePath(): string
    {
        return 'infrangible_page_cache_clean/clean/category';
    }

    /**
     * Returns the category and the store of the form.
     *
     * @param int $entityId
     *
     * @return array<string, int>
     */
    protected function getUrlParams(int $entityId): array
    {
        return ['id' => $entityId, 'store' => $this->getParam('store')];
    }
}
