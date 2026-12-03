<?php
declare(strict_types=1);

namespace Mconnect\CmsRevisionHistory\Controller\Adminhtml\Revision;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Mconnect\CmsRevisionHistory\Model\ResourceModel\Revision as RevisionResource;

class View extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Mconnect_CmsRevisionHistory::revisions';

    /** @var RevisionResource */
    private $revisionResource;

    public function __construct(Context $context, RevisionResource $revisionResource)
    {
        parent::__construct($context);
        $this->revisionResource = $revisionResource;
    }

    public function execute(): ResultInterface
    {
        $id = (int)$this->getRequest()->getParam('id');
        if ($id <= 0 || $this->revisionResource->getRow($id) === null) {
            $this->messageManager->addErrorMessage(__('This revision no longer exists.'));
            /** @var \Magento\Backend\Model\View\Result\Redirect $redirect */
            $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
            return $redirect->setPath('mconnect_cmsrev/revision/index');
        }
        /** @var \Magento\Backend\Model\View\Result\Page $resultPage */
        $resultPage = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $resultPage->setActiveMenu('Mconnect_CmsRevisionHistory::revisions');
        $resultPage->getConfig()->getTitle()->prepend(__('Revision #%1', $id));
        return $resultPage;
    }
}
