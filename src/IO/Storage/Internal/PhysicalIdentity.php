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

use FireHub\Core\Meta\Enum\IO\Storage\ {
    IdentityRelation, TransferSafety
};
use FireHub\Core\Foundation\Constant\Environment\Php\PlatformInfo;
use FireHub\Core\Exception\FireHubException;
use FireHub\Foundation\IO\Storage\Exception\IdentityException;
use FireHub\Runtime;

/**
 * ### Physical storage identity comparator
 *
 * Determines identity relationships between resolved physical filesystem locations.
 *
 * Different filesystem paths do not necessarily identify distinct filesystem objects because of hard links,
 * case-insensitive filesystems, and other filesystem aliases.
 *
 * Identity comparisons are conservative and do not provide guarantees against concurrent filesystem modifications.
 * @since 1.0.0
 *
 * @internal
 */
final readonly class PhysicalIdentity {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @return void
     */
    private function __construct () {}

    /**
     * ### Compares physical filesystem locations
     *
     * Determines whether two resolved physical filesystem paths identify the same or distinct storage locations.
     *
     * The supplied paths must already be resolved and validated by the caller.
     *
     * <code>
     * $relation = PhysicalIdentity::compare(
     *     '/var/storage/example.txt',
     *     '/var/storage/backup.txt'
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Core\Foundation\Constant\Environment\Php\PlatformInfo::OS_FAMILY To determine the operating
     * system family.
     * @uses \FireHub\Runtime\FileSystem\Metadata::clearCache() To clear cached filesystem information.
     * @uses \FireHub\Runtime\FileSystem\File::exist() To determine whether filesystem objects exist.
     * @uses \FireHub\Runtime\FileSystem\Metadata::statistics() To retrieve filesystem object identifiers.
     * @uses \FireHub\Core\Meta\Enum\IO\Storage\IdentityRelation::SAME To represent identical storage locations.
     * @uses \FireHub\Core\Meta\Enum\IO\Storage\IdentityRelation::DISTINCT To represent distinct storage locations.
     * @uses \FireHub\Core\Meta\Enum\IO\Storage\IdentityRelation::UNKNOWN To represent undetermined storage locations.
     *
     * @param non-empty-string $source <p>
     * Resolved physical source path.
     * </p>
     * @param non-empty-string $destination <p>
     * Resolved physical destination path.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\IdentityException If filesystem identity information cannot
     * be retrieved.
     *
     * @return \FireHub\Core\Meta\Enum\IO\Storage\IdentityRelation Relationship between the physical storage locations.
     */
    public static function compare (string $source, string $destination):IdentityRelation {

        if ($source === $destination)
            return IdentityRelation::SAME;

        Runtime\FileSystem\Metadata::clearCache(true, $source);
        Runtime\FileSystem\Metadata::clearCache(true, $destination);

        $source_exists = Runtime\FileSystem\File::exist($source);
        $destination_exists = Runtime\FileSystem\File::exist($destination);

        if (!$source_exists || !$destination_exists)
            return IdentityRelation::UNKNOWN;

        if (PlatformInfo::OS_FAMILY === 'Windows')
            return IdentityRelation::UNKNOWN;

        try {

            $source_statistics = Runtime\FileSystem\Metadata::statistics($source);
            $destination_statistics = Runtime\FileSystem\Metadata::statistics($destination);

            if ($source_statistics['ino'] === 0 || $destination_statistics['ino'] === 0)
                return IdentityRelation::UNKNOWN;

            if (
                $source_statistics['dev'] !== $destination_statistics['dev']
                || $source_statistics['ino'] !== $destination_statistics['ino']
            ) return IdentityRelation::DISTINCT;

            return IdentityRelation::UNKNOWN;

        } catch (FireHubException $exception) {

            throw new IdentityException(
                previous: $exception
            );

        }

    }

    /**
     * ### Determines physical storage transfer safety
     *
     * Determines whether writing to the destination filesystem location may compromise the source filesystem
     * object.
     *
     * The supplied paths must already be resolved and validated by the caller.
     *
     * Safety assessments do not provide guarantees against concurrent filesystem modifications.
     *
     * <code>
     * $safety = PhysicalIdentity::transferSafety(
     *     '/var/storage/example.txt',
     *     '/var/storage/backup.txt'
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\IO\Storage\Internal\PhysicalIdentity::compare() To compare physical locations.
     * @uses \FireHub\Foundation\IO\Storage\Internal\PhysicalIdentity::isMissing() To determine whether the
     * destination location is unoccupied.
     *
     * @param non-empty-string $source <p>
     * Resolved physical source path.
     * </p>
     * @param non-empty-string $destination <p>
     * Resolved physical destination path.
     * </p>
     *
     * @throws \FireHub\Foundation\IO\Storage\Exception\IdentityException If filesystem identity information cannot
     * be retrieved.
     *
     * @return \FireHub\Core\Meta\Enum\IO\Storage\TransferSafety Safety of the physical storage transfer.
     */
    public static function transferSafety (string $source, string $destination):TransferSafety {

        return match (self::compare($source, $destination)) {

            IdentityRelation::SAME => TransferSafety::UNSAFE,

            IdentityRelation::DISTINCT => TransferSafety::SAFE,

            IdentityRelation::UNKNOWN => self::isMissing($destination)
                ? TransferSafety::SAFE
                : TransferSafety::UNKNOWN

        };

    }

    /**
     * ### Determines whether a physical filesystem location is unoccupied
     *
     * Verifies that the destination does not exist and that its parent directory can be successfully enumerated.
     *
     * Case-insensitive entry comparison is intentionally used to conservatively account for case-insensitive
     * filesystems.
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\FileSystem\Metadata::clearCache() To clear cached filesystem information.
     * @uses \FireHub\Runtime\FileSystem\File::exist() To determine whether the filesystem location exists.
     * @uses \FireHub\Runtime\FileSystem\Path::parent() To resolve the parent directory.
     * @uses \FireHub\Runtime\FileSystem\Path::basename() To retrieve the basename of the filesystem location.
     * @uses \FireHub\Runtime\FileSystem\Folder::exists() To verify that the parent directory exists.
     * @uses \FireHub\Runtime\FileSystem\Folder::list() To enumerate the parent directory.
     * @uses \FireHub\Runtime\Str\SB\Compare::lexical() To compare filesystem entry names.
     *
     * @param non-empty-string $physical <p>
     * Resolved physical filesystem path.
     * </p>
     *
     * @throws \FireHub\Runtime\Exception\InvalidPathParentLevelException If $levels is less than 1.
     *
     * @return bool True if the location can be determined to be unoccupied under the supported filesystem
     * assumptions.
     */
    private static function isMissing (string $physical):bool {

        Runtime\FileSystem\Metadata::clearCache(true, $physical);

        if (Runtime\FileSystem\File::exist($physical))
            return false;

        /** @var non-empty-string $parent */
        $parent = Runtime\FileSystem\Path::parent($physical);
        $name = Runtime\FileSystem\Path::basename($physical);

        if ($name === '' || !Runtime\FileSystem\Folder::exists($parent))
            return false;

        try {

            foreach (Runtime\FileSystem\Folder::list($parent) as $entry)

                if (Runtime\Str\SB\Compare::lexical($entry, $name, false) === 0)
                    return false;

            return true;

        } catch (FireHubException) {

            return false;

        }

    }

}