<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\Category\Persistence;

use ArrayObject;
use Generated\Shared\Transfer\CategoryCollectionDeleteCriteriaTransfer;
use Generated\Shared\Transfer\CategoryCollectionTransfer;
use Generated\Shared\Transfer\CategoryCriteriaTransfer;
use Generated\Shared\Transfer\CategoryNodeCriteriaTransfer;
use Generated\Shared\Transfer\CategoryNodeUrlCriteriaTransfer;
use Generated\Shared\Transfer\CategoryNodeUrlPathCriteriaTransfer;
use Generated\Shared\Transfer\CategoryTemplateCollectionTransfer;
use Generated\Shared\Transfer\CategoryTemplateCriteriaTransfer;
use Generated\Shared\Transfer\CategoryTemplateTransfer;
use Generated\Shared\Transfer\CategoryTransfer;
use Generated\Shared\Transfer\LocaleTransfer;
use Generated\Shared\Transfer\NodeCollectionTransfer;
use Generated\Shared\Transfer\NodeTransfer;
use Generated\Shared\Transfer\PaginationTransfer;
use Generated\Shared\Transfer\StoreRelationTransfer;
use Generated\Shared\Transfer\UrlTransfer;
use Orm\Zed\Category\Persistence\Map\SpyCategoryAttributeTableMap;
use Orm\Zed\Category\Persistence\Map\SpyCategoryClosureTableTableMap;
use Orm\Zed\Category\Persistence\Map\SpyCategoryNodeTableMap;
use Orm\Zed\Category\Persistence\Map\SpyCategoryTableMap;
use Orm\Zed\Category\Persistence\SpyCategoryAttribute;
use Orm\Zed\Category\Persistence\SpyCategoryClosureTableQuery;
use Orm\Zed\Category\Persistence\SpyCategoryNodeQuery;
use Orm\Zed\Category\Persistence\SpyCategoryQuery;
use Orm\Zed\Category\Persistence\SpyCategoryStore;
use Orm\Zed\Category\Persistence\SpyCategoryTemplateQuery;
use Orm\Zed\Url\Persistence\SpyUrl;
use Propel\Runtime\ActiveQuery\Criteria as PropelCriteria;
use Propel\Runtime\ActiveQuery\ModelCriteria;
use Propel\Runtime\Formatter\ArrayFormatter;
use Spryker\Zed\Category\CategoryConfig;
use Spryker\Zed\Category\Persistence\Exception\CategoryDefaultTemplateNotFoundException;
use Spryker\Zed\Kernel\Persistence\AbstractRepository;
use Spryker\Zed\PropelOrm\Business\Model\Formatter\OptimizedSimpleArrayFormatter;
use Spryker\Zed\PropelOrm\Business\Model\Formatter\PropelArraySetFormatter;
use Spryker\Zed\PropelOrm\Business\Runtime\ActiveQuery\Criteria;

/**
 * @method \Spryker\Zed\Category\Persistence\CategoryPersistenceFactory getFactory()
 */
class CategoryRepository extends AbstractRepository implements CategoryRepositoryInterface
{
    /**
     * @var string
     */
    protected const KEY_FK_CATEGORY = 'fk_category';

    /**
     * @var string
     */
    protected const KEY_ID_CATEGORY_NODE = 'id_category_node';

    /**
     * @var string
     */
    protected const KEY_FK_CATEGORY_NODE_DESCENDANT = 'fk_category_node_descendant';

    /**
     * @var string
     */
    protected const KEY_NAME = 'name';

    /**
     * @var string
     */
    protected const KEY_CATEGORY_KEY = 'category_key';

    /**
     * @var string
     */
    protected const COL_FK_LOCALE = 'fk_locale';

    /**
     * @var string
     */
    protected const KEY_FK_PARENT_CATEGORY_NODE = 'fk_parent_category_node';

    /**
     * @var string
     */
    public const NODE_PATH_GLUE = '/';

    /**
     * @var string
     */
    public const CATEGORY_NODE_PATH_GLUE = ' / ';

    /**
     * @var int|null
     */
    public const NODE_PATH_NULL_DEPTH = null;

    /**
     * @var int
     */
    public const NODE_PATH_ZERO_DEPTH = 0;

    /**
     * @var int
     */
    public const IS_NOT_ROOT_NODE = 0;

    /**
     * @uses \Orm\Zed\Category\Persistence\Map\SpyCategoryAttributeTableMap::COL_NAME
     */
    protected const string COL_CATEGORY_NAME = 'spy_category_attribute.name';

    /**
     * @uses \Orm\Zed\Locale\Persistence\Map\SpyLocaleTableMap::COL_LOCALE_NAME
     *
     * @var string
     */
    protected const COL_LOCALE_NAME = 'spy_locale.locale_name';

    /**
     * @var int
     */
    protected const DEPTH_WITH_CHILDREN_RELATIONS = 1;

    /**
     * @uses \Orm\Zed\Category\Persistence\Map\SpyCategoryTableMap::COL_UUID
     */
    protected const string COLUMN_UUID = 'uuid';

    /**
     * @module Locale
     */
    public function getAllCategoryCollection(LocaleTransfer $localeTransfer): CategoryCollectionTransfer
    {
        $categoryQuery = SpyCategoryQuery::create();
        $spyCategories = $categoryQuery
            ->joinWithAttribute()
            ->useAttributeQuery()
                ->joinWithLocale()
            ->endUse()
            ->leftJoinWithNode()
            ->leftJoinWithSpyCategoryStore()
            ->addAnd(
                SpyCategoryAttributeTableMap::COL_FK_LOCALE,
                $localeTransfer->getIdLocale(),
                Criteria::EQUAL,
            )
            ->find();

        return $this->getFactory()
            ->createCategoryMapper()
            ->mapCategoryCollection($spyCategories, new CategoryCollectionTransfer(), null);
    }

    public function getCategoryOptionCollection(LocaleTransfer $localeTransfer, PaginationTransfer $paginationTransfer): CategoryCollectionTransfer
    {
        $categoryQuery = SpyCategoryQuery::create();
        $categoryQuery->joinAttribute()
            ->withColumn(SpyCategoryAttributeTableMap::COL_NAME, static::KEY_NAME)
            ->addAnd(SpyCategoryAttributeTableMap::COL_FK_LOCALE, $localeTransfer->getIdLocaleOrFail(), Criteria::EQUAL)
            ->select([SpyCategoryTableMap::COL_ID_CATEGORY, static::KEY_NAME])
            ->limit($paginationTransfer->getLimitOrFail())
            ->offset($paginationTransfer->getOffsetOrFail());

        /** @var \Propel\Runtime\Collection\Collection<int, array<string, mixed>> $categoryRows */
        $categoryRows = $categoryQuery->find();

        return $this->getFactory()
            ->createCategoryMapper()
            ->mapCategoryRowsToCategoryCollectionTransfer($categoryRows, new CategoryCollectionTransfer());
    }

