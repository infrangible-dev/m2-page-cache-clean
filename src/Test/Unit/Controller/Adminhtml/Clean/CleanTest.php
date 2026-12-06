<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\PageCacheClean\Test\Unit\Controller\Adminhtml\Clean;

use FeWeDev\Base\Variables;
use Infrangible\PageCacheClean\Controller\Adminhtml\Clean\Category;
use Infrangible\PageCacheClean\Controller\Adminhtml\Clean\Product;
use Infrangible\PageCacheClean\Helper\Data;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Backend\Model\View\Result\RedirectFactory;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Message\ManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Tests the actions behind the buttons "Clean Page Cache".
 */
class CleanTest extends TestCase
{
    /** @var ManagerInterface&MockObject */
    private ManagerInterface $messageManager;

    /** @var Redirect&MockObject */
    private Redirect $redirect;

    /**
     * Creates the message manager and the redirect, which record their calls.
     *
     * @return void
     */
    protected function setUp(): void
    {
        $this->messageManager = $this->createMock(ManagerInterface::class);
        $this->redirect = $this->createMock(Redirect::class);
    }

    /**
     * Returns the context of an action for a request with the given parameters.
     *
     * @param array<string, string> $params
     *
     * @return Context
     */
    private function createContext(array $params): Context
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(
            fn(string $name, mixed $default = null): mixed => $params[$name] ?? $default
        );

        $redirectFactory = $this->createStub(RedirectFactory::class);
        $redirectFactory->method('create')->willReturn($this->redirect);

        $context = $this->createStub(Context::class);
        $context->method('getRequest')->willReturn($request);
        $context->method('getMessageManager')->willReturn($this->messageManager);
        $context->method('getResultRedirectFactory')->willReturn($redirectFactory);

        return $context;
    }

    public function testCleansTheProductAndReturnsToItsForm(): void
    {
        $helper = $this->createMock(Data::class);
        $helper->expects($this->once())->method('cleanPageCache')->with('catalog_product', [7], 2);

        $this->messageManager->expects($this->once())->method('addSuccessMessage');
        $this->redirect->expects($this->once())->method('setPath')
            ->with('catalog/product/edit', ['id' => 7, 'set' => 4, 'store' => 2])
            ->willReturnSelf();

        $controller = new Product(
            $this->createContext(['id' => '7', 'set' => '4', 'store' => '2']),
            $helper,
            new Variables()
        );

        $this->assertSame($this->redirect, $controller->execute());
    }

    public function testShowsTheFailureAndReturnsToTheCategory(): void
    {
        $helper = $this->createStub(Data::class);
        $helper->method('cleanPageCache')->willThrowException(new RuntimeException('Varnish is not reachable'));

        $this->messageManager->expects($this->once())->method('addErrorMessage')
            ->with('The page cache could not be cleaned: Varnish is not reachable');
        $this->redirect->expects($this->once())->method('setPath')
            ->with('catalog/category/edit', ['id' => 3])
            ->willReturnSelf();

        (new Category($this->createContext(['id' => '3']), $helper, new Variables()))->execute();
    }
}
