<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\PageCacheClean\Controller\Adminhtml\Clean;

use Infrangible\PageCacheClean\Controller\Adminhtml\Clean;

/**
 * Cleans the cached pages of a category.
 */
class Category extends Clean
{
    /** @var string */
    public const ADMIN_RESOURCE = 'Magento_Catalog::categories';

    /**
     * Returns the entity type of categories.
     *
     * @return string
     */
    protected function getEntityType(): string
    {
        return \Magento\Catalog\Model\Category::ENTITY;
    }

    /**
     * Returns the path of the category form.
     *
     * @return string
     */
    protected function getEditPath(): string
    {
        return 'catalog/category/edit';
    }

    /**
     * Returns the category and the store of the form.
     *
     * @param int $entityId
     * @param int $storeId
     *
     * @return array<string, int>
     */
    protected function getEditParams(int $entityId, int $storeId): array
    {
        return ['id' => $entityId, 'store' => $storeId];
    }
}
