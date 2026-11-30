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
    Driver\CapabilityAware, Driver
};
use FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException;

/**
 * ### Storage driver capability resolver
 *
 * Determines the availability of storage driver capabilities and resolves their corresponding contracts.
 *
 * Capability availability is determined by both the implemented contract and any dynamic restrictions declared by
 * the storage driver.
 * @since 1.0.0
 *
 * @internal
 */
final readonly class Capabilities {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @return void
     */
    private function __construct () {}

    /**
     * ### Determines whether a storage driver supports a capability
     *
     * A capability is supported when the storage driver implements its corresponding contract and does not
     * dynamically restrict its use.
     *
     * <code>
     * Capabilities::supports(
     *     $driver,
     *     \FireHub\Core\Boundary\IO\Storage\Driver\Readable::class
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @template TCapability of \FireHub\Core\Boundary\IO\Storage\Driver
     *
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\CapabilityAware::supports() To determine whether the driver
     * permits the requested capability.
     *
     * @param \FireHub\Core\Boundary\IO\Storage\Driver $driver <p>
     * Storage driver whose capability availability is being determined.
     * </p>
     * @param class-string<TCapability> $capability <p>
     * Storage driver capability contract.
     * </p>
     *
     * @phpstan-assert-if-true =TCapability $driver
     *
     * @return bool True if the requested capability is supported, false otherwise.
     */
    public static function supports (Driver $driver, string $capability):bool {

        if (!$driver instanceof $capability)
            return false;

        return !$driver instanceof CapabilityAware
            || $driver->supports($capability);

    }

    /**
     * ### Resolves a supported storage driver capability
     *
     * Returns the storage driver as the requested capability contract when the capability is available.
     *
     * <code>
     * $readable = Capabilities::resolve(
     *     $driver,
     *     \FireHub\Core\Boundary\IO\Storage\Driver\Readable::class
     * );
     *
     * $contents = $readable->get($path);
     * </code>
     *
     * @since 1.0.0
     *
     * @template TCapability of \FireHub\Core\Boundary\IO\Storage\Driver
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To determine whether the requested
     * capability is available.
     *
     * @param \FireHub\Core\Boundary\IO\Storage\Driver $driver <p>
     * Storage driver providing the requested capability.
     * </p>
     * @param class-string<TCapability> $capability <p>
     * Storage driver capability contract.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the requested capability is
     * not supported.
     *
     * @return TCapability Storage driver providing the requested capability.
     */
    public static function resolve (Driver $driver, string $capability):Driver {

        if (!self::supports($driver, $capability))
            throw new UnsupportedOperationException(
                'The storage driver does not support the requested capability.'
            );

        return $driver;

    }

}