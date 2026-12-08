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

namespace FireHub\Foundation\Compression;

use FireHub\Core\Boundary\Compression\Codec;
use FireHub\Core\Meta\Enum\Compression\Format;
use FireHub\Runtime;

/**
 * ### Raw DEFLATE compression codec
 *
 * Provides configurable raw DEFLATE compression and decompression using the PHP Zlib extension.
 *
 * The codec produces and consumes raw DEFLATE-compressed binary data independently of HTTP and other protocols.
 *
 * The raw DEFLATE format does not include GZIP or Zlib format-specific metadata.
 *
 * Compression and decompression availability are evaluated independently.
 *
 * <code>
 * $deflate = new Deflate(level: 6);
 *
 * $compressed = $deflate->compress('Hello FireHub!');
 *
 * $original = $deflate->decompress($compressed);
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Deflate implements Codec {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param int<-1, 9> $level [optional] <p>
     * DEFLATE compression level.
     *
     * - -1: Default compression level.
     * - 0: No compression.
     * - 1: Fastest compression.
     * - 9: Maximum compression.
     * </p>
     *
     * @return void
     */
    public function __construct (
        private int $level = -1
    ) {}

    /**
     * {@inheritDoc}
     *
     * <code>
     * $deflate->canCompress(); // true
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Func::isFunction() To check if the native DEFLATE compression function is available.
     */
    public function canCompress ():bool {

        return Runtime\Func::isFunction('gzdeflate');

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $deflate->canDecompress(); // true
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Func::isFunction() To check if the native DEFLATE decompression function is available.
     */
    public function canDecompress ():bool {

        return Runtime\Func::isFunction('gzinflate');

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $deflate->format(); // Format::DEFLATE
     * </code>
     *
     * @since 1.0.0
     */
    public function format ():Format {

        return Format::DEFLATE;

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $compressed = $deflate->compress('Hello FireHub!');
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Compression\Deflate::compress() To compress the binary data.
     *
     * @throws \FireHub\Runtime\Exception\CompressionUnavailableException If the native DEFLATE compression function
     * is unavailable.
     * @throws \FireHub\Runtime\Exception\InvalidCompressionLevelException If the compression level is invalid.
     * @throws \FireHub\Runtime\Exception\CompressionException If DEFLATE compression fails.
     */
    public function compress (string $data):string {

        return Runtime\Compression\Deflate::compress($data, $this->level);

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $original = $deflate->decompress($compressed);
     *
     * $original = $deflate->decompress($compressed, 1048576);
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Compression\Deflate::decompress() To decompress the binary data.
     *
     * @throws \FireHub\Runtime\Exception\DecompressionUnavailableException If the native DEFLATE decompression
     * function is unavailable.
     * @throws \FireHub\Runtime\Exception\InvalidDecompressionLengthException If the maximum output length is negative.
     * @throws \FireHub\Runtime\Exception\DecompressionException If DEFLATE decompression fails or exceeds the
     * configured output limit.
     */
    public function decompress (string $data, int $max_length = 0):string {

        return Runtime\Compression\Deflate::decompress($data, $max_length);

    }

}