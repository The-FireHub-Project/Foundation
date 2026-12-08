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
 * ### Zlib compression codec
 *
 * Provides configurable Zlib compression and decompression using the PHP Zlib extension.
 *
 * The codec produces and consumes Zlib-formatted binary data independently of HTTP and other protocols.
 *
 * The Zlib format contains DEFLATE-compressed data with a Zlib header and checksum.
 *
 * Compression and decompression availability are evaluated independently.
 *
 * <code>
 * $zlib = new Zlib(level: 6);
 *
 * $compressed = $zlib->compress('Hello FireHub!');
 *
 * $original = $zlib->decompress($compressed);
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Zlib implements Codec {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param int<-1, 9> $level [optional] <p>
     * Zlib compression level.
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
     * $zlib->canCompress(); // true
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Func::isFunction() To check if the native Zlib compression function is available.
     */
    public function canCompress ():bool {

        return Runtime\Func::isFunction('gzcompress');

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $zlib->canDecompress(); // true
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Func::isFunction() To check if the native Zlib decompression function is available.
     */
    public function canDecompress ():bool {

        return Runtime\Func::isFunction('gzuncompress');

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $zlib->format(); // Format::ZLIB
     * </code>
     *
     * @since 1.0.0
     */
    public function format ():Format {

        return Format::ZLIB;

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $compressed = $zlib->compress('Hello FireHub!');
     * </code>
     *
     * @since 1.0.0
     *
     * @uses self::canCompress() To check if the native Zlib compression function is available.
     * @uses \FireHub\Runtime\Compression\Zlib::compress() To compress the binary data.
     *
     * @throws \FireHub\Foundation\Compression\Exception\CompressionUnavailableException If the native Zlib
     * compression function is unavailable.
     * @throws \FireHub\Core\Exception\Runtime\CompressionException If Zlib compression fails.
     */
    public function compress (string $data):string {

        if (!$this->canCompress())
            throw new CompressionUnavailableException;

        $compressed = Runtime\Compression\Zlib::compress($data, $this->level);

        if ($compressed === false)
            throw new CompressionException;

        return $compressed;

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $original = $zlib->decompress($compressed);
     *
     * $original = $zlib->decompress($compressed, 1048576);
     * </code>
     *
     * @since 1.0.0
     *
     * @uses self::canDecompress() To check if the native Zlib decompression function is available.
     * @uses \FireHub\Runtime\Compression\Zlib::decompress() To decompress the binary data.
     * @uses \FireHub\Runtime\Str\SB\Inspection::length() To check the length of the decompressed data.
     *
     * @throws \FireHub\Foundation\Compression\Exception\DecompressionUnavailableException If the native Zlib
     * decompression function is unavailable.
     * @throws \FireHub\Core\Exception\Runtime\DecompressionException If Zlib decompression fails or exceeds the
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

        $decompressed = Runtime\Compression\Zlib::decompress($data, $max_length);

        if ($decompressed === false)
            throw new DecompressionException;

        if ($max_length > 0 && Runtime\Str\SB\Inspection::length($decompressed) > $max_length)
            throw new DecompressionException(
                context: [
                    'max_length' => $max_length
                ]
            );

        return $decompressed;

    }

}