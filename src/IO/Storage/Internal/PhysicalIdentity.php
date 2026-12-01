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

use FireHub\Core\Meta\Enum\IO\Storage\IdentityRelation;
use FireHub\Core\Foundation\Constant\Environment\Php\PlatformInfo;
use FireHub\Core\Exception\FireHubException;
use FireHub\Foundation\IO\Storage\Exception\IdentityException;
use FireHub\Runtime;

use const PHP_OS_FAMILY;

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

}