    /**
     * @deprecated Use {@link \Spryker\Zed\Category\Persistence\CategoryRepository::getCategoryCollection()} instead.
     *
     * @param \Generated\Shared\Transfer\CategoryCriteriaTransfer $categoryCriteriaTransfer
     *
     * @return \Generated\Shared\Transfer\CategoryCollectionTransfer
     */
    public function getCategoriesByCriteria(CategoryCriteriaTransfer $categoryCriteriaTransfer): CategoryCollectionTransfer
    {
        return $this->getCategoryCollection($categoryCriteriaTransfer);
    }

    public function getCategoryCollection(CategoryCriteriaTransfer $categoryCriteriaTransfer): CategoryCollectionTransfer
    {
        $categoryCollectionTransfer = new CategoryCollectionTransfer();
        $categoryQuery = $this->getFactory()->createCategoryQuery();
        $paginationTransfer = $categoryCriteriaTransfer->getPagination();

        if (!$paginationTransfer) {
            $categoryQuery->leftJoinWithNode()
                ->leftJoinWithSpyCategoryStore()
                ->leftjoinWithAttribute();
        }

        $categoryQuery = $this->applyCategoryFilters($categoryQuery, $categoryCriteriaTransfer);
        $categoryQuery = $this->applyCategorySorting($categoryQuery, $categoryCriteriaTransfer);

        if ($paginationTransfer !== null) {
            $categoryQuery = $this->applyCategoryPagination($categoryQuery, $paginationTransfer);
            $categoryCollectionTransfer->setPagination($paginationTransfer);
        }

        return $this->getFactory()
            ->createCategoryMapper()
            ->mapCategoryCollection(
                $categoryQuery->find(),
                $categoryCollectionTransfer,
                $categoryCriteriaTransfer,
            );
    }

    /**
     * @param int $idCategoryNode
     * @param \Generated\Shared\Transfer\LocaleTransfer $localeTransfer
     *
     * @return string
     */
    public function getNodePath(int $idCategoryNode, LocaleTransfer $localeTransfer)
    {
        $nodePathQuery = $this->queryNodePathWithRootNode(
            $idCategoryNode,
            $localeTransfer->getIdLocaleOrFail(),
            static::NODE_PATH_ZERO_DEPTH,
        );

        return $this->generateNodePathString($nodePathQuery, static::NODE_PATH_GLUE);
    }

    /**
     * @param array<int> $categoryNodeIds
     * @param \Generated\Shared\Transfer\LocaleTransfer $localeTransfer
     *
     * @return array<int, string>
     */
    public function getNodePathsIndexedByIdCategoryNode(array $categoryNodeIds, LocaleTransfer $localeTransfer): array
    {
        if ($categoryNodeIds === []) {
            return [];
        }

        /** @var \Propel\Runtime\Collection\ArrayCollection<int, array<string, mixed>> $nodePathRows */
        $nodePathRows = $this->getFactory()->createCategoryNodeQuery()
            ->useClosureTableQuery()
                ->filterByFkCategoryNodeDescendant_In($categoryNodeIds)
                ->filterByDepth(static::NODE_PATH_ZERO_DEPTH, Criteria::NOT_EQUAL)
                ->orderByFkCategoryNodeDescendant(Criteria::DESC)
                ->orderByDepth(Criteria::DESC)
            ->endUse()
            ->useCategoryQuery()
                ->useAttributeQuery()
                    ->filterByFkLocale($localeTransfer->getIdLocaleOrFail())
                ->endUse()
            ->endUse()
            ->select([SpyCategoryClosureTableTableMap::COL_FK_CATEGORY_NODE_DESCENDANT, SpyCategoryAttributeTableMap::COL_NAME])
            ->find();

        $pathTokensIndexedByIdCategoryNode = array_fill_keys($categoryNodeIds, []);
        foreach ($nodePathRows as $nodePathRow) {
            $idCategoryNode = (int)$nodePathRow[SpyCategoryClosureTableTableMap::COL_FK_CATEGORY_NODE_DESCENDANT];
            $pathTokensIndexedByIdCategoryNode[$idCategoryNode][] = $nodePathRow[SpyCategoryAttributeTableMap::COL_NAME];
        }

        return array_map(
            static fn (array $pathTokens): string => implode(static::NODE_PATH_GLUE, $pathTokens),
            $pathTokensIndexedByIdCategoryNode,
        );
    }

    public function getCategoryNodePath(int $idNode, LocaleTransfer $localeTransfer): string
    {
        $nodePathQuery = $this->queryNodePathWithoutRootNode(
            $idNode,
            $localeTransfer->getIdLocaleOrFail(),
            static::NODE_PATH_NULL_DEPTH,
        );

        return $this->generateNodePathString($nodePathQuery, static::CATEGORY_NODE_PATH_GLUE);
    }

    protected function generateNodePathString(SpyCategoryNodeQuery $nodePathQuery, string $glue): string
    {
        $nodePathQuery = $nodePathQuery
            ->clearSelectColumns()
            ->addSelectColumn(static::COL_CATEGORY_NAME);

        /** @var array<string> $pathTokens */
        $pathTokens = $nodePathQuery->find();

        return implode($glue, $pathTokens);
    }

    protected function queryNodePathWithRootNode(
        int $idNode,
        int $idLocale,
        ?int $depth = self::NODE_PATH_NULL_DEPTH
    ): SpyCategoryNodeQuery {
        $categoryNodeQuery = $this->getFactory()->createCategoryNodeQuery();
        $categoryNodeQuery
            ->useClosureTableQuery()
                ->orderByFkCategoryNodeDescendant(Criteria::DESC)
                ->orderByDepth(Criteria::DESC)
                ->filterByFkCategoryNodeDescendant($idNode)
                ->filterByDepth($depth, Criteria::NOT_EQUAL)
            ->endUse()
            ->useCategoryQuery()
                ->useAttributeQuery()
                    ->filterByFkLocale($idLocale)
                ->endUse()
            ->endUse()
            ->setFormatter(new PropelArraySetFormatter());

        return $categoryNodeQuery;
    }

    protected function queryNodePathWithoutRootNode(
        int $idNode,
        int $idLocale,
        ?int $depth = self::NODE_PATH_NULL_DEPTH
    ): SpyCategoryNodeQuery {
        return $this->queryNodePathWithRootNode($idNode, $idLocale, $depth)
            ->filterByIsRoot((string)static::IS_NOT_ROOT_NODE);
    }

    public function checkSameLevelCategoryByNameExists(string $nodeName, CategoryTransfer $categoryTransfer): bool
    {
        $categoryNodeQuery = $this->getFactory()->createCategoryNodeQuery();
        $categoryNodeQuery = $this->applyParentCategoryNodeFilter($categoryNodeQuery, $categoryTransfer);

        $categoryNodeQuery->setIgnoreCase(true)
            ->useCategoryQuery()
                ->filterByIdCategory($categoryTransfer->getIdCategory(), Criteria::NOT_EQUAL)
                ->useAttributeQuery()
                    ->filterByName($nodeName)
                ->endUse()
            ->endUse();

        return $categoryNodeQuery->exists();
    }

