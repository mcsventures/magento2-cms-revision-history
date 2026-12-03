<?php
declare(strict_types=1);

namespace Mconnect\CmsRevisionHistory\Model;

use Magento\Cms\Model\BlockFactory;
use Magento\Cms\Model\PageFactory;
use Magento\Cms\Model\ResourceModel\Block as BlockResource;
use Magento\Cms\Model\ResourceModel\Page as PageResource;
use Magento\Framework\Model\AbstractModel;

/**
 * Reads the stored state of a CMS page or block and turns it into a normalised array.
 * Field names are the cms_page / cms_block columns from Magento_Cms etc/db_schema.xml.
 */
class Snapshot
{
    public const TYPE_PAGE = 'cms_page';
    public const TYPE_BLOCK = 'cms_block';

    public const PAGE_FIELDS = [
        'identifier' => 'URL Key',
        'title' => 'Title',
        'is_active' => 'Enabled',
        'store_id' => 'Store Views',
        'content_heading' => 'Content Heading',
        'content' => 'Content',
        'meta_title' => 'Meta Title',
        'meta_keywords' => 'Meta Keywords',
        'meta_description' => 'Meta Description',
        'page_layout' => 'Layout',
        'sort_order' => 'Sort Order',
        'layout_update_selected' => 'Custom Layout Update',
        'custom_theme' => 'Custom Theme',
        'custom_root_template' => 'Custom Theme Layout',
        'custom_theme_from' => 'Custom Design From',
        'custom_theme_to' => 'Custom Design To',
        'layout_update_xml' => 'Layout Update XML (deprecated)',
        'custom_layout_update_xml' => 'Custom Layout Update XML (deprecated)',
    ];

    public const BLOCK_FIELDS = [
        'identifier' => 'Identifier',
        'title' => 'Block Title',
        'is_active' => 'Enabled',
        'store_id' => 'Store Views',
        'content' => 'Content',
    ];

    /** Fields core only lets admins with Magento_Cms::save_design change (Magento\Cms\Model\Page\Authorization). */
    public const PAGE_DESIGN_FIELDS = [
        'page_layout',
        'layout_update_selected',
        'custom_theme',
        'custom_root_template',
        'custom_theme_from',
        'custom_theme_to',
    ];

    /** Deprecated fields that PageRepository::validateLayoutUpdate() refuses to change, so they are never restored. */
    public const PAGE_LOCKED_FIELDS = [
        'layout_update_xml',
        'custom_layout_update_xml',
    ];

    private const INT_FIELDS = ['is_active', 'sort_order'];

    /** @var PageFactory */
    private $pageFactory;

    /** @var BlockFactory */
    private $blockFactory;

    /** @var PageResource */
    private $pageResource;

    /** @var BlockResource */
    private $blockResource;

    public function __construct(
        PageFactory $pageFactory,
        BlockFactory $blockFactory,
        PageResource $pageResource,
        BlockResource $blockResource
    ) {
        $this->pageFactory = $pageFactory;
        $this->blockFactory = $blockFactory;
        $this->pageResource = $pageResource;
        $this->blockResource = $blockResource;
    }

    public static function isValidType(string $entityType): bool
    {
        return $entityType === self::TYPE_PAGE || $entityType === self::TYPE_BLOCK;
    }

    /**
     * @return array<string, string>
     */
    public static function getFieldLabels(string $entityType): array
    {
        return $entityType === self::TYPE_PAGE ? self::PAGE_FIELDS : self::BLOCK_FIELDS;
    }

    /**
     * Load the stored row with a fresh model (stores included) and return its snapshot, or null when it does not exist.
     *
     * @return array<string, mixed>|null
     */
    public function loadStored(string $entityType, int $entityId): ?array
    {
        if ($entityId <= 0 || !self::isValidType($entityType)) {
            return null;
        }
        if ($entityType === self::TYPE_PAGE) {
            $model = $this->pageFactory->create();
            $this->pageResource->load($model, $entityId);
        } else {
            $model = $this->blockFactory->create();
            $this->blockResource->load($model, $entityId);
        }
        if (!$model->getId()) {
            return null;
        }
        return $this->fromModel($entityType, $model);
    }

    /**
     * @return array<string, mixed>
     */
    public function fromModel(string $entityType, AbstractModel $model): array
    {
        $result = [];
        foreach (array_keys(self::getFieldLabels($entityType)) as $field) {
            if ($field === 'store_id') {
                $result[$field] = $this->getStoreIds($entityType, $model);
                continue;
            }
            $value = $model->getData($field);
            if (in_array($field, self::INT_FIELDS, true)) {
                $result[$field] = (int)$value;
            } else {
                $result[$field] = ($value === null || $value === false) ? null : (string)$value;
            }
        }
        return $result;
    }

    /**
     * @param array<string, mixed> $snapshot
     */
    public function encode(array $snapshot): string
    {
        $json = json_encode(
            $snapshot,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );
        return is_string($json) ? $json : '{}';
    }

    /**
     * @return array<string, mixed>
     */
    public function decode(?string $json): array
    {
        if ($json === null || $json === '') {
            return [];
        }
        $data = json_decode($json, true);
        return is_array($data) ? $data : [];
    }

    /**
     * @param array<string, mixed> $snapshot
     */
    public function hash(array $snapshot): string
    {
        return hash('sha256', $this->encode($snapshot));
    }

    /**
     * @return int[]
     */
    private function getStoreIds(string $entityType, AbstractModel $model): array
    {
        $stores = $model->getData('store_id');
        if ($stores === null) {
            $stores = $model->getData('stores');
        }
        if ($stores === null) {
            $resource = $entityType === self::TYPE_PAGE ? $this->pageResource : $this->blockResource;
            $stores = $resource->lookupStoreIds((int)$model->getId());
        }
        $ids = [];
        foreach ((array)$stores as $id) {
            if (is_numeric($id)) {
                $ids[] = (int)$id;
            }
        }
        $ids = array_values(array_unique($ids));
        sort($ids);
        return $ids;
    }
}
