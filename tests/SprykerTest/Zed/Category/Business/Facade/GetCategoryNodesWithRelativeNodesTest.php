<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\Category\Business\Facade;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CategoryNodeCriteriaTransfer;
use Generated\Shared\Transfer\CategoryTransfer;
use Generated\Shared\Transfer\NodeTransfer;
use SprykerTest\Zed\Category\CategoryBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Category
 * @group Business
 * @group Facade
 * @group GetCategoryNodesWithRelativeNodesTest
 * Add your own group annotations below this line
 */
class GetCategoryNodesWithRelativeNodesTest extends Unit
{
    /**
     * @var int
     */
    protected const NODE_ORDER_LOW = 10;

    /**
     * @var int
     */
    protected const NODE_ORDER_HIGH = 50;

    /**
     * @var int
     */
    protected const TIED_NODES_COUNT = 8;

    protected CategoryBusinessTester $tester;

    public function testReturnsChildNodesSortedByNodeOrderDescending(): void
    {
        // Arrange
        $parentNodeTransfer = $this->tester->haveCategory()->getCategoryNodeOrFail();
        $lowOrderNodeTransfer = $this->haveChildNode($parentNodeTransfer, static::NODE_ORDER_LOW);
        $highOrderNodeTransfer = $this->haveChildNode($parentNodeTransfer, static::NODE_ORDER_HIGH);

        // Act
        $childNodeIds = $this->getChildNodeIds($parentNodeTransfer);

        // Assert
        $this->assertSame(
            [$highOrderNodeTransfer->getIdCategoryNodeOrFail(), $lowOrderNodeTransfer->getIdCategoryNodeOrFail()],
            $childNodeIds,
        );
    }

    public function testReturnsChildNodesWithEqualNodeOrderSortedByIdCategoryNodeAscending(): void
    {
        // Arrange
        $parentNodeTransfer = $this->tester->haveCategory()->getCategoryNodeOrFail();
        $lowOrderNodeTransfer = $this->haveChildNode($parentNodeTransfer, static::NODE_ORDER_LOW);
        $tiedNodeIds = [];

        for ($i = 0; $i < static::TIED_NODES_COUNT; $i++) {
            $tiedNodeIds[] = $this->haveChildNode($parentNodeTransfer, static::NODE_ORDER_HIGH)->getIdCategoryNodeOrFail();
        }

        // Act
        $childNodeIds = $this->getChildNodeIds($parentNodeTransfer);

        // Assert
        $this->assertSame(
            [...$tiedNodeIds, $lowOrderNodeTransfer->getIdCategoryNodeOrFail()],
            $childNodeIds,
        );
    }

    protected function haveChildNode(NodeTransfer $parentNodeTransfer, int $nodeOrder): NodeTransfer
    {
        return $this->tester->haveCategory([
            CategoryTransfer::PARENT_CATEGORY_NODE => $parentNodeTransfer,
            CategoryTransfer::CATEGORY_NODE => [NodeTransfer::NODE_ORDER => $nodeOrder],
        ])->getCategoryNodeOrFail();
    }

    /**
     * @return list<int>
     */
    protected function getChildNodeIds(NodeTransfer $parentNodeTransfer): array
    {
        $categoryNodeCriteriaTransfer = (new CategoryNodeCriteriaTransfer())
            ->setCategoryNodeIds([$parentNodeTransfer->getIdCategoryNodeOrFail()]);

        $nodeCollectionTransfer = $this->tester->getFacade()->getCategoryNodesWithRelativeNodes($categoryNodeCriteriaTransfer);

        $childNodeIds = [];
        foreach ($nodeCollectionTransfer->getNodes() as $nodeTransfer) {
            if ($nodeTransfer->getFkParentCategoryNode() === $parentNodeTransfer->getIdCategoryNodeOrFail()) {
                $childNodeIds[] = $nodeTransfer->getIdCategoryNodeOrFail();
            }
        }

        return $childNodeIds;
    }
}