    public function findCategoryById(int $idCategory): ?CategoryTransfer
    {
        $spyCategoryEntity = $this->getFactory()
            ->createCategoryQuery()
            ->leftJoinWithNode()
            ->leftJoinWithAttribute()
            ->findByIdCategory($idCategory)
            ->getFirst();

        if ($spyCategoryEntity === null) {
            return null;
        }

        return $this->getFactory()->createCategoryMapper()->mapCategoryWithRelations(
            $spyCategoryEntity,
            new CategoryTransfer(),
        );
    }

    /**
     * @param int $idCategoryNode
     *
     * @return array<int>
     */
    public function getChildCategoryNodeIdsByCategoryNodeId(int $idCategoryNode): array
    {
        return $this->getFactory()
            ->createCategoryClosureTableQuery()
            ->select(SpyCategoryClosureTableTableMap::COL_FK_CATEGORY_NODE_DESCENDANT)
            ->findByFkCategoryNode($idCategoryNode)
            ->getData();
    }

    /**
     * @param int $idCategoryNode
     *
     * @return array<int>
     */
    public function getParentCategoryNodeIdsByCategoryNodeId(int $idCategoryNode): array
    {
        return $this->getFactory()
            ->createCategoryClosureTableQuery()
            ->select(SpyCategoryClosureTableTableMap::COL_FK_CATEGORY_NODE)
            ->findByFkCategoryNodeDescendant($idCategoryNode)
            ->getData();
    }

    public function findCategoryByCriteria(CategoryCriteriaTransfer $categoryCriteriaTransfer): ?CategoryTransfer
    {
        $categoryQuery = $this->getFactory()->createCategoryQuery();
        $categoryQuery = $this->applyCategoryFilters($categoryQuery, $categoryCriteriaTransfer);

        $categoryEntity = $categoryQuery->leftJoinWithAttribute()->find()->getFirst();
        if ($categoryEntity === null) {
            return null;
        }

        return $this->getFactory()
            ->createCategoryMapper()
            ->mapCategoryWithRelations($categoryEntity, new CategoryTransfer());
    }

    public function getCategoryNodeChildCountByParentNodeId(CategoryTransfer $categoryTransfer): int
    {
        return $this->getFactory()
            ->createCategoryClosureTableQuery()
            ->leftJoinWithDescendantNode()
            ->useNodeQuery('node')
                ->filterByFkCategory($categoryTransfer->getIdCategoryOrFail())
            ->endUse()
            ->useDescendantNodeQuery()
                ->leftJoinWithCategory()
            ->endUse()
            ->filterByDepth(0, Criteria::NOT_EQUAL)
            ->count();
    }

    /**
     * @param \Generated\Shared\Transfer\CategoryTransfer $categoryTransfer
     * @param \Generated\Shared\Transfer\CategoryCriteriaTransfer $categoryCriteriaTransfer
     *
     * @return array<int>
     */
    public function getDescendantCategoryIdsByIdCategory(
        CategoryTransfer $categoryTransfer,
        CategoryCriteriaTransfer $categoryCriteriaTransfer
    ): array {
        $categoryClosureTableQuery = $this->buildCategoryClosureTableQueryByIdCategory(
            $categoryTransfer,
            $categoryCriteriaTransfer,
        );

        $categoryIds = [];
        $categoryClosureTableEntities = $categoryClosureTableQuery->find();

        if (!$categoryClosureTableEntities->count()) {
            return $categoryIds;
        }

        foreach ($categoryClosureTableEntities as $categoryClosureTableEntity) {
            $categoryIds[] = $categoryClosureTableEntity->getDescendantNode()->getCategory()->getIdCategory();
        }

        return $categoryIds;
    }

    /**
     * @param \Generated\Shared\Transfer\CategoryTransfer $categoryTransfer
     * @param \Generated\Shared\Transfer\CategoryCriteriaTransfer $categoryCriteriaTransfer
     *
     * @return array<int>
     */
    public function getDescendantCategoryNodeIdsByIdCategory(
        CategoryTransfer $categoryTransfer,
        CategoryCriteriaTransfer $categoryCriteriaTransfer
    ): array {
        $categoryClosureTableQuery = $this->buildCategoryClosureTableQueryByIdCategory(
            $categoryTransfer,
            $categoryCriteriaTransfer,
        );

        $categoryNodeIds = [];
        $categoryClosureTableEntities = $categoryClosureTableQuery->find();

        if (!$categoryClosureTableEntities->count()) {
            return $categoryNodeIds;
        }

        foreach ($categoryClosureTableEntities as $categoryClosureTableEntity) {
            $categoryNodeIds[] = $categoryClosureTableEntity->getDescendantNode()->getIdCategoryNode();
        }

        return $categoryNodeIds;
    }

    /**
     * @param \Generated\Shared\Transfer\CategoryTransfer $categoryTransfer
     * @param \Generated\Shared\Transfer\CategoryCriteriaTransfer $categoryCriteriaTransfer
     *
     * @return array<array<\Generated\Shared\Transfer\NodeTransfer>>
     */
    public function getCategoryNodeChildNodesCollectionIndexedByParentNodeId(
        CategoryTransfer $categoryTransfer,
        CategoryCriteriaTransfer $categoryCriteriaTransfer
    ): array {
        /** @var \Orm\Zed\Category\Persistence\SpyCategoryClosureTableQuery $categoryClosureTableQuery */
        $categoryClosureTableQuery = $this->getFactory()
            ->createCategoryClosureTableQuery()
            ->leftJoinWithDescendantNode()
            ->useNodeQuery('node')
                ->filterByFkCategory($categoryTransfer->getIdCategoryOrFail())
            ->endUse();

        $categoryClosureTableQuery
            ->useDescendantNodeQuery()
                ->leftJoinWithCategory()
                ->orderByNodeOrder(Criteria::DESC)
                ->orderByIdCategoryNode()
            ->endUse();

        $this->applyCategoryClosureTableFilters($categoryClosureTableQuery, $categoryCriteriaTransfer);

        $categoryClosureTableEntities = $categoryClosureTableQuery->find();

        if (!$categoryClosureTableEntities->count()) {
            return [];
        }

        $categoryMapper = $this->getFactory()->createCategoryMapper();
        $categoryNodes = [];
        foreach ($categoryClosureTableEntities as $categoryClosureTableEntity) {
            $nodeTransfer = $categoryMapper->mapCategoryNodeEntityToNodeTransferWithCategoryRelation(
                $categoryClosureTableEntity->getDescendantNode(),
                new NodeTransfer(),
            );
            $categoryNodes[$nodeTransfer->getFkParentCategoryNode()][] = $nodeTransfer;
        }

        return $categoryNodes;
    }

