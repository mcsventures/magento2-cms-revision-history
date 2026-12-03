<?php
declare(strict_types=1);

namespace Mconnect\CmsRevisionHistory\Model;

/**
 * Shared instance that tells the save plugin a save is a restore of a given revision.
 */
class RestoreContext
{
    /** @var int|null */
    private $revisionId;

    public function start(int $revisionId): void
    {
        $this->revisionId = $revisionId;
    }

    public function stop(): void
    {
        $this->revisionId = null;
    }

    public function getRevisionId(): ?int
    {
        return $this->revisionId;
    }
}
