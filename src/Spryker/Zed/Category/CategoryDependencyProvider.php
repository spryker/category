<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\Category;

use Spryker\Zed\Category\Business\Exception\MissingCategoryStoreAssignerPluginException;
use Spryker\Zed\Category\Dependency\Facade\CategoryToEventFacadeBridge;
use Spryker\Zed\Category\Dependency\Facade\CategoryToTouchBridge;
use Spryker\Zed\Category\Dependency\Facade\CategoryToUrlBridge;
use Spryker\Zed\CategoryExtension\Dependency\Plugin\CategoryStoreAssignerPluginInterface;
use Spryker\Zed\Kernel\AbstractBundleDependencyProvider;
use Spryker\Zed\Kernel\Container;

/**
 * @method \Spryker\Zed\Category\CategoryConfig getConfig()
 */
class CategoryDependencyProvider extends AbstractBundleDependencyProvider
{
    /**
     * @var string
     */
    public const FACADE_TOUCH = 'touch facade';

    /**
     * @var string
     */
    public const FACADE_URL = 'url facade';

    /**
     * @var string
     */
    public const FACADE_EVENT = 'facade event';

    public const string FACADE_LOCALE = 'FACADE_LOCALE';

    public const string FACADE_STORE = 'FACADE_STORE';

    /**
     * @var string
     */
    public const PLUGIN_STACK_RELATION_DELETE = 'delete relation plugin stack';

    /**
     * @var string
     */
    public const PLUGIN_STACK_RELATION_UPDATE = 'update relation plugin stack';

    /**
     * @var string
     */
    public const PLUGINS_CATEGORY_URL_PATH = 'PLUGINS_CATEGORY_URL_PATH';

    /**
     * @var string
     */
    public const PLUGIN_CATEGORY_POST_CREATE = 'PLUGIN_CATEGORY_POST_CREATE';

    /**
     * @var string
     */
    public const PLUGIN_CATEGORY_POST_UPDATE = 'PLUGIN_CATEGORY_POST_UPDATE';

    /**
     * @var string
     */
    public const PLUGIN_CATEGORY_POST_READ = 'PLUGIN_CATEGORY_POST_READ';

    /**
     * @var string
     */
    public const PLUGIN_CATEGORY_STORE_ASSIGNER = 'PLUGIN_CATEGORY_STORE_ASSIGNER';

    /**
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return \Spryker\Zed\Kernel\Container
     */
    public function provideBusinessLayerDependencies(Container $container)
    {
        $container = $this->addTouchFacade($container);
        $container = $this->addUrlFacade($container);
        $container = $this->addEventFacade($container);
        $container = $this->addRelationDeletePluginStack($container);
        $container = $this->addRelationUpdatePluginStack($container);
        $container = $this->addCategoryUrlPathPlugins($container);
        $container = $this->addCategoryPostCreatePlugins($container);
        $container = $this->addCategoryPostUpdatePlugins($container);
        $container = $this->addCategoryPostReadPlugins($container);
        $container = $this->addCategoryStoreAssignerPlugin($container);

        return $container;
    }

    public function providePersistenceLayerDependencies(Container $container): Container
    {
        $container = $this->addLocaleFacade($container);
        $container = $this->addStoreFacade($container);

        return $container;
    }

    /**
     * @api
     *
     * @return array<\Spryker\Zed\CategoryExtension\Dependency\Plugin\CategoryRelationDeletePluginInterface>
     */
    protected function getRelationDeletePluginStack()
    {
        return [];
    }

    /**
     * @api
     *
     * @return array<\Spryker\Zed\CategoryExtension\Dependency\Plugin\CategoryRelationUpdatePluginInterface>
     */
    protected function getRelationUpdatePluginStack(): array
    {
        return [];
    }

    /**
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return \Spryker\Zed\Kernel\Container
     */
    protected function addTouchFacade(Container $container)
    {
        $container->set(static::FACADE_TOUCH, function (Container $container) {
            return new CategoryToTouchBridge($container->getLocator()->touch()->facade());
        });

        return $container;
    }

    /**
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return \Spryker\Zed\Kernel\Container
     */
    protected function addUrlFacade(Container $container)
    {
        $container->set(static::FACADE_URL, function (Container $container) {
            return new CategoryToUrlBridge($container->getLocator()->url()->facade());
        });

        return $container;
    }

