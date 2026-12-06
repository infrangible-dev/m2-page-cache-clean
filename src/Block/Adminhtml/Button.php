<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\PageCacheClean\Block\Adminhtml;

use FeWeDev\Base\Variables;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;

/**
 * Base of the buttons "Clean Page Cache" in the forms of products and categories, shown for saved entities.
 */
abstract class Button implements ButtonProviderInterface
{
    /**
     * @param RequestInterface $request
     * @param UrlInterface $urlBuilder
     * @param Variables $variables
     */
    public function __construct(
        protected RequestInterface $request,
        protected UrlInterface $urlBuilder,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the button, or an empty array for a new entity.
     *
     * @return array<string, mixed>
     */
    public function getButtonData(): array
    {
        $entityId = $this->getParam('id');

        if ($entityId === 0) {
            return [];
        }

        return [
            'name'       => 'page_cache_clean',
            'label'      => __('Clean Page Cache'),
            'class'      => 'action-secondary',
            'url'        => $this->urlBuilder->getUrl(
                $this->getRoutePath(),
                array_filter($this->getUrlParams($entityId))
            ),
            'sort_order' => 20
        ];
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
        return $this->variables->intValue($this->request->getParam($name, 0));
    }

    /**
     * Returns the path of the action that cleans the cache.
     *
     * @return string
     */
    abstract protected function getRoutePath(): string;

    /**
     * Returns the parameters of the action, of which empty ones are left out.
     *
     * @param int $entityId
     *
     * @return array<string, int>
     */
    abstract protected function getUrlParams(int $entityId): array;
}
