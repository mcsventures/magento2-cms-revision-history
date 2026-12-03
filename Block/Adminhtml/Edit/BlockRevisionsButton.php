<?php
declare(strict_types=1);

namespace Mconnect\CmsRevisionHistory\Block\Adminhtml\Edit;

use Mconnect\CmsRevisionHistory\Model\Snapshot;

class BlockRevisionsButton extends RevisionsButton
{
    protected function getEntityType(): string
    {
        return Snapshot::TYPE_BLOCK;
    }

    protected function getIdParam(): string
    {
        return 'block_id';
    }
}
