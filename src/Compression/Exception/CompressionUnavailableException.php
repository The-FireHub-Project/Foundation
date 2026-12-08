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

namespace FireHub\Foundation\Compression\Exception;

use FireHub\Core\Exception\Runtime\CompressionException;

/**
 * ### Compression unavailable exception
 *
 * Indicates that the required compression implementation or its dependencies are unavailable in the current
 * execution environment.
 * @since 1.0.0
 */
final class CompressionUnavailableException extends CompressionException {

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     */
    protected const string DEFAULT_MESSAGE = 'The requested compression operation is unavailable.';

}