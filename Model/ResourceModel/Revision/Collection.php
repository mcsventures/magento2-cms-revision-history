<?php
declare(strict_types=1);

namespace Mconnect\CmsRevisionHistory\Model\ResourceModel\Revision;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Mconnect\CmsRevisionHistory\Model\ResourceModel\Revision as RevisionResource;
use Mconnect\CmsRevisionHistory\Model\Revision;

class Collection extends AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = 'revision_id';

    protected function _construct()
    {
        $this->_init(Revision::class, RevisionResource::class);
    }
}
