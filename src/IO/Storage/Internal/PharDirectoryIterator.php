<?php declare(strict_types = 1);

/**
 * This file is part of the FireHub Project ecosystem
 *
 * @author Danijel Galić <danijel.galic@outlook.com>
 * @copyright 2026-present The FireHub Project - All rights reserved
 * @license https://opensource.org/license/Apache-2-0 Apache License, Version 2.0
 *
 * @php-version >=8.5
 * @package Foundation
 */

namespace FireHub\Foundation\IO\Storage\Internal;

use FireHub\Core\Boundary\IO\Storage\Path as PathContract;
use FireHub\Foundation\IO\Storage\Path;
use FireHub\Foundation\IO\Storage\Exception\InvalidObjectTypeException;
use FireHub\Runtime;

/**
 * ### PHAR archive directory iterator
 *
 * Provides lazy traversal of directories within a PHAR archive.
 *
 * Returned logical paths are relative to the archive root. The specified starting directory itself is not included
 * in traversal results.
 *
 * <code>
 * $iterator = new PharDirectoryIterator(
 *     __DIR__.'/core.phar'
 * );
 * </code>
 *
 * @since 1.0.0
 *
 * @internal
 */
final readonly class PharDirectoryIterator {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param non-empty-string $archive <p>
     * Absolute path to a validated PHAR archive.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private string $archive
    ) {}

    /**
     * ### Lists stored files
     *
     * Lazily lists regular files within the specified archive directory. Missing directories produce an empty result.
     *
     * <code>
     * foreach ($iterator->files(new Path('resources'), true) as $path) {
     *
     *     echo $path->value();
     *
     * }
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\PharDirectoryIterator::iterate() To traverse the archive.
     *
     * @param null|\FireHub\Core\Boundary\IO\Storage\Path $directory [optional] <p>
     * Logical directory path or null to traverse the archive root.
     * </p>
     * @param bool $recursive [optional] <p>
     * Whether files within descendant directories should be included.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidObjectTypeException If the starting entry is not a
     * directory.
     * @throws \FireHub\Core\Exception\FireHubException If an archive traversal operation fails.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If path validation fails.
     *
     * @return iterable<int, \FireHub\Foundation\IO\Storage\Path> Logical paths of stored files.
     */
    public function files (?PathContract $directory = null, bool $recursive = false):iterable {

        return $this->iterate($directory, $recursive, false);

    }

    /**
     * ### Lists archive directories
     *
     * Lazily lists directories within the specified archive directory. Missing directories produce an empty result.
     *
     * <code>
     * foreach ($iterator->directories(new Path('resources'), true) as $path) {
     *
     *     echo $path->value();
     *
     * }
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\PharDirectoryIterator::iterate() To traverse the archive.
     *
     * @param null|\FireHub\Core\Boundary\IO\Storage\Path $directory [optional] <p>
     * Logical directory path or null to traverse the archive root.
     * </p>
     * @param bool $recursive [optional] <p>
     * Whether descendant directories should be included.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidObjectTypeException If the starting entry is not a
     * directory.
     * @throws \FireHub\Core\Exception\FireHubException If an archive traversal operation fails.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If path validation fails.
     *
     * @return iterable<int, \FireHub\Foundation\IO\Storage\Path> Logical paths of archive directories.
     */
    public function directories (?PathContract $directory = null, bool $recursive = false):iterable {

        return $this->iterate($directory, $recursive, true);

    }

    /**
     * ### Initializes archive directory traversal
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\FileSystem\File::exist() To determine whether the starting entry exists.
     * @uses \FireHub\Runtime\FileSystem\Folder::exists() To determine whether the starting entry is a directory.
     * @uses \FireHub\Foundation\IO\Storage\Internal\PharDirectoryIterator::walk() To traverse archive entries.
     *
     * @param null|\FireHub\Core\Boundary\IO\Storage\Path $directory <p>
     * Logical starting directory or null for the archive root.
     * </p>
     * @param bool $recursive <p>
     * Whether descendant directories should be traversed.
     * </p>
     * @param bool $directories <p>
     * Whether directories rather than regular files should be returned.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidObjectTypeException If the starting entry is not a
     * directory.
     * @throws \FireHub\Core\Exception\FireHubException If an archive traversal operation fails.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If path validation fails.
     *
     * @return iterable<int, \FireHub\Foundation\IO\Storage\Path> Logical paths of matching archive entries.
     */
    private function iterate (?PathContract $directory, bool $recursive, bool $directories):iterable {

        $directory = match (true) {
            $directory === null => null,
            $directory instanceof Path => $directory,
            default => new Path($directory->value())
        };

        $physical = 'phar://'.$this->archive.'/';

        if ($directory !== null) {

            $physical .= $directory->value();

            if (!Runtime\FileSystem\File::exist($physical))
                return;

            if (!Runtime\FileSystem\Folder::exists($physical))
                throw new InvalidObjectTypeException;

        }

        foreach ($this->walk(
            $physical,
            $directory,
            $recursive,
            $directories
        ) as $path)
            yield $path;

    }

    /**
     * ### Walks an archive directory
     *
     * Lists archive entries and optionally traverses descendant directories.
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\FileSystem\Folder::list() To enumerate archive directory entries.
     * @uses \FireHub\Runtime\FileSystem\Folder::exists() To identify archive directories.
     * @uses \FireHub\Runtime\FileSystem\File::isFile() To identify regular archive files.
     * @uses \FireHub\Foundation\IO\Storage\Path::join() To construct descendant logical paths.
     *
     * @param non-empty-string $physical <p>
     * PHAR directory stream URL.
     * </p>
     * @param null|\FireHub\Foundation\IO\Storage\Path $logical <p>
     * Logical directory path or null for the archive root.
     * </p>
     * @param bool $recursive <p>
     * Whether descendant directories should be traversed.
     * </p>
     * @param bool $directories <p>
     * Whether directories rather than regular files should be returned.
     * </p>
     *
     * @throws \FireHub\Runtime\Exception\CannotListFolderException If the archive directory cannot be listed.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If an archive entry path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If an archive traversal operation fails.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If path validation fails.
     *
     * @return iterable<int, \FireHub\Foundation\IO\Storage\Path> Logical paths of matching archive entries.
     */
    private function walk (string $physical, ?Path $logical, bool $recursive, bool $directories):iterable {

        foreach (Runtime\FileSystem\Folder::list($physical) as $name) {

            if ($name === '' || $name === '.' || $name === '..')
                continue;

            $path = $logical === null
                ? new Path($name)
                : $logical->join($name);

            $candidate = 'phar://'.$this->archive.'/'.$path->value();

            if (Runtime\FileSystem\Folder::exists($candidate)) {

                if ($directories)
                    yield $path;

                if ($recursive)
                    foreach ($this->walk(
                        $candidate,
                        $path,
                        true,
                        $directories
                    ) as $descendant)
                        yield $descendant;

            } else if (!$directories && Runtime\FileSystem\File::isFile($candidate))

                yield $path;

        }

    }

}