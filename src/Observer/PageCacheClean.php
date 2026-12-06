<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\PageCacheClean\Observer;

use Exception;
use FeWeDev\Base\Variables;
use Infrangible\PageCacheClean\Helper\Data;
use Infrangible\PageCacheClean\Model\PageCache;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Cleans the cached pages of the entities of the event "page_cache_clean".
 */
class PageCacheClean implements ObserverInterface
{
    /**
     * @param Variables $variables
     * @param Data $pageCacheCleanHelper
     */
    public function __construct(protected Variables $variables, protected Data $pageCacheCleanHelper)
    {
    }

    /**
     * Cleans the cached pages of the entities of the event.
     *
     * @param Observer $observer
     *
     * @return void
     * @throws Exception
     */
    public function execute(Observer $observer): void
    {
        $event = $observer->getEvent();

        $entityType = $event->getData(PageCache::EVENT_ENTITY_TYPE);
        $entityIds = $event->getData(PageCache::EVENT_ENTITY_IDS);

        if (! is_string($entityType) || $entityType === '' || ! is_array($entityIds) || count($entityIds) === 0) {
            return;
        }

        $this->pageCacheCleanHelper->cleanPageCache(
            $entityType,
            $entityIds,
            $this->variables->intValue($event->getData(PageCache::EVENT_STORE_ID)),
            (bool)$event->getData(PageCache::EVENT_TEST)
        );
    }
}
