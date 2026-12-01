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

namespace FireHub\Foundation\IO\Storage\Driver;

use FireHub\Core\Boundary\IO\Storage\ {
    Driver, Metadata as MetadataContract, Path
};
use FireHub\Core\Boundary\IO\Storage\Driver\ {
    ChecksumAware, DirectoryAware, IdentityAware, Listable, MetadataAware, MimeTypeAware, Readable, TransferAware,
    StreamUrlAware
};
use FireHub\Core\Boundary\IO\Stream\Readable as ReadableStream;
use FireHub\Core\Type\ {
    Hash\Digest as DigestContract,
    Media\MediaType as MediaTypeContract
};
use FireHub\Core\Meta\Enum\ {
    Hash\Algorithm, IO\Storage\IdentityRelation, IO\Storage\TransferSafety
};
use FireHub\Foundation\IO\Stream\Phar as PharStream;
use FireHub\Foundation\IO\Storage\ {
    Metadata, Path as StoragePath
};
use FireHub\Foundation\IO\Storage\Internal\ {
    PharDirectoryIterator, PhysicalIdentity
};
use FireHub\Foundation\Hash\Digest;
use FireHub\Foundation\Media\MediaType;
use FireHub\Foundation\Temporal\ {
    DateTime, UnixTimestamp
};
use FireHub\Core\Exception\FireHubException;
use FireHub\Foundation\IO\Storage\Exception\ {
    ChecksumException, InvalidArchiveException, MetadataException, MimeTypeException, ObjectNotFoundException
};
use FireHub\Runtime;
use Phar as InternalPhar, Throwable;

