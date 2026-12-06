<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\PageCacheClean\Test\Unit\Helper;

use Exception;
use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Category;
use Infrangible\Core\Helper\Database;
use Infrangible\PageCacheClean\Helper\Data;
use Magento\CacheInvalidate\Model\PurgeCache;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\PageCache\Model\Cache\Type;
use Magento\PageCache\Model\Config;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Tests cleaning the cached pages of products and categories.
 */
class DataTest extends TestCase
{
    /** @var Type&MockObject */
    private Type $fullPageCache;

    /** @var PurgeCache&MockObject */
    private PurgeCache $purgeCache;

    /**
     * Creates the caches, which record their calls.
     *
     * @return void
     */
    protected function setUp(): void
    {
        $this->fullPageCache = $this->createMock(Type::class);
        $this->purgeCache = $this->createMock(PurgeCache::class);
    }

    /**
     * Returns the helper for a page cache of the given type, in which product 7 is in the categories 3 and 4 below the
     * root categories 1 and 2.
     *
     * @param int $type
     * @param bool $isEnabled
     *
     * @return Data
     */
    private function createHelper(int $type, bool $isEnabled = true): Data
    {
        $config = $this->createStub(Config::class);
        $config->method('getType')->willReturn((string)$type);
        $config->method('isEnabled')->willReturn($isEnabled);

        $categoryHelper = $this->createStub(Category::class);
        $categoryHelper->method('getEntityIds')->willReturn(['3', '4']);
        $categoryHelper->method('getPathEntityIds')->willReturnCallback(
            fn(AdapterInterface $dbAdapter, array $categoryIds): array => array_intersect_key(
                [3 => ['1', '2'], 4 => ['1', '2', '3']],
                array_flip($categoryIds)
            )
        );

        $databaseHelper = $this->createStub(Database::class);
        $databaseHelper->method('getDefaultConnection')->willReturn($this->createStub(AdapterInterface::class));

        return new Data(
            new Variables(),
            $this->createStub(LoggerInterface::class),
            $config,
            $categoryHelper,
            $databaseHelper,
            $this->purgeCache,
            $this->fullPageCache
        );
    }

    public function testReturnsTheTagsOfMagentoOrOfTheStore(): void
    {
        $this->fullPageCache->expects($this->never())->method('clean');
        $this->purgeCache->expects($this->never())->method('sendPurgeRequest');

        $helper = $this->createHelper(Config::BUILT_IN);

        $this->assertSame(['cat_p_7', 'cat_p_8'], $helper->getTags(['cat_p'], [7, 8], 0));
        $this->assertSame(['cat_c_3_2', 'cat_c_p_3_2'], $helper->getTags(['cat_c', 'cat_c_p'], [3, 3], 2));
    }

    /**
     * @return void
     * @throws Exception
     */
    public function testCleansProductsAndTheirCategoriesInTheBuiltInCache(): void
    {
        $cleanedTags = [];

        $this->fullPageCache->expects($this->exactly(2))->method('clean')->willReturnCallback(
            function (string $mode, array $tags) use (&$cleanedTags): bool {
                $this->assertSame('matchingAnyTag', $mode);
                $cleanedTags[] = $tags;

                return true;
            }
        );
        $this->purgeCache->expects($this->never())->method('sendPurgeRequest');

        $this->createHelper(Config::BUILT_IN)->cleanPageCache('catalog_product', ['7', 7], 1);

        $this->assertSame(
            [
                ['cat_p_7_1'],
                [
                    'cat_c_3_1', 'cat_c_p_3_1', 'cat_c_4_1', 'cat_c_p_4_1',
                    'cat_c_1_1', 'cat_c_p_1_1', 'cat_c_2_1', 'cat_c_p_2_1'
                ]
            ],
            $cleanedTags
        );
    }

    /**
     * @return void
     * @throws Exception
     */
    public function testPurgesCategoriesInVarnishWithAPatternPerTag(): void
    {
        $this->fullPageCache->expects($this->never())->method('clean');
        $this->purgeCache->expects($this->once())->method('sendPurgeRequest')->with(
            [
                '((^|,)cat_c_3(,|$))', '((^|,)cat_c_p_3(,|$))',
                '((^|,)cat_c_1(,|$))', '((^|,)cat_c_p_1(,|$))',
                '((^|,)cat_c_2(,|$))', '((^|,)cat_c_p_2(,|$))'
            ]
        )->willReturn(true);

        $this->createHelper(Config::VARNISH)->cleanPageCache('catalog_category', [3], 0);
    }

    /**
     * @return void
     * @throws Exception
     */
    public function testCleansNothingInTestsOrWithoutPageCache(): void
    {
        $this->fullPageCache->expects($this->never())->method('clean');
        $this->purgeCache->expects($this->never())->method('sendPurgeRequest');

        $this->createHelper(Config::BUILT_IN)->cleanPageCache('catalog_product', [7], 1, true);
        $this->createHelper(Config::VARNISH, false)->cleanPageCache('catalog_category', [3], 0);
    }
}
