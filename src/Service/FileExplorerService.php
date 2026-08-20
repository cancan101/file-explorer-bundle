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

namespace Pimcore\Bundle\FileExplorerBundle\Service;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Resolves and validates all paths accessed through the file explorer.
 *
 * @internal
 */
final class FileExplorerService
{
    private ?string $resolvedRootDirectory = null;

    /**
     * @param string[] $allowedDirectories
     */
    public function __construct(
        private readonly ?string $rootDirectory = null,
        private readonly array $allowedDirectories = [],
        private readonly bool $followSymlinks = false,
    ) {
    }

    public function getRootDirectory(): string
    {
        if ($this->resolvedRootDirectory === null) {
            $root = $this->rootDirectory ?? PIMCORE_PROJECT_ROOT;
            $root = rtrim(resolvePath($root), '/');

            if ($root === '' || !is_dir($root)) {
                throw new \RuntimeException(sprintf(
                    'The configured file explorer root directory "%s" does not exist, is not a directory or is the filesystem root',
                    $this->rootDirectory ?? PIMCORE_PROJECT_ROOT
                ));
            }

            $this->resolvedRootDirectory = $root;
        }

        return $this->resolvedRootDirectory;
    }

    /**
     * Resolves a path as sent by the file explorer frontend (with or without the
     * "/fileexplorer" prefix) to a validated absolute filesystem path.
     *
     * @throws AccessDeniedHttpException if the path is outside of the allowed scope
     */
    public function resolveExplorerPath(string $requestPath, bool $allowRoot = false): string
    {
        $path = preg_replace('/^\/fileexplorer/', '', $requestPath);

        return $this->resolveAbsolutePath($this->getRootDirectory() . '/' . ltrim((string) $path, '/'), $allowRoot);
    }

    /**
     * Normalizes and validates an absolute filesystem path against the configured scope.
     *
     * @throws AccessDeniedHttpException if the path is outside of the allowed scope
     */
    public function resolveAbsolutePath(string $path, bool $allowRoot = false): string
    {
        if (str_contains($path, "\0") || str_contains($path, '\\')) {
            throw new AccessDeniedHttpException('Access to this path is not allowed');
        }

        $path = resolvePath($path);
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        if (!$this->isPathAllowed($path, $allowRoot)) {
            throw new AccessDeniedHttpException('Access to this path is not allowed');
        }

        return $path;
    }

    /**
     * Checks whether an already normalized absolute path may be accessed.
     */
    public function isPathAllowed(string $path, bool $allowRoot = false): bool
    {
        if (str_contains($path, "\0") || str_contains($path, '\\')) {
            return false;
        }

        $root = $this->getRootDirectory();

        if ($path === $root) {
            return $allowRoot;
        }

        if (!str_starts_with($path, $root . '/')) {
            return false;
        }

        if ($this->allowedDirectories !== []) {
            $relativePath = substr($path, strlen($root) + 1);
            $topLevelDirectory = explode('/', $relativePath)[0];

            if (!in_array($topLevelDirectory, $this->allowedDirectories, true)) {
                return false;
            }
        }

        if (!$this->followSymlinks && !$this->isWithinRealRootDirectory($path)) {
            return false;
        }

        return true;
    }

    /**
     * Returns the id/path used by the file explorer frontend for an absolute path.
     */
    public function toExplorerId(string $absolutePath): string
    {
        return '/fileexplorer' . $this->getRelativePath($absolutePath);
    }

    /**
     * Returns the path relative to the configured root directory (with a leading slash).
     */
    public function getRelativePath(string $absolutePath): string
    {
        return substr($absolutePath, strlen($this->getRootDirectory()));
    }

    /**
     * Ensures that the given path does not escape the root directory through symlinks:
     * the deepest existing part of the path must resolve (realpath) to a location
     * within the resolved root directory.
     */
    private function isWithinRealRootDirectory(string $path): bool
    {
        $realRoot = realpath($this->getRootDirectory());
        if ($realRoot === false) {
            return false;
        }
        $realRoot = rtrim($realRoot, '/');

        $existingPath = $path;
        while (!file_exists($existingPath)) {
            $parent = dirname($existingPath);
            if ($parent === $existingPath) {
                break;
            }
            $existingPath = $parent;
        }

        $realPath = realpath($existingPath);
        if ($realPath === false) {
            // e.g. a dangling symlink - resolve its parent directory instead
            $realPath = realpath(dirname($existingPath));
            if ($realPath === false) {
                return false;
            }
        }

        return $realPath === $realRoot || str_starts_with($realPath, $realRoot . '/');
    }
}
