<?php declare(strict_types = 1);

/**
 * This file is part of the FireHub Project ecosystem
 *
 * @author Danijel Galić <danijel.galic@outlook.com>
 * @copyright 2026-present The FireHub Project - All rights reserved
 * @license https://opensource.org/license/Apache-2-0 Apache License, Version 2.0
 *
 * @php-version >=8.3
 * @package Foundation
 */

namespace FireHub\Foundation\IO\Storage\Exception;

/**
 * ### Unsafe Storage Transfer Exception
 *
 * Thrown when a storage transfer cannot be safely performed because the relationship between the source and
 * destination objects cannot be reliably determined.
 * @since 1.0.0
 */
final class UnsafeTransferException extends TransferException {

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     */
    protected const string DEFAULT_MESSAGE = 'Unable to safely transfer stored object between storage disks';

}