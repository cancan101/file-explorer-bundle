<?php

/**
 * This source file is available under the terms of the
 * Pimcore Open Core License (POCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 *  @copyright  Copyright (c) Pimcore GmbH (https://www.pimcore.com)
 *  @license    Pimcore Open Core License (POCL)
 */

namespace Pimcore\Bundle\FileExplorerBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('pimcore_file_explorer');
        $rootNode = $treeBuilder->getRootNode();

        $rootNode
            ->children()
                ->scalarNode('root_directory')
                    ->info('Absolute path of the directory exposed by the file explorer, e.g. "%kernel.project_dir%/var". Defaults to the Pimcore project root. Must not be "/".')
                    ->defaultNull()
                    ->validate()
                        ->ifTrue(static fn ($v): bool => $v !== null && (!is_string($v) || $v === '' || str_contains($v, '\\') || str_contains($v, "\0")))
                        ->thenInvalid('root_directory must be a non-empty path using forward slashes: %s')
                    ->end()
                ->end()
                ->arrayNode('allowed_directories')
                    ->info('List of top-level directory names (relative to root_directory) the file explorer may access, e.g. ["src", "var"]. An empty list allows access to everything below root_directory.')
                    ->defaultValue([])
                    ->scalarPrototype()
                        ->validate()
                            ->ifTrue(static fn ($v): bool => !is_string($v)
                                || $v === ''
                                || $v === '.'
                                || $v === '..'
                                || str_contains($v, '/')
                                || str_contains($v, '\\')
                                || str_contains($v, "\0"))
                            ->thenInvalid('allowed_directories entries must be plain top-level directory names (no slashes, no "." or ".."): %s')
                        ->end()
                    ->end()
                ->end()
                ->booleanNode('follow_symlinks')
                    ->info('If false (default), paths that resolve through symlinks to a location outside of root_directory are denied. Enable only if your setup relies on such symlinks (e.g. a shared "var" directory) and you trust all symlink targets.')
                    ->defaultFalse()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
