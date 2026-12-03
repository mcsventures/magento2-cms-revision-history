<?php
declare(strict_types=1);

namespace Mconnect\CmsRevisionHistory\Model;

use Magento\Framework\Model\AbstractModel;

class Revision extends AbstractModel
{
    public const ACTION_SAVE = 'save';
    public const ACTION_EARLIER = 'earlier';
    public const ACTION_RESTORE = 'restore';
    public const ACTION_DELETE = 'delete';

    protected function _construct()
    {
        $this->_init(ResourceModel\Revision::class);
    }
}
