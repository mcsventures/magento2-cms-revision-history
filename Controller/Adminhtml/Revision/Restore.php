<?php
declare(strict_types=1);

namespace Mconnect\CmsRevisionHistory\Controller\Adminhtml\Revision;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Mconnect\CmsRevisionHistory\Model\Config;
use Mconnect\CmsRevisionHistory\Model\ResourceModel\Revision as RevisionResource;
use Mconnect\CmsRevisionHistory\Model\Restorer;
use Mconnect\CmsRevisionHistory\Model\Revision;
use Mconnect\CmsRevisionHistory\Model\Snapshot;

/**
 * POST only. The form key is checked by core for every admin POST and again here.
 */
class Restore extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Mconnect_CmsRevisionHistory::restore';

    /** @var RevisionResource */
    private $revisionResource;

    /** @var Restorer */
    private $restorer;

    /** @var Config */
    private $config;

    public function __construct(
        Context $context,
        RevisionResource $revisionResource,
        Restorer $restorer,
        Config $config
    ) {
        parent::__construct($context);
        $this->revisionResource = $revisionResource;
        $this->restorer = $restorer;
        $this->config = $config;
    }

    public function execute(): ResultInterface
    {
        /** @var \Magento\Backend\Model\View\Result\Redirect $redirect */
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        $id = (int)$this->getRequest()->getParam('revision_id');

        if (!$this->_formKeyValidator->validate($this->getRequest())) {
            $this->messageManager->addErrorMessage(__('Invalid form key. Reload the page and try again.'));
            return $redirect->setPath('mconnect_cmsrev/revision/view', ['id' => $id]);
        }
        if ((string)$this->getRequest()->getParam('confirm') !== '1') {
            $this->messageManager->addErrorMessage(__('Tick the confirm box to restore this revision.'));
            return $redirect->setPath('mconnect_cmsrev/revision/view', ['id' => $id]);
        }

        $row = $id > 0 ? $this->revisionResource->getRow($id) : null;
        if ($row === null) {
            $this->messageManager->addErrorMessage(__('This revision no longer exists.'));
            return $redirect->setPath('mconnect_cmsrev/revision/index');
        }
        $type = (string)$row['entity_type'];
        $entityId = (int)$row['entity_id'];

        if (!$this->config->isRestoreEnabled($type)) {
            $this->messageManager->addErrorMessage(
                __('Restore is turned off, or recording is off for this content type. See Stores > Configuration > M-Connect Media > CMS Revision History.')
            );
            return $redirect->setPath('mconnect_cmsrev/revision/view', ['id' => $id]);
        }
        $coreResource = $type === Snapshot::TYPE_PAGE ? 'Magento_Cms::save' : 'Magento_Cms::block';
        if (!$this->_authorization->isAllowed($coreResource)) {
            $this->messageManager->addErrorMessage(__('Your admin role is not allowed to save this content.'));
            return $redirect->setPath('mconnect_cmsrev/revision/view', ['id' => $id]);
        }
        if ((string)$row['action'] === Revision::ACTION_DELETE) {
            $this->messageManager->addErrorMessage(__('A Deleted revision cannot be restored. Copy its content into a new page or block.'));
            return $redirect->setPath('mconnect_cmsrev/revision/view', ['id' => $id]);
        }

        try {
            $this->restorer->restore($row);
            $this->messageManager->addSuccessMessage(
                __('Revision #%1 was restored. The version it replaced is kept in the revision history.', $id)
            );
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            return $redirect->setPath('mconnect_cmsrev/revision/view', ['id' => $id]);
        } catch (\Throwable $e) {
            $this->messageManager->addErrorMessage(__('The revision could not be restored: %1', $e->getMessage()));
            return $redirect->setPath('mconnect_cmsrev/revision/view', ['id' => $id]);
        }

        if ($type === Snapshot::TYPE_PAGE) {
            return $redirect->setPath('cms/page/edit', ['page_id' => $entityId]);
        }
        return $redirect->setPath('cms/block/edit', ['block_id' => $entityId]);
    }
}