    /**
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return \Spryker\Zed\Kernel\Container
     */
    protected function addEventFacade(Container $container)
    {
        $container->set(static::FACADE_EVENT, function (Container $container) {
            return new CategoryToEventFacadeBridge($container->getLocator()->event()->facade());
        });

        return $container;
    }

    protected function addLocaleFacade(Container $container): Container
    {
        $container->set(static::FACADE_LOCALE, function (Container $container) {
            return $container->getLocator()->locale()->facade();
        });

        return $container;
    }

    protected function addStoreFacade(Container $container): Container
    {
        $container->set(static::FACADE_STORE, function (Container $container) {
            return $container->getLocator()->store()->facade();
        });

        return $container;
    }

    /**
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return \Spryker\Zed\Kernel\Container
     */
    protected function addRelationDeletePluginStack(Container $container)
    {
        $container->set(static::PLUGIN_STACK_RELATION_DELETE, function () {
            return $this->getRelationDeletePluginStack();
        });

        return $container;
    }

    /**
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return \Spryker\Zed\Kernel\Container
     */
    protected function addRelationUpdatePluginStack(Container $container)
    {
        $container->set(static::PLUGIN_STACK_RELATION_UPDATE, function () {
            return $this->getRelationUpdatePluginStack();
        });

        return $container;
    }

    /**
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return \Spryker\Zed\Kernel\Container
     */
    protected function addCategoryUrlPathPlugins(Container $container)
    {
        $container->set(static::PLUGINS_CATEGORY_URL_PATH, function () {
            return $this->getCategoryUrlPathPlugins();
        });

        return $container;
    }

    protected function addCategoryPostCreatePlugins(Container $container): Container
    {
        $container->set(static::PLUGIN_CATEGORY_POST_CREATE, function () {
            return $this->getCategoryPostCreatePlugins();
        });

        return $container;
    }

    protected function addCategoryPostUpdatePlugins(Container $container): Container
    {
        $container->set(static::PLUGIN_CATEGORY_POST_UPDATE, function () {
            return $this->getCategoryPostUpdatePlugins();
        });

        return $container;
    }

    protected function addCategoryPostReadPlugins(Container $container): Container
    {
        $container->set(static::PLUGIN_CATEGORY_POST_READ, function () {
            return $this->getCategoryPostReadPlugins();
        });

        return $container;
    }

    protected function addCategoryStoreAssignerPlugin(Container $container): Container
    {
        $container->set(static::PLUGIN_CATEGORY_STORE_ASSIGNER, function () {
            return $this->getCategoryStoreAssignerPlugin();
        });

        return $container;
    }

    /**
     * @api
     *
     * @return array<\Spryker\Zed\CategoryExtension\Dependency\Plugin\CategoryUrlPathPluginInterface>
     */
    protected function getCategoryUrlPathPlugins(): array
    {
        return [];
    }

    /**
     * @api
     *
     * @return array<\Spryker\Zed\CategoryExtension\Dependency\Plugin\CategoryCreateAfterPluginInterface>
     */
    protected function getCategoryPostCreatePlugins(): array
    {
        return [];
    }

    /**
     * @api
     *
     * @return array<\Spryker\Zed\CategoryExtension\Dependency\Plugin\CategoryUpdateAfterPluginInterface>
     */
    protected function getCategoryPostUpdatePlugins(): array
    {
        return [];
    }

    /**
     * @api
     *
     * @return array<\Spryker\Zed\CategoryExtension\Dependency\Plugin\CategoryTransferExpanderPluginInterface>
     */
    protected function getCategoryPostReadPlugins(): array
    {
        return [];
    }

    /**
     * @api
     *
     * @throws \Spryker\Zed\Category\Business\Exception\MissingCategoryStoreAssignerPluginException
     *
     * @return \Spryker\Zed\CategoryExtension\Dependency\Plugin\CategoryStoreAssignerPluginInterface
     */
    protected function getCategoryStoreAssignerPlugin(): CategoryStoreAssignerPluginInterface
    {
        throw new MissingCategoryStoreAssignerPluginException(
            sprintf(
                'Missing instance of %s! You need to configure a category store assigner plugin ' .
                'in your own CategoryDependencyProvider::getCategoryStoreAssignerPlugin() ' .
                'to be able to handle category store relation assigment.',
                CategoryStoreAssignerPluginInterface::class,
            ),
        );
    }
}