    /**
     * @param \Generated\Shared\Transfer\CategoryNodeUrlCriteriaTransfer $categoryNodeUrlCriteriaTransfer
     *
     * @return array<\Generated\Shared\Transfer\UrlTransfer>
     */
    public function getCategoryNodeUrls(CategoryNodeUrlCriteriaTransfer $categoryNodeUrlCriteriaTransfer): array
    {
        $categoryNodeIds = $categoryNodeUrlCriteriaTransfer->getCategoryNodeIds();
        if (!$categoryNodeIds) {
            $urlQuery = $this->getFactory()
                ->createUrlQuery()
                ->joinSpyLocale()
                ->withColumn(static::COL_LOCALE_NAME);

            $urlTransfers = [];
            foreach ($urlQuery->setFormatter(new ArrayFormatter())->find() as $urlArray) {
                $urlTransfers[] = (new UrlTransfer())->fromArray($urlArray, true);
            }

            return $urlTransfers;
        }

        $categoryNodeIds = array_unique($categoryNodeIds);
        $urlTransfers = [];

        $spyUrl = new SpyUrl();
        $urlFields = $spyUrl->toArray();
        foreach (array_chunk($categoryNodeIds, $this->getFactory()->getConfig()->getBatchReadChunkSize()) as $categoryNodeIdsChunk) {
            $urlQuery = $this->getFactory()
                ->createUrlQuery()
                ->joinSpyLocale()
                ->withColumn(static::COL_LOCALE_NAME)
                ->filterByFkResourceCategorynode_In($categoryNodeIdsChunk)
                ->select(array_keys($urlFields));

            foreach ($urlQuery->setFormatter(new OptimizedSimpleArrayFormatter())->find() as $urlArray) {
                $urlTransfers[] = (new UrlTransfer())->fromArray($urlArray, true);
            }
        }

        return $urlTransfers;
    }

    public function getCategoryNodeUrlPathParts(CategoryNodeUrlPathCriteriaTransfer $categoryNodeUrlPathCriteriaTransfer): array
    {
        $depth = $categoryNodeUrlPathCriteriaTransfer->getOnlyParents() ? 0 : null;

        $nodeQuery = $this->getFactory()->createCategoryNodeQuery();
        if ($categoryNodeUrlPathCriteriaTransfer->getExcludeRootNode()) {
            $nodeQuery->filterByIsRoot(false);
        }

        /** @var \Propel\Runtime\Collection\ObjectCollection $nodeCollection */
        $nodeCollection = $nodeQuery
            ->useClosureTableQuery()
                ->orderByFkCategoryNodeDescendant(Criteria::DESC)
                ->orderByDepth(Criteria::DESC)
                ->filterByFkCategoryNodeDescendant($categoryNodeUrlPathCriteriaTransfer->getIdCategoryNodeOrFail())
                ->filterByDepth($depth, Criteria::NOT_EQUAL)
            ->endUse()
            ->useCategoryQuery()
                ->useAttributeQuery()
                    ->filterByFkLocale($categoryNodeUrlPathCriteriaTransfer->getIdLocaleOrFail())
                ->endUse()
            ->endUse()
            ->withColumn(SpyCategoryNodeTableMap::COL_FK_CATEGORY, static::KEY_FK_CATEGORY)
            ->withColumn(SpyCategoryNodeTableMap::COL_ID_CATEGORY_NODE, static::KEY_ID_CATEGORY_NODE)
            ->withColumn(SpyCategoryClosureTableTableMap::COL_FK_CATEGORY_NODE_DESCENDANT, static::KEY_FK_CATEGORY_NODE_DESCENDANT)
            ->withColumn(SpyCategoryAttributeTableMap::COL_NAME, static::KEY_NAME)
            ->withColumn(SpyCategoryTableMap::COL_CATEGORY_KEY, static::KEY_CATEGORY_KEY)
            ->withColumn(SpyCategoryAttributeTableMap::COL_FK_LOCALE, static::COL_FK_LOCALE)
            ->find();

        return $nodeCollection->toArray();
    }

    public function getBulkCategoryNodeUrlPathParts(
        CategoryNodeUrlPathCriteriaTransfer $categoryNodeUrlPathCriteriaTransfer
    ): array {
        $categoryNodeQuery = $this->getFactory()->createCategoryNodeQuery();

        if ($categoryNodeUrlPathCriteriaTransfer->getExcludeRootNode()) {
            $categoryNodeQuery->filterByIsRoot(false);
        }

        /** @var \Propel\Runtime\Collection\ObjectCollection $categoryNodeCollection */
        $categoryNodeCollection = $categoryNodeQuery
            ->useClosureTableQuery()
                ->orderByFkCategoryNodeDescendant(Criteria::DESC)
                ->orderByDepth(Criteria::DESC)
                ->filterByFkCategoryNodeDescendant_In($categoryNodeUrlPathCriteriaTransfer->getCategoryNodeDescendantIds())
                ->filterByDepth($categoryNodeUrlPathCriteriaTransfer->getOnlyParents() ? 0 : null, Criteria::NOT_EQUAL)
            ->endUse()
            ->useCategoryQuery()
                ->useAttributeQuery()
                    ->filterByFkLocale($categoryNodeUrlPathCriteriaTransfer->getIdLocaleOrFail())
                ->endUse()
            ->endUse()
            ->withColumn(SpyCategoryNodeTableMap::COL_FK_CATEGORY, static::KEY_FK_CATEGORY)
            ->withColumn(SpyCategoryNodeTableMap::COL_ID_CATEGORY_NODE, static::KEY_ID_CATEGORY_NODE)
            ->withColumn(SpyCategoryClosureTableTableMap::COL_FK_CATEGORY_NODE_DESCENDANT, static::KEY_FK_CATEGORY_NODE_DESCENDANT)
            ->withColumn(SpyCategoryAttributeTableMap::COL_NAME, static::KEY_NAME)
            ->withColumn(SpyCategoryTableMap::COL_CATEGORY_KEY, static::KEY_CATEGORY_KEY)
            ->withColumn(SpyCategoryAttributeTableMap::COL_FK_LOCALE, static::COL_FK_LOCALE)
            ->withColumn(SpyCategoryNodeTableMap::COL_FK_PARENT_CATEGORY_NODE, static::KEY_FK_PARENT_CATEGORY_NODE)
            ->select([
                static::KEY_FK_CATEGORY,
                static::KEY_ID_CATEGORY_NODE,
                static::KEY_FK_CATEGORY_NODE_DESCENDANT,
                static::KEY_NAME,
                static::KEY_CATEGORY_KEY,
                static::COL_FK_LOCALE,
                static::KEY_FK_PARENT_CATEGORY_NODE,
            ])
            ->find();

        return $categoryNodeCollection->toArray();
    }

