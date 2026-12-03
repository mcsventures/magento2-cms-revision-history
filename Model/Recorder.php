<?php
declare(strict_types=1);

namespace Mconnect\CmsRevisionHistory\Model;

use Magento\Authorization\Model\UserContextInterface;
use Magento\Framework\App\State;
use Magento\Framework\Model\AbstractModel;
use Magento\User\Model\UserFactory;
use Mconnect\CmsRevisionHistory\Model\ResourceModel\Revision as RevisionResource;

/**
 * Writes revisions. Called from the resource model plugins, which catch every exception,
 * so nothing here can stop a CMS save or delete.
 */
class Recorder
{
    /** @var Config */
    private $config;

    /** @var Snapshot */
    private $snapshot;

    /** @var RevisionResource */
    private $resource;

    /** @var RestoreContext */
    private $restoreContext;

    /** @var UserContextInterface */
    private $userContext;

    /** @var UserFactory */
    private $userFactory;

    /** @var State */
    private $appState;

    /** @var array<int, string> */
    private $usernames = [];

    public function __construct(
        Config $config,
        Snapshot $snapshot,
        RevisionResource $resource,
        RestoreContext $restoreContext,
        UserContextInterface $userContext,
        UserFactory $userFactory,
        State $appState
    ) {
        $this->config = $config;
        $this->snapshot = $snapshot;
        $this->resource = $resource;
        $this->restoreContext = $restoreContext;
        $this->userContext = $userContext;
        $this->userFactory = $userFactory;
        $this->appState = $appState;
    }

    public function isTracked(string $entityType): bool
    {
        return $this->config->isTracked($entityType);
    }

    /**
     * Before a save: store the version that is in the database now if the history does not have it yet
     * (saved before the module was installed, or changed outside the resource model).
     */
    public function beforeSave(string $entityType, AbstractModel $object): void
    {
        $entityId = (int)$object->getId();
        if ($entityId <= 0) {
            return;
        }
        $this->captureCurrent($entityType, $entityId, (string)__('Version found in the database before this save'));
    }

    /**
     * After a successful save: store the saved version.
     */
    public function afterSave(string $entityType, AbstractModel $object): void
    {
        $entityId = (int)$object->getId();
        if ($entityId <= 0) {
            return;
        }
        $data = $this->snapshot->loadStored($entityType, $entityId);
        if ($data === null) {
            return;
        }
        $hash = $this->snapshot->hash($data);
        if ($this->resource->getLatestHash($entityType, $entityId) === $hash) {
            return;
        }
        $restoredFrom = $this->restoreContext->getRevisionId();
        if ($restoredFrom !== null) {
            $this->write($entityType, $entityId, $data, $hash, Revision::ACTION_RESTORE, (string)__('Restored from revision #%1', $restoredFrom));
            return;
        }
        $this->write($entityType, $entityId, $data, $hash, Revision::ACTION_SAVE, '');
    }

    /**
     * Before a delete: keep the last stored version.
     */
    public function beforeDelete(string $entityType, AbstractModel $object): void
    {
        if (!$this->config->isDeleteTracked($entityType)) {
            return;
        }
        $entityId = (int)$object->getId();
        $data = $this->snapshot->loadStored($entityType, $entityId);
        if ($data === null) {
            return;
        }
        $this->write($entityType, $entityId, $data, $this->snapshot->hash($data), Revision::ACTION_DELETE, (string)__('Deleted'));
    }

    /**
     * Store the version in the database as an "earlier" revision when it differs from the latest revision.
     * Returns true when a row was written. Exceptions are passed to the caller.
     */
    public function captureCurrent(string $entityType, int $entityId, string $note): bool
    {
        $data = $this->snapshot->loadStored($entityType, $entityId);
        if ($data === null) {
            return false;
        }
        $hash = $this->snapshot->hash($data);
        if ($this->resource->getLatestHash($entityType, $entityId) === $hash) {
            return false;
        }
        $this->write($entityType, $entityId, $data, $hash, Revision::ACTION_EARLIER, $note, false);
        return true;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function write(
        string $entityType,
        int $entityId,
        array $data,
        string $hash,
        string $action,
        string $note,
        bool $withUser = true
    ): void {
        $userId = null;
        $username = '';
        if ($withUser) {
            list($userId, $username) = $this->getUser();
        }
        $this->resource->addRevision([
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'identifier' => $this->truncate((string)($data['identifier'] ?? ''), 255),
            'title' => $this->truncate((string)($data['title'] ?? ''), 255),
            'action' => $action,
            'snapshot' => $this->snapshot->encode($data),
            'snapshot_hash' => $hash,
            'admin_user_id' => $userId,
            'admin_username' => $this->truncate($username, 255),
            'source' => $this->getSource(),
            'note' => $this->truncate($note, 255),
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    /**
     * @return array{0: int|null, 1: string}
     */
    private function getUser(): array
    {
        try {
            $type = (int)$this->userContext->getUserType();
            $id = (int)$this->userContext->getUserId();
        } catch (\Throwable $e) {
            return [null, ''];
        }
        if ($id <= 0) {
            return [null, ''];
        }
        if ($type === UserContextInterface::USER_TYPE_ADMIN) {
            if (!isset($this->usernames[$id])) {
                $user = $this->userFactory->create()->load($id);
                $this->usernames[$id] = (string)$user->getUserName();
            }
            return [$id, $this->usernames[$id]];
        }
        if ($type === UserContextInterface::USER_TYPE_INTEGRATION) {
            return [null, 'integration #' . $id];
        }
        return [null, ''];
    }

    private function getSource(): string
    {
        try {
            return $this->truncate((string)$this->appState->getAreaCode(), 32);
        } catch (\Throwable $e) {
            return PHP_SAPI === 'cli' ? 'cli' : '';
        }
    }

    private function truncate(string $value, int $length): string
    {
        if (function_exists('mb_substr')) {
            return (string)mb_substr($value, 0, $length, 'UTF-8');
        }
        return substr($value, 0, $length);
    }
}
