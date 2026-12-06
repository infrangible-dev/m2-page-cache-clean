<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\PageCacheClean\Model;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Stores;
use InvalidArgumentException;
use Magento\Framework\Event\ManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Collects products and categories whose cached pages have to be cleaned, for example during an import, and cleans
 * them at once. Other modules can react to the event "page_cache_clean", which is dispatched per entity type and store.
 */
class PageCache
{
    /** @var string */
    public const EVENT_ENTITY_IDS = 'entity_ids';

    /** @var string */
    public const EVENT_ENTITY_TYPE = 'entity_type';

    /** @var string */
    public const EVENT_STORE_ID = 'store_id';

    /** @var string */
    public const EVENT_TEST = 'test';

    /** @var bool */
    private bool $test = false;

    /** @var array<string, array<int, list<int>>> entity IDs by entity type and store ID */
    private array $cacheEvents = [];

    /**
     * @param Variables $variables
     * @param Stores $storeHelper
     * @param LoggerInterface $logging
     * @param ManagerInterface $eventManager
     */
    public function __construct(
        protected Variables $variables,
        protected Stores $storeHelper,
        protected LoggerInterface $logging,
        protected ManagerInterface $eventManager
    ) {
    }

    /**
     * Checks whether the cache is only reported, not cleaned.
     *
     * @return bool
     */
    public function isTest(): bool
    {
        return $this->test;
    }

    /**
     * Sets whether the cache is only reported, not cleaned.
     *
     * @param bool $test
     *
     * @return void
     */
    public function setTest(bool $test = true): void
    {
        $this->test = $test;
    }

    /**
     * Returns the collected entity IDs by entity type and store ID.
     *
     * @return array<string, array<int, list<int>>>
     */
    public function getCacheEvents(): array
    {
        return $this->cacheEvents;
    }

    /**
     * Collects an entity whose cached pages have to be cleaned, in all stores for the store ID 0.
     *
     * @param string $entityType "catalog_product" or "catalog_category"
     * @param int $entityId
     * @param int $storeId
     *
     * @return void
     * @throws InvalidArgumentException
     */
    public function addCacheEvent(string $entityType, int $entityId, int $storeId): void
    {
        if ($entityType === '') {
            throw new InvalidArgumentException('Trying to add cache event without any entity type');
        }

        if ($storeId === 0) {
            foreach ($this->storeHelper->getStores() as $store) {
                $this->addCacheEvent($entityType, $entityId, $this->variables->intValue($store->getId()));
            }

            return;
        }

        if (in_array($entityId, $this->cacheEvents[$entityType][$storeId] ?? [], true)) {
            return;
        }

        $this->cacheEvents[$entityType][$storeId][] = $entityId;

        $this->logging->debug(
            sprintf(
                'Entity of type: %s with id: %d in store with id: %d requires page cache change',
                $entityType,
                $entityId,
                $storeId
            )
        );
    }

    /**
     * Cleans the cached pages of all collected entities.
     *
     * @return void
     */
    public function clean(): void
    {
        foreach ($this->cacheEvents as $entityType => $storeEntityIds) {
            foreach ($storeEntityIds as $storeId => $entityIds) {
                $this->logging->debug(
                    sprintf(
                        'Processing cache cleaning for entity type: %s, store with id: %d and %d entity(ies)',
                        $entityType,
                        $storeId,
                        count($entityIds)
                    )
                );

                $this->eventManager->dispatch(
                    'page_cache_clean',
                    [
                        static::EVENT_ENTITY_TYPE => $entityType,
                        static::EVENT_STORE_ID    => $storeId,
                        static::EVENT_ENTITY_IDS  => $entityIds,
                        static::EVENT_TEST        => $this->isTest()
                    ]
                );
            }
        }
    }
}
