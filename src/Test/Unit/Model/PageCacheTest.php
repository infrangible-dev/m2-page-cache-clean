<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\PageCacheClean\Test\Unit\Model;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Stores;
use Infrangible\PageCacheClean\Model\PageCache;
use InvalidArgumentException;
use Magento\Framework\Event\ManagerInterface;
use Magento\Store\Model\Store;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Tests collecting the entities whose cached pages are cleaned.
 */
class PageCacheTest extends TestCase
{
    /**
     * Returns the collector for a shop with the stores 1 and 2 and the given event manager.
     *
     * @param ManagerInterface|null $eventManager
     *
     * @return PageCache
     */
    private function createPageCache(?ManagerInterface $eventManager = null): PageCache
    {
        $stores = [];

        foreach (['1', '2'] as $storeId) {
            $store = $this->createStub(Store::class);
            $store->method('getId')->willReturn($storeId);
            $stores[] = $store;
        }

        $storeHelper = $this->createStub(Stores::class);
        $storeHelper->method('getStores')->willReturn($stores);

        return new PageCache(
            new Variables(),
            $storeHelper,
            $this->createStub(LoggerInterface::class),
            $eventManager ?? $this->createStub(ManagerInterface::class)
        );
    }

    public function testCollectsEachEntityOncePerStore(): void
    {
        $pageCache = $this->createPageCache();

        $pageCache->addCacheEvent('catalog_product', 7, 2);
        $pageCache->addCacheEvent('catalog_product', 7, 2);
        $pageCache->addCacheEvent('catalog_product', 8, 0);

        $this->assertSame(['catalog_product' => [2 => [7, 8], 1 => [8]]], $pageCache->getCacheEvents());
    }

    public function testRejectsEntitiesWithoutType(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->createPageCache()->addCacheEvent('', 7, 1);
    }

    public function testDispatchesAnEventPerEntityTypeAndStore(): void
    {
        $events = [];

        $eventManager = $this->createMock(ManagerInterface::class);
        $eventManager->expects($this->exactly(2))->method('dispatch')->willReturnCallback(
            function (string $eventName, array $data) use (&$events): void {
                $events[] = [$eventName, $data];
            }
        );

        $pageCache = $this->createPageCache($eventManager);
        $pageCache->setTest();
        $pageCache->addCacheEvent('catalog_product', 7, 1);
        $pageCache->addCacheEvent('catalog_category', 3, 2);
        $pageCache->clean();

        $this->assertSame(
            [
                [
                    'page_cache_clean',
                    ['entity_type' => 'catalog_product', 'store_id' => 1, 'entity_ids' => [7], 'test' => true]
                ],
                [
                    'page_cache_clean',
                    ['entity_type' => 'catalog_category', 'store_id' => 2, 'entity_ids' => [3], 'test' => true]
                ]
            ],
            $events
        );
    }
}
