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

namespace FireHub\Foundation\Hash;

use FireHub\Core\Type\Hash\Digest as BaseDigest;
use FireHub\Core\Meta\Enum\Hash\Algorithm;
use FireHub\Foundation\Hash\Exception\InvalidDigestException;
use FireHub\Runtime;

/**
 * ### Hash digest
 *
 * Represents an immutable, validated hash digest associated with a specific hashing algorithm.
 *
 * The digest is stored as a complete lowercase hexadecimal string. Both the hashing algorithm and the digest
 * value determine its identity.
 *
 * Supports hexadecimal and raw binary representations independently of the original data source.
 *
 * <code>
 * $digest = new Digest(Algorithm::CRC32, 'ABCDEF12');
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Digest extends BaseDigest {

    /**
     * ### Canonical hexadecimal digest
     * @since 1.0.0
     *
     * @var non-empty-lowercase-string
     */
    private string $digest;

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\Hash\Digest::isValid() To validate the digest.
     * @uses \FireHub\Runtime\Str\SB\Casing::toLower() To normalize the hexadecimal representation.
     *
     * @param \FireHub\Core\Meta\Enum\Hash\Algorithm $algorithm <p>
     * Hashing algorithm associated with the digest.
     * </p>
     * @param string $digest <p>
     * Complete hexadecimal digest.
     * </p>
     *
     * @throws \FireHub\Foundation\Hash\Exception\InvalidDigestException If the digest is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function __construct (
        private Algorithm $algorithm,
        string $digest
    ) {

        $this->guard(
            fn ():bool => $this->isValid($digest),
            fn ():InvalidDigestException => new InvalidDigestException
        );

        /** @var non-empty-lowercase-string $normalized */
        $normalized = Runtime\Str\SB\Casing::toLower($digest);

        $this->digest = $normalized;

    }

    /**
     * ### Creates a digest from its binary representation
     *
     * <code>
     * $digest = Digest::fromBinary(
     *     Algorithm::SHA256,
     *     Runtime\Hash::hash(Algorithm::SHA256, 'FireHub', true)
     * );
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Encoding::hexEncode() To convert binary data to hexadecimal representation.
     *
     * @param \FireHub\Core\Meta\Enum\Hash\Algorithm $algorithm <p>
     * Hashing algorithm associated with the digest.
     * </p>
     * @param string $digest <p>
     * Complete raw binary digest.
     * </p>
     *
     * @throws \FireHub\Foundation\Hash\Exception\InvalidDigestException If the digest is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition is not met.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return self Hash digest.
     */
    public static function fromBinary (Algorithm $algorithm, string $digest):self {

        return new self($algorithm, Runtime\Encoding::hexEncode($digest));

    }

    /**
     * ### Returns the hashing algorithm
     *
     * <code>
     * $digest->algorithm(); // Algorithm::SHA256
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Core\Meta\Enum\Hash\Algorithm Hashing algorithm.
     */
    public function algorithm ():Algorithm {

        return $this->algorithm;

    }

    /**
     * ### Returns the raw binary digest
     *
     * Converts the canonical hexadecimal representation into raw binary data.
     *
     * <code>
     * $binary = $digest->binary();
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Encoding::hexDecode() To convert hexadecimal representation to binary data.
     *
     * @throws \FireHub\Foundation\Hash\Exception\InvalidDigestException If binary conversion fails.
     *
     * @return non-empty-string Raw binary digest.
     */
    public function binary ():string {

        $binary = Runtime\Encoding::hexDecode($this->digest);

        if ($binary === false || $binary === '')
            throw new InvalidDigestException(
                context: [
                'algorithm' => $this->algorithm->value
            ]);

        return $binary;

    }

    /**
     * ### Verifies another hash digest
     *
     * Compares the hashing algorithm and digest value using a timing-safe string comparison.
     *
     * <code>
     * $expected->verify($actual);
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Hash::equals() To compare digest values.
     *
     * @param \FireHub\Core\Type\Hash\Digest $digest <p>
     * Hash digest to verify against this digest.
     * </p>
     *
     * @return bool True if both the algorithm and digest value match, false otherwise.
     */
    public function verify (BaseDigest $digest):bool {

        return $this->algorithm === $digest->algorithm()
            && Runtime\Hash::equals($this->digest, $digest->value());

    }

    /**
     * ### Returns the hexadecimal digest value
     *
     * <code>
     * $digest->value(); // abcdef12
     * </code>
     *
     * @since 1.0.0
     */
    public function value ():string {

        return $this->digest;

    }

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     *
     * @return non-empty-string Digest comparison value.
     */
    protected function comparisonValue ():string {

        return $this->algorithm->value.':'.$this->digest;

    }

    /**
     * ### Validates a hexadecimal digest
     *
     * Ensures that the digest contains only hexadecimal characters and matches the expected output size of the
     * associated hashing algorithm.
     * @since 1.0.0
     *
     * @uses \FireHub\Core\Meta\Enum\Hash\Algorithm::bits() To retrieve the expected digest size.
     * @uses \FireHub\Runtime\Str\SB\Inspection::length() To retrieve the digest length.
     * @uses \FireHub\Runtime\Math::divideInt() To calculate the expected digest size.
     * @uses \FireHub\Runtime\Str\SB\Regex::match() To validate hexadecimal characters.
     *
     * @param string $digest <p>
     * Hexadecimal digest to validate.
     * </p>
     *
     * @return bool True if the digest is valid, false otherwise.
     */
    private function isValid (string $digest):bool {

        return Runtime\Str\SB\Inspection::length($digest) === Runtime\Math::divideInt($this->algorithm->bits(), 4)
            && Runtime\Str\SB\Regex::match('/\A[0-9a-fA-F]+\z/', $digest);

    }

}