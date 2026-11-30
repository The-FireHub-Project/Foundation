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

namespace FireHub\Foundation\Media;

use FireHub\Core\Type\Media\MediaType as BaseMediaType;
use FireHub\Core\Meta\Enum\Media\MediaType as KnownMediaType;
use FireHub\Foundation\Media\Exception\InvalidMediaTypeException;
use FireHub\Runtime;

/**
 * ### Internet media type
 *
 * Represents a complete Internet media type composed of a primary type and a subtype.
 *
 * Supports predefined, custom, vendor-specific, and personal media types, including structured syntax suffixes.
 *
 * Media type names are case-insensitive. Their original casing is preserved for serialization, while comparisons use
 * normalized lowercase values.
 *
 * Wildcard media ranges and media type parameters are intentionally unsupported.
 *
 * <code>
 * $media = new MediaType(
 *     new Type('application'),
 *     new Subtype('json')
 * );
 *
 * $media->value(); // application/json
 * </code>
 *
 * @since 1.0.0
 *
 * @link https://www.rfc-editor.org/rfc/rfc6838
 * @link https://www.rfc-editor.org/rfc/rfc6839
 */
final readonly class MediaType extends BaseMediaType {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @param \FireHub\Foundation\Media\Type $type <p>
     * Primary media type.
     * </p>
     * @param \FireHub\Foundation\Media\Subtype $subtype <p>
     * Media subtype.
     * </p>
     */
    public function __construct (
        private Type $type,
        private Subtype $subtype
    ) {}

    /**
     * ### Parses an Internet media type
     *
     * Creates an Internet media type from its string representation.
     *
     * The supplied value must contain exactly one slash separating the primary type and subtype.
     *
     * <code>
     * $media = MediaType::parse('application/json');
     *
     * $media->type()->value();    // application
     * $media->subtype()->value(); // json
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Str\SB\Delimiter::explode() To separate the primary type and subtype.
     * @uses \FireHub\Runtime\Arr\Inspection::count() To validate the number of media type components.
     *
     * @param string $value <p>
     * Internet media type string representation.
     * </p>
     *
     * @throws \FireHub\Foundation\Media\Exception\InvalidMediaTypeException If the media type structure is invalid.
     * @throws \FireHub\Foundation\Media\Exception\InvalidTypeException If the primary media type is invalid.
     * @throws \FireHub\Foundation\Media\Exception\InvalidSubtypeException If the media subtype is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the media type cannot be parsed or validated.
     *
     * @return self Internet media type value object.
     */
    public static function parse (string $value):self {

        $parts = Runtime\Str\SB\Delimiter::explode($value, '/');

        if (Runtime\Arr\Inspection::count($parts) !== 2)
            throw new InvalidMediaTypeException;

        /** @var array{string, string} $parts */
        [$type, $subtype] = $parts;

        if ($type === '' || $subtype === '')
            throw new InvalidMediaTypeException;

        return new self(
            new Type($type),
            new Subtype($subtype)
        );

    }

    /**
     * ### Creates a known Internet media type
     *
     * Creates an Internet media type from a predefined media type.
     *
     * <code>
     * $media = MediaType::known(KnownMediaType::APPLICATION_JSON);
     *
     * $media->value(); // application/json
     * </code>
     *
     * @since 1.0.0
     *
     * @uses self::parse() To parse the predefined media type value.
     *
     * @param \FireHub\Core\Meta\Enum\Media\MediaType $media_type <p>
     * Predefined Internet media type.
     * </p>
     *
     * @throws \FireHub\Foundation\Media\Exception\InvalidMediaTypeException If the media type structure is invalid.
     * @throws \FireHub\Foundation\Media\Exception\InvalidTypeException If the primary media type is invalid.
     * @throws \FireHub\Foundation\Media\Exception\InvalidSubtypeException If the media subtype is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the media type cannot be parsed or validated.
     *
     * @return self Internet media type value object.
     */
    public static function known (KnownMediaType $media_type):self {

        return self::parse($media_type->value);

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $media = MediaType::parse('application/json');
     *
     * $media->type()->value(); // application
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Foundation\Media\Type Primary media type.
     */
    public function type ():Type {

        return $this->type;

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $media = MediaType::parse('application/json');
     *
     * $media->subtype()->value(); // json
     * </code>
     *
     * @since 1.0.0
     *
     * @return \FireHub\Foundation\Media\Subtype Media subtype.
     */
    public function subtype ():Subtype {

        return $this->subtype;

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * MediaType::parse('application/json')->isKnown();             // true
     * MediaType::parse('application/vnd.firehub+json')->isKnown(); // false
     * </code>
     *
     * @since 1.0.0
     *
     * @uses self::knownType() To resolve the corresponding known media type.
     *
     * @return bool True if the media type is known, false otherwise.
     */
    public function isKnown ():bool {

        return $this->knownType() !== null;

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $media = MediaType::parse('APPLICATION/JSON');
     *
     * $media->knownType(); // KnownMediaType::APPLICATION_JSON
     * </code>
     *
     * @since 1.0.0
     *
     * @uses self::value() To retrieve the primary media type.
     *
     * @return null|\FireHub\Core\Meta\Enum\Media\MediaType Known media type, or null if no corresponding enumeration
     * case exists.
     */
    public function knownType ():?KnownMediaType {

        return KnownMediaType::tryFrom($this->value());

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $media = MediaType::parse('Application/JSON');
     *
     * $media->value(); // Application/JSON
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Foundation\Media\Type::value() To retrieve the primary media type.
     * @uses \FireHub\Foundation\Media\Subtype::value() To retrieve the media subtype.
     */
    public function value ():string {

        return $this->type->value().'/'.$this->subtype->value();

    }

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     *
     * @uses self::value() To retrieve the complete media type.
     * @uses \FireHub\Runtime\Str\SB\Casing::toLower()
     * To normalize the media type.
     *
     * @return array{\FireHub\Foundation\Media\Type, \FireHub\Foundation\Media\Subtype} Components used for comparison.
     */
    protected function comparisonValue ():array {

        return [
            $this->type,
            $this->subtype
        ];

    }

}