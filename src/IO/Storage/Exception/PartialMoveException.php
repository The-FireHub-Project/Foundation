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
 * ### Partial Storage Move Exception
 *
 * Thrown when a stored object has been successfully transferred to the destination storage disk, but removal of the
 * source object has failed.
 *
 * The destination object is preserved, while the state of the source object may be uncertain.
 * @since 1.0.0
 */
final class PartialMoveException extends TransferException {

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     */
    protected const string DEFAULT_MESSAGE = 'Stored object transferred successfully, but source removal failed';

}