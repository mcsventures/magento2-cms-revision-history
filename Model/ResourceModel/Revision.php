<?php
declare(strict_types=1);

namespace Mconnect\CmsRevisionHistory\Model\ResourceModel;

use Magento\Framework\DB\Sql\Expression;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * created_at is written as an explicit UTC value ("Y-m-d H:i:s").
 */
class Revision extends AbstractDb
{
    public const TABLE = 'mconnect_cms_revision';

    protected function _construct()
    {
        $this->_init(self::TABLE, 'revision_id');
    }

    /**
     * @param array<string, mixed> $row
     */
    public function addRevision(array $row): int
    {
        $connection = $this->getConnection();
        $connection->insert($this->getMainTable(), $row);
        return (int)$connection->lastInsertId($this->getMainTable());
    }

    public function getLatestHash(string $entityType, int $entityId): ?string
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable(), ['snapshot_hash'])
            ->where('entity_type = ?', $entityType)
            ->where('entity_id = ?', $entityId)
            ->order('revision_id DESC')
            ->limit(1);
        $hash = $connection->fetchOne($select);
        return $hash === false || $hash === null ? null : (string)$hash;
    }

    /**
     * Revision directly before the given one for the same item, or null.
     *
     * @return array<string, mixed>|null
     */
    public function getPreviousRow(string $entityType, int $entityId, int $revisionId): ?array
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable())
            ->where('entity_type = ?', $entityType)
            ->where('entity_id = ?', $entityId)
            ->where('revision_id < ?', $revisionId)
            ->order('revision_id DESC')
            ->limit(1);
        $row = $connection->fetchRow($select);
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getRow(int $revisionId): ?array
    {
        $connection = $this->getConnection();
        $row = $connection->fetchRow(
            $connection->select()->from($this->getMainTable())->where('revision_id = ?', $revisionId)
        );
        return is_array($row) ? $row : null;
    }

    public function countForItem(string $entityType, int $entityId): int
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable(), ['cnt' => new Expression('COUNT(*)')])
            ->where('entity_type = ?', $entityType)
            ->where('entity_id = ?', $entityId);
        return (int)$connection->fetchOne($select);
    }

    /**
     * Delete rows older than the cutoff in batches. Returns the number of deleted rows.
     */
    public function deleteOlderThan(string $beforeUtc, int $deadline, int $batchSize = 1000): int
    {
        $connection = $this->getConnection();
        $table = $this->getMainTable();
        $deleted = 0;
        while (time() < $deadline) {
            $ids = $connection->fetchCol(
                $connection->select()
                    ->from($table, ['revision_id'])
                    ->where('created_at < ?', $beforeUtc)
                    ->order('revision_id ASC')
                    ->limit($batchSize)
            );
            if (!$ids) {
                break;
            }
            $deleted += (int)$connection->delete($table, ['revision_id IN (?)' => $ids]);
            if (count($ids) < $batchSize) {
                break;
            }
        }
        return $deleted;
    }

    /**
     * Keep the newest $keep revisions of every page and block, delete the rest. Returns the number of deleted rows.
     */
    public function trimToLimit(int $keep, int $deadline, int $itemsPerBatch = 500): int
    {
        $connection = $this->getConnection();
        $table = $this->getMainTable();
        $deleted = 0;
        while (time() < $deadline) {
            $items = $connection->fetchAll(
                $connection->select()
                    ->from($table, ['entity_type', 'entity_id', 'cnt' => new Expression('COUNT(*)')])
                    ->group(['entity_type', 'entity_id'])
                    ->having('COUNT(*) > ?', $keep)
                    ->limit($itemsPerBatch)
            );
            if (!$items) {
                break;
            }
            foreach ($items as $item) {
                $cutoff = $connection->fetchOne(
                    $connection->select()
                        ->from($table, ['revision_id'])
                        ->where('entity_type = ?', (string)$item['entity_type'])
                        ->where('entity_id = ?', (int)$item['entity_id'])
                        ->order('revision_id DESC')
                        ->limit(1, $keep)
                );
                if ($cutoff) {
                    $deleted += (int)$connection->delete($table, [
                        'entity_type = ?' => (string)$item['entity_type'],
                        'entity_id = ?' => (int)$item['entity_id'],
                        'revision_id <= ?' => (int)$cutoff,
                    ]);
                }
                if (time() >= $deadline) {
                    break 2;
                }
            }
            if (count($items) < $itemsPerBatch) {
                break;
            }
        }
        return $deleted;
    }
}
