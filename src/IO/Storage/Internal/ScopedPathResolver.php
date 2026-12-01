<?php declare(strict_types = 1);

/**
 * This file is part of the FireHub Project ecosystem
 *
 * @author Danijel Galić <danijel.galic@outlook.com>
 * @copyright 2026-present The FireHub Project - All rights reserved
 * @license https://opensource.org/license/Apache-2-0 Apache License, Version 2.0
 *
 * @php-version >=8.2
 * @package Foundation
 */

namespace FireHub\Foundation\IO\Storage\Internal;

use FireHub\Core\Boundary\IO\Storage\Path as PathContract;
use FireHub\Foundation\IO\Storage\Path;
use FireHub\Foundation\IO\Storage\Exception\PathOutsideRootException;
use FireHub\Runtime;

/**
 * ### Scoped storage path resolver
 *
 * Resolves logical storage paths relative to a configured storage scope and converts underlying storage paths back
 * into scope-relative paths.
 *
 * The scope represents a virtual storage root rather than a physical filesystem directory.
 *
 * <code>
 * $resolver = new ScopedPathResolver(
 *     new Path('users/42')
 * );
 * </code>
 *
 * @since 1.0.0
 *
 * @internal
 */
final readonly class ScopedPathResolver {

    /**
     * ### Storage scope
     * @since 1.0.0
     */
    private Path $scope;

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param \FireHub\Core\Boundary\IO\Storage\Path $scope <p>
     * Logical path representing the scoped storage root.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return void
     */
    public function __construct (PathContract $scope) {

        $this->scope = $scope instanceof Path
            ? $scope
            : new Path($scope->value());

    }

    /**
     * ### Gets the configured storage scope
     *
     * <code>
     * $resolver->scope()->value();
     * // users/42
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Foundation\IO\Storage\Path Configured storage scope.
     */
    public function scope ():Path {

        return $this->scope;

    }

    /**
     * ### Resolves a scope-relative storage path
     *
     * Converts a path relative to the scoped storage root into a path relative to the underlying storage root.
     *
     * <code>
     * $resolver->resolve(new Path('avatar.png'))->value();
     * // users/42/avatar.png
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Path::join() To append the logical path to the configured scope.
     *
     * @param \FireHub\Core\Boundary\IO\Storage\Path $path <p>
     * Scope-relative logical storage path.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return \FireHub\Foundation\IO\Storage\Path Resolved storage path.
     */
    public function resolve (PathContract $path):Path {

        return $this->scope->join($path);

    }

    /**
     * ### Resolves a scope-relative directory path
     *
     * A null directory identifies the configured storage scope itself.
     *
     * <code>
     * $resolver->resolveDirectory()->value();
     * // users/42
     *
     * $resolver->resolveDirectory(new Path('images'))->value();
     * // users/42/images
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\ScopedPathResolver::resolve() To resolve a non-null logical
     * directory path.
     *
     * @param null|\FireHub\Core\Boundary\IO\Storage\Path $directory [optional] <p>
     * Scope-relative directory path or null for the scoped storage root.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return \FireHub\Foundation\IO\Storage\Path Resolved directory path.
     */
    public function resolveDirectory (?PathContract $directory = null):Path {

        return $directory === null
            ? $this->scope
            : $this->resolve($directory);

    }

    /**
     * ### Converts an underlying storage path into a scope-relative path
     *
     * Removes the configured storage scope from a logical path.
     *
     * The supplied path must identify a descendant of the configured storage scope.
     *
     * <code>
     * $resolver->relativize(
     *     new Path('users/42/images/logo.png')
     * )->value();
     * // images/logo.png
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Path::value() To retrieve the normalized logical storage path.
     * @uses \FireHub\Runtime\Str\SB\Search::startsWith() To validate the path is within the configured storage scope.
     * @uses \FireHub\Runtime\Str\SB\Access::part() To retrieve the path segment after the configured storage scope.
     * @uses \FireHub\Runtime\Str\SB\Inspection::length() To retrieve the length of the configured storage scope.
     *
     * @param \FireHub\Core\Boundary\IO\Storage\Path $path <p>
     * Logical path relative to the underlying storage root.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return \FireHub\Foundation\IO\Storage\Path Scope-relative storage path.
     */
    public function relativize (PathContract $path):Path {

        $path = $path instanceof Path
            ? $path
            : new Path($path->value());

        $prefix = $this->scope->value().'/';

        if (!Runtime\Str\SB\Search::startsWith($prefix, $path->value()))
            throw new PathOutsideRootException(
                context: [
                    'scope' => $this->scope->value(),
                    'path' => $path->value()
                ]
            );

        /** @var non-empty-string $value */
        $value = Runtime\Str\SB\Access::part($path->value(), Runtime\Str\SB\Inspection::length($prefix));

        return new Path($value);

    }

}