    public function getCategoryNodesWithRelativeNodes(
        CategoryNodeCriteriaTransfer $categoryNodeCriteriaTransfer
    ): NodeCollectionTransfer {
        $nodeCollectionTransfer = new NodeCollectionTransfer();
        $categoryNodeIds = $categoryNodeCriteriaTransfer->requireCategoryNodeIds()->getCategoryNodeIds();

        if ($categoryNodeIds === []) {
            return $nodeCollectionTransfer;
        }

        $relatedCategoryNodesIds = $this->getRelatedCategoryNodeIdsByCategoryNodeIds($categoryNodeIds);
        if ($relatedCategoryNodesIds === []) {
            return $nodeCollectionTransfer;
        }

        $mapper = $this->getFactory()->createCategoryMapper();
        $allNodes = [];

        foreach (array_chunk($relatedCategoryNodesIds, $this->getFactory()->getConfig()->getBatchReadChunkSize()) as $relatedCategoryNodesIdsChunk) {
            /** @var \Orm\Zed\Category\Persistence\SpyCategoryNodeQuery $categoryNodeQuery */
            $categoryNodeQuery = $this->getFactory()
                ->createCategoryNodeQuery()
                ->leftJoinWithCategory()
                ->filterByIdCategoryNode_In($relatedCategoryNodesIdsChunk);

            $categoryNodeQuery
                ->orderByNodeOrder(Criteria::DESC)
                ->orderByIdCategoryNode()
                ->distinct();

            if ($categoryNodeCriteriaTransfer->getIsActive() !== null) {
                $categoryNodeQuery->useCategoryQuery(null, Criteria::LEFT_JOIN)
                    ->filterByIsActive($categoryNodeCriteriaTransfer->getIsActive())
                    ->endUse();
            }

            if ($categoryNodeCriteriaTransfer->getIsInMenu() !== null) {
                $categoryNodeQuery->useCategoryQuery(null, Criteria::LEFT_JOIN)
                    ->filterByIsInMenu($categoryNodeCriteriaTransfer->getIsInMenu())
                    ->endUse();
            }

            /** @var \Propel\Runtime\Collection\ArrayCollection $categoryNodes */
            $categoryNodes = $categoryNodeQuery
                ->setFormatter(new ArrayFormatter())
                ->find();

            $chunkNodeCollection = $mapper->mapCategoryNodeEntitiesToNodeCollectionTransfer(
                $categoryNodes,
                new NodeCollectionTransfer(),
            );

            foreach ($chunkNodeCollection->getNodes() as $node) {
                $allNodes[] = $node;
            }
        }

        $nodeCollectionTransfer->setNodes(new ArrayObject($allNodes));

        return $nodeCollectionTransfer;
    }

    /**
     * @module Locale
     *
     * @param array<int> $categoryIds
     *
     * @return array<int, array<\Generated\Shared\Transfer\CategoryLocalizedAttributesTransfer>>
     */
    public function getCategoryAttributesByCategoryIdsGroupByIdCategory(array $categoryIds): array
    {
        if ($categoryIds === []) {
            return [];
        }

        $mapper = $this->getFactory()->createCategoryLocalizedAttributeMapper();
        $allCategoryAttributes = [];

        $selectFields = (new SpyCategoryAttribute())->toArray();
        foreach (array_chunk($categoryIds, $this->getFactory()->getConfig()->getBatchReadChunkSize()) as $categoryIdsChunk) {
            $categoryAttributeEntities = $this->getFactory()
                ->createCategoryAttributeQuery()
                ->filterByFkCategory_In($categoryIdsChunk)
                ->setFormatter(new OptimizedSimpleArrayFormatter())
                ->select(array_keys($selectFields))
                ->find();

            $chunkAttributes = $mapper->mapCategoryAttributeEntitiesToCategoryLocalizedAttributesTransfersGroupedByIdCategory($categoryAttributeEntities);

            foreach ($chunkAttributes as $categoryId => $attributes) {
                if (!isset($allCategoryAttributes[$categoryId])) {
                    $allCategoryAttributes[$categoryId] = $attributes;

                    continue;
                }

                $allCategoryAttributes[$categoryId] = array_merge($allCategoryAttributes[$categoryId], $attributes);
            }
        }

        return $allCategoryAttributes;
    }

    /**
     * @module Store
     *
     * @param array<int> $categoryIds
     *
     * @return array<\Generated\Shared\Transfer\StoreRelationTransfer>
     */
    public function getCategoryStoreRelationsByCategoryIds(array $categoryIds): array
    {
        if ($categoryIds === []) {
            return [];
        }

        $mapper = $this->getFactory()->createCategoryStoreRelationMapper();
        $allStoreRelations = [];
        $selectFields = (new SpyCategoryStore())->toArray();
        foreach (array_chunk($categoryIds, $this->getFactory()->getConfig()->getBatchReadChunkSize()) as $categoryIdsChunk) {
            $categoryStoreEntities = $this->getFactory()
                ->createCategoryStoreQuery()
                ->filterByFkCategory_In($categoryIdsChunk)
                ->setFormatter(new OptimizedSimpleArrayFormatter())
                ->select(array_keys($selectFields))
                ->find();

            $chunkStoreRelations = $mapper->mapCategoryStoreEntitiesToStoreRelationTransfers($categoryStoreEntities);
            $allStoreRelations = array_merge($allStoreRelations, $chunkStoreRelations);
        }

        return $allStoreRelations;
    }

    /**
     * @module Locale
     * @module Store
     * @module Url
     *
     * @param \Generated\Shared\Transfer\CategoryNodeCriteriaTransfer $categoryNodeCriteriaTransfer
     *
     * @return \Generated\Shared\Transfer\NodeCollectionTransfer
     */
    public function getCategoryNodes(CategoryNodeCriteriaTransfer $categoryNodeCriteriaTransfer): NodeCollectionTransfer
    {
        $categoryNodeQuery = $this->getFactory()
            ->createCategoryNodeQuery();

        /** @var \Orm\Zed\Category\Persistence\SpyCategoryNodeQuery $categoryNodeQuery */
        $categoryNodeQuery = $this->setCategoryNodeFilters($categoryNodeQuery, $categoryNodeCriteriaTransfer);
        /** @var \Propel\Runtime\Collection\ObjectCollection<\Orm\Zed\Category\Persistence\SpyCategoryNode> $categoryNodeCollection */
        $categoryNodeCollection = $categoryNodeQuery->find();

        if (!$categoryNodeCriteriaTransfer->getWithRelations()) {
            return $this->getFactory()
                ->createCategoryNodeMapper()
                ->mapNodeCollection($categoryNodeCollection, new NodeCollectionTransfer());
        }

        /** @var \Propel\Runtime\Collection\ArrayCollection $categoryNodeCollection */
        $categoryNodeCollection = $categoryNodeQuery
            ->leftJoinWithSpyUrl()
            ->leftJoinWithCategory()
            ->setFormatter(new ArrayFormatter())
            ->find();

        return $this->getFactory()
            ->createCategoryMapper()
            ->mapCategoryNodeEntitiesToNodeCollectionTransfer(
                $categoryNodeCollection,
                new NodeCollectionTransfer(),
            );
    }

