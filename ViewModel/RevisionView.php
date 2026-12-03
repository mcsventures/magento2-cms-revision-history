<?php
declare(strict_types=1);

namespace Mconnect\CmsRevisionHistory\ViewModel;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Mconnect\CmsRevisionHistory\Model\Config;
use Mconnect\CmsRevisionHistory\Model\LineDiff;
use Mconnect\CmsRevisionHistory\Model\ResourceModel\Revision as RevisionResource;
use Mconnect\CmsRevisionHistory\Model\Restorer;
use Mconnect\CmsRevisionHistory\Model\Revision;
use Mconnect\CmsRevisionHistory\Model\Snapshot;

class RevisionView implements ArgumentInterface
{
    public const COMPARE_CURRENT = 'current';
    public const COMPARE_PREVIOUS = 'previous';

    /** @var RequestInterface */
    private $request;

    /** @var RevisionResource */
    private $resource;

    /** @var Snapshot */
    private $snapshot;

    /** @var LineDiff */
    private $lineDiff;

    /** @var Config */
    private $config;

    /** @var AuthorizationInterface */
    private $authorization;

    /** @var Restorer */
    private $restorer;

    /** @var FormKey */
    private $formKey;

    /** @var Formatter */
    private $formatter;

    /** @var array<string, mixed>|null|false */
    private $row = false;

    /** @var array<string, mixed>|null|false */
    private $target = false;

    /** @var string */
    private $targetLabel = '';

    /** @var array<string, mixed>|null|false */
    private $current = false;

    public function __construct(
        RequestInterface $request,
        RevisionResource $resource,
        Snapshot $snapshot,
        LineDiff $lineDiff,
        Config $config,
        AuthorizationInterface $authorization,
        Restorer $restorer,
        FormKey $formKey,
        Formatter $formatter
    ) {
        $this->request = $request;
        $this->resource = $resource;
        $this->snapshot = $snapshot;
        $this->lineDiff = $lineDiff;
        $this->config = $config;
        $this->authorization = $authorization;
        $this->restorer = $restorer;
        $this->formKey = $formKey;
        $this->formatter = $formatter;
    }

    public function getFormatter(): Formatter
    {
        return $this->formatter;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getRow(): ?array
    {
        if ($this->row === false) {
            $id = (int)$this->request->getParam('id');
            $this->row = $id > 0 ? $this->resource->getRow($id) : null;
        }
        return $this->row;
    }

    public function getEntityType(): string
    {
        $row = $this->getRow();
        return $row ? (string)$row['entity_type'] : '';
    }

    public function getEntityId(): int
    {
        $row = $this->getRow();
        return $row ? (int)$row['entity_id'] : 0;
    }

    public function getRevisionId(): int
    {
        $row = $this->getRow();
        return $row ? (int)$row['revision_id'] : 0;
    }

    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        $row = $this->getRow();
        return $row ? $this->snapshot->decode(isset($row['snapshot']) ? (string)$row['snapshot'] : null) : [];
    }

    public function getCompareMode(): string
    {
        $value = (string)$this->request->getParam('compare', self::COMPARE_CURRENT);
        return $value === self::COMPARE_PREVIOUS ? self::COMPARE_PREVIOUS : self::COMPARE_CURRENT;
    }

    /**
     * Snapshot this revision is compared with, or null when there is nothing to compare with.
     *
     * @return array<string, mixed>|null
     */
    public function getTarget(): ?array
    {
        if ($this->target !== false) {
            return $this->target;
        }
        $this->target = null;
        if (!$this->getRow()) {
            return null;
        }
        if ($this->getCompareMode() === self::COMPARE_PREVIOUS) {
            $previous = $this->resource->getPreviousRow($this->getEntityType(), $this->getEntityId(), $this->getRevisionId());
            if ($previous) {
                $this->target = $this->snapshot->decode(isset($previous['snapshot']) ? (string)$previous['snapshot'] : null);
                $this->targetLabel = (string)__('revision #%1', (int)$previous['revision_id']);
            }
        } else {
            $current = $this->getCurrent();
            if ($current !== null) {
                $this->target = $current;
                $this->targetLabel = (string)__('the current version');
            }
        }
        return $this->target;
    }

