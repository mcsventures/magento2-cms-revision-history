<?php
declare(strict_types=1);

namespace Mconnect\CmsRevisionHistory\Cron;

use Mconnect\CmsRevisionHistory\Model\Config;
use Mconnect\CmsRevisionHistory\Model\ResourceModel\Revision as RevisionResource;
use Psr\Log\LoggerInterface;

/**
 * Daily: keep the newest N revisions per page or block, and optionally delete revisions older than X days.
 * Works in batches and stops after a time budget; the next run continues.
 */
class PurgeRevisions
{
    private const TIME_BUDGET_SECONDS = 60;

    /** @var Config */
    private $config;

    /** @var RevisionResource */
    private $resource;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(Config $config, RevisionResource $resource, LoggerInterface $logger)
    {
        $this->config = $config;
        $this->resource = $resource;
        $this->logger = $logger;
    }

    public function execute(): void
    {
        if (!$this->config->isEnabled()) {
            return;
        }
        try {
            $deadline = time() + self::TIME_BUDGET_SECONDS;
            $byAge = 0;
            $days = $this->config->getRetentionDays();
            if ($days > 0) {
                $beforeUtc = gmdate('Y-m-d H:i:s', time() - $days * 86400);
                $byAge = $this->resource->deleteOlderThan($beforeUtc, $deadline);
            }
            $byCount = $this->resource->trimToLimit($this->config->getMaxRevisions(), $deadline);
            if ($byAge > 0 || $byCount > 0) {
                $this->logger->info('Old CMS revisions removed', ['by_age' => $byAge, 'by_count' => $byCount]);
            }
        } catch (\Throwable $e) {
            $this->logger->error('CMS revision cleanup failed: ' . $e->getMessage());
        }
    }
}