    /**
     * @param \Orm\Zed\Category\Persistence\SpyCategoryNodeQuery $categoryNodeQuery
     * @param \Generated\Shared\Transfer\CategoryNodeCriteriaTransfer $categoryNodeCriteriaTransfer
     *
     * @return \Orm\Zed\Category\Persistence\SpyCategoryNodeQuery|\Propel\Runtime\ActiveQuery\ModelCriteria
     */
    protected function setCategoryNodeFilters(
        SpyCategoryNodeQuery $categoryNodeQuery,
        CategoryNodeCriteriaTransfer $categoryNodeCriteriaTransfer
    ) {
        if ($categoryNodeCriteriaTransfer->getCategoryNodeIds()) {
            $categoryNodeQuery->filterByIdCategoryNode_In($categoryNodeCriteriaTransfer->getCategoryNodeIds());
        }

        if ($categoryNodeCriteriaTransfer->getIsActive() !== null) {
            $categoryNodeQuery
                ->useCategoryQuery(null, Criteria::LEFT_JOIN)
                    ->filterByIsActive($categoryNodeCriteriaTransfer->getIsActive())
                ->endUse();
        }

        $categoryTemplateIds = $categoryNodeCriteriaTransfer->getCategoryTemplateIds();
        if (count($categoryTemplateIds) !== 0) {
            $categoryNodeQuery
                ->useCategoryQuery()
                    ->filterByFkCategoryTemplate_In($categoryTemplateIds)
                ->endUse();
        }

        if ($categoryNodeCriteriaTransfer->getIsRoot() !== null) {
            $categoryNodeQuery->filterByIsRoot($categoryNodeCriteriaTransfer->getIsRoot());
        }

        if ($categoryNodeCriteriaTransfer->getCategoryIds()) {
            $categoryNodeQuery->filterByFkCategory_In($categoryNodeCriteriaTransfer->getCategoryIds());
        }

        if ($categoryNodeCriteriaTransfer->getIsMain() !== null) {
            $categoryNodeQuery->filterByIsMain($categoryNodeCriteriaTransfer->getIsMain());
        }

        if ($categoryNodeCriteriaTransfer->getParentCategoryNodeIds()) {
            $categoryNodeQuery->filterByFkParentCategoryNode_In($categoryNodeCriteriaTransfer->getParentCategoryNodeIds());
        }

        $filterTransfer = $categoryNodeCriteriaTransfer->getFilter();
        if ($filterTransfer !== null) {
            $categoryNodeQuery = $this
                ->buildQueryFromCriteria($categoryNodeQuery, $filterTransfer)
                ->setFormatter(ModelCriteria::FORMAT_OBJECT);
        }

        return $categoryNodeQuery;
    }

    public function getCategoryStoreRelationByIdCategoryNode(int $idCategoryNode): StoreRelationTransfer
    {
        $storeRelationTransfer = new StoreRelationTransfer();

        /** @var \Propel\Runtime\Collection\ObjectCollection<\Orm\Zed\Category\Persistence\SpyCategoryStore> $categoryStoreEntities */
        $categoryStoreEntities = $this->getFactory()
            ->createCategoryStoreQuery()
            ->joinWithSpyCategory()
            ->useSpyCategoryQuery()
                ->joinWithNode()
                ->useNodeQuery()
                    ->filterByIdCategoryNode($idCategoryNode)
                ->endUse()
            ->endUse()
            ->find();

        if (!$categoryStoreEntities->count()) {
            return $storeRelationTransfer;
        }

        return $this->getFactory()
            ->createCategoryStoreRelationMapper()
            ->mapCategoryStoreEntitiesToStoreRelationTransfer(
                $categoryStoreEntities,
                $storeRelationTransfer,
            );
    }

    public function findCategoryNodeByIdCategoryNode(int $idCategoryNode): ?NodeTransfer
    {
        $categoryNodeEntity = $this->getFactory()
            ->createCategoryNodeQuery()
            ->filterByIdCategoryNode($idCategoryNode)
            ->findOne();

        if (!$categoryNodeEntity) {
            return null;
        }

        return $this->getFactory()
            ->createCategoryNodeMapper()
            ->mapCategoryNode($categoryNodeEntity, new NodeTransfer());
    }

    public function getCategoryDeleteCollection(
        CategoryCollectionDeleteCriteriaTransfer $categoryCollectionDeleteCriteriaTransfer
    ): CategoryCollectionTransfer {
        $categoryCollectionTransfer = new CategoryCollectionTransfer();
        $categoryQuery = $this->getFactory()
            ->createCategoryQuery()
            ->leftJoinWithNode()
            ->leftJoinWithSpyCategoryStore()
            ->leftjoinWithAttribute();
        $categoryEntities = $this->applyCategoryDeleteFilters($categoryQuery, $categoryCollectionDeleteCriteriaTransfer)->find();
        if (!$categoryEntities->count()) {
            return $categoryCollectionTransfer;
        }

        return $this->getFactory()->createCategoryMapper()->mapCategoryCollection($categoryEntities, $categoryCollectionTransfer);
    }

    /**
     * @param array<int> $categoryNodeIds
     *
     * @return array<int>
     */
    public function getCategoryNodeIdsWithZeroDepthCategoryClosureTableEntities(array $categoryNodeIds): array
    {
        return $this->getFactory()
            ->createCategoryClosureTableQuery()
            ->filterByFkCategoryNode_In($categoryNodeIds)
            ->filterByDepth(static::NODE_PATH_ZERO_DEPTH)
            ->select(SpyCategoryClosureTableTableMap::COL_FK_CATEGORY_NODE)
            ->find()
            ->getData();
    }

    public function isCategoryUuidSupported(): bool
    {
        return SpyCategoryTableMap::getTableMap()->hasColumn(static::COLUMN_UUID);
    }

    protected function applyCategoryFilters(SpyCategoryQuery $categoryQuery, CategoryCriteriaTransfer $categoryCriteriaTransfer): SpyCategoryQuery
    {
        if ($categoryCriteriaTransfer->getCategoryConditions() === null) {
            return $this->applyCategoryFiltersDeprecated($categoryQuery, $categoryCriteriaTransfer);
        }

        $categoryConditionsTransfer = $categoryCriteriaTransfer->getCategoryConditionsOrFail();

        if ($categoryConditionsTransfer->getCategoryKeys()) {
            $categoryQuery->where(
                'LOWER(' . SpyCategoryTableMap::COL_CATEGORY_KEY . ') IN ?',
                array_map('mb_strtolower', $categoryConditionsTransfer->getCategoryKeys()),
            );
        }

        if ($categoryConditionsTransfer->getCategoryIds()) {
            $categoryQuery->filterByIdCategory_In($categoryConditionsTransfer->getCategoryIds());
        }

        if ($this->isCategoryUuidSupported() && $categoryConditionsTransfer->getUuids()) {
            $categoryQuery->filterByUuid_In($categoryConditionsTransfer->getUuids());
        }

        if ($categoryConditionsTransfer->getIsMain() !== null) {
            $categoryQuery
                ->useNodeQuery('node', Criteria::LEFT_JOIN)
                    ->filterByIsMain($categoryConditionsTransfer->getIsMain())
                ->endUse();
        }

        if ($categoryConditionsTransfer->getIsRoot() !== null) {
            $categoryQuery
                ->useNodeQuery('node', Criteria::LEFT_JOIN)
                ->filterByIsRoot($categoryConditionsTransfer->getIsRoot())
                ->endUse();
        }

        if ($categoryConditionsTransfer->getLocaleNames()) {
            $categoryQuery
                ->useAttributeQuery(null, Criteria::LEFT_JOIN)
                    ->useLocaleQuery()
                        ->filterByLocaleName_In($categoryConditionsTransfer->getLocaleNames())
                    ->endUse()
                ->endUse();
        }

        if ($categoryConditionsTransfer->getCategoryNodeIds()) {
            $categoryQuery
                ->joinWithNode()
                ->useNodeQuery()
                    ->filterByIdCategoryNode_In($categoryConditionsTransfer->getCategoryNodeIds())
                ->endUse();
        }

        if ($categoryConditionsTransfer->getLocaleIds()) {
            $categoryQuery
                ->joinWithAttribute()
                ->useAttributeQuery()
                    ->filterByFkLocale_In($categoryConditionsTransfer->getLocaleIds())
                ->endUse();
        }

        if ($categoryConditionsTransfer->getWithNodes()) {
            $categoryQuery->leftJoinNode();
        }

        return $categoryQuery;
    }

