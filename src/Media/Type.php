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

namespace FireHub\Foundation\Media;

use FireHub\Core\Type\Media\Type as BaseType;
use FireHub\Core\Meta\Enum\Media\Type as KnownType;
use FireHub\Foundation\Media\Exception\InvalidTypeException;
use FireHub\Runtime;

/**
 * ### Primary media type
 *
 * Represents the primary type component of an Internet media type.
 *
 * A primary media type identifies the general category of content, such as application, text, image, audio, or video.
 *
 * Supports both predefined and custom primary media types independently of any transport protocol or storage system.
 *
 * Media type names are case-insensitive. Their original casing is preserved for serialization, while comparisons use
 * normalized lowercase values.
 *
 * Wildcards and media type parameters are intentionally unsupported.
 *
 * <code>
 * $type = new Type('application');
 *
 * $type->value(); // application
 * </code>
 *
 * @since 1.0.0
 *
 * @link https://www.rfc-editor.org/rfc/rfc6838
 */
final readonly class Type extends BaseType {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @uses \FireHub\Core\Type\ValueObject::guard() To validate the primary media type.
     * @uses self::isValid() To validate the primary media type syntax.
     *
     * @param non-empty-string $media <p>
     * Primary media type.
     * </p>
     *
     * @throws \FireHub\Foundation\Media\Exception\InvalidTypeException If the primary media type is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition cannot be evaluated.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function __construct (
        private string $media
    ) {

        $this->guard(
            fn():bool => $this->isValid($media),
            fn():InvalidTypeException => new InvalidTypeException
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * new Type('image')->isKnown();  // true
     * new Type('custom')->isKnown(); // false
     * </code>
     * @since 1.0.0
     *
     * @uses self::knownType() To resolve the corresponding known primary media type.
     */
    public function isKnown ():bool {

        return $this->knownType() !== null;

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $type = new Type('APPLICATION');
     *
     * $type->knownType(); // KnownType::APPLICATION
     *
     * $type = new Type('custom');
     *
     * $type->knownType(); // null
     * </code>
     *
     * @since 1.0.0
     *
     * @uses self::comparisonValue() To retrieve the normalized primary media type.
     * @uses \FireHub\Core\Meta\Enum\Media\Type::tryFrom() To resolve the corresponding enumeration case.
     */
    public function knownType ():?KnownType {

        return KnownType::tryFrom($this->comparisonValue());

    }

    /**
     * ### Creates a known primary media type
     *
     * Creates a primary media type from a predefined media type category.
     *
     * <code>
     * $type = Type::known(KnownType::APPLICATION);
     *
     * $type->value(); // application
     * </code>
     *
     * @since 1.0.0
     *
     * @param \FireHub\Core\Meta\Enum\Media\Type $type <p>
     * Predefined primary media type.
     * </p>
     *
     * @throws \FireHub\Foundation\Media\Exception\InvalidTypeException If the primary media type is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition cannot be evaluated.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     *
     * @return self Primary media type value object.
     */
    public static function known (KnownType $type):self {

        return new self($type->value);

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $type = new Type('APPLICATION');
     *
     * $type->value(); // APPLICATION
     * </code>
     *
     * @since 1.0.0
     *
     * @return non-empty-string Primary media type.
     */
    public function value ():string {

        return $this->media;

    }

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Str\SB\Casing::toLower() To normalize the primary media type.
     *
     * @return non-empty-lowercase-string Normalized primary media type.
     */
    protected function comparisonValue ():string {

        /** @var non-empty-lowercase-string */
        return Runtime\Str\SB\Casing::toLower($this->media);

    }

    /**
     * ### Validates the primary media type
     *
     * Validates the primary media type against the restricted media type naming syntax.
     *
     * The name must begin with an ASCII alphanumeric character and may contain up to 127 characters.
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Str\SB\Regex::match()
     * To validate the primary media type syntax.
     *
     * @param string $media <p>
     * Primary media type to validate.
     * </p>
     *
     * @return bool True if the primary media type syntax is valid, false otherwise.
     */
    private function isValid (string $media):bool {

        return Runtime\Str\SB\Regex::match(
            '/\A[A-Za-z0-9][A-Za-z0-9!#$&^_.+-]{0,126}\z/',
            $media
        );

    }

}