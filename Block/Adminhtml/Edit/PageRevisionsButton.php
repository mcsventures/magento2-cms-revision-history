<?php
declare(strict_types=1);

namespace Mconnect\CmsRevisionHistory\Block\Adminhtml\Edit;

use Mconnect\CmsRevisionHistory\Model\Snapshot;

class PageRevisionsButton extends RevisionsButton
{
    protected function getEntityType(): string
    {
        return Snapshot::TYPE_PAGE;
    }

    protected function getIdParam(): string
    {
        return 'page_id';
    }
}
