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
use FireHub\Core\Boundary\IO\Storage\Driver\ {
    IdentityAware, TransferAware
};
use FireHub\Core\Meta\Enum\IO\Storage\ {
    IdentityRelation, TransferSafety
};

/**
 * ### Storage driver decorator
 *
 * Provides shared identity comparison and transfer safety behavior for decorated storage drivers.
 *
 * Resolves nested storage decorators while preserving logical path transformations and capability restrictions.
 * @since 1.0.0
 *
 * @internal
 */
abstract readonly class StorageDecorator implements IdentityAware, TransferAware {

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
     * $identity = $decorator->identity(new StoragePath('example.txt'));
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::resolve() To resolve the underlying identity-aware
     * storage driver.
     * @uses \FireHub\Foundation\IO\Storage\Internal\StorageDecorator::resolvePath() To transform the logical storage
     * path.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the requested capability is
     * not supported.
     */
    final public function identity (Path $path):?string {

        return Capabilities::resolve(
            $this->driver,
            IdentityAware::class
        )->identity($this->resolvePath($path));

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $relation = $decorator->compareIdentity(
     *     new StoragePath('example.txt'),
     *     $other_driver,
     *     new StoragePath('backup.txt')
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\StorageDecorator::resolve() To resolve decorated storage locations.
     */
    final public function compareIdentity (Path $path, IdentityAware $other, Path $other_path):IdentityRelation {

        $source = self::resolve($this, $path, IdentityAware::class);
        $destination = self::resolve($other, $other_path, IdentityAware::class);

        if ($source === null || $destination === null)
            return IdentityRelation::UNKNOWN;

        return $source[0]->compareIdentity(
            $source[1],
            $destination[0],
            $destination[1]
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $safety = $decorator->transferSafety(
     *     new StoragePath('example.txt'),
     *     $destination_driver,
     *     new StoragePath('backup.txt')
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\StorageDecorator::assessTransfer() To assess transfer safety
     * between decorated storage locations.
     */
    final public function transferSafety (Path $source, Driver $destination_driver, Path $destination):TransferSafety {

        return self::assessTransfer(
            $this,
            $source,
            $destination_driver,
            $destination
        );

    }

    /**
     * ### Assesses storage transfer safety
     *
     * Resolves decorated source and destination storage locations before delegating the safety assessment to the
     * underlying source driver.
     *
     * <code>
     * $safety = StorageDecorator::assessTransfer(
     *     $source_driver,
     *     new StoragePath('example.txt'),
     *     $destination_driver,
     *     new StoragePath('backup.txt')
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\StorageDecorator::resolve() To resolve decorated storage locations.
     *
     * @param \FireHub\Core\Boundary\IO\Storage\Driver $source_driver <p>
     * Source storage driver.
     * </p>
     * @param \FireHub\Core\Boundary\IO\Storage\Path $source <p>
     * Logical source storage path.
     * </p>
     * @param \FireHub\Core\Boundary\IO\Storage\Driver $destination_driver <p>
     * Destination storage driver.
     * </p>
     * @param \FireHub\Core\Boundary\IO\Storage\Path $destination <p>
     * Logical destination storage path.
     * </p>
     *
     * @return \FireHub\Core\Meta\Enum\IO\Storage\TransferSafety Safety of the storage transfer.
     */
    final public static function assessTransfer (Driver $source_driver, Path $source, Driver $destination_driver, Path $destination):TransferSafety {

        $source_location = self::resolve(
            $source_driver,
            $source,
            TransferAware::class
        );

        $destination_location = self::resolve(
            $destination_driver,
            $destination,
            Driver::class
        );

        if ($source_location === null || $destination_location === null)
            return TransferSafety::UNKNOWN;

        return $source_location[0]->transferSafety(
            $source_location[1],
            $destination_location[0],
            $destination_location[1]
        );

    }

    /**
     * ### Resolves a decorated storage location
     *
     * Traverses nested storage decorators while applying their logical path transformations and preserving the
     * requested capability restrictions.
     * @since 1.0.0
     *
     * @template TCapability of Driver
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To determine whether the requested
     * capability is supported.
     * @uses \FireHub\Foundation\IO\Storage\Internal\StorageDecorator::resolvePath() To transform the logical storage
     * path.
     *
     * @param \FireHub\Core\Boundary\IO\Storage\Driver $driver <p>
     * Storage driver to resolve.
     * </p>
     * @param \FireHub\Core\Boundary\IO\Storage\Path $path <p>
     * Logical storage path.
     * </p>
     * @param class-string<TCapability> $capability <p>
     * Required storage driver capability.
     * </p>
     *
     * @return array{TCapability, \FireHub\Core\Boundary\IO\Storage\Path}|null Resolved storage location, or null if
     * the requested capability is unsupported.
     */
    private static function resolve (Driver $driver, Path $path, string $capability):?array {

        while ($driver instanceof self) {

            if (!Capabilities::supports($driver, $capability))
                return null;

            $path = $driver->resolvePath($path);
            $driver = $driver->driver;

        }

        if (!Capabilities::supports($driver, $capability))
            return null;

        return [$driver, $path];

    }

    /**
     * ### Resolves the underlying logical storage path
     *
     * Transforms a logical storage path according to the behavior of the storage decorator.
     * @since 1.0.0
     *
     * @param \FireHub\Core\Boundary\IO\Storage\Path $path <p>
     * Logical storage path.
     * </p>
     *
     * @return \FireHub\Core\Boundary\IO\Storage\Path Transformed logical storage path.
     */
    abstract protected function resolvePath (Path $path):Path;

}