<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\PageCacheClean\Test\Unit\Block\Adminhtml;

use FeWeDev\Base\Variables;
use Infrangible\PageCacheClean\Block\Adminhtml\Category\Button as CategoryButton;
use Infrangible\PageCacheClean\Block\Adminhtml\Product\Button as ProductButton;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\UrlInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests the buttons "Clean Page Cache" in the forms of products and categories.
 */
class ButtonTest extends TestCase
{
    /**
     * Returns a request with the given parameters.
     *
     * @param array<string, string> $params
     *
     * @return RequestInterface
     */
    private function createRequest(array $params): RequestInterface
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(
            fn(string $name, mixed $default = null): mixed => $params[$name] ?? $default
        );

        return $request;
    }

    public function testLinksTheProductInTheStoreOfTheForm(): void
    {
        $urlBuilder = $this->createMock(UrlInterface::class);
        $urlBuilder->expects($this->once())->method('getUrl')
            ->with('infrangible_page_cache_clean/clean/product', ['id' => 7, 'set' => 4, 'store' => 2])
            ->willReturn('https://example.com/clean');

        $button = new ProductButton(
            $this->createRequest(['id' => '7', 'set' => '4', 'store' => '2']),
            $urlBuilder,
            new Variables()
        );

        $buttonData = $button->getButtonData();

        $this->assertSame('page_cache_clean', $buttonData['name']);
        $this->assertSame('https://example.com/clean', $buttonData['url']);
    }

    public function testLinksTheCategoryWithoutStoreForTheDefaultValues(): void
    {
        $urlBuilder = $this->createMock(UrlInterface::class);
        $urlBuilder->expects($this->once())->method('getUrl')
            ->with('infrangible_page_cache_clean/clean/category', ['id' => 3])
            ->willReturn('https://example.com/clean');

        (new CategoryButton($this->createRequest(['id' => '3']), $urlBuilder, new Variables()))->getButtonData();
    }

    public function testShowsNoButtonForNewEntities(): void
    {
        $urlBuilder = $this->createMock(UrlInterface::class);
        $urlBuilder->expects($this->never())->method('getUrl');

        $this->assertSame(
            [],
            (new ProductButton($this->createRequest([]), $urlBuilder, new Variables()))->getButtonData()
        );
    }
}
