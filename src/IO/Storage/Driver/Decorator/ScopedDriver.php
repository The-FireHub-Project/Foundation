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
    Driver, Path, Metadata as MetadataContract
};
use FireHub\Core\Boundary\IO\Storage\Driver\ {
    Appendable, CapabilityAware, ChecksumAware, Copyable, DirectoryAware, DirectoryCopyable, DirectoryMovable,
    DirectoryWritable, Listable, MetadataAware, MimeTypeAware, Movable, Readable, Writable
};
use FireHub\Core\Boundary\IO\Stream\Readable as ReadableStream;
use FireHub\Core\Meta\Enum\Hash\Algorithm;
use FireHub\Core\Type\ {
    Hash\Digest, Media\MediaType
};
use FireHub\Foundation\IO\Storage\Metadata;
use FireHub\Foundation\IO\Storage\Internal\ {
    Capabilities, IdentityDecorator, ScopedPathResolver
};
use FireHub\Runtime;

/**
 * ### Scoped storage driver decorator
 *
 * Restricts storage operations to a configured logical namespace within an underlying storage driver.
 *
 * All incoming storage paths are resolved relative to the configured scope, while returned storage paths are
 * converted back into scope-relative paths.
 *
 * The scope acts as a virtual storage root.
 *
 * <code>
 * $driver = new ScopedDriver(
 *     new \FireHub\Foundation\IO\Storage\Driver\Local(__DIR__.'/storage'),
 *     new \FireHub\Foundation\IO\Storage\Path('users/42')
 * );
 * </code>
 *
 * @since 1.0.0
 */