    public function getTargetLabel(): string
    {
        $this->getTarget();
        return $this->targetLabel;
    }

    public function itemExists(): bool
    {
        return $this->getCurrent() !== null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getCurrent(): ?array
    {
        if ($this->current === false) {
            $this->current = $this->getRow()
                ? $this->snapshot->loadStored($this->getEntityType(), $this->getEntityId())
                : null;
        }
        return $this->current;
    }

    /**
     * Changed fields other than content: list of [label, field, old value, new value].
     * "Old" is the compared version (current or previous), "new" is this revision, when comparing with previous;
     * when comparing with current, "old" is this revision and "new" is the current version.
     *
     * @return array<int, array{0: string, 1: string, 2: string, 3: string}>
     */
    public function getFieldChanges(): array
    {
        list($old, $new) = $this->getOldNew();
        if ($old === null || $new === null) {
            return [];
        }
        $changes = [];
        foreach (Snapshot::getFieldLabels($this->getEntityType()) as $field => $label) {
            if ($field === 'content') {
                continue;
            }
            $oldValue = $this->formatter->formatValue($field, $old[$field] ?? null);
            $newValue = $this->formatter->formatValue($field, $new[$field] ?? null);
            if ($oldValue !== $newValue) {
                $changes[] = [(string)__($label), $field, $oldValue, $newValue];
            }
        }
        return $changes;
    }

    /**
     * Folded line diff of the content, old to new (same direction as getFieldChanges()).
     *
     * @return array<int, array{0: string, 1: string}>
     */
    public function getContentDiff(): array
    {
        list($old, $new) = $this->getOldNew();
        if ($old === null || $new === null) {
            return [];
        }
        $ops = $this->lineDiff->diff(
            $this->lineDiff->toLines(isset($old['content']) ? (string)$old['content'] : ''),
            $this->lineDiff->toLines(isset($new['content']) ? (string)$new['content'] : '')
        );
        foreach ($ops as $op) {
            if ($op[0] !== LineDiff::SAME) {
                return $this->lineDiff->fold($ops);
            }
        }
        return [];
    }

    public function getOldLabel(): string
    {
        return $this->getCompareMode() === self::COMPARE_PREVIOUS
            ? $this->getTargetLabel()
            : (string)__('revision #%1', $this->getRevisionId());
    }

    public function getNewLabel(): string
    {
        return $this->getCompareMode() === self::COMPARE_PREVIOUS
            ? (string)__('revision #%1', $this->getRevisionId())
            : $this->getTargetLabel();
    }

    public function canRestore(): bool
    {
        $row = $this->getRow();
        if (!$row || (string)$row['action'] === Revision::ACTION_DELETE) {
            return false;
        }
        $type = $this->getEntityType();
        if (!$this->config->isRestoreEnabled($type)) {
            return false;
        }
        if (!$this->authorization->isAllowed('Mconnect_CmsRevisionHistory::restore')) {
            return false;
        }
        $coreResource = $type === Snapshot::TYPE_PAGE ? 'Magento_Cms::save' : 'Magento_Cms::block';
        return $this->authorization->isAllowed($coreResource) && $this->itemExists();
    }

    /**
     * Labels of fields a restore would leave as they are for this admin.
     *
     * @return string[]
     */
    public function getSkippedFieldLabels(): array
    {
        $labels = Snapshot::getFieldLabels($this->getEntityType());
        $result = [];
        foreach ($this->restorer->getSkippedFields($this->getEntityType()) as $field) {
            if (isset($labels[$field])) {
                $result[] = (string)__($labels[$field]);
            }
        }
        return $result;
    }

    public function getRestoreUrl(): string
    {
        return $this->formatter->getUrl('mconnect_cmsrev/revision/restore');
    }

    public function getFormKey(): string
    {
        return (string)$this->formKey->getFormKey();
    }

    /**
     * @return array{0: array<string, mixed>|null, 1: array<string, mixed>|null}
     */
    private function getOldNew(): array
    {
        $target = $this->getTarget();
        if ($target === null) {
            return [null, null];
        }
        $data = $this->getData();
        if ($this->getCompareMode() === self::COMPARE_PREVIOUS) {
            return [$target, $data];
        }
        return [$data, $target];
    }
}
