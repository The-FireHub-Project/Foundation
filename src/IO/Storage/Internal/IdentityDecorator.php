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

use FireHub\Core\Boundary\IO\Storage\ {
    Driver, Path
};
use FireHub\Core\Boundary\IO\Storage\Driver\IdentityAware;
use FireHub\Core\Meta\Enum\IO\Storage\IdentityRelation;

/**
 * ### Identity-aware storage driver decorator
 *
 * Provides identity resolution across chains of storage driver decorators.
 *
 * Resolves decorated storage paths into their underlying logical storage locations without exposing the underlying
 * storage drivers through the public storage API.
 * @since 1.0.0
 *
 * @internal
 */
abstract readonly class IdentityDecorator implements IdentityAware {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param \FireHub\Core\Boundary\IO\Storage\Driver $driver <p>
     * Underlying storage driver.
     * </p>
     *
     * @return void
     */
    protected function __construct (
        protected Driver $driver
    ) {}

    /**
     * {@inheritDoc}
     *
     * <code>
     * $identity = $driver->identity($path);
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::resolve() To resolve the identity-aware storage
     * driver.
     * @uses \FireHub\Foundation\IO\Storage\Internal\IdentityDecorator::identityPath() To resolve the underlying
     * identity path.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the underlying storage
     * driver does not support object identification.
     *
     * @return null|non-empty-string Canonical storage object identity.
     */
    final public function identity (Path $path):?string {

        return Capabilities::resolve(
            $this->driver,
            IdentityAware::class
        )->identity(
            $this->identityPath($path)
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $relation = $driver->compareIdentity(
     *     $path,
     *     $other,
     *     $other_path
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\IdentityDecorator::resolveIdentity() To resolve the underlying
     * identity endpoints.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\IdentityAware::compareIdentity() To compare the resolved
     * storage locations.
     *
     * @return \FireHub\Core\Meta\Enum\IO\Storage\IdentityRelation Relationship between the addressed storage objects.
     */
    final public function compareIdentity (Path $path, IdentityAware $other, Path $other_path):IdentityRelation {

        $source = self::resolveIdentity($this, $path);
        $destination = self::resolveIdentity($other, $other_path);

        if ($source === null || $destination === null)
            return IdentityRelation::UNKNOWN;

        [$source_driver, $source_path] = $source;
        [$destination_driver, $destination_path] = $destination;

        return $source_driver->compareIdentity(
            $source_path,
            $destination_driver,
            $destination_path
        );

    }

    /**
     * ### Resolves the underlying identity path
     *
     * Converts the supplied logical path into the corresponding path understood by the underlying storage driver.
     * @since 1.0.0
     *
     * @param \FireHub\Core\Boundary\IO\Storage\Path $path <p>
     * Logical storage path addressed through the decorator.
     * </p>
     *
     * @return \FireHub\Core\Boundary\IO\Storage\Path Underlying logical storage path.
     */
    abstract protected function identityPath (Path $path):Path;

    /**
     * ### Resolves a storage identity endpoint
     *
     * Traverses a chain of identity-aware storage driver decorators while applying their corresponding logical path
     * transformations.
     *
     * Resolution stops when a non-decorated identity-aware storage driver is reached.
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To determine whether each storage
     * driver supports object identification.
     * @uses \FireHub\Foundation\IO\Storage\Internal\IdentityDecorator::identityPath() To resolve the logical path at
     * each decorator level.
     *
     * @param \FireHub\Core\Boundary\IO\Storage\Driver $driver <p>
     * Storage driver whose identity endpoint is being resolved.
     * </p>
     * @param \FireHub\Core\Boundary\IO\Storage\Path $path <p>
     * Logical storage path addressed through the supplied driver.
     * </p>
     *
     * @return null|array{
     *     \FireHub\Core\Boundary\IO\Storage\Driver\IdentityAware,
     *     \FireHub\Core\Boundary\IO\Storage\Path
     * } Resolved identity-aware storage driver and its logical path, or null if identity resolution is unavailable.
     */
    private static function resolveIdentity (Driver $driver, Path $path):?array {

        while ($driver instanceof self) {

            if (!Capabilities::supports($driver, IdentityAware::class))
                return null;

            $path = $driver->identityPath($path);

            $driver = $driver->driver;

        }

        if (!Capabilities::supports($driver, IdentityAware::class))
            return null;

        return [$driver, $path];

    }

}