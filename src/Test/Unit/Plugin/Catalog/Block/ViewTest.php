<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\PageCacheClean\Test\Unit\Plugin\Catalog\Block;

use FeWeDev\Base\Variables;
use Infrangible\PageCacheClean\Plugin\Catalog\Block\Category\View as CategoryView;
use Infrangible\PageCacheClean\Plugin\Catalog\Block\Product\View as ProductView;
use Magento\Catalog\Block\Category\View as CategoryBlock;
use Magento\Catalog\Block\Product\View as ProductBlock;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\Product;
use PHPUnit\Framework\TestCase;

/**
 * Tests marking cached product and category pages with tags of the store.
 */
class ViewTest extends TestCase
{
    public function testAddsTheTagOfTheProductInTheStore(): void
    {
        $product = $this->createStub(Product::class);
        $product->method('getId')->willReturn('7');
        $product->method('getStoreId')->willReturn('2');

        $block = $this->createStub(ProductBlock::class);
        $block->method('getProduct')->willReturn($product);

        $this->assertSame(
            ['cat_p_7', 'cat_p_7_2'],
            (new ProductView(new Variables()))->afterGetIdentities($block, ['cat_p_7'])
        );
    }

    public function testAddsTheTagsOfTheCategoryInTheStore(): void
    {
        $category = $this->createStub(Category::class);
        $category->method('getId')->willReturn('3');
        $category->method('getStoreId')->willReturn(1);

        $block = $this->createStub(CategoryBlock::class);
        $block->method('getCurrentCategory')->willReturn($category);

        $this->assertSame(
            ['cat_c_3', 'cat_c_3_1', 'cat_c_p_3_1'],
            (new CategoryView(new Variables()))->afterGetIdentities($block, ['cat_c_3'])
        );
    }

    public function testAddsNothingWithoutCategory(): void
    {
        $block = $this->createStub(CategoryBlock::class);
        $block->method('getCurrentCategory')->willReturn(null);

        $this->assertSame(['store'], (new CategoryView(new Variables()))->afterGetIdentities($block, ['store']));
    }
}
