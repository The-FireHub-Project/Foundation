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

namespace FireHub\Foundation\Compression;

use FireHub\Core\Boundary\Compression\Codec;
use FireHub\Core\Meta\Enum\Compression\Format;
use FireHub\Core\Exception\Runtime\ {
    CompressionException, DecompressionException
};
use FireHub\Foundation\Compression\Exception\ {
    CompressionUnavailableException, DecompressionUnavailableException, InvalidCompressionLevelException
};
use FireHub\Runtime;

/**
 * ### GZIP compression codec
 *
 * Provides configurable GZIP compression and decompression using the PHP Zlib extension.
 *
 * The codec produces and consumes GZIP-formatted binary data independently of HTTP and other protocols.
 *
 * Compression and decompression availability are evaluated independently.
 *
 * <code>
 * $gzip = new Gzip(level: 6);
 *
 * $compressed = $gzip->compress('Hello FireHub!');
 *
 * $original = $gzip->decompress($compressed);
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Gzip implements Codec {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param int<-1, 9> $level [optional] <p>
     * GZIP compression level.
     *
     * - -1: Default compression level.
     * - 0: No compression.
     * - 1: Fastest compression.
     * - 9: Maximum compression.
     * </p>
     *
     * @throws \FireHub\Foundation\Compression\Exception\InvalidCompressionLevelException If the compression level is
     * outside the supported range.
     *
     * @return void
     */
    public function __construct (
        private int $level = -1
    ) {

        if ($level < -1 || $level > 9)
            throw new InvalidCompressionLevelException;

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $gzip->canCompress(); // true
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Func::isFunction() To check if the native GZIP compression function is available.
     */
    public function canCompress ():bool {

        return Runtime\Func::isFunction('gzencode');

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $gzip->canDecompress(); // true
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Func::isFunction() To check if the native GZIP decompression function is available.
     */
    public function canDecompress ():bool {

        return Runtime\Func::isFunction('gzdecode');

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $gzip->format(); // Format::GZIP
     * </code>
     *
     * @since 1.0.0
     */
    public function format ():Format {

        return Format::GZIP;

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $compressed = $gzip->compress('Hello FireHub!');
     * </code>
     *
     * @since 1.0.0
     *
     * @uses self::canCompress() To check if the native GZIP compression function is available.
     * @uses \FireHub\Runtime\Compression\Gzip::compress() To compress the binary data.
     *
     * @param string $data <p>
     * Binary data to compress.
     * </p>
     *
     * @throws \FireHub\Foundation\Compression\Exception\CompressionUnavailableException If the native GZIP
     * compression function is unavailable.
     * @throws \FireHub\Core\Exception\Runtime\CompressionException If GZIP compression fails.
     */
    public function compress (string $data):string {

        if (!$this->canCompress())
            throw new CompressionUnavailableException;

        $compressed = Runtime\Compression\Gzip::compress($data, $this->level);

        if ($compressed === false)
            throw new CompressionException;

        return $compressed;

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $original = $gzip->decompress($compressed);
     *
     * $original = $gzip->decompress($compressed, 1048576);
     * </code>
     *
     * @since 1.0.0
     *
     * @uses self::canDecompress() To check if the native GZIP decompression function is available.
     * @uses \FireHub\Runtime\Compression\Gzip::decompress() To decompress the binary data.
     * @uses \FireHub\Runtime\Str\SB\Inspection::length() To check the length of the decompressed data.
     *
     * @param string $data <p>
     * GZIP-compressed binary data.
     * </p>
     * @param non-negative-int $max_length [optional] <p>
     * Maximum permitted decompressed output size in bytes.
     *
     * A value of 0 disables the explicit limit.
     * </p>
     *
     * @throws \FireHub\Foundation\Compression\Exception\DecompressionUnavailableException If the native GZIP
     * decompression function is unavailable.
     * @throws \FireHub\Core\Exception\Runtime\DecompressionException If GZIP decompression fails or exceeds the
     * configured output limit.
     *
     * @return string Decompressed binary data.
     */
    public function decompress (string $data, int $max_length = 0):string {

        if (!$this->canDecompress())
            throw new DecompressionUnavailableException;

        if ($max_length < 0)
            throw new DecompressionException(
                'Maximum output length must be non-negative.',
                context: [
                    'max_length' => $max_length
                ]
            );

        $decompressed = Runtime\Compression\Gzip::decompress($data, $max_length);

        if ($decompressed === false)
            throw new DecompressionException;

        if ($max_length > 0 && Runtime\Str\SB\Inspection::length($decompressed) > $max_length)
            throw new DecompressionException(
                context: ['max_length' => $max_length]
            );

        return $decompressed;

    }

}