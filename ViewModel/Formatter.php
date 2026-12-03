<?php
declare(strict_types=1);

namespace Mconnect\CmsRevisionHistory\ViewModel;

use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use Mconnect\CmsRevisionHistory\Model\Revision;
use Mconnect\CmsRevisionHistory\Model\Snapshot;

/**
 * Labels, dates and links shared by the list and view pages.
 */
class Formatter
{
    /** @var TimezoneInterface */
    private $timezone;

    /** @var UrlInterface */
    private $urlBuilder;

    /** @var StoreManagerInterface */
    private $storeManager;

    /** @var array<int, string>|null */
    private $storeNames;

    public function __construct(
        TimezoneInterface $timezone,
        UrlInterface $urlBuilder,
        StoreManagerInterface $storeManager
    ) {
        $this->timezone = $timezone;
        $this->urlBuilder = $urlBuilder;
        $this->storeManager = $storeManager;
    }

    public function formatDate(?string $createdAtUtc): string
    {
        if (!$createdAtUtc) {
            return '';
        }
        try {
            return (string)$this->timezone->formatDateTime(
                new \DateTime($createdAtUtc, new \DateTimeZone('UTC')),
                \IntlDateFormatter::MEDIUM,
                \IntlDateFormatter::MEDIUM
            );
        } catch (\Throwable $e) {
            return $createdAtUtc . ' UTC';
        }
    }

    public function typeLabel(string $entityType): string
    {
        if ($entityType === Snapshot::TYPE_PAGE) {
            return (string)__('Page');
        }
        if ($entityType === Snapshot::TYPE_BLOCK) {
            return (string)__('Block');
        }
        return $entityType;
    }

    public function actionLabel(string $action): string
    {
        switch ($action) {
            case Revision::ACTION_SAVE:
                return (string)__('Saved');
            case Revision::ACTION_EARLIER:
                return (string)__('Earlier version');
            case Revision::ACTION_RESTORE:
                return (string)__('Restored');
            case Revision::ACTION_DELETE:
                return (string)__('Deleted');
            default:
                return $action;
        }
    }

    public function editUrl(string $entityType, int $entityId): string
    {
        if ($entityType === Snapshot::TYPE_PAGE) {
            return $this->urlBuilder->getUrl('cms/page/edit', ['page_id' => $entityId]);
        }
        return $this->urlBuilder->getUrl('cms/block/edit', ['block_id' => $entityId]);
    }

    public function viewUrl(int $revisionId, ?string $compare = null): string
    {
        $params = ['id' => $revisionId];
        if ($compare !== null) {
            $params['_query'] = ['compare' => $compare];
        }
        return $this->urlBuilder->getUrl('mconnect_cmsrev/revision/view', $params);
    }

    public function itemHistoryUrl(string $entityType, int $entityId): string
    {
        return $this->urlBuilder->getUrl(
            'mconnect_cmsrev/revision/index',
            ['type' => $entityType, 'entity_id' => $entityId]
        );
    }

    public function getUrl(string $route, array $params = []): string
    {
        return $this->urlBuilder->getUrl($route, $params);
    }

    /**
     * Human readable value of a snapshot field.
     *
     * @param mixed $value
     */
    public function formatValue(string $field, $value): string
    {
        if ($field === 'store_id') {
            $names = [];
            foreach ((array)$value as $id) {
                $names[] = $this->storeName((int)$id);
            }
            return implode(', ', $names);
        }
        if ($field === 'is_active') {
            return (int)$value === 1 ? (string)__('Yes') : (string)__('No');
        }
        if ($value === null) {
            return '';
        }
        return (string)$value;
    }

    private function storeName(int $storeId): string
    {
        if ($this->storeNames === null) {
            $this->storeNames = [];
            try {
                foreach ($this->storeManager->getStores(true) as $store) {
                    $this->storeNames[(int)$store->getId()] = (string)$store->getName();
                }
            } catch (\Throwable $e) {
                $this->storeNames = [];
            }
        }
        if ($storeId === 0) {
            return (string)__('All Store Views');
        }
        if (isset($this->storeNames[$storeId])) {
            return $this->storeNames[$storeId] . ' (#' . $storeId . ')';
        }
        return (string)__('Removed store view #%1', $storeId);
    }
}
