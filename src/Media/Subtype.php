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

use FireHub\Core\Type\Media\Subtype as BaseSubtype;
use FireHub\Foundation\Media\Exception\InvalidSubtypeException;
use FireHub\Runtime;

/**
 * ### Media subtype
 *
 * Represents the subtype component of an Internet media type.
 *
 * A media subtype identifies the specific format of content within its primary media type, such as JSON, HTML, XML,
 * or plain text.
 *
 * Supports standard, vendor-specific, personal, and custom media subtypes, including structured syntax suffixes such
 * as +json, +xml, and +zip.
 *
 * Media subtype names are case-insensitive. Their original casing is preserved for serialization, while comparisons
 * use normalized lowercase values.
 *
 * Wildcards and media type parameters are intentionally unsupported.
 *
 * <code>
 * $subtype = new Subtype('vnd.firehub+json');
 *
 * $subtype->value(); // vnd.firehub+json
 * </code>
 *
 * @since 1.0.0
 *
 * @link https://www.rfc-editor.org/rfc/rfc6838
 * @link https://www.rfc-editor.org/rfc/rfc6839
 */
final readonly class Subtype extends BaseSubtype {

    /**
     * ### Constructor
     * @since 1.0.0
     *
     * @uses \FireHub\Core\Type\ValueObject::guard() To validate the media subtype.
     * @uses self::isValid() To validate the media subtype syntax.
     *
     * @param non-empty-string $subtype <p>
     * Media subtype.
     * </p>
     *
     * @throws \FireHub\Foundation\Media\Exception\InvalidSubtypeException If the media subtype is invalid.
     * @throws \FireHub\Core\Exception\FireHubException If the condition cannot be evaluated.
     * @throws \FireHub\Core\Type\Exception\ValueObjectException If the exception is not a FireHubException.
     */
    public function __construct (
        private string $subtype
    ) {

        $this->guard(
            fn():bool => $this->isValid($subtype),
            fn():InvalidSubtypeException => new InvalidSubtypeException
        );

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * new Subtype('problem+json')->hasSuffix(); // true
     * new Subtype('json')->hasSuffix();         // false
     * </code>
     * @since 1.0.0
     *
     * @uses self::suffix() To retrieve the structured syntax suffix.
     */
    public function hasSuffix ():bool {

        return $this->suffix() !== null;

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * new Subtype('problem+json')->suffix();     // json
     * new Subtype('vnd.firehub+XML')->suffix();  // xml
     * new Subtype('json')->suffix();            // null
     * </code>
     *
     * @since 1.0.0
     *
     * @uses self::comparisonValue() To retrieve the normalized media subtype.
     * @uses \FireHub\Runtime\Str\SB\Delimiter::explode() To separate the media subtype components.
     * @uses \FireHub\Runtime\Arr\Inspection::count() To determine whether a suffix is present.
     */
    public function suffix ():?string {

        $parts = Runtime\Str\SB\Delimiter::explode(
            $this->comparisonValue(),
            '+'
        );

        $count = Runtime\Arr\Inspection::count($parts);

        if ($count < 2)
            return null;

        $suffix = $parts[$count - 1]; // @phpstan-ignore offsetAccess.notFound

        return $suffix !== '' ? $suffix : null;

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * new Subtype('problem+json')->base();     // problem
     * new Subtype('vnd.firehub+json')->base(); // vnd.firehub
     * new Subtype('JSON')->base();            // JSON
     * </code>
     *
     * @since 1.0.0
     *
     * @uses self::hasSuffix() To determine whether a suffix is present.
     * @uses \FireHub\Runtime\Str\SB\Delimiter::explode() To separate the media subtype components.
     */
    public function base ():string {

        if (!$this->hasSuffix())
            return $this->subtype;

        $parts = Runtime\Str\SB\Delimiter::explode(
            $this->subtype,
            '+',
            -1
        );

        /** @var non-empty-string */
        return Runtime\Str\SB\Delimiter::implode($parts, '+');

    }

    /**
     * {@inheritDoc}
     *
     * <code>
     * $subtype = new Subtype('VND.FireHub+JSON');
     *
     * $subtype->value(); // VND.FireHub+JSON
     * </code>
     *
     * @since 1.0.0
     *
     * @return non-empty-string Media subtype.
     */
    public function value ():string {

        return $this->subtype;

    }

    /**
     * @inheritDoc
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Str\SB\Casing::toLower() To normalize the media subtype.
     *
     * @return non-empty-lowercase-string Normalized media subtype.
     */
    protected function comparisonValue ():string {

        /** @var non-empty-lowercase-string */
        return Runtime\Str\SB\Casing::toLower($this->subtype);

    }

    /**
     * ### Validates the media subtype
     *
     * Validates the media subtype against the restricted media type naming syntax.
     *
     * The name must begin with an ASCII alphanumeric character and may contain up to 127 characters.
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Str\SB\Regex::match() To validate the media subtype syntax.
     *
     * @param string $subtype <p>
     * Media subtype to validate.
     * </p>
     *
     * @return bool True if the media subtype syntax is valid, false otherwise.
     */
    private function isValid (string $subtype):bool {

        return Runtime\Str\SB\Regex::match(
            '/\A[A-Za-z0-9][A-Za-z0-9!#$&^_.+-]{0,126}\z/',
            $subtype
        );

    }

}