/**
 * ### PHAR archive storage driver
 *
 * Provides read-only access to files stored inside an existing PHAR archive.
 *
 * Storage paths are relative to the archive root.
 *
 * <code>
 * $driver = new Phar(
 *     __DIR__.'/core.phar'
 * );
 *
 * $contents = $driver->get(
 *     new \FireHub\Foundation\IO\Storage\Path('resources/example.txt')
 * );
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Phar implements Readable, Listable, IdentityAware, DirectoryAware, MetadataAware, MimeTypeAware,
    ChecksumAware, TransferAware, StreamUrlAware {

    /**
     * ### Absolute archive path
     * @since 1.0.0
     *
     * @var non-empty-string
     */
    private string $archive;

    /**
     * ### Archive directory iterator
     * @since 1.0.0
     */
    private PharDirectoryIterator $iterator;

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\System\Extension::hasExtension() To check if the PHP Phar extension is available.
     * @uses \FireHub\Runtime\FileSystem\Path::absolute() To resolve the archive path.
     * @uses \FireHub\Runtime\FileSystem\File::isFile() To check if the archive exists.
     *
     * @param non-empty-string $archive <p>
     * Path to an existing PHAR archive.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidArchiveException If the archive is invalid or
     * inaccessible.
     *
     * @return void
     */
    public function __construct (string $archive) {

        if (!Runtime\System\Extension::hasExtension('phar'))
            throw new InvalidArchiveException(
                'The PHP Phar extension is unavailable.'
            );

        if ($archive === '')
            throw new InvalidArchiveException(
                'The archive path cannot be empty.'
            );

        try {

            $resolved = Runtime\FileSystem\Path::absolute($archive);

        } catch (Throwable $exception) {

            throw new InvalidArchiveException(
                previous: $exception
            );

        }

        if (!Runtime\FileSystem\File::isFile($resolved))
            throw new InvalidArchiveException(
                'The specified archive does not exist.'
            );

        try {

            new InternalPhar($resolved);

        } catch (Throwable $exception) {

            throw new InvalidArchiveException(
                previous: $exception
            );

        }

        $this->archive = $resolved;

        $this->iterator = new PharDirectoryIterator($resolved);

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $driver->exists(new Path('resources/example.txt'));
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Core\Boundary\IO\Storage\Driver::exists() To determine whether the stored object exists.
     * @uses \FireHub\Runtime\FileSystem\File::isFile() To determine whether the archive entry exists.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function exists (Path $path):bool {

        return Runtime\FileSystem\File::isFile(
            $this->entry($path)
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $contents = $driver->get(
     *     new Path('resources/example.txt')
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Driver\Phar::readStream() To retrieve the archive entry stream.
     * @uses \FireHub\Core\Boundary\IO\Stream\Readable::contents() To retrieve the archive entry contents.
     * @uses \FireHub\Core\Boundary\IO\Stream\Readable::close() To release the stream.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\ObjectNotFoundException If the requested archive entry does
     * not exist.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function get (Path $path):string {

        $stream = $this->readStream($path);

        try {

            return $stream->contents();

        } finally {

            $stream->close();

        }

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $stream = $driver->readStream(
     *     new Path('resources/example.txt')
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Driver\Phar::exists() To check if the archive entry exists.
     * @uses \FireHub\Foundation\IO\Stream\Phar::open() To open the archive entry stream.
     * @uses \FireHub\Core\Boundary\IO\Stream\Readable::close() To release the stream.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\ObjectNotFoundException If the requested archive entry does
     * not exist.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function readStream (Path $path):ReadableStream {

        $path = $path instanceof StoragePath
            ? $path
            : new StoragePath($path->value());

        if (!$this->exists($path))
            throw new ObjectNotFoundException(
                context: [
                    'path' => $path->value()
                ]
            );

        return new PharStream(
            $this->archive,
            $path->value(),
            Runtime\Stream\Enum\OpenMode::READ_BINARY
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $identity = $driver->identity(
     *     new StoragePath('resources/config.json')
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Driver\Phar::entry() To resolve the archive entry URL.
     * @uses \FireHub\Runtime\Hash::hash() To generate an opaque storage identity.
     * @uses \FireHub\Core\Meta\Enum\Hash\Algorithm::SHA256 As the identity hashing algorithm.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the logical storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If identity generation fails.
     *
     * @return non-empty-string Opaque archive entry identity.
     */
    public function identity (Path $path):string {

        return 'phar:'.Runtime\Hash::hash(
                Algorithm::SHA256,
                $this->entry($path)
            );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $relation = $driver->compareIdentity(
     *     new StoragePath('resources/config.json'),
     *     $other,
     *     new StoragePath('resources/config.json')
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\PhysicalIdentity::compare() To compare containing PHAR archives.
     * @uses \FireHub\Foundation\IO\Storage\Path::value() To retrieve normalized logical storage paths.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If a logical storage path is invalid.
     * @throws \FireHub\Foundation\IO\Storage\Exception\IdentityException If archive identity information cannot be
     * retrieved.
     * @throws \FireHub\Core\Exception\FireHubException If path validation fails.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If path validation fails.
     */
    public function compareIdentity (Path $path, IdentityAware $other, Path $other_path):IdentityRelation {

        $path = $path instanceof StoragePath
            ? $path
            : new StoragePath($path->value());

        if ($other instanceof Memory)
            return IdentityRelation::DISTINCT;

        if (!$other instanceof self)
            return IdentityRelation::UNKNOWN;

        $other_path = $other_path instanceof StoragePath
            ? $other_path
            : new StoragePath($other_path->value());

        return match (PhysicalIdentity::compare(
            $this->archive,
            $other->archive
        )) {

            IdentityRelation::SAME => $path->value() === $other_path->value()
                ? IdentityRelation::SAME
                : IdentityRelation::DISTINCT,

            IdentityRelation::DISTINCT => IdentityRelation::DISTINCT,

            IdentityRelation::UNKNOWN => IdentityRelation::UNKNOWN

        };

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * foreach ($driver->files(new StoragePath('resources')) as $path) {
     *
     *     echo $path->value();
     *
     * }
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\PharDirectoryIterator::files() To enumerate stored files.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidObjectTypeException If the specified entry is not a
     * directory.
     * @throws \FireHub\Core\Exception\FireHubException If an archive traversal operation fails.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If path validation fails.
     */
    public function files (?Path $directory = null, bool $recursive = false):iterable {

        return $this->iterator->files($directory, $recursive);

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * foreach ($driver->directories(null, true) as $path) {
     *
     *     echo $path->value();
     *
     * }
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\PharDirectoryIterator::directories() To enumerate archive
     * directories.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidObjectTypeException If the specified entry is not a
     * directory.
     * @throws \FireHub\Core\Exception\FireHubException If an archive traversal operation fails.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If path validation fails.
     */
    public function directories (?Path $directory = null, bool $recursive = false):iterable {

        return $this->iterator->directories($directory, $recursive);

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $driver->directoryExists(new StoragePath('resources'));
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Driver\Phar::entry() To resolve the archive entry URL.
     * @uses \FireHub\Runtime\FileSystem\Folder::exists() To determine whether the archive directory exists.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function directoryExists (?Path $directory = null):bool {

        return Runtime\FileSystem\Folder::exists(
            $directory === null
                ? 'phar://'.$this->archive.'/'
                : $this->entry($directory)
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $metadata = $driver->metadata(
     *     new StoragePath('resources/example.txt')
     * );
     *
     * echo $metadata->size();
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Driver\Phar::locateEntry() To locate the archive entry.
     * @uses \FireHub\Runtime\FileSystem\Metadata::clearCache() To clear cached archive entry statistics.
     * @uses \FireHub\Runtime\FileSystem\Metadata::statistics() To retrieve archive entry statistics.
     * @uses \FireHub\Foundation\Temporal\DateTime::fromTimestamp() To construct the last modification date.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\ObjectNotFoundException If the requested archive entry does
     * not exist.
     * @throws \FireHub\Foundation\IO\Storage\Exception\MetadataException If archive entry metadata cannot be
     * retrieved.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function metadata (Path $path):MetadataContract {

        $path = $path instanceof StoragePath
            ? $path
            : new StoragePath($path->value());

        $entry = $this->locateEntry($path);

        try {

            Runtime\FileSystem\Metadata::clearCache(true, $entry);

            $statistics = Runtime\FileSystem\Metadata::statistics($entry);

            return new Metadata(
                $path,
                $statistics['size'],
                DateTime::fromTimestamp(
                    new UnixTimestamp($statistics['mtime'])
                )
            );

        } catch (FireHubException $exception) {

            throw new MetadataException(
                previous: $exception
            );

        }

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $media_type = $driver->mimeType(
     *     new StoragePath('resources/logo.png')
     * );
     *
     * echo $media_type?->value();
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Driver\Phar::locateEntry() To locate the archive entry.
     * @uses \FireHub\Runtime\FileSystem\Info::file() To determine the archive entry MIME type.
     * @uses \FireHub\Foundation\Media\MediaType::parse() To construct the media type value object.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\ObjectNotFoundException If the requested archive entry does
     * not exist.
     * @throws \FireHub\Foundation\IO\Storage\Exception\MimeTypeException If MIME type detection fails.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function mimeType (Path $path):?MediaTypeContract {

        $entry = $this->locateEntry($path);

        try {

            $info = new Runtime\FileSystem\Info(
                [Runtime\FileSystem\InfoFlag::MIME_TYPE]
            );

            $mime_type = $info->file($entry);

            return $mime_type !== ''
                ? MediaType::parse($mime_type)
                : null;

        } catch (FireHubException $exception) {

            throw new MimeTypeException(
                previous: $exception
            );

        }

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $digest = $driver->checksum(
     *     new StoragePath('resources/example.txt'),
     *     Algorithm::SHA256
     * );
     *
     * echo $digest->value();
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Driver\Phar::locateEntry() To locate the archive entry.
     * @uses \FireHub\Runtime\Hash::file() To calculate the archive entry checksum.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\ObjectNotFoundException If the requested archive entry does
     * not exist.
     * @throws \FireHub\Foundation\IO\Storage\Exception\ChecksumException If the archive entry checksum cannot be
     * calculated.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function checksum (Path $path, Algorithm $algorithm = Algorithm::SHA256):DigestContract {

        $entry = $this->locateEntry($path);

        try {

            $digest = Runtime\Hash::file($algorithm, $entry);

            if ($digest !== false)
                return new Digest($algorithm, $digest);

        } catch (FireHubException $exception) {

            throw new ChecksumException(
                previous: $exception
            );

        }

        throw new ChecksumException;

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $safety = $driver->transferSafety(
     *     new StoragePath('resources/config.json'),
     *     $destination_driver,
     *     new StoragePath('config.json')
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Driver\Phar::entry() To validate the logical source path.
     * @uses \FireHub\Foundation\IO\Storage\Driver\Local::physicalTransferSafety() To assess conflicts with the
     * containing archive.
     * @uses \FireHub\Core\Meta\Enum\IO\Storage\TransferSafety::SAFE To represent a safe transfer.
     * @uses \FireHub\Core\Meta\Enum\IO\Storage\TransferSafety::UNSAFE To represent an unsupported or conflicting
     * transfer.
     * @uses \FireHub\Core\Meta\Enum\IO\Storage\TransferSafety::UNKNOWN To represent undetermined transfer safety.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If a logical storage path is invalid.
     * @throws \FireHub\Foundation\IO\Storage\Exception\IdentityException If physical identity information cannot
     * be retrieved.
     * @throws \FireHub\Core\Exception\FireHubException If a storage path cannot be resolved.
     */
    public function transferSafety (Path $source, Driver $destination_driver, Path $destination):TransferSafety {

        $this->entry($source);

        $destination = $destination instanceof StoragePath
            ? $destination
            : new StoragePath($destination->value());

        return match (true) {

            $destination_driver instanceof Memory => TransferSafety::SAFE,

            $destination_driver instanceof Local => $destination_driver->physicalTransferSafety(
                $this->archive,
                $destination
            ),

            $destination_driver instanceof self => TransferSafety::UNSAFE,

            default => TransferSafety::UNKNOWN

        };

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $url = $driver->streamUrl(
     *     new \FireHub\Foundation\IO\Storage\Path('templates/home.php')
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Driver\Phar::locateEntry() To locate the existing archive entry.
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\ObjectNotFoundException If the requested archive file does
     * not exist.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function streamUrl (Path $path):string {

        return $this->locateEntry($path);

    }

    /**
     * ### Resolves a PHAR archive entry
     *
     * Converts a logical storage path into a PHAR stream URL.
     * @since 1.0.0
     *
     * @uses \FireHub\Core\Boundary\IO\Storage\Path::value() To retrieve the logical path value.
     *
     * @param \FireHub\Core\Boundary\IO\Storage\Path $path <p>
     * Logical path inside the archive.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return non-empty-string PHAR entry URL.
     */
    private function entry (Path $path):string {

        $path = $path instanceof StoragePath
            ? $path
            : new StoragePath($path->value());

        return 'phar://'.$this->archive.'/'.$path->value();

    }

    /**
     * ### Locates an existing PHAR archive entry
     *
     * Resolves a logical storage path into a PHAR stream URL and verifies that the addressed entry is an existing
     * regular file.
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Driver\Phar::entry() To resolve the archive entry URL.
     * @uses \FireHub\Runtime\FileSystem\File::isFile() To verify that the archive entry exists.
     *
     * @param \FireHub\Core\Boundary\IO\Storage\Path $path <p>
     * Logical path inside the archive.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\ObjectNotFoundException If the requested archive file does
     * not exist.
     * @throws \FireHub\Foundation\IO\Storage\Exception\InvalidPathException If the storage path is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return non-empty-string Existing archive entry URL.
     */
    private function locateEntry (Path $path):string {

        $entry = $this->entry($path);

        if (!Runtime\FileSystem\File::isFile($entry))
            throw new ObjectNotFoundException;

        return $entry;

    }

}