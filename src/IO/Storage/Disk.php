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

namespace FireHub\Foundation\IO\Storage;

use FireHub\Core\Boundary\IO\Storage\ {
    Driver\CapacityAware, Driver\ChecksumAware, Driver\IdentityAware, Driver\MimeTypeAware, Driver\TransferAware,
    Disk as DiskContract, Driver, Metadata as MetadataContract, Path as PathContract
};
use FireHub\Core\Boundary\IO\Stream\Readable;
use FireHub\Core\Type\ {
    Hash\Digest, Media\MediaType, Temporal\DateTime
};
use FireHub\Core\Meta\Enum\ {
    Hash\Algorithm, IO\Storage\IdentityRelation, IO\Storage\TransferSafety
};
use FireHub\Foundation\IO\Storage\Internal\Capabilities;
use FireHub\Foundation\IO\Storage\Exception\ {
    ObjectNotFoundException, UnsupportedOperationException
};

/**
 * ### Storage disk
 *
 * Represents a configured storage resource that provides a unified interface for accessing and managing stored
 * objects through an underlying storage driver.
 *
 * The disk is responsible for logical path normalization, capability detection, and delegation of storage operations.
 *
 * <code>
 * $disk = new Disk(new Local(__DIR__.'/storage'));
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Disk implements DiskContract {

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
     * @inheritDoc
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To check if the driver supports a
     * capability.
     */
    public function isReadable ():bool {

        return Capabilities::supports($this->driver, Driver\Readable::class);

    }

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To check if the driver supports a
     * capability.
     */
    public function isWritable ():bool {

        return Capabilities::supports($this->driver, Driver\Writable::class);

    }

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To check if the driver supports a
     * capability.
     */
    public function isLocatable ():bool {

        return Capabilities::supports($this->driver, Driver\Locatable::class);

    }

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::identityAware() To get the identity-aware driver.
     * @uses \FireHub\Foundation\IO\Storage\Disk::path() To normalize the logical path.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\IdentityAware::identity() To get the storage object identity.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the underlying
     * storage driver does not support object identification.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function identity (string|PathContract $path):?string {

        return $this->identityAware()->identity($this->path($path));

    }

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     */
    public function isIdentityAware ():bool {

        return Capabilities::supports($this->driver, IdentityAware::class);

    }

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::path() To normalize logical storage paths.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\IdentityAware::compareIdentity() To compare the identities of
     * addressed storage objects.
     * @uses \FireHub\Core\Meta\Enum\IO\Storage\IdentityRelation::UNKNOWN To represent an undetermined or conflicting
     * identity relationship.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @note Identity comparisons are performed in both directions to detect conflicting driver results.
     */
    public function compareIdentity (string|PathContract $path, DiskContract $other, string|PathContract $other_path):IdentityRelation {

        $path = $this->path($path);
        $other_path = $this->path($other_path);

        if (
            !$other instanceof self
            || !Capabilities::supports($this->driver, IdentityAware::class)
            || !Capabilities::supports($other->driver, IdentityAware::class)
        ) return IdentityRelation::UNKNOWN;

        $forward = $this->driver->compareIdentity(
            $path,
            $other->driver,
            $other_path
        );

        $reverse = $other->driver->compareIdentity(
            $other_path,
            $this->driver,
            $path
        );

        if ($forward === $reverse) return $forward;

        if ($forward === IdentityRelation::UNKNOWN) return $reverse;

        if ($reverse === IdentityRelation::UNKNOWN) return $forward;

        return IdentityRelation::UNKNOWN;

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $disk->exists('documents/report.pdf');
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::path() To resolve the logical storage path.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver::exists() To determine whether the stored object exists.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function exists (string|PathContract $path):bool {

        return $this->driver->exists($this->path($path));

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $disk->missing('documents/report.pdf');
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::exists() To determine whether the stored object exists.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function missing (string|PathContract $path):bool {

        return !$this->exists($path);

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $contents = $disk->get('documents/report.pdf');
     * </code>
     *
     * @since 1.0.0
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the underlying storage
     * driver does not support reading.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function get (string|PathContract $path):string {

        return $this->readable()->get($this->path($path));

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $disk->put('example.txt', 'Contents');
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::path() To resolve the logical storage path.
     * @uses \FireHub\Foundation\IO\Storage\Disk::writable() To resolve the writable storage driver.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\Writable::put() To write the contents to the storage.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the underlying storage
     * driver does not support writing.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function put (string|PathContract $path, string $contents):void {

        $this->writable()->put($this->path($path), $contents);

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $disk->delete('example.txt');
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::path() To resolve the logical storage path.
     * @uses \FireHub\Foundation\IO\Storage\Disk::writable() To resolve the writable storage driver.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\Writable::delete() To delete the stored object.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the underlying storage
     * driver does not support deletion.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function delete (string|PathContract $path):void {

        $this->writable()->delete($this->path($path));

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $stream = $disk->readStream('example.txt');
     *
     * try {
     *     $contents = $stream->contents();
     * } finally {
     *     $stream->close();
     * }
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::path() To resolve the logical storage path.
     * @uses \FireHub\Foundation\IO\Storage\Disk::readable() To resolve the readable storage driver.
     * @uses \FireHub\Core\Boundary\IO\Stream\Readable::readStream() To read the stored object as a stream.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the underlying storage
     * driver does not support reading.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function readStream (string|PathContract $path):Readable {

        return $this->readable()->readStream($this->path($path));

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $stream = $source->readStream('example.txt');
     *
     * try {
     *     $disk->writeStream('backup/example.txt', $stream);
     * } finally {
     *     $stream->close();
     * }
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::path() To resolve the logical storage path.
     * @uses \FireHub\Foundation\IO\Storage\Disk::writable() To resolve the writable storage driver.
     * @uses \FireHub\Core\Boundary\IO\Stream\Readable::writeStream() To write the stream to the storage.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the underlying storage
     * driver does not support writing.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function writeStream (string|PathContract $path, Readable $stream):void {

        $this->writable()->writeStream($this->path($path), $stream);

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $path = $disk->locate('templates/home.php');
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::path() To resolve the logical storage path.
     * @uses \FireHub\Foundation\IO\Storage\Disk::locatable() To resolve the locatable storage driver.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\Locatable::locate() To resolve the physical path.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the underlying storage
     * driver does not support physical path resolution.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function locate (string|PathContract $path):string {

        return $this->locatable()->locate($this->path($path));

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $disk->append('example.txt', 'Additional contents');
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::appendable() To retrieve the appendable storage driver.
     * @uses \FireHub\Foundation\IO\Storage\Disk::path() To normalize the logical storage path.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\Appendable::append() To append the supplied contents.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the configured driver is not
     * appendable.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function append (string|PathContract $path, string $contents):void {

        $this->appendable()->append(
            $this->path($path),
            $contents
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $disk->prepend('example.txt', 'Header');
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::appendable() To retrieve the appendable storage driver.
     * @uses \FireHub\Foundation\IO\Storage\Disk::path() To normalize the logical storage path.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\Appendable::prepend() To prepend the supplied contents.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the driver does not support
     * prepend operations.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function prepend (string|PathContract $path, string $contents):void {

        $this->appendable()->prepend(
            $this->path($path),
            $contents
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $disk->appendStream('example.txt', $stream);
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::appendable() To retrieve the appendable storage driver.
     * @uses \FireHub\Foundation\IO\Storage\Disk::path() To normalize the logical storage path.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\Appendable::appendStream() To append the source stream contents.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the driver does not support
     * append operations.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function appendStream (string|PathContract $path, Readable $stream):void {

        $this->appendable()->appendStream(
            $this->path($path),
            $stream
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $disk->isAppendable();
     * // true
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To check if the driver supports a
     * capability.
     */
    public function isAppendable ():bool {

        return Capabilities::supports($this->driver, Driver\Appendable::class);

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $disk->copy('example.txt', 'backup.txt');
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::isCopyable() To determine whether copying is supported.
     * @uses \FireHub\Foundation\IO\Storage\Disk::path() To normalize the logical storage paths.
     * @uses \FireHub\Foundation\IO\Storage\Disk::sameObject() To determine whether both paths identify the same
     * logical object.
     * @uses \FireHub\Foundation\IO\Storage\Disk::readStream() To open the source object for reading.
     * @uses \FireHub\Foundation\IO\Storage\Disk::writeStream() To write the source contents to the destination object.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\Copyable::copy() To perform a native copy operation.
     * @uses \FireHub\Core\Boundary\IO\Stream\Readable::close() To release the source stream.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If copying is not supported.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return void
     */
    public function copy (string|PathContract $source, string|PathContract $destination):void {

        if (!$this->isCopyable())
            throw new UnsupportedOperationException(
                context: [
                    'operation' => 'copy'
                ]
            );

        $source = $this->path($source);
        $destination = $this->path($destination);

        if ($this->sameObject($source, $destination))
            return;

        if (Capabilities::supports($this->driver, Driver\Copyable::class)) {

            $this->driver->copy($source, $destination);

            return;

        }

        $stream = $this->readStream($source);

        try {

            $this->writeStream($destination, $stream);

        } finally {

            $stream->close();

        }

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $disk->move('example.txt', 'archive/example.txt');
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::isMovable() To determine whether moving is supported.
     * @uses \FireHub\Foundation\IO\Storage\Disk::path() To normalize the logical storage paths.
     * @uses \FireHub\Foundation\IO\Storage\Disk::sameObject() To determine whether both paths identify the same
     * logical object.
     * @uses \FireHub\Foundation\IO\Storage\Disk::copy() To copy the source object when native moving is unavailable.
     * @uses \FireHub\Foundation\IO\Storage\Disk::delete() To delete the source object after a successful copy.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\Movable::move() To perform a native move operation.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If moving is not supported.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return void
     */
    public function move (string|PathContract $source, string|PathContract $destination):void {

        if (!$this->isMovable())
            throw new UnsupportedOperationException(
                context: [
                    'operation' => 'move'
                ]
            );

        $source = $this->path($source);
        $destination = $this->path($destination);

        if ($this->sameObject($source, $destination))
            return;

        if (Capabilities::supports($this->driver, Driver\Movable::class)) {

            $this->driver->move($source, $destination);

            return;

        }

        $this->copy($source, $destination);

        $this->delete($source);

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * if ($disk->isCopyable()) {
     *
     *     $disk->copy('example.txt', 'backup.txt');
     *
     * }
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To check if the driver supports a
     * capability.
     * @uses \FireHub\Foundation\IO\Storage\Disk::isReadable() To determine whether the storage driver supports reading.
     * @uses \FireHub\Foundation\IO\Storage\Disk::isWritable() To determine whether the storage driver supports writing.
     *
     * @return bool True if copying stored objects is supported.
     */
    public function isCopyable ():bool {

        return Capabilities::supports($this->driver, Driver\Copyable::class)
            || ($this->isReadable() && $this->isWritable());

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * if ($disk->isMovable()) {
     *
     *     $disk->move('example.txt', 'archive/example.txt');
     *
     * }
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::isCopyable() To determine whether the disk supports fallback moving.
     * @uses \FireHub\Foundation\IO\Storage\Disk::isWritable() To determine whether the storage driver supports writing.
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To check if the driver supports a
     * capability.
     *
     * @return bool True if moving stored objects is supported.
     */
    public function isMovable ():bool {

        return Capabilities::supports($this->driver, Driver\Movable::class)
            || ($this->isCopyable() && $this->isWritable());

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * foreach ($disk->files('documents') as $path) {
     *
     *     echo $path->value();
     *
     * }
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::listable() To retrieve the listable storage driver.
     * @uses \FireHub\Foundation\IO\Storage\Disk::directoryPath() To normalize the logical directory path.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\Listable::files() To list stored objects.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function files (null|string|PathContract $directory = null):iterable {

        return $this->listable()->files(
            $this->directoryPath($directory)
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * foreach ($disk->allFiles('documents') as $path) {
     *
     *     echo $path->value();
     *
     * }
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::listable() To retrieve the listable storage driver.
     * @uses \FireHub\Foundation\IO\Storage\Disk::directoryPath() To normalize the logical directory path.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\Listable::files() To recursively list stored objects.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function allFiles (null|string|PathContract $directory = null):iterable {

        return $this->listable()->files(
            $this->directoryPath($directory),
            true
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * foreach ($disk->directories('documents') as $path) {
     *
     *     echo $path->value();
     *
     * }
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::listable() To retrieve the listable storage driver.
     * @uses \FireHub\Foundation\IO\Storage\Disk::directoryPath() To normalize the logical directory path.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\Listable::directories() To list storage directories.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function directories (null|string|PathContract $directory = null):iterable {

        return $this->listable()->directories(
            $this->directoryPath($directory)
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * foreach ($disk->allDirectories('documents') as $path) {
     *
     *     echo $path->value();
     *
     * }
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::listable() To retrieve the listable storage driver.
     * @uses \FireHub\Foundation\IO\Storage\Disk::directoryPath() To normalize the logical directory path.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\Listable::directories() To recursively list storage directories.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function allDirectories (null|string|PathContract $directory = null):iterable {

        return $this->listable()->directories(
            $this->directoryPath($directory),
            true
        );

    }

    /**
     *{@inheritDoc}
     *
     * <code>
     * $disk->isListable();
     * // true
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To check if the driver supports a capability.
     */
    public function isListable ():bool {

        return Capabilities::supports($this->driver, Driver\Listable::class);

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $disk->isDirectoryAware();
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To check if the driver supports a capability.
     */
    public function isDirectoryAware ():bool {

        return Capabilities::supports($this->driver, Driver\DirectoryAware::class);

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $disk->isDirectoryWritable();
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To check if the driver supports a capability.
     */
    public function isDirectoryWritable ():bool {

        return Capabilities::supports($this->driver, Driver\DirectoryWritable::class);

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $disk->isDirectoryCopyable();
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To check if the driver supports a capability.
     */
    public function isDirectoryCopyable ():bool {

        return Capabilities::supports($this->driver, Driver\DirectoryCopyable::class);

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $disk->isDirectoryMovable();
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To check if the driver supports a capability.
     */
    public function isDirectoryMovable ():bool {

        return Capabilities::supports($this->driver, Driver\DirectoryMovable::class);

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $disk->directoryExists('documents');
     * $disk->directoryExists();
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::directoryAware() To retrieve the directory-aware storage driver.
     * @uses \FireHub\Foundation\IO\Storage\Disk::directoryPath() To normalize the logical directory path.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\DirectoryAware::directoryExists() To determine whether the
     * storage directory exists.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the storage driver does not
     * support directory awareness.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function directoryExists (null|string|PathContract $directory = null):bool {

        return $this->directoryAware()->directoryExists(
            $this->directoryPath($directory)
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * if ($disk->directoryMissing('documents')) {
     *
     *     $disk->makeDirectory('documents');
     *
     * }
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::directoryExists() To determine whether the storage directory exists.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the storage driver does not
     * support directory awareness.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function directoryMissing (null|string|PathContract $directory = null):bool {

        return !$this->directoryExists($directory);

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $disk->makeDirectory('documents');
     *
     * $disk->makeDirectory('documents/archive/2026', recursive: true);
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::directoryWritable() To retrieve the directory-writable storage driver.
     * @uses \FireHub\Foundation\IO\Storage\Disk::path() To normalize the logical directory path.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\DirectoryWritable::makeDirectory() To create the storage
     * directory.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the storage driver does not
     * support directory awareness.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function makeDirectory (string|PathContract $directory, bool $recursive = false):void {

        $this->directoryWritable()->makeDirectory(
            $this->path($directory),
            $recursive
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $disk->deleteDirectory('empty');
     *
     * $disk->deleteDirectory('documents/archive', recursive: true);
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::directoryWritable() To retrieve the directory-writable storage driver.
     * @uses \FireHub\Foundation\IO\Storage\Disk::path() To normalize the logical directory path.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\DirectoryWritable::deleteDirectory() To delete the storage
     * directory.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the storage driver does not
     * support directory awareness.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function deleteDirectory (string|PathContract $directory, bool $recursive = false):void {

        $this->directoryWritable()->deleteDirectory(
            $this->path($directory),
            $recursive
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $disk->copyDirectory('documents', 'backup');
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::directoryCopyable() To retrieve the directory-copyable storage driver.
     * @uses \FireHub\Foundation\IO\Storage\Disk::path() To normalize the source and destination paths.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\DirectoryCopyable::copyDirectory() To copy the storage directory.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the storage driver does not
     * support directory awareness.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function copyDirectory (string|PathContract $source, string|PathContract $destination):void {

        $this->directoryCopyable()->copyDirectory(
            $this->path($source),
            $this->path($destination)
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $disk->moveDirectory('documents', 'archive');
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::directoryMovable() To retrieve the directory-movable storage driver.
     * @uses \FireHub\Foundation\IO\Storage\Disk::path() To normalize the source and destination paths.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\DirectoryMovable::moveDirectory() To move the storage directory.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the storage driver does not
     * support directory awareness.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function moveDirectory (string|PathContract $source, string|PathContract $destination):void {

        $this->directoryMovable()->moveDirectory(
            $this->path($source),
            $this->path($destination)
        );

    }

    /**
     * ### Determines whether the disk supports metadata retrieval
     *
     * Indicates storage driver capability rather than actual storage access permissions.
     *
     * <code>
     * if ($disk->isMetadataAware()) {
     *     $metadata = $disk->metadata('example.txt');
     * }
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To check if the driver supports a
     * capability.
     *
     * @return bool True if metadata retrieval is supported.
     */
    public function isMetadataAware ():bool {

        return Capabilities::supports($this->driver, Driver\MetadataAware::class);

    }

    /**
     * ### Retrieves stored object metadata
     *
     * <code>
     * $metadata = $disk->metadata('documents/example.txt');
     *
     * echo $metadata->size();
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::metadataAware() To retrieve the metadata-aware storage driver.
     * @uses \FireHub\Foundation\IO\Storage\Disk::path() To normalize the logical storage object path.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\MetadataAware::metadata() To retrieve stored object metadata.
     *
     * @param non-empty-string|\FireHub\Core\Boundary\IO\Storage\Path $path <p>
     * Logical path of the stored object.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If metadata retrieval is
     * unsupported.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return \FireHub\Core\Boundary\IO\Storage\Metadata Stored object metadata.
     */
    public function metadata (string|PathContract $path):MetadataContract {

        return $this->metadataAware()->metadata($this->path($path));

    }

    /**
     * ### Retrieves the stored object size
     *
     * <code>
     * echo $disk->size('example.txt').' bytes';
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::metadata() To retrieve stored object metadata.
     * @uses \FireHub\Core\Boundary\IO\Storage\Metadata::size() To retrieve the stored object size.
     *
     * @param non-empty-string|\FireHub\Core\Boundary\IO\Storage\Path $path <p>
     * Logical path of the stored object.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If metadata retrieval is
     * unsupported.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return non-negative-int Stored object size in bytes.
     */
    public function size (string|PathContract $path):int {

        return $this->metadata($path)->size();

    }

    /**
     * ### Retrieves the stored object last modification time
     *
     * Returns null if the underlying storage driver supports metadata retrieval but cannot provide the last
     * modification time.
     *
     * <code>
     * $modified = $disk->lastModified('example.txt');
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::metadata() To retrieve stored object metadata.
     * @uses \FireHub\Core\Boundary\IO\Storage\Metadata::lastModified() To retrieve the stored object last
     * modification time.
     *
     * @param non-empty-string|\FireHub\Core\Boundary\IO\Storage\Path $path <p>
     * Logical path of the stored object.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If metadata retrieval is
     * unsupported.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return null|\FireHub\Core\Type\Temporal\DateTime<non-empty-string> Last modification time or null if
     * unavailable.
     */
    public function lastModified (string|PathContract $path):?DateTime {

        return $this->metadata($path)->lastModified();

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $media = $disk->mimeType('document.pdf');
     *
     * $media?->value(); // application/pdf
     * </code>
     *
     * @since 1.0.0
     *
     * @uses self::mimeTypeAware() To retrieve the MIME type-aware driver.
     * @uses self::path() To normalize the logical storage path.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\MimeTypeAware::mimeType() To determine the MIME type of the
     * stored object.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the storage driver does not
     * support MIME type detection.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function mimeType (string|PathContract $path):?MediaType {

        return $this->mimeTypeAware()->mimeType($this->path($path));

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $disk->isMimeTypeAware(); // true
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To check if the driver supports a
     * capability.
     */
    public function isMimeTypeAware ():bool {

        return Capabilities::supports($this->driver, Driver\MimeTypeAware::class);

    }

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To check if the driver supports a
     * capability.
     */
    public function isChecksumAware ():bool {

        return Capabilities::supports($this->driver, Driver\ChecksumAware::class);

    }

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::checksumAware() To get the checksum-aware driver.
     * @uses \FireHub\Foundation\IO\Storage\Disk::path() To normalize the logical path.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\ChecksumAware::checksum() To get the stored object checksum.
     *
     * throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function checksum (string|PathContract $path, Algorithm $algorithm = Algorithm::SHA256):Digest {

        return $this->checksumAware()->checksum(
            $this->path($path),
            $algorithm
        );

    }

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::capacityAware() To get the capacity-aware driver.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\CapacityAware::capacity() To get the total storage capacity.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the underlying storage
     * driver does not support capacity retrieval.
     */
    public function capacity ():?int {

        return $this->capacityAware()->capacity();

    }

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::capacityAware() To get the capacity-aware driver.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\CapacityAware::freeSpace() To get the available storage space.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the underlying storage
     * driver does not support capacity retrieval.
     */
    public function freeSpace ():?int {

        return $this->capacityAware()->freeSpace();

    }

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::capacityAware() To get the capacity-aware driver.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\CapacityAware::usedSpace() To get the used storage space.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the underlying storage
     * driver does not support capacity retrieval.
     */
    public function usedSpace ():?int {

        return $this->capacityAware()->usedSpace();

    }

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To check if the driver supports a
     * capability.
     */
    public function isCapacityAware ():bool {

        return Capabilities::supports($this->driver, Driver\CapabilityAware::class);

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $safety = $source_disk->transferSafety(
     *     'resources/config.json',
     *     $destination_disk,
     *     'config.json'
     * );
     *
     * if ($safety === TransferSafety::SAFE) {
     *
     *     // Perform the transfer.
     *
     * }
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::isTransferAware() To determine whether transfer safety assessments
     * are supported.
     * @uses \FireHub\Foundation\IO\Storage\Disk::path() To normalize logical storage paths.
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::resolve() To resolve the transfer-aware driver.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver\TransferAware::transferSafety() To assess transfer safety.
     * @uses \FireHub\Core\Meta\Enum\IO\Storage\TransferSafety::UNKNOWN To represent undetermined transfer safety.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function transferSafety (string|PathContract $source, DiskContract $destination_disk, string|PathContract $destination):TransferSafety {

        $source = $this->path($source);
        $destination = $this->path($destination);

        if (!$destination_disk instanceof self || !$this->isTransferAware())
            return TransferSafety::UNKNOWN;

        return Capabilities::resolve(
            $this->driver,
            TransferAware::class
        )->transferSafety(
            $source,
            $destination_disk->driver,
            $destination
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * if ($disk->isTransferAware()) {
     *
     *     // Assess storage transfer safety.
     *
     * }
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To determine whether the underlying
     * storage driver supports transfer safety assessments.
     */
    public function isTransferAware ():bool {

        return Capabilities::supports($this->driver, TransferAware::class);

    }

    /**
     * ### Resolves a logical storage path
     * @since 1.0.0
     *
     * @param non-empty-string|\FireHub\Core\Boundary\IO\Storage\Path $path <p>
     * Logical path of a stored object.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return \FireHub\Foundation\IO\Storage\Path Validated logical storage path.
     */
    private function path (string|PathContract $path):Path {

        return $path instanceof Path
            ? $path
            : new Path($path instanceof PathContract ? $path->value() : $path);

    }

    /**
     * ### Resolves the readable storage driver
     * @since 1.0.0
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the underlying storage
     * driver does not support reading.
     *
     * @return \FireHub\Core\Boundary\IO\Storage\Driver\Readable Readable storage driver.
     */
    private function readable ():Driver\Readable {

        return Capabilities::resolve($this->driver, Driver\Readable::class);

    }

    /**
     * ### Resolves the writable storage driver
     * @since 1.0.0
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the underlying storage
     * driver does not support writing.
     *
     * @return \FireHub\Core\Boundary\IO\Storage\Driver\Writable Writable storage driver.
     */
    private function writable ():Driver\Writable {

        return Capabilities::resolve($this->driver, Driver\Writable::class);

    }

    /**
     * ### Resolves the locatable storage driver
     * @since 1.0.0
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the underlying storage
     * driver does not support physical path resolution.
     *
     * @return \FireHub\Core\Boundary\IO\Storage\Driver\Locatable Locatable storage driver.
     */
    private function locatable ():Driver\Locatable {

        return Capabilities::resolve($this->driver, Driver\Locatable::class);

    }

    /**
     * ### Gets the appendable storage driver
     *
     * Ensures that the configured storage driver supports extending stored object contents.
     * @since 1.0.0
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the configured driver is not
     * appendable.
     *
     * @return \FireHub\Core\Boundary\IO\Storage\Driver\Appendable Appendable storage driver.
     */
    private function appendable ():Driver\Appendable {

        return Capabilities::resolve($this->driver, Driver\Appendable::class);

    }

    /**
     * ### Gets the listable storage driver
     *
     * Ensures that the configured storage driver supports listing stored objects and directories.
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To check if the driver supports a
     * capability.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the configured storage
     * driver is not listable.
     *
     * @return \FireHub\Core\Boundary\IO\Storage\Driver\Listable Listable storage driver.
     */
    private function listable ():Driver\Listable {

        return Capabilities::resolve($this->driver, Driver\Listable::class);

    }

    /**
     * ### Gets the identity-aware storage driver
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To check if the driver supports a
     * capability.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the underlying storage
     * driver does not support object identification.
     *
     * @return \FireHub\Core\Boundary\IO\Storage\Driver\IdentityAware Identity-aware storage driver.
     */
    private function identityAware ():IdentityAware {

        return Capabilities::resolve($this->driver, IdentityAware::class);

    }

    /**
     * ### Retrieves the directory-aware storage driver
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To check if the driver supports a
     * capability.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the storage driver does not
     * support directory awareness.
     *
     * @return \FireHub\Core\Boundary\IO\Storage\Driver\DirectoryAware Directory-aware storage driver.
     */
    private function directoryAware ():Driver\DirectoryAware {

        return Capabilities::resolve($this->driver, Driver\DirectoryAware::class);

    }

    /**
     * ### Retrieves the directory-writable storage driver
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To check if the driver supports a
     * capability.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the storage driver does not
     * support directory modification.
     *
     * @return \FireHub\Core\Boundary\IO\Storage\Driver\DirectoryWritable Directory-writable storage driver.
     */
    private function directoryWritable ():Driver\DirectoryWritable {

        return Capabilities::resolve($this->driver, Driver\DirectoryWritable::class);

    }

    /**
     * ### Retrieves the directory-copyable storage driver
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To check if the driver supports a
     * capability.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the storage driver does not
     * support directory copying.
     *
     * @return \FireHub\Core\Boundary\IO\Storage\Driver\DirectoryCopyable Directory-copyable storage driver.
     */
    private function directoryCopyable ():Driver\DirectoryCopyable {

        return Capabilities::resolve($this->driver, Driver\DirectoryCopyable::class);

    }

    /**
     * ### Retrieves the directory-movable storage driver
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To check if the driver supports a
     * capability.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the storage driver does not
     * support directory moving.
     *
     * @return \FireHub\Core\Boundary\IO\Storage\Driver\DirectoryMovable Directory-movable storage driver.
     */
    private function directoryMovable ():Driver\DirectoryMovable {

        return Capabilities::resolve($this->driver, Driver\DirectoryMovable::class);

    }

    /**
     * ### Retrieves the metadata-aware storage driver
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To check if the driver supports a
     * capability.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the storage driver does not
     * support metadata retrieval.
     *
     * @return \FireHub\Core\Boundary\IO\Storage\Driver\MetadataAware Metadata-aware storage driver.
     */
    private function metadataAware ():Driver\MetadataAware {

        return Capabilities::resolve($this->driver, Driver\MetadataAware::class);

    }

    /**
     * ### Returns the MIME type-aware storage driver
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To check if the driver supports a
     * capability.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the storage driver does not
     * support MIME type detection.
     *
     * @return \FireHub\Core\Boundary\IO\Storage\Driver\MimeTypeAware MIME type-aware storage driver.
     */
    private function mimeTypeAware ():MimeTypeAware {

        return Capabilities::resolve($this->driver, MimeTypeAware::class);

    }

    /**
     * ### Gets the checksum-aware storage driver
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To check if the driver supports a
     * capability.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the underlying
     * storage driver does not support checksum retrieval.
     *
     * @return \FireHub\Core\Boundary\IO\Storage\Driver\ChecksumAware Checksum-aware storage driver.
     */
    private function checksumAware ():ChecksumAware {

        return Capabilities::resolve($this->driver, ChecksumAware::class);

    }

    /**
     * ### Gets the capacity-aware storage driver
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To check if the driver supports a
     * capability.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the underlying storage
     * driver does not support capacity retrieval.
     *
     * @return \FireHub\Core\Boundary\IO\Storage\Driver\CapacityAware Capacity-aware storage driver.
     */
    private function capacityAware ():CapacityAware {

        return Capabilities::resolve($this->driver, CapacityAware::class);

    }

    /**
     * ### Determines whether two paths identify the same logical object
     *
     * Compares normalized logical storage paths.
     *
     * If both paths are identical, the source object must exist before the operation can be treated as a no-op.
     *
     * This method does not determine whether different logical paths refer to the same physical filesystem object.
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Path::value() To retrieve the normalized logical path.
     * @uses \FireHub\Foundation\IO\Storage\Disk::exists() To determine whether the source object exists.
     *
     * @param \FireHub\Foundation\IO\Storage\Path $source <p>
     * Normalized logical source path.
     * </p>
     * @param \FireHub\Foundation\IO\Storage\Path $destination <p>
     * Normalized logical destination path.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return bool True if both logical storage paths are identical.
     */
    private function sameObject (Path $source, Path $destination):bool {

        if ($source->value() !== $destination->value())
            return false;

        if (!$this->exists($source))
            throw new ObjectNotFoundException(
                context: [
                    'path' => $source->value()
                ]
            );

        return true;

    }

    /**
     * ### Normalizes a logical storage directory path
     *
     * Preserves null as the storage root directory identifier. Non-null paths are normalized through the standard
     * storage path normalization process.
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Disk::path() To normalize a non-null logical storage path.
     *
     * @param null|non-empty-string|\FireHub\Core\Boundary\IO\Storage\Path $directory <p>
     * Logical directory path or null to identify the storage root.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return null|\FireHub\Foundation\IO\Storage\Path Normalized logical directory path or null for the storage root.
     */
    private function directoryPath (null|string|PathContract $directory):?Path {

        return $directory === null
            ? null
            : $this->path($directory);

    }

}