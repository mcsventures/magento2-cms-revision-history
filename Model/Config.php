<?php
declare(strict_types=1);

namespace Mconnect\CmsRevisionHistory\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * CMS content is edited in the admin at global level, so every value is read at default scope.
 */
class Config
{
    private const PREFIX = 'mconnect_cms_revision_history/';

    /** @var ScopeConfigInterface */
    private $scopeConfig;

    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::PREFIX . 'general/enabled');
    }

    public function isTracked(string $entityType): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }
        if ($entityType === Snapshot::TYPE_PAGE) {
            return $this->scopeConfig->isSetFlag(self::PREFIX . 'general/track_pages');
        }
        if ($entityType === Snapshot::TYPE_BLOCK) {
            return $this->scopeConfig->isSetFlag(self::PREFIX . 'general/track_blocks');
        }
        return false;
    }

    public function isDeleteTracked(string $entityType): bool
    {
        return $this->isTracked($entityType) && $this->scopeConfig->isSetFlag(self::PREFIX . 'general/track_deletes');
    }

    public function isRestoreEnabled(string $entityType): bool
    {
        return $this->isTracked($entityType) && $this->scopeConfig->isSetFlag(self::PREFIX . 'restore/enabled');
    }

    public function getMaxRevisions(): int
    {
        $value = (int)$this->scopeConfig->getValue(self::PREFIX . 'retention/max_revisions');
        return $value > 0 ? $value : 30;
    }

    public function getRetentionDays(): int
    {
        $value = (int)$this->scopeConfig->getValue(self::PREFIX . 'retention/days');
        return $value > 0 ? $value : 0;
    }
}
