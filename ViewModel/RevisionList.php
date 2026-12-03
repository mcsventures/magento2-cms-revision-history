<?php
declare(strict_types=1);

namespace Mconnect\CmsRevisionHistory\ViewModel;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Mconnect\CmsRevisionHistory\Model\Config;
use Mconnect\CmsRevisionHistory\Model\ResourceModel\Revision\Collection;
use Mconnect\CmsRevisionHistory\Model\ResourceModel\Revision\CollectionFactory;
use Mconnect\CmsRevisionHistory\Model\Snapshot;

class RevisionList implements ArgumentInterface
{
    public const PAGE_SIZE = 50;

    /** @var CollectionFactory */
    private $collectionFactory;

    /** @var RequestInterface */
    private $request;

    /** @var Config */
    private $config;

    /** @var Formatter */
    private $formatter;

    /** @var Collection|null */
    private $collection;

    public function __construct(
        CollectionFactory $collectionFactory,
        RequestInterface $request,
        Config $config,
        Formatter $formatter
    ) {
        $this->collectionFactory = $collectionFactory;
        $this->request = $request;
        $this->config = $config;
        $this->formatter = $formatter;
    }

    public function getFormatter(): Formatter
    {
        return $this->formatter;
    }

    public function isModuleEnabled(): bool
    {
        return $this->config->isEnabled();
    }

    /** '' (all), cms_page or cms_block */
    public function getTypeFilter(): string
    {
        $value = (string)$this->request->getParam('type', '');
        return Snapshot::isValidType($value) ? $value : '';
    }

    public function getEntityIdFilter(): int
    {
        if ($this->getTypeFilter() === '') {
            return 0;
        }
        $value = (int)$this->request->getParam('entity_id', 0);
        return $value > 0 ? $value : 0;
    }

    public function getSearch(): string
    {
        $value = trim((string)$this->request->getParam('q', ''));
        if (function_exists('mb_substr')) {
            return (string)mb_substr($value, 0, 100, 'UTF-8');
        }
        return substr($value, 0, 100);
    }

    public function getCurrentPage(): int
    {
        $page = (int)$this->request->getParam('p', 1);
        $last = $this->getLastPage();
        if ($page < 1) {
            return 1;
        }
        return $page > $last ? $last : $page;
    }

    public function getTotal(): int
    {
        return (int)$this->getBaseCollection()->getSize();
    }

    public function getLastPage(): int
    {
        return max(1, (int)ceil($this->getTotal() / self::PAGE_SIZE));
    }

    public function getRows(): Collection
    {
        $collection = $this->getBaseCollection();
        $collection->setPageSize(self::PAGE_SIZE);
        $collection->setCurPage($this->getCurrentPage());
        return $collection;
    }

    /**
     * @param array<string, mixed> $override
     */
    public function getListUrl(array $override = []): string
    {
        $params = [
            'type' => $this->getTypeFilter(),
            'entity_id' => $this->getEntityIdFilter(),
            'q' => $this->getSearch(),
            'p' => $this->getCurrentPage(),
        ];
        foreach ($override as $key => $value) {
            $params[$key] = $value;
        }
        $query = [];
        foreach ($params as $key => $value) {
            if ($value !== '' && $value !== 0 && $value !== null && !($key === 'p' && (int)$value === 1)) {
                $query[$key] = $value;
            }
        }
        return $this->formatter->getUrl('mconnect_cmsrev/revision/index', ['_query' => $query]);
    }

    public function getSearchFormUrl(): string
    {
        return $this->formatter->getUrl('mconnect_cmsrev/revision/index');
    }

    private function getBaseCollection(): Collection
    {
        if ($this->collection === null) {
            $collection = $this->collectionFactory->create();
            $collection->addFieldToSelect([
                'revision_id', 'entity_type', 'entity_id', 'identifier', 'title', 'action',
                'admin_username', 'source', 'note', 'created_at',
            ]);
            $type = $this->getTypeFilter();
            if ($type !== '') {
                $collection->addFieldToFilter('entity_type', $type);
                $entityId = $this->getEntityIdFilter();
                if ($entityId > 0) {
                    $collection->addFieldToFilter('entity_id', $entityId);
                }
            }
            $search = $this->getSearch();
            if ($search !== '') {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $collection->addFieldToFilter(
                    ['identifier', 'title'],
                    [['like' => $like], ['like' => $like]]
                );
            }
            $collection->setOrder('revision_id', Collection::SORT_ORDER_DESC);
            $this->collection = $collection;
        }
        return $this->collection;
    }
}