final readonly class ScopedDriver extends IdentityDecorator implements Readable, Appendable, Copyable, Movable,
    Listable, DirectoryAware, DirectoryWritable, DirectoryCopyable, DirectoryMovable, MetadataAware, MimeTypeAware,
    ChecksumAware, CapabilityAware {

    /**
     * ### Scoped storage path resolver
     * @since 1.0.0
     */
    private ScopedPathResolver $resolver;

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param \FireHub\Core\Boundary\IO\Storage\Driver $driver <p>
     * Underlying storage driver.
     * </p>
     * @param \FireHub\Core\Boundary\IO\Storage\Path $scope <p>
     * Logical path representing the virtual storage root.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return void
     */
    public function __construct (Driver $driver, Path $scope) {

        parent::__construct($driver);

        $this->resolver = new ScopedPathResolver($scope);

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $driver->supports(Readable::class);
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::supports() To determine whether the underlying
     * driver supports the capability.
     * @uses \FireHub\Runtime\ObjectModel\Relation::instanceOf() To determine whether the capability is a class or
     * interface.
     */
    public function supports (string $capability):bool {

        if (!Runtime\ObjectModel\Relation::instanceOf($this, $capability))// @phpstan-ignore staticMethod.alreadyNarrowedType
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
     * $driver->exists($path);
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\ScopedPathResolver::resolve() To resolve the scope-relative path.
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver::exists() To determine whether the stored object exists.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function exists (Path $path):bool {

        return $this->driver->exists(
            $this->resolver->resolve($path)
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $contents = $driver->get($path);
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\Capabilities::resolve() To resolve the readable storage driver.
     * @uses \FireHub\Foundation\IO\Storage\Internal\ScopedPathResolver::resolve() To resolve the scope-relative path.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function get (Path $path):string {

        return Capabilities::resolve(
            $this->driver,
            Readable::class
        )->get(
            $this->resolver->resolve($path)
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $driver->put($path, 'Contents');
     * </code>
     *
     * @since 1.0.0
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function put (Path $path, string $contents):void {

        Capabilities::resolve(
            $this->driver,
            Writable::class
        )->put(
            $this->resolver->resolve($path),
            $contents
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $driver->delete($path);
     * </code>
     *
     * @since 1.0.0
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function delete (Path $path):void {

        Capabilities::resolve(
            $this->driver,
            Writable::class
        )->delete(
            $this->resolver->resolve($path)
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $stream = $driver->readStream($path);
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
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function readStream (Path $path):ReadableStream {

        return Capabilities::resolve(
            $this->driver,
            Readable::class
        )->readStream(
            $this->resolver->resolve($path)
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $driver->writeStream($path, $stream);
     * </code>
     *
     * @since 1.0.0
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function writeStream (Path $path, ReadableStream $stream):void {

        Capabilities::resolve(
            $this->driver,
            Writable::class
        )->writeStream(
            $this->resolver->resolve($path),
            $stream
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $driver->append($path, 'Additional contents');
     * </code>
     *
     * @since 1.0.0
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function append (Path $path, string $contents):void {

        Capabilities::resolve(
            $this->driver,
            Appendable::class
        )->append(
            $this->resolver->resolve($path),
            $contents
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $driver->prepend($path, 'Header');
     * </code>
     *
     * @since 1.0.0
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function prepend (Path $path, string $contents):void {

        Capabilities::resolve(
            $this->driver,
            Appendable::class
        )->prepend(
            $this->resolver->resolve($path),
            $contents
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $driver->appendStream($path, $stream);
     * </code>
     *
     * @since 1.0.0
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function appendStream (Path $path, ReadableStream $stream):void {

        Capabilities::resolve(
            $this->driver,
            Appendable::class
        )->appendStream(
            $this->resolver->resolve($path),
            $stream
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $driver->copy($source, $destination);
     * </code>
     *
     * @since 1.0.0
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function copy (Path $source, Path $destination):void {

        Capabilities::resolve(
            $this->driver,
            Copyable::class
        )->copy(
            $this->resolver->resolve($source),
            $this->resolver->resolve($destination)
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $driver->move($source, $destination);
     * </code>
     *
     * @since 1.0.0
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function move (Path $source, Path $destination):void {

        Capabilities::resolve(
            $this->driver,
            Movable::class
        )->move(
            $this->resolver->resolve($source),
            $this->resolver->resolve($destination)
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * foreach ($driver->files() as $path)
     *     echo $path->value();
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\ScopedPathResolver::resolveDirectory()
     * To resolve the requested directory.
     * @uses \FireHub\Foundation\IO\Storage\Internal\ScopedPathResolver::relativize()
     * To convert returned paths into scope-relative paths.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function files (?Path $directory = null, bool $recursive = false):iterable {

        $files = Capabilities::resolve(
            $this->driver,
            Listable::class
        )->files(
            $this->resolver->resolveDirectory($directory),
            $recursive
        );

        foreach ($files as $path)
            yield $this->resolver->relativize($path);

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * foreach ($driver->directories() as $path)
     *     echo $path->value();
     * </code>
     *
     * @since 1.0.0
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function directories (?Path $directory = null, bool $recursive = false):iterable {

        $directories = Capabilities::resolve(
            $this->driver,
            Listable::class
        )->directories(
            $this->resolver->resolveDirectory($directory),
            $recursive
        );

        foreach ($directories as $path)
            yield $this->resolver->relativize($path);

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $driver->directoryExists();
     * </code>
     *
     * @since 1.0.0
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function directoryExists (?Path $directory = null):bool {

        return Capabilities::resolve(
            $this->driver,
            DirectoryAware::class
        )->directoryExists(
            $this->resolver->resolveDirectory($directory)
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $driver->makeDirectory($path, true);
     * </code>
     *
     * @since 1.0.0
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function makeDirectory (Path $directory, bool $recursive = false):void {

        Capabilities::resolve(
            $this->driver,
            DirectoryWritable::class
        )->makeDirectory(
            $this->resolver->resolve($directory),
            $recursive
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $driver->deleteDirectory($path, true);
     * </code>
     *
     * @since 1.0.0
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function deleteDirectory (Path $directory, bool $recursive = false):void {

        Capabilities::resolve(
            $this->driver,
            DirectoryWritable::class
        )->deleteDirectory(
            $this->resolver->resolve($directory),
            $recursive
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $driver->copyDirectory($source, $destination);
     * </code>
     *
     * @since 1.0.0
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function copyDirectory (Path $source, Path $destination):void {

        Capabilities::resolve(
            $this->driver,
            DirectoryCopyable::class
        )->copyDirectory(
            $this->resolver->resolve($source),
            $this->resolver->resolve($destination)
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $driver->moveDirectory($source, $destination);
     * </code>
     *
     * @since 1.0.0
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function moveDirectory (Path $source, Path $destination):void {

        Capabilities::resolve(
            $this->driver,
            DirectoryMovable::class
        )->moveDirectory(
            $this->resolver->resolve($source),
            $this->resolver->resolve($destination)
        );

    }

    /**
     * {@inheritDoc}
     *
     * Returns metadata containing a scope-relative logical path.
     *
     * <code>
     * $metadata = $driver->metadata($path);
     *
     * echo $metadata->path()->value();
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\ScopedPathResolver::relativize() To convert the metadata path
     * into a scope-relative path.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function metadata (Path $path):MetadataContract {

        $metadata = Capabilities::resolve(
            $this->driver,
            MetadataAware::class
        )->metadata(
            $this->resolver->resolve($path)
        );

        return new Metadata(
            $this->resolver->relativize($metadata->path()),
            $metadata->size(),
            $metadata->lastModified()
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $media_type = $driver->mimeType($path);
     * </code>
     *
     * @since 1.0.0
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function mimeType (Path $path):?MediaType {

        return Capabilities::resolve(
            $this->driver,
            MimeTypeAware::class
        )->mimeType(
            $this->resolver->resolve($path)
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $digest = $driver->checksum($path, Algorithm::SHA256);
     * </code>
     *
     * @since 1.0.0
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function checksum (Path $path, Algorithm $algorithm = Algorithm::SHA256):Digest {

        return Capabilities::resolve(
            $this->driver,
            ChecksumAware::class
        )->checksum(
            $this->resolver->resolve($path),
            $algorithm
        );

    }

    /**
     * {@inheritDoc}
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\ScopedPathResolver::resolve() To resolve the underlying logical
     * storage path.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    protected function identityPath (Path $path):Path {

        return $this->resolver->resolve($path);

    }

}