    protected function applyCategoryClosureTableFilters(
        SpyCategoryClosureTableQuery $categoryClosureTableQuery,
        CategoryCriteriaTransfer $categoryCriteriaTransfer
    ): SpyCategoryClosureTableQuery {
        if ($categoryCriteriaTransfer->getLocaleName()) {
            $categoryClosureTableQuery
                ->useDescendantNodeQuery()
                    ->joinWithSpyUrl()
                    ->useCategoryQuery()
                        ->joinWithAttribute()
                        ->useAttributeQuery()
                            ->joinWithLocale()
                            ->useLocaleQuery()
                                ->filterByLocaleName($categoryCriteriaTransfer->getLocaleName())
                            ->endUse()
                        ->endUse()
                        ->joinWithCategoryTemplate()
                        ->joinWithSpyCategoryStore()
                        ->useSpyCategoryStoreQuery(null, Criteria::LEFT_JOIN)
                           ->leftJoinWithSpyStore()
                        ->endUse()
                    ->endUse()
                ->endUse();
        }

        if ($categoryCriteriaTransfer->getWithChildren()) {
            $categoryClosureTableQuery->filterByDepth(static::DEPTH_WITH_CHILDREN_RELATIONS);
        }

        return $categoryClosureTableQuery;
    }

    protected function applyParentCategoryNodeFilter(SpyCategoryNodeQuery $categoryNodeQuery, CategoryTransfer $categoryTransfer): SpyCategoryNodeQuery
    {
        $parentCategoryNodeTransfer = $categoryTransfer->getParentCategoryNode();
        if ($parentCategoryNodeTransfer === null) {
            $categoryNodeQuery
                ->filterByFkParentCategoryNode(null)
                ->filterByIsRoot(true);

            return $categoryNodeQuery;
        }

        $categoryNodeQuery->filterByFkParentCategoryNode($parentCategoryNodeTransfer->getIdCategoryNodeOrFail());

        return $categoryNodeQuery;
    }

    protected function buildCategoryClosureTableQueryByIdCategory(
        CategoryTransfer $categoryTransfer,
        CategoryCriteriaTransfer $categoryCriteriaTransfer
    ): SpyCategoryClosureTableQuery {
        $categoryClosureTableQuery = $this->getFactory()
            ->createCategoryClosureTableQuery()
            ->leftJoinWithDescendantNode()
            ->useNodeQuery('node')
                ->filterByFkCategory($categoryTransfer->getIdCategoryOrFail())
            ->endUse()
            ->useDescendantNodeQuery()
                ->leftJoinWithCategory()
                ->orderByNodeOrder(Criteria::DESC)
                ->orderByIdCategoryNode()
            ->endUse()
            ->filterByDepth(0, Criteria::NOT_EQUAL);

        $paginationTransfer = $categoryCriteriaTransfer->getPagination();
        if (!$paginationTransfer) {
            return $categoryClosureTableQuery;
        }

        if ($paginationTransfer->getLimit() !== null && $paginationTransfer->getOffset() !== null) {
            $categoryClosureTableQuery
                ->limit($paginationTransfer->getLimit())
                ->offset($paginationTransfer->getOffset());
        }

        return $categoryClosureTableQuery;
    }

    /**
     * @param \Generated\Shared\Transfer\CategoryNodeCriteriaTransfer $categoryNodeCriteriaTransfer
     *
     * @return array<int, array<string, string>>
     */
    public function getAscendantCategoryKeys(CategoryNodeCriteriaTransfer $categoryNodeCriteriaTransfer): array
    {
        $categoryNodeQuery = $this->getFactory()
            ->createCategoryNodeQuery()
            ->useClosureTableQuery()
                ->orderByFkCategoryNodeDescendant(Criteria::DESC)
                ->orderByDepth(Criteria::DESC)
                ->withColumn(SpyCategoryClosureTableTableMap::COL_FK_CATEGORY_NODE_DESCENDANT, static::KEY_ID_CATEGORY_NODE)
            ->endUse()
            ->joinWithCategory()
            ->withColumn(SpyCategoryTableMap::COL_CATEGORY_KEY, static::KEY_CATEGORY_KEY)
            ->select([
                static::KEY_ID_CATEGORY_NODE,
                static::KEY_CATEGORY_KEY,
            ]);

        $categoryNodeQuery = $this->applyAscendantCategoryKeyFilters($categoryNodeQuery, $categoryNodeCriteriaTransfer);
        /** @var \Propel\Runtime\Collection\ArrayCollection $categoryNodeCollection */
        $categoryNodeCollection = $categoryNodeQuery->find();

        return $categoryNodeCollection->toArray();
    }

    protected function applyAscendantCategoryKeyFilters(
        SpyCategoryNodeQuery $categoryNodeQuery,
        CategoryNodeCriteriaTransfer $categoryNodeCriteriaTransfer
    ): SpyCategoryNodeQuery {
        if ($categoryNodeCriteriaTransfer->getCategoryNodeIds()) {
            $categoryNodeQuery
                ->useClosureTableQuery()
                    ->filterByFkCategoryNodeDescendant_In($categoryNodeCriteriaTransfer->getCategoryNodeIds())
                ->endUse();
        }

        return $categoryNodeQuery;
    }

