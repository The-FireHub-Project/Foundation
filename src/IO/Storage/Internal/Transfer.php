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

use FireHub\Core\Boundary\IO\Storage\{
    Disk, Path
};
use FireHub\Core\Meta\Enum\IO\Storage\ {
    IdentityRelation, TransferSafety
};
use FireHub\Foundation\IO\Storage\Exception\{
    PartialMoveException, ObjectNotFoundException, TransferException, UnsafeTransferException,
    UnsupportedOperationException
};
use Throwable;

/**
 * ### Cross-disk storage transfer
 *
 * Coordinates storage object transfers between independent storage disks while protecting against known or
 * indeterminate storage location aliases.
 *
 * Cross-disk transfers are stream-based and do not guarantee preservation of storage object metadata.
 * @since 1.0.0
 */
final readonly class Transfer {

    /**
     * ### Prevents direct instantiation
     * @since 1.0.0
     *
     * @return void
     */
    private function __construct () {}

    /**
     * ### Copies a storage object between storage disks
     *
     * Delegates same-disk operations to the source disk and performs stream-based transfers between distinct storage
     * locations.
     *
     * <code>
     * Transfer::copy(
     *     $source_disk,
     *     'documents/report.pdf',
     *     $destination_disk,
     *     'backup/report.pdf'
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Core\Boundary\IO\Storage\Disk::copy() To delegate same-disk copy operations.
     * @uses \FireHub\Foundation\IO\Storage\Internal\Transfer::shouldTransfer() To determine whether a cross-disk
     * transfer is safe and necessary.
     * @uses \FireHub\Foundation\IO\Storage\Internal\Transfer::transfer() To transfer storage object contents.
     *
     * @param \FireHub\Core\Boundary\IO\Storage\Disk $source_disk <p>
     * Storage disk containing the source object.
     * </p>
     * @param non-empty-string|\FireHub\Core\Boundary\IO\Storage\Path $source <p>
     * Logical path of the source storage object.
     * </p>
     * @param \FireHub\Core\Boundary\IO\Storage\Disk $destination_disk <p>
     * Storage disk receiving the destination object.
     * </p>
     * @param non-empty-string|\FireHub\Core\Boundary\IO\Storage\Path $destination <p>
     * Logical path of the destination storage object.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\ObjectNotFoundException If the source object does not exist.
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsafeTransferException If the storage locations cannot be
     * reliably distinguished.
     * @throws \FireHub\Foundation\IO\Storage\Exception\TransferException If the cross-disk transfer fails.
     * @throws \FireHub\Core\Exception\FireHubException If a storage operation fails.
     *
     * @return void
     */
    public static function copy (Disk $source_disk, string|Path $source, Disk $destination_disk, string|Path $destination):void {

        if ($source_disk === $destination_disk) {

            $source_disk->copy($source, $destination);

            return;

        }

        if (!self::shouldTransfer($source_disk, $source, $destination_disk, $destination))
            return;

        self::transfer($source_disk, $source, $destination_disk, $destination);

    }

    /**
     * ### Moves a storage object between storage disks
     *
     * Transfers the source object to the destination storage disk before removing the source object.
     *
     * Cross-disk move operations are not atomic. If source removal fails after a successful transfer, the
     * destination object is preserved.
     *
     * <code>
     * Transfer::move(
     *     $source_disk,
     *     'documents/report.pdf',
     *     $destination_disk,
     *     'archive/report.pdf'
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Core\Boundary\IO\Storage\Disk::move() To delegate same-disk move operations.
     * @uses \FireHub\Core\Boundary\IO\Storage\Disk::delete() To remove the source object after a successful transfer.
     * @uses \FireHub\Foundation\IO\Storage\Internal\Transfer::shouldTransfer() To determine whether a cross-disk
     * transfer is safe and necessary.
     * @uses \FireHub\Foundation\IO\Storage\Internal\Transfer::transfer() To transfer storage object contents.
     *
     * @param \FireHub\Core\Boundary\IO\Storage\Disk $source_disk <p>
     * Storage disk containing the source object.
     * </p>
     * @param non-empty-string|\FireHub\Core\Boundary\IO\Storage\Path $source <p>
     * Logical path of the source storage object.
     * </p>
     * @param \FireHub\Core\Boundary\IO\Storage\Disk $destination_disk <p>
     * Storage disk receiving the destination object.
     * </p>
     * @param non-empty-string|\FireHub\Core\Boundary\IO\Storage\Path $destination <p>
     * Logical path of the destination storage object.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\ObjectNotFoundException If the source object does not exist.
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsupportedOperationException If the required storage
     * operations are unsupported.
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsafeTransferException If the storage locations cannot be
     * reliably distinguished.
     * @throws \FireHub\Foundation\IO\Storage\Exception\TransferException If the cross-disk transfer fails.
     * @throws \FireHub\Foundation\IO\Storage\Exception\PartialMoveException If source removal fails after a
     * successful transfer.
     * @throws \FireHub\Core\Exception\FireHubException If a storage operation fails.
     *
     * @return void
     */
    public static function move (Disk $source_disk, string|Path $source, Disk $destination_disk, string|Path $destination):void {

        if ($source_disk === $destination_disk) {

            $source_disk->move($source, $destination);

            return;

        }

        if (!self::shouldTransfer($source_disk, $source, $destination_disk, $destination, true))
            return;

        self::transfer($source_disk, $source, $destination_disk, $destination);

        try {

            $source_disk->delete($source);

        } catch (Throwable $exception) {

            throw new PartialMoveException(
                previous: $exception
            );

        }

    }

    /**
     * ### Determines whether a cross-disk transfer should be performed
     *
     * Verifies source object existence, storage object identity, required storage capabilities, and transfer safety
     * before allowing a cross-disk transfer.
     *
     * Cross-disk moves additionally require distinct storage object identities and source writability.
     *
     * Returns false when both storage locations represent the same storage object.
     * @since 1.0.0
     *
     * @uses \FireHub\Core\Boundary\IO\Storage\Disk::exists() To verify source object existence.
     * @uses \FireHub\Core\Boundary\IO\Storage\Disk::compareIdentity() To compare storage object identities.
     * @uses \FireHub\Core\Boundary\IO\Storage\Disk::isReadable() To verify source readability.
     * @uses \FireHub\Core\Boundary\IO\Storage\Disk::isWritable() To verify storage writability.
     * @uses \FireHub\Core\Boundary\IO\Storage\Disk::transferSafety() To assess transfer safety.
     *
     * @param \FireHub\Core\Boundary\IO\Storage\Disk $source_disk <p>
     * Source storage disk.
     * </p>
     * @param non-empty-string|\FireHub\Core\Boundary\IO\Storage\Path $source <p>
     * Source storage object path.
     * </p>
     * @param \FireHub\Core\Boundary\IO\Storage\Disk $destination_disk <p>
     * Destination storage disk.
     * </p>
     * @param non-empty-string|\FireHub\Core\Boundary\IO\Storage\Path $destination <p>
     * Destination storage object path.
     * </p>
     * @param bool $move <p>
     * Indicates whether the transfer is a move operation.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\ObjectNotFoundException If the source object does not exist.
     * @throws \FireHub\Foundation\IO\Storage\Exception\UnsafeTransferException If the storage location relationship
     * is unknown.
     * @throws \FireHub\Core\Exception\FireHubException If a storage operation fails.
     *
     * @return bool True if a transfer is necessary and the locations are reported as distinct, false if they are
     * identical.
     */
    private static function shouldTransfer (Disk $source_disk, string|Path $source, Disk $destination_disk, string|Path $destination, bool $move = false):bool {

        if (!$source_disk->exists($source))
            throw new ObjectNotFoundException(context: [
                'path' => (string)$source
            ]);

        $identity = $source_disk->compareIdentity(
            $source,
            $destination_disk,
            $destination
        );

        if ($identity === IdentityRelation::SAME)
            return false;

        if (!$source_disk->isReadable())
            throw new UnsupportedOperationException(context: [
                'operation' => 'read'
            ]);

        if (!$destination_disk->isWritable())
            throw new UnsupportedOperationException(context: [
                'operation' => 'write'
            ]);

        if ($move && !$source_disk->isWritable())
            throw new UnsupportedOperationException(context: [
                'operation' => 'delete'
            ]);

        if ($move && $identity !== IdentityRelation::DISTINCT)
            throw new UnsafeTransferException(context: [
                'source' => (string)$source,
                'destination' => (string)$destination,
                'identity' => $identity->name
            ]);

        $safety = $source_disk->transferSafety(
            $source,
            $destination_disk,
            $destination
        );

        if ($safety !== TransferSafety::SAFE)
            throw new UnsafeTransferException(context: [
                'source' => (string)$source,
                'destination' => (string)$destination,
                'safety' => $safety->name
            ]);

        return true;

    }

    /**
     * ### Transfers storage object contents
     *
     * Streams the source object into the destination storage disk and closes the acquired source stream regardless
     * of transfer outcome.
     *
     * A stream closing failure does not replace an existing transfer failure.
     * @since 1.0.0
     *
     * @uses \FireHub\Core\Boundary\IO\Storage\Disk::isReadable() To determine source reading capability.
     * @uses \FireHub\Core\Boundary\IO\Storage\Disk::isWritable() To determine destination writing capability.
     * @uses \FireHub\Core\Boundary\IO\Storage\Disk::readStream() To acquire the source stream.
     * @uses \FireHub\Core\Boundary\IO\Storage\Disk::writeStream() To write the source stream to the destination object.
     *
     * @param \FireHub\Core\Boundary\IO\Storage\Disk $source_disk <p>
     * Source storage disk.
     * </p>
     * @param non-empty-string|\FireHub\Core\Boundary\IO\Storage\Path $source <p>
     * Source storage object path.
     * </p>
     * @param \FireHub\Core\Boundary\IO\Storage\Disk $destination_disk <p>
     * Destination storage disk.
     * </p>
     * @param non-empty-string|\FireHub\Core\Boundary\IO\Storage\Path $destination <p>
     * Destination storage object path.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\TransferException If the stream transfer or stream closing
     * operation fails.
     *
     * @return void
     */
    private static function transfer (Disk $source_disk, string|Path $source, Disk $destination_disk, string|Path $destination):void {

        try {

            $stream = $source_disk->readStream($source);

            $failure = null;

            try {

                $destination_disk->writeStream($destination, $stream);

            } catch (Throwable $exception) {

                $failure = $exception;

            } finally {

                try {

                    $stream->close();

                } catch (Throwable $exception) {

                    $failure ??= $exception;

                }

            }

            if ($failure !== null)
                throw $failure;

        } catch (Throwable $exception) {

            throw new TransferException(
                previous: $exception
            );

        }

    }

}