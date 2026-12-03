<?php
declare(strict_types=1);

namespace Mconnect\CmsRevisionHistory\Plugin;

use Magento\Framework\Model\AbstractModel;
use Mconnect\CmsRevisionHistory\Model\Recorder;
use Psr\Log\LoggerInterface;

/**
 * Shared code for the page and block resource model plugins.
 * Every call into the recorder is wrapped so a recording problem never stops the core save or delete.
 */
abstract class AbstractResourcePlugin
{
    /** @var Recorder */
    private $recorder;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(Recorder $recorder, LoggerInterface $logger)
    {
        $this->recorder = $recorder;
        $this->logger = $logger;
    }

    abstract protected function getEntityType(): string;

    /**
     * @param callable $proceed
     * @param AbstractModel $object
     * @return mixed
     */
    protected function wrapSave(callable $proceed, AbstractModel $object)
    {
        $type = $this->getEntityType();
        $tracked = false;
        try {
            $tracked = $this->recorder->isTracked($type);
            if ($tracked) {
                $this->recorder->beforeSave($type, $object);
            }
        } catch (\Throwable $e) {
            $this->log('Recording the version before save failed', $type, $object, $e);
        }

        $result = $proceed($object);

        if ($tracked) {
            try {
                $this->recorder->afterSave($type, $object);
            } catch (\Throwable $e) {
                $this->log('Recording the saved version failed', $type, $object, $e);
            }
        }
        return $result;
    }

    protected function recordDelete(AbstractModel $object): void
    {
        $type = $this->getEntityType();
        try {
            $this->recorder->beforeDelete($type, $object);
        } catch (\Throwable $e) {
            $this->log('Recording the deleted version failed', $type, $object, $e);
        }
    }

    private function log(string $message, string $type, AbstractModel $object, \Throwable $e): void
    {
        try {
            $this->logger->error($message . ': ' . $e->getMessage(), [
                'entity_type' => $type,
                'entity_id' => (int)$object->getId(),
            ]);
        } catch (\Throwable $ignored) {
            // Never block a CMS save.
        }
    }
}
