<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\PageCacheClean\Controller\Adminhtml;

use Exception;
use FeWeDev\Base\Variables;
use Infrangible\PageCacheClean\Helper\Data;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Action\HttpGetActionInterface;

/**
 * Base of the actions behind the buttons "Clean Page Cache": cleans the cached pages of the entity in the store of the
 * form, or in all stores for the default values, and returns to the form.
 */
abstract class Clean extends Action implements HttpGetActionInterface
{
    /**
     * @param Context $context
     * @param Data $pageCacheCleanHelper
     * @param Variables $variables
     */
    public function __construct(
        Context $context,
        protected Data $pageCacheCleanHelper,
        protected Variables $variables
    ) {
        parent::__construct($context);
    }

    /**
     * Cleans the cached pages of the entity and returns to its form.
     *
     * @return Redirect
     */
    public function execute(): Redirect
    {
        $entityId = $this->getParam('id');
        $storeId = $this->getParam('store');

        try {
            if ($entityId > 0) {
                $this->pageCacheCleanHelper->cleanPageCache($this->getEntityType(), [$entityId], $storeId);

                $this->messageManager->addSuccessMessage(__('The page cache was successfully cleaned')->render());
            }
        } catch (Exception $exception) {
            $this->messageManager->addErrorMessage(
                __('The page cache could not be cleaned: %1', $exception->getMessage())->render()
            );
        }

        /** @var Redirect $resultRedirect */
        $resultRedirect = $this->resultRedirectFactory->create();

        return $resultRedirect->setPath($this->getEditPath(), array_filter($this->getEditParams($entityId, $storeId)));
    }

    /**
     * Returns the value of a parameter of the request as integer, 0 if it is missing.
     *
     * @param string $name
     *
     * @return int
     */
    protected function getParam(string $name): int
    {
        return $this->variables->intValue($this->getRequest()->getParam($name, 0));
    }

    /**
     * Returns the entity type: "catalog_product" or "catalog_category".
     *
     * @return string
     */
    abstract protected function getEntityType(): string;

    /**
     * Returns the path of the form of the entity.
     *
     * @return string
     */
    abstract protected function getEditPath(): string;

    /**
     * Returns the parameters of the form of the entity, of which empty ones are left out.
     *
     * @param int $entityId
     * @param int $storeId
     *
     * @return array<string, int>
     */
    abstract protected function getEditParams(int $entityId, int $storeId): array;
}
