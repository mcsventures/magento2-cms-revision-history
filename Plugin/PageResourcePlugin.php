<?php
declare(strict_types=1);

namespace Mconnect\CmsRevisionHistory\Plugin;

use Magento\Cms\Model\ResourceModel\Page as PageResource;
use Magento\Framework\Model\AbstractModel;
use Mconnect\CmsRevisionHistory\Model\Snapshot;

/**
 * Plugin on Magento\Cms\Model\ResourceModel\Page::save() and ::delete()
 * (public methods in Magento_Cms Model/ResourceModel/Page.php, 2.4.8 and 2.4.9).
 */
class PageResourcePlugin extends AbstractResourcePlugin
{
    protected function getEntityType(): string
    {
        return Snapshot::TYPE_PAGE;
    }

    /**
     * @param PageResource $subject
     * @param callable $proceed
     * @param AbstractModel $object
     * @return PageResource
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function aroundSave(PageResource $subject, callable $proceed, AbstractModel $object)
    {
        return $this->wrapSave($proceed, $object);
    }

    /**
     * @param PageResource $subject
     * @param AbstractModel $object
     * @return null
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function beforeDelete(PageResource $subject, AbstractModel $object)
    {
        $this->recordDelete($object);
        return null;
    }
}
