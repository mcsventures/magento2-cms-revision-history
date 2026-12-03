<?php
declare(strict_types=1);

namespace Mconnect\CmsRevisionHistory\Plugin;

use Magento\Cms\Model\ResourceModel\Block as BlockResource;
use Magento\Framework\Model\AbstractModel;
use Mconnect\CmsRevisionHistory\Model\Snapshot;

/**
 * Plugin on Magento\Cms\Model\ResourceModel\Block::save() and ::delete()
 * (public methods in Magento_Cms Model/ResourceModel/Block.php, 2.4.8 and 2.4.9).
 */
class BlockResourcePlugin extends AbstractResourcePlugin
{
    protected function getEntityType(): string
    {
        return Snapshot::TYPE_BLOCK;
    }

    /**
     * @param BlockResource $subject
     * @param callable $proceed
     * @param AbstractModel $object
     * @return BlockResource
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function aroundSave(BlockResource $subject, callable $proceed, AbstractModel $object)
    {
        return $this->wrapSave($proceed, $object);
    }

    /**
     * @param BlockResource $subject
     * @param AbstractModel $object
     * @return null
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function beforeDelete(BlockResource $subject, AbstractModel $object)
    {
        $this->recordDelete($object);
        return null;
    }
}
