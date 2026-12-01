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

namespace FireHub\Foundation\IO\Storage\Driver\Decorator;

use FireHub\Core\Boundary\IO\Storage\ {
    Driver, Metadata, Path
};
use FireHub\Core\Boundary\IO\Storage\Driver\ {
    CapabilityAware, CapacityAware, ChecksumAware, DirectoryAware, IdentityAware, Listable, MetadataAware,
    MimeTypeAware, Readable
};
use FireHub\Core\Boundary\IO\Stream\Readable as ReadableStream;
use FireHub\Core\Meta\Enum\ {
    Hash\Algorithm, IO\Storage\IdentityRelation
};
use FireHub\Core\Type\ {
    Hash\Digest, Media\MediaType
};
use FireHub\Foundation\IO\Storage\Internal\Capabilities;
use FireHub\Runtime;

/**
 * ### Read-only storage driver decorator
 *
 * Provides read-only access to an underlying storage driver.
 *
 * Mutation capabilities and physical path resolution are not exposed.
 *
 * Read-only behavior is enforced through the public storage driver contracts. It does not provide
 * operating-system-level isolation.
 *
 * <code>
 * $driver = new ReadOnlyDriver(
 *     new \FireHub\Foundation\IO\Storage\Driver\Local(__DIR__.'/storage')
 * );
 * </code>
 *
 * @since 1.0.0
 */
