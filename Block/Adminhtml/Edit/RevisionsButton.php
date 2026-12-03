<?php
declare(strict_types=1);

namespace Mconnect\CmsRevisionHistory\Block\Adminhtml\Edit;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;
use Mconnect\CmsRevisionHistory\Model\Config;

/**
 * "Revision History" button on the CMS page and block edit forms (cms_page_form / cms_block_form).
 * Subclasses set the entity type and the request parameter that holds the ID.
 */
abstract class RevisionsButton implements ButtonProviderInterface
{
    /** @var RequestInterface */
    private $request;

    /** @var UrlInterface */
    private $urlBuilder;

    /** @var AuthorizationInterface */
    private $authorization;

    /** @var Config */
    private $config;

    public function __construct(
        RequestInterface $request,
        UrlInterface $urlBuilder,
        AuthorizationInterface $authorization,
        Config $config
    ) {
        $this->request = $request;
        $this->urlBuilder = $urlBuilder;
        $this->authorization = $authorization;
        $this->config = $config;
    }

    abstract protected function getEntityType(): string;

    abstract protected function getIdParam(): string;

    /**
     * @return array<string, mixed>
     */
    public function getButtonData()
    {
        $id = (int)$this->request->getParam($this->getIdParam());
        if ($id <= 0
            || !$this->config->isTracked($this->getEntityType())
            || !$this->authorization->isAllowed('Mconnect_CmsRevisionHistory::revisions')
        ) {
            return [];
        }
        $url = $this->urlBuilder->getUrl(
            'mconnect_cmsrev/revision/index',
            ['type' => $this->getEntityType(), 'entity_id' => $id]
        );
        return [
            'label' => __('Revision History'),
            'on_click' => sprintf("location.href = '%s';", $url),
            'class' => 'mconnect-revisions',
            'sort_order' => 25,
        ];
    }
}
