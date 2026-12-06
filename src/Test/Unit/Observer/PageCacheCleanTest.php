<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\PageCacheClean\Test\Unit\Observer;

use Exception;
use FeWeDev\Base\Variables;
use Infrangible\PageCacheClean\Helper\Data;
use Infrangible\PageCacheClean\Observer\PageCacheClean;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\TestCase;

/**
 * Tests cleaning the cached pages of the entities of the event "page_cache_clean".
 */
class PageCacheCleanTest extends TestCase
{
    /**
     * Returns an observer of the event with the given data.
     *
     * @param array<string, mixed> $data
     *
     * @return Observer
     */
    private function createObserver(array $data): Observer
    {
        return new Observer(['event' => new Event($data)]);
    }

    /**
     * @return void
     * @throws Exception
     */
    public function testCleansTheEntitiesOfTheEvent(): void
    {
        $helper = $this->createMock(Data::class);
        $helper->expects($this->once())->method('cleanPageCache')->with('catalog_product', [7, 8], 2, true);

        (new PageCacheClean(new Variables(), $helper))->execute(
            $this->createObserver(
                ['entity_type' => 'catalog_product', 'entity_ids' => [7, 8], 'store_id' => '2', 'test' => true]
            )
        );
    }

    /**
     * @return void
     * @throws Exception
     */
    public function testIgnoresEventsWithoutEntities(): void
    {
        $helper = $this->createMock(Data::class);
        $helper->expects($this->never())->method('cleanPageCache');

        $observer = new PageCacheClean(new Variables(), $helper);
        $observer->execute($this->createObserver(['entity_type' => 'catalog_product', 'entity_ids' => []]));
        $observer->execute($this->createObserver(['entity_ids' => [7]]));
    }
}