final readonly class ReadOnlyDriver implements Readable, Listable, IdentityAware, DirectoryAware, MetadataAware,
    MimeTypeAware, ChecksumAware, CapacityAware, CapabilityAware {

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
    public function __construct (
        private Driver $driver
    ) {}

    /**
     * ### Determines whether a capability is available
     *
     * <code>
     * $driver->supports(Readable::class);
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\ObjectModel\Relation::instanceOf() To determine whether the requested capability is
     * available.
     *
     * @param class-string<\FireHub\Core\Boundary\IO\Storage\Driver> $capability <p>
     * Requested storage driver capability.
     * </p>
     *
     * @return bool True if the requested capability is available.
     */
    public function supports (string $capability):bool {

        if (!Runtime\ObjectModel\Relation::instanceOf($this, $capability)) // @phpstan-ignore staticMethod.alreadyNarrowedType
            return false;

        if ($capability === Driver::class)
            return true;

        if ($capability === CapabilityAware::class)
            return true;

        return Capabilities::supports($this->driver, $capability);

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $identity = $driver->identity(
     *     new \FireHub\Foundation\IO\Storage\Path('example.txt')
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::resolve() To resolve the identity-aware storage
     * driver.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\IdentityAware::identity() To retrieve the underlying storage
     * object identity.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the underlying storage
     * driver does not support object identification.
     *
     * @return null|non-empty-string Canonical storage object identity.
     */
    public function identity (Path $path):?string {

        return Capabilities::resolve(
            $this->driver,
            IdentityAware::class
        )->identity($path);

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
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::resolve() To resolve the identity-aware storage
     * driver.
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To determine whether the other storage
     * driver supports object identification.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\IdentityAware::compareIdentity() To compare the underlying
     * storage object identities.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the underlying storage
     * driver does not support object identification.
     */
    public function compareIdentity (Path $path, IdentityAware $other, Path $other_path):IdentityRelation {

        $driver = Capabilities::resolve(
            $this->driver,
            IdentityAware::class
        );

        if (!Capabilities::supports($other, IdentityAware::class))
            return IdentityRelation::UNKNOWN;

        if ($other instanceof self)
            $other = Capabilities::resolve(
                $other->driver,
                IdentityAware::class
            );

        return $driver->compareIdentity(
            $path,
            $other,
            $other_path
        );

    }

    /**
     * ### Determines whether a stored object exists
     * @since 1.0.0
     *
     * @param \FireHub\Core\Boundary\IO\Storage\Path $path <p>
     * Logical storage path.
     * </p>
     *
     * @return bool True if the object exists.
     */
    public function exists (Path $path):bool {

        return $this->driver->exists($path);

    }

    /**
     * ### Gets stored object contents
     * @since 1.0.0
     *
     * @param \FireHub\Core\Boundary\IO\Storage\Path $path <p>
     * Logical storage path.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the requested capability is
     * not supported.
     *
     * @return string Stored object contents.
     */
    public function get (Path $path):string {

        return Capabilities::resolve(
            $this->driver,
            Readable::class
        )->get($path);

    }

    /**
     * ### Opens a readable stream
     *
     * The caller is responsible for closing the stream.
     * @since 1.0.0
     *
     * @param \FireHub\Core\Boundary\IO\Storage\Path $path <p>
     * Logical storage path.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the requested capability is
     * not supported.
     *
     * @return \FireHub\Core\Boundary\IO\Stream\Readable Readable stream.
     */
    public function readStream (Path $path):ReadableStream {

        return Capabilities::resolve(
            $this->driver,
            Readable::class
        )->readStream($path);

    }

    /**
     * ### Lists stored objects
     * @since 1.0.0
     *
     * @param null|\FireHub\Core\Boundary\IO\Storage\Path $directory [optional] <p>
     * Directory to inspect.
     * </p>
     * @param bool $recursive [optional] <p>
     * Whether to list descendant objects.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the requested capability is
     * not supported.
     *
     * @return iterable<int, \FireHub\Core\Boundary\IO\Storage\Path> Stored object paths.
     */
    public function files (?Path $directory = null, bool $recursive = false):iterable {

        return Capabilities::resolve(
            $this->driver,
            Listable::class
        )->files($directory, $recursive);

    }

    /**
     * ### Lists storage directories
     * @since 1.0.0
     *
     * @param null|\FireHub\Core\Boundary\IO\Storage\Path $directory [optional] <p>
     * Directory to inspect.
     * </p>
     * @param bool $recursive [optional] <p>
     * Whether to list descendant directories.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the requested capability is
     * not supported.
     *
     * @return iterable<int, \FireHub\Core\Boundary\IO\Storage\Path> Directory paths.
     */
    public function directories (?Path $directory = null, bool $recursive = false):iterable {

        return Capabilities::resolve(
            $this->driver,
            Listable::class
        )->directories($directory, $recursive);

    }

    /**
     * ### Determines whether a directory exists
     * @since 1.0.0
     *
     * @param null|\FireHub\Core\Boundary\IO\Storage\Path $directory [optional] <p>
     * Directory to inspect.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the requested capability is
     * not supported.
     *
     * @return bool True if the directory exists.
     */
    public function directoryExists (?Path $directory = null):bool {

        return Capabilities::resolve(
            $this->driver,
            DirectoryAware::class
        )->directoryExists($directory);

    }

    /**
     * ### Retrieves stored object metadata
     * @since 1.0.0
     *
     * @param \FireHub\Core\Boundary\IO\Storage\Path $path <p>
     * Logical storage path.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the requested capability is
     * not supported.
     *
     * @return \FireHub\Core\Boundary\IO\Storage\Metadata Stored object metadata.
     */
    public function metadata (Path $path):Metadata {

        return Capabilities::resolve(
            $this->driver,
            MetadataAware::class
        )->metadata($path);

    }

    /**
     * ### Determines the MIME type of the stored object
     * @since 1.0.0
     *
     * @param \FireHub\Core\Boundary\IO\Storage\Path $path <p>
     * Logical storage path.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the requested capability is
     * not supported.
     *
     * @return null|\FireHub\Core\Type\Media\MediaType Detected media type.
     */
    public function mimeType (Path $path):?MediaType {

        return Capabilities::resolve(
            $this->driver,
            MimeTypeAware::class
        )->mimeType($path);

    }

    /**
     * ### Calculates a stored object checksum
     * @since 1.0.0
     *
     * @param \FireHub\Core\Boundary\IO\Storage\Path $path <p>
     * Logical storage path.
     * </p>
     * @param \FireHub\Core\Meta\Enum\Hash\Algorithm $algorithm [optional] <p>
     * Hashing algorithm.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the requested capability is
     * not supported.
     *
     * @return \FireHub\Core\Type\Hash\Digest Stored object checksum.
     */
    public function checksum (Path $path, Algorithm $algorithm = Algorithm::SHA256):Digest {

        return Capabilities::resolve(
            $this->driver,
            ChecksumAware::class
        )->checksum($path, $algorithm);

    }

    /**
     * ### Gets total storage capacity
     * @since 1.0.0
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the requested capability is
     * not supported.
     *
     * @return null|non-negative-int Total storage capacity in bytes.
     */
    public function capacity ():?int {

        return Capabilities::resolve(
            $this->driver,
            CapacityAware::class
        )->capacity();

    }

    /**
     * ### Gets available storage space
     * @since 1.0.0
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the requested capability is
     * not supported.
     *
     * @return null|non-negative-int Available storage space in bytes.
     */
    public function freeSpace ():?int {

        return Capabilities::resolve(
            $this->driver,
            CapacityAware::class
        )->freeSpace();

    }

    /**
     * ### Gets used storage space
     * @since 1.0.0
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the requested capability is
     * not supported.
     *
     * @return null|non-negative-int Used storage space in bytes.
     */
    public function usedSpace ():?int {

        return Capabilities::resolve(
            $this->driver,
            CapacityAware::class
        )->usedSpace();

    }

}