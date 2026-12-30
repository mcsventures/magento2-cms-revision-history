<?php
declare(strict_types=1);

namespace Mconnect\CmsRevisionHistory\Model;

use Magento\Cms\Api\BlockRepositoryInterface;
use Magento\Cms\Api\PageRepositoryInterface;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Puts a revision back through the core repositories, so core validation and save events still run.
 */
class Restorer
{
    /** @var PageRepositoryInterface */
    private $pageRepository;

    /** @var BlockRepositoryInterface */
    private $blockRepository;

    /** @var Recorder */
    private $recorder;

    /** @var RestoreContext */
    private $restoreContext;

    /** @var Snapshot */
    private $snapshot;

    /** @var AuthorizationInterface */
    private $authorization;

    /** @var StoreManagerInterface */
    private $storeManager;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        PageRepositoryInterface $pageRepository,
        BlockRepositoryInterface $blockRepository,
        Recorder $recorder,
        RestoreContext $restoreContext,
        Snapshot $snapshot,
        AuthorizationInterface $authorization,
        StoreManagerInterface $storeManager,
        LoggerInterface $logger
    ) {
        $this->pageRepository = $pageRepository;
        $this->blockRepository = $blockRepository;
        $this->recorder = $recorder;
        $this->restoreContext = $restoreContext;
        $this->snapshot = $snapshot;
        $this->authorization = $authorization;
        $this->storeManager = $storeManager;
        $this->logger = $logger;
    }

    /**
     * Fields that a restore of this revision would leave unchanged for the current admin.
     *
     * @return string[]
     */
    public function getSkippedFields(string $entityType): array
    {
        if ($entityType !== Snapshot::TYPE_PAGE) {
            return [];
        }
        $skipped = Snapshot::PAGE_LOCKED_FIELDS;
        if (!$this->authorization->isAllowed('Magento_Cms::save_design')) {
            $skipped = array_merge($skipped, Snapshot::PAGE_DESIGN_FIELDS);
        }
        return $skipped;
    }

    /**
     * @param array<string, mixed> $revisionRow row from mconnect_cms_revision
     * @throws LocalizedException
     */
    public function restore(array $revisionRow): void
    {
        $entityType = (string)$revisionRow['entity_type'];
        $entityId = (int)$revisionRow['entity_id'];
        $revisionId = (int)$revisionRow['revision_id'];
        $data = $this->snapshot->decode(isset($revisionRow['snapshot']) ? (string)$revisionRow['snapshot'] : null);
        if (!$data || !Snapshot::isValidType($entityType)) {
            throw new LocalizedException(__('This revision has no data to restore.'));
        }

        try {
            $model = $entityType === Snapshot::TYPE_PAGE
                ? $this->pageRepository->getById($entityId)
                : $this->blockRepository->getById($entityId);
        } catch (NoSuchEntityException $e) {
            throw new LocalizedException(__('This page or block no longer exists, so the revision cannot be restored. Copy the content into a new one instead.'));
        }

        // Keep the version that is live now. If this fails, the restore does not run.
        $this->recorder->captureCurrent($entityType, $entityId, (string)__('Version before restoring revision #%1', $revisionId));

        $skipped = $this->getSkippedFields($entityType);
        foreach (array_keys(Snapshot::getFieldLabels($entityType)) as $field) {
            if (in_array($field, $skipped, true) || !array_key_exists($field, $data)) {
                continue;
            }
            if ($field === 'store_id') {
                $storeIds = $this->getValidStoreIds((array)$data['store_id']);
                // None of them exists any more: keep the current ones, never open the item to all store views.
                if ($storeIds) {
                    $model->setData('store_id', $storeIds);
                    $model->setData('stores', $storeIds);
                }
                continue;
            }
            $model->setData($field, $data[$field]);
        }

        $this->restoreContext->start($revisionId);
        try {
            if ($entityType === Snapshot::TYPE_PAGE) {
                $this->pageRepository->save($model);
            } else {
                $this->blockRepository->save($model);
            }
        } finally {
            $this->restoreContext->stop();
        }
        $this->logger->info('Revision restored', [
            'revision_id' => $revisionId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
        ]);
    }

    /**
     * @param array<int, mixed> $storeIds
     * @return int[]
     */
    private function getValidStoreIds(array $storeIds): array
    {
        $existing = array_map('intval', array_keys($this->storeManager->getStores(true)));
        $result = [];
        foreach ($storeIds as $id) {
            $id = (int)$id;
            if (in_array($id, $existing, true)) {
                $result[] = $id;
            }
        }
        return $result;
    }
}