    /**
     * @param array<int> $categoryNodeIds
     *
     * @return array<int>
     */
    protected function getRelatedCategoryNodeIdsByCategoryNodeIds(array $categoryNodeIds): array
    {
        $categoryNodeIdsImploded = implode(', ', $categoryNodeIds);

        /** @var literal-string $whereCategoryNodeDescendant */
        $whereCategoryNodeDescendant = sprintf('%s IN (%s)', SpyCategoryClosureTableTableMap::COL_FK_CATEGORY_NODE_DESCENDANT, $categoryNodeIdsImploded);

        /** @var literal-string $whereCategoryNode */
        $whereCategoryNode = sprintf('%s IN (%s)', SpyCategoryClosureTableTableMap::COL_FK_CATEGORY_NODE, $categoryNodeIdsImploded);

        $relatedCategoryNodesData = $this->getFactory()
            ->createCategoryClosureTableQuery()
            ->select([
                SpyCategoryClosureTableTableMap::COL_FK_CATEGORY_NODE_DESCENDANT,
                SpyCategoryClosureTableTableMap::COL_FK_CATEGORY_NODE,
            ])
            ->where($whereCategoryNodeDescendant)
            ->_or()
            ->where($whereCategoryNode)
            ->find()
            ->getData();

        $relatedCategoryNodesIds = [];
        foreach ($relatedCategoryNodesData as $relatedCategoryNodeData) {
            $relatedCategoryNodesIds[] = (int)$relatedCategoryNodeData[SpyCategoryClosureTableTableMap::COL_FK_CATEGORY_NODE];
            $relatedCategoryNodesIds[] = (int)$relatedCategoryNodeData[SpyCategoryClosureTableTableMap::COL_FK_CATEGORY_NODE_DESCENDANT];
        }

        return array_unique($relatedCategoryNodesIds);
    }

    protected function applyCategoryPagination(SpyCategoryQuery $categoryQuery, PaginationTransfer $paginationTransfer): SpyCategoryQuery
    {
        $paginationTransfer->setNbResults($categoryQuery->count());
        if ($paginationTransfer->getOffset() !== null && $paginationTransfer->getLimit() !== null) {
            return $categoryQuery
                ->limit($paginationTransfer->getLimitOrFail())
                ->offset($paginationTransfer->getOffsetOrFail());
        }

        return $categoryQuery;
    }

    protected function applyCategoryFiltersDeprecated(SpyCategoryQuery $categoryQuery, CategoryCriteriaTransfer $categoryCriteriaTransfer): SpyCategoryQuery
    {
        if ($categoryCriteriaTransfer->getIdCategory()) {
            $categoryQuery->filterByIdCategory($categoryCriteriaTransfer->getIdCategory());
        }

        if ($categoryCriteriaTransfer->getIsMain() !== null) {
            $categoryQuery
                ->useNodeQuery('node', Criteria::LEFT_JOIN)
                    ->filterByIsMain($categoryCriteriaTransfer->getIsMain())
                ->endUse();
        }

        if ($categoryCriteriaTransfer->getIsRoot() !== null) {
            $categoryQuery
                ->useNodeQuery('node', Criteria::LEFT_JOIN)
                    ->filterByIsRoot($categoryCriteriaTransfer->getIsRoot())
                ->endUse();
        }

        if ($categoryCriteriaTransfer->getLocaleName()) {
            $categoryQuery
                ->useAttributeQuery(null, Criteria::LEFT_JOIN)
                    ->useLocaleQuery()
                        ->filterByLocaleName($categoryCriteriaTransfer->getLocaleName())
                    ->endUse()
                ->endUse();
        }

        $idCategoryNode = $categoryCriteriaTransfer->getIdCategoryNode();
        if ($idCategoryNode) {
            $categoryQuery
                ->joinWithNode()
                ->useNodeQuery()
                    ->filterByIdCategoryNode($idCategoryNode)
                ->endUse();
        }

        if ($categoryCriteriaTransfer->getIdLocale()) {
            $categoryQuery
                ->joinWithAttribute()
                ->useAttributeQuery()
                    ->filterByFkLocale($categoryCriteriaTransfer->getIdLocale())
                ->endUse();
        }

        if ($categoryCriteriaTransfer->getWithNodes()) {
            $categoryQuery->leftJoinNode();
        }

        return $categoryQuery;
    }

    protected function applyCategorySorting(
        SpyCategoryQuery $categoryQuery,
        CategoryCriteriaTransfer $categoryCriteriaTransfer
    ): SpyCategoryQuery {
        $sortCollection = $categoryCriteriaTransfer->getSortCollection();
        foreach ($sortCollection as $sortTransfer) {
            $categoryQuery->orderBy($sortTransfer->getFieldOrFail(), $sortTransfer->getIsAscending() ? PropelCriteria::ASC : PropelCriteria::DESC);
        }

        return $categoryQuery;
    }

    protected function applyCategoryDeleteFilters(
        SpyCategoryQuery $categoryQuery,
        CategoryCollectionDeleteCriteriaTransfer $categoryCollectionDeleteCriteriaTransfer
    ): SpyCategoryQuery {
        return $this->buildQueryByConditions($categoryCollectionDeleteCriteriaTransfer->modifiedToArray(), $categoryQuery);
    }

    protected function buildQueryByConditions(
        array $conditions,
        SpyCategoryQuery $categoryQuery
    ): SpyCategoryQuery {
        if (isset($conditions['category_ids'])) {
            $categoryQuery->filterByIdCategory($conditions['category_ids'], PropelCriteria::IN);
        }
        if (isset($conditions['category_keys'])) {
            $categoryQuery->filterByCategoryKey($conditions['category_keys'], PropelCriteria::IN);
        }

        return $categoryQuery;
    }

    /**
     * @throws \Spryker\Zed\Category\Persistence\Exception\CategoryDefaultTemplateNotFoundException
     *
     * @return \Generated\Shared\Transfer\CategoryTemplateTransfer
     */
    public function getDefaultCategoryTemplate(): CategoryTemplateTransfer
    {
        $categoryTemplateEntity = SpyCategoryTemplateQuery::create()->findOneByName(CategoryConfig::CATEGORY_TEMPLATE_DEFAULT);

        if (!$categoryTemplateEntity) {
            throw new CategoryDefaultTemplateNotFoundException(sprintf('Could not find a CategoryTemplate by name "%s".', CategoryConfig::CATEGORY_TEMPLATE_DEFAULT));
        }

        return $this->getFactory()->createCategoryTemplateMapper()->mapCategoryTemplateEntityToCategoryTemplateTransfer(
            $categoryTemplateEntity,
            new CategoryTemplateTransfer(),
        );
    }

    public function getCategoryTemplateCollection(
        CategoryTemplateCriteriaTransfer $categoryTemplateCriteriaTransfer
    ): CategoryTemplateCollectionTransfer {
        $categoryTemplateQuery = $this->getFactory()->createCategoryTemplateQuery();

        $categoryTemplateConditionsTransfer = $categoryTemplateCriteriaTransfer->getCategoryTemplateConditions();
        if ($categoryTemplateConditionsTransfer && $categoryTemplateConditionsTransfer->getNames()) {
            $categoryTemplateQuery->filterByName_In($categoryTemplateConditionsTransfer->getNames());
        }

        $categoryTemplateCollectionTransfer = new CategoryTemplateCollectionTransfer();
        $categoryTemplateMapper = $this->getFactory()->createCategoryTemplateMapper();

        foreach ($categoryTemplateQuery->find() as $categoryTemplateEntity) {
            $categoryTemplateCollectionTransfer->addCategoryTemplate(
                $categoryTemplateMapper->mapCategoryTemplateEntityToCategoryTemplateTransfer(
                    $categoryTemplateEntity,
                    new CategoryTemplateTransfer(),
                ),
            );
        }

        return $categoryTemplateCollectionTransfer;
    }
}
