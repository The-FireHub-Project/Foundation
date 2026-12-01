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

namespace FireHub\Foundation\Security;

use FireHub\Core\Type\Str\Encoding;
use FireHub\Runtime;

/**
 * ### Context-aware output escaper
 *
 * Provides context-specific escaping operations for safely embedding untrusted string values into HTML documents,
 * quoted HTML attributes, JavaScript string literals, and individual URL components.
 *
 * All character-based escaping operations use UTF-8 encoding.
 *
 * Escaping must be performed according to the destination context and does not replace input validation,
 * sanitization, or authorization.
 *
 * <code>
 * Escaper::html('<strong>FireHub</strong>');
 * Escaper::attribute('FireHub "Framework"');
 * Escaper::javascript('Hello FireHub');
 * Escaper::urlComponent('FireHub Project');
 * </code>
 *
 * @since 1.0.0
 */
final readonly class Escaper {

    /**
     * ### Escapes HTML text content
     *
     * Converts characters with special significance in HTML into their corresponding entity representations.
     *
     * Existing HTML entities are encoded again to preserve the original string as literal text.
     *
     * <code>
     * Escaper::html('<strong>FireHub</strong>');
     * // '&lt;strong&gt;FireHub&lt;/strong&gt;'
     *
     * Escaper::html('FireHub & PHP');
     * // 'FireHub &amp; PHP'
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Html::specialChars() To encode special HTML characters.
     *
     * @param string $value <p>
     * UTF-8 string to escape.
     * </p>
     *
     * @return string Escaped HTML text.
     */
    public static function html (string $value):string {

        return Runtime\Html::specialChars(
            $value,
            document: Runtime\Html\Flag\Document::HTML5,
            encoding: Encoding::UTF_8,
            disallowed: true
        );

    }

    /**
     * ### Escapes a quoted HTML attribute value
     *
     * Escapes a string intended for use within a single-quoted or double-quoted HTML attribute.
     *
     * This method does not validate URL schemes and must not be used as the sole protection for JavaScript,
     * CSS, or other executable attribute contexts.
     *
     * <code>
     * Escaper::attribute('FireHub "Framework"');
     * // 'FireHub &quot;Framework&quot;'
     *
     * Escaper::attribute("FireHub's Framework");
     * // 'FireHub&apos;s Framework'
     * </code>
     *
     * @since 1.0.0
     *
     * @uses self::html() To encode special HTML characters.
     *
     * @param string $value <p>
     * UTF-8 attribute value to escape.
     * </p>
     *
     * @return string Escaped HTML attribute value without surrounding quotes.
     */
    public static function attribute (string $value):string {

        return self::html($value);

    }

    /**
     * ### Escapes a JavaScript string literal
     *
     * Encodes a string as a complete JSON-compatible JavaScript string literal while escaping characters
     * that may interfere with the surrounding HTML document.
     *
     * The returned value includes surrounding double quotes.
     *
     * <code>
     * Escaper::javascript('Hello FireHub');
     * // '"Hello FireHub"'
     *
     * Escaper::javascript('<script>');
     * // '"\u003Cscript\u003E"'
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Json::encode() To encode a JavaScript-compatible string literal.
     *
     * @param string $value <p>
     * UTF-8 string to escape.
     * </p>
     *
     * @throws \FireHub\Runtime\Exception\JsonEncodeException If the string cannot be encoded.
     *
     * @return non-empty-string Escaped JavaScript string literal including surrounding quotes.
     */
    public static function javascript (string $value):string {

        return Runtime\Json::encode(
            $value,
            512,
            Runtime\Json\Flag\Encode::HEX_TAG,
            Runtime\Json\Flag\Encode::HEX_AMP,
            Runtime\Json\Flag\Encode::HEX_APOS,
            Runtime\Json\Flag\Encode::HEX_QUOT
        );

    }

    /**
     * ### Escapes an individual URL component
     *
     * Percent-encodes characters outside the unreserved character set defined by RFC 3986.
     *
     * This method is intended for individual URL components, such as path segments, query parameter names,
     * and query parameter values, rather than complete URLs.
     *
     * <code>
     * Escaper::urlComponent('FireHub Project');
     * // 'FireHub%20Project'
     *
     * Escaper::urlComponent('name=value&age=35');
     * // 'name%3Dvalue%26age%3D35'
     * </code>
     *
     * @since 1.0.0
     *
     * @uses \FireHub\Runtime\Encoding::rawUrlEncode() To percent-encode the supplied value.
     *
     * @param string $value <p>
     * URL component to escape.
     * </p>
     *
     * @return string Percent-encoded URL component.
     */
    public static function urlComponent (string $value):string {

        return Runtime\Encoding::rawUrlEncode($value);

    }

}