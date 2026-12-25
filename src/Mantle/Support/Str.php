<?php
/**
 * Str class file
 *
 * phpcs:disable WordPress.PHP.YodaConditions.NotYoda
 *
 * @package Mantle
 */

namespace Mantle\Support;

use Closure;
use JsonException;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\ExtensionInterface;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Extension\InlinesOnly\InlinesOnlyExtension;
use League\CommonMark\GithubFlavoredMarkdownConverter;
use League\CommonMark\MarkdownConverter;
use Mantle\Support\Traits\Macroable;
use Ramsey\Uuid\Exception\InvalidUuidStringException;
use Ramsey\Uuid\Rfc4122\FieldsInterface;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidFactory;
use Ramsey\Uuid\UuidInterface;
use Traversable;
use voku\helper\ASCII;

use function Mantle\Support\Helpers\collect;

/**
 * String Support class
 */
class Str {
	use Macroable;

	/**
	 * Unicode spaces and invisible characters that are trimmed by default, for use
	 * inside a regular expression character class.
	 */
	public const string INVISIBLE_CHARACTERS = '\x{0009}\x{0020}\x{00A0}\x{00AD}\x{034F}\x{061C}\x{115F}\x{1160}\x{17B4}\x{17B5}\x{180E}\x{2000}\x{2001}\x{2002}\x{2003}\x{2004}\x{2005}\x{2006}\x{2007}\x{2008}\x{2009}\x{200A}\x{200B}\x{200C}\x{200D}\x{200E}\x{200F}\x{202F}\x{205F}\x{2060}\x{2061}\x{2062}\x{2063}\x{2064}\x{2065}\x{206A}\x{206B}\x{206C}\x{206D}\x{206E}\x{206F}\x{3000}\x{2800}\x{3164}\x{FEFF}\x{FFA0}\x{1D159}\x{1D173}\x{1D174}\x{1D175}\x{1D176}\x{1D177}\x{1D178}\x{1D179}\x{1D17A}\x{E0020}';

	/**
	 * The cache of snake-cased words.
	 *
	 * @var array<mixed>
	 */
	protected static $snake_cache = [];

	/**
	 * The cache of camel-cased words.
	 *
	 * @var array<mixed>
	 */
	protected static $camel_cache = [];

	/**
	 * The cache of studly-cased words.
	 *
	 * @var array<mixed>
	 */
	protected static $studly_cache = [];

	/**
	 * The callback that should be used to generate random strings.
	 *
	 * @var callable|null
	 */
	protected static $random_string_factory;

	/**
	 * Get a new stringable object from the given string.
	 *
	 * @param string $string
	 */
	public static function of( $string ): Stringable {
		return new Stringable( $string );
	}

	/**
	 * Return the remainder of a string after the first occurrence of a given value.
	 *
	 * @param string $subject
	 * @param string $search
	 * @return string
	 */
	public static function after( $subject, $search ) {
		return $search === '' ? $subject : array_reverse( explode( $search, $subject, 2 ) )[0];
	}

	/**
	 * Return the remainder of a string after the last occurrence of a given value.
	 *
	 * @param string $subject
	 * @param string $search
	 * @return string
	 */
	public static function after_last( $subject, $search ) {
		if ( $search === '' ) {
			return $subject;
		}

		$position = strrpos( $subject, (string) $search );

		if ( $position === false ) {
			return $subject;
		}

		return substr( $subject, $position + strlen( $search ) );
	}

	/**
	 * Transliterate a UTF-8 value to ASCII.
	 *
	 * @param string|null $value
	 * @param string      $language
	 */
	public static function ascii( ?string $value, string $language = 'en' ): string {
		return ASCII::to_ascii( (string) $value, $language ); // @phpstan-ignore-line argument.type
	}

	/**
	 * Transliterate a string to its closest ASCII representation.
	 *
	 * @param string      $string
	 * @param string|null $unknown
	 * @param bool        $strict
	 */
	public static function transliterate( string $string, ?string $unknown = '?', bool $strict = false ): string {
		return ASCII::to_transliterate( $string, $unknown, $strict );
	}

	/**
	 * Get the portion of a string before the first occurrence of a given value.
	 *
	 * @param string $subject
	 * @param string $search
	 */
	public static function before( string $subject, string $search ): string {
		if ( '' === $search ) {
			return $subject;
		}

		$result = strstr( $subject, $search, true );

		return $result === false ? $subject : $result;
	}

	/**
	 * Get the portion of a string before the last occurrence of a given value.
	 *
	 * @param string $subject
	 * @param string $search
	 */
	public static function before_last( string $subject, string $search ): string {
		if ( $search === '' ) {
			return $subject;
		}

		$pos = mb_strrpos( $subject, $search );

		if ( $pos === false ) {
			return $subject;
		}

		return static::substr( $subject, 0, $pos );
	}

	/**
	 * Get the portion of a string between two given values.
	 *
	 * @param string $subject
	 * @param string $from
	 * @param string $to
	 */
	public static function between( string $subject, string $from, string $to ): string {
		if ( $from === '' || $to === '' ) {
			return $subject;
		}

		return static::before_last( static::after( $subject, $from ), $to );
	}

	/**
	 * Get the smallest possible portion of a string between two given values.
	 *
	 * @param string $subject
	 * @param string $from
	 * @param string $to
	 */
	public static function between_first( string $subject, string $from, string $to ): string {
		if ( $from === '' || $to === '' ) {
			return $subject;
		}

		return static::before( static::after( $subject, $from ), $to );
	}

	/**
	 * Convert a value to camel case.
	 *
	 * @param string $value
	 */
	public static function camel( string $value ): string {
		return static::$camel_cache[ $value ] ?? ( static::$camel_cache[ $value ] = lcfirst( static::studly( $value ) ) );
	}

	/**
	 * Get the character at the specified index.
	 *
	 * @param string $subject
	 * @param int    $index
	 */
	public static function char_at( string $subject, int $index ): false|string {
		$length = mb_strlen( $subject );

		if ( $index < 0 ? $index < -$length : $index > $length - 1 ) {
			return false;
		}

		return mb_substr( $subject, $index, 1 );
	}

	/**
	 * Remove the given string if it exists at the start of the subject.
	 *
	 * @param string          $subject String to change.
	 * @param string|string[] $needle Text to remove. Only the first match is removed.
	 */
	public static function chop_start( string $subject, string|array $needle ): string {
		foreach ( (array) $needle as $n ) {
			if ( '' !== $n && str_starts_with( $subject, $n ) ) {
				return mb_substr( $subject, mb_strlen( $n ) );
			}
		}

		return $subject;
	}

	/**
	 * Remove the given string if it exists at the end of the subject.
	 *
	 * @param string          $subject String to change.
	 * @param string|string[] $needle Text to remove. Only the first match is removed.
	 */
	public static function chop_end( string $subject, string|array $needle ): string {
		foreach ( (array) $needle as $n ) {
			if ( '' !== $n && str_ends_with( $subject, $n ) ) {
				return mb_substr( $subject, 0, -mb_strlen( $n ) );
			}
		}

		return $subject;
	}

	/**
	 * Determine if a given string contains a given substring.
	 *
	 * @param string                  $haystack
	 * @param string|iterable<string> $needles
	 * @param bool                    $ignore_case
	 */
	public static function contains( $haystack, $needles, $ignore_case = false ): bool {
		if ( $ignore_case ) {
			$haystack = mb_strtolower( $haystack );
		}

		if ( ! is_iterable( $needles ) ) {
			$needles = (array) $needles;
		}

		foreach ( $needles as $needle ) {
			if ( $ignore_case ) {
				$needle = mb_strtolower( $needle );
			}

			if ( $needle !== '' && str_contains( $haystack, $needle ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Determine if a given string contains all array values.
	 *
	 * @param string           $haystack
	 * @param iterable<string> $needles
	 * @param bool             $ignore_case
	 */
	public static function contains_all( string $haystack, string|iterable $needles, bool $ignore_case = false ): bool {
		if ( ! is_iterable( $needles ) ) {
			$needles = [ $needles ];
		}

		foreach ( $needles as $needle ) {
			if ( ! static::contains( $haystack, $needle, $ignore_case ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Determine if a given string ends with a given substring.
	 *
	 * @param string                  $haystack
	 * @param string|iterable<string> $needles
	 */
	public static function ends_with( $haystack, $needles ): bool {
		if ( ! is_iterable( $needles ) ) {
			$needles = (array) $needles;
		}

		foreach ( $needles as $needle ) {
			if ( (string) $needle !== '' && str_ends_with( $haystack, $needle ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Extracts an excerpt from text that matches the first instance of a phrase.
	 *
	 * @param string                                 $text
	 * @param string                                 $phrase
	 * @param array{radius?: int, omission?: string} $options
	 */
	public static function excerpt( string $text, string $phrase = '', array $options = [] ): ?string {
		$radius   = $options['radius'] ?? 100;
		$omission = $options['omission'] ?? '...';

		preg_match( '/^(.*?)(' . preg_quote( $phrase, null ) . ')(.*)$/iu', $text, $matches );

		if ( empty( $matches ) ) {
			return null;
		}

		$start = ltrim( $matches[1] );

		$start = str( mb_substr( $start, max( mb_strlen( $start, 'UTF-8' ) - $radius, 0 ), $radius, 'UTF-8' ) )->ltrim()->unless(
			static fn ( $start_with_radius ) => $start_with_radius->exactly( $start ),
			static fn ( $start_with_radius ) => $start_with_radius->prepend( $omission ),
		);

		$end = rtrim( $matches[3] );

		$end = str( mb_substr( $end, 0, $radius, 'UTF-8' ) )->rtrim()->unless(
			static fn ( $end_with_radius ) => $end_with_radius->exactly( $end ),
			static fn ( $end_with_radius ) => $end_with_radius->append( $omission ),
		);

		return $start->append( $matches[2], $end )->toString();
	}

	/**
	 * Cap a string with a single instance of a given value.
	 *
	 * @param string $value
	 * @param string $cap
	 */
	public static function finish( $value, string $cap ): string {
		$quoted = preg_quote( $cap, '/' );

		return preg_replace( '/(?:' . $quoted . ')+$/u', '', $value ) . $cap;
	}

	/**
	 * Wrap the string with the given strings.
	 *
	 * @param string      $value
	 * @param string      $before
	 * @param string|null $after
	 */
	public static function wrap( string $value, string $before, $after = null ): string {
		return $before . $value . ( $after ??= $before );
	}

	/**
	 * Determine if a given string matches a given pattern.
	 *
	 * @param string|iterable<string> $pattern Pattern or patterns, where `*` matches anything.
	 * @param string|null             $value String to check.
	 * @param bool                    $ignore_case Optional. Ignore upper and lower case. The
	 *                                             wildcard then also matches line breaks.
	 */
	public static function is( string|iterable $pattern, ?string $value, bool $ignore_case = false ): bool {
		if ( ! is_iterable( $pattern ) ) {
			$pattern = [ $pattern ];
		}

		foreach ( $pattern as $pattern ) {
			// If the given value is an exact match we can of course return true right
			// from the beginning. Otherwise, we will translate asterisks and do an
			// actual pattern match against the two strings to see if they match.
			if ( $pattern === $value ) {
				return true;
			}

			$pattern = (string) $pattern;

			if ( $ignore_case && mb_strtolower( $pattern ) === mb_strtolower( (string) $value ) ) {
				return true;
			}

			$pattern = preg_quote( $pattern, '#' );

			// Asterisks are translated into zero-or-more regular expression wildcards
			// to make it convenient to check if the strings starts with the given
			// pattern such as "library/*", making any string check convenient.
			$pattern = str_replace( '\*', '.*', $pattern );

			if ( preg_match( '#^' . $pattern . '\z#' . ( $ignore_case ? 'isu' : 'u' ), (string) $value ) === 1 ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Determine if a given string is 7 bit ASCII.
	 *
	 * @param string $value
	 */
	public static function is_ascii( $value ): bool {
		return ASCII::is_ascii( (string) $value );
	}

	/**
	 * Determine if a given string is valid JSON.
	 *
	 * @param string $value
	 */
	public static function is_json( $value ): bool {
		if ( ! is_string( $value ) ) {
			return false;
		}

		try {
			json_decode( $value, true, 512, JSON_THROW_ON_ERROR );
		} catch ( JsonException ) {
			return false;
		}

		return true;
	}

	/**
	 * Determine if a given string is a valid UUID.
	 *
	 * @param string          $value String to check.
	 * @param int|string|null $version Optional. Also require this UUID version. Use 0 or
	 *                                 'nil' for the nil UUID and 'max' for the max UUID.
	 */
	public static function is_uuid( $value, int|string|null $version = null ): bool {
		if ( ! is_string( $value ) || ! preg_match( '/^[\da-f]{8}-[\da-f]{4}-[\da-f]{4}-[\da-f]{4}-[\da-f]{12}$/iD', $value ) ) {
			return false;
		}

		if ( null === $version ) {
			return true;
		}

		try {
			$fields = ( new UuidFactory() )->fromString( $value )->getFields();
		} catch ( InvalidUuidStringException ) {
			return false;
		}

		if ( ! $fields instanceof FieldsInterface ) {
			return false;
		}

		return match ( $version ) {
			0, 'nil' => $fields->isNil(),
			'max'    => 'ffffffff-ffff-ffff-ffff-ffffffffffff' === strtolower( $value ),
			default  => $fields->getVersion() === $version,
		};
	}

	/**
	 * Convert a string to kebab case (hyphen case).
	 *
	 * @param string $value
	 * @return string
	 */
	public static function kebab( $value ) {
		return static::snake( $value, '-' );
	}

	/**
	 * Return the length of the given string.
	 *
	 * @param string      $value
	 * @param string|null $encoding
	 */
	public static function length( $value, $encoding = null ): int {
		return mb_strlen( $value, $encoding );
	}

	/**
	 * Limit the number of characters in a string.
	 *
	 * @param string $value String to limit.
	 * @param int    $limit Optional. Maximum width, not counting the ending.
	 * @param string $end Optional. Text to add when the string is cut.
	 * @param bool   $preserve_words Optional. Stop at the last whole word. Also removes HTML
	 *                               tags and turns line breaks into spaces. A first
	 *                               word longer than the limit is still cut.
	 * @return string
	 */
	public static function limit( $value, $limit = 100, string $end = '...', bool $preserve_words = false ) {
		if ( mb_strwidth( $value, 'UTF-8' ) <= $limit ) {
			return $value;
		}

		if ( ! $preserve_words ) {
			return rtrim( mb_strimwidth( $value, 0, $limit, '', 'UTF-8' ) ) . $end;
		}

		$value = trim( (string) preg_replace( '/[\n\r]+/', ' ', strip_tags( $value ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags

		$trimmed = rtrim( mb_strimwidth( $value, 0, $limit, '', 'UTF-8' ) );

		if ( mb_substr( $value, $limit, 1, 'UTF-8' ) === ' ' ) {
			return $trimmed . $end;
		}

		return preg_replace( '/(.*)\s.*/', '$1', $trimmed ) . $end;
	}

	/**
	 * Convert the given string to lower-case.
	 *
	 * @param string $value
	 */
	public static function lower( $value ): string {
		return mb_strtolower( $value, 'UTF-8' );
	}

	/**
	 * Limit the number of words in a string.
	 *
	 * @param string $value
	 * @param int    $words
	 * @param string $end
	 * @return string
	 */
	public static function words( $value, $words = 100, string $end = '...' ) {
		preg_match( '/^\s*+(?:\S++\s*+){1,' . $words . '}/u', $value, $matches );

		if ( ! isset( $matches[0] ) || static::length( $value ) === static::length( $matches[0] ) ) {
			return $value;
		}

		return rtrim( $matches[0] ) . $end;
	}

	/**
	 * Converts GitHub flavored Markdown into HTML.
	 *
	 * @param string               $string Markdown to convert.
	 * @param array<mixed>         $options Optional. Options for the Markdown environment.
	 * @param ExtensionInterface[] $extensions Optional. Extra CommonMark extensions.
	 */
	public static function markdown( string $string, array $options = [], array $extensions = [] ): string {
		$converter = new GithubFlavoredMarkdownConverter( $options );

		foreach ( $extensions as $extension ) {
			$converter->getEnvironment()->addExtension( $extension );
		}

		return (string) $converter->convert( $string );
	}

	/**
	 * Converts inline Markdown into HTML.
	 *
	 * @param string               $string Markdown to convert.
	 * @param array<mixed>         $options Optional. Options for the Markdown environment.
	 * @param ExtensionInterface[] $extensions Optional. Extra CommonMark extensions.
	 */
	public static function inline_markdown( string $string, array $options = [], array $extensions = [] ): string {
		$environment = new Environment( $options );

		$environment->addExtension( new GithubFlavoredMarkdownExtension() );
		$environment->addExtension( new InlinesOnlyExtension() );

		foreach ( $extensions as $extension ) {
			$environment->addExtension( $extension );
		}

		$converter = new MarkdownConverter( $environment );

		return (string) $converter->convert( $string );
	}

	/**
	 * Masks a portion of a string with a repeated character.
	 *
	 * @param string   $string
	 * @param string   $character
	 * @param int      $index
	 * @param int|null $length
	 * @param string   $encoding
	 * @return string
	 */
	public static function mask( $string, $character, $index, $length = null, $encoding = 'UTF-8' ) {
		if ( '' === $character ) {
			return $string;
		}

		$segment = mb_substr( $string, $index, $length, $encoding );

		if ( '' === $segment ) {
			return $string;
		}

		$strlen      = mb_strlen( $string, $encoding );
		$start_index = $index;

		if ( $index < 0 ) {
			$start_index = $index < -$strlen ? 0 : $strlen + $index;
		}

		$start       = mb_substr( $string, 0, $start_index, $encoding );
		$segment_len = mb_strlen( $segment, $encoding );
		$end         = mb_substr( $string, $start_index + $segment_len, null, $encoding );

		return $start . str_repeat( mb_substr( $character, 0, 1, $encoding ), $segment_len ) . $end;
	}

	/**
	 * Get the string matching the given pattern.
	 *
	 * @param string $pattern
	 * @param string $subject
	 */
	public static function match( $pattern, $subject ): string {
		preg_match( $pattern, $subject, $matches );

		if ( $matches === [] ) {
			return '';
		}

		return $matches[1] ?? $matches[0];
	}

	/**
	 * Determine if a given string matches a given pattern.
	 *
	 * @param string|iterable<string> $pattern
	 * @param string                  $value
	 */
	public static function is_match( $pattern, $value ): bool {
		$value = (string) $value;

		if ( ! is_iterable( $pattern ) ) {
			$pattern = [ $pattern ];
		}

		foreach ( $pattern as $pattern ) {
			$pattern = (string) $pattern;

			if ( preg_match( $pattern, $value ) === 1 ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Get the string matching the given pattern.
	 *
	 * @param string $pattern
	 * @param string $subject
	 */
	public static function match_all( $pattern, $subject ): Collection {
		preg_match_all( $pattern, $subject, $matches );

		if ( empty( $matches[0] ) ) {
			return collect();
		}

		return collect( $matches[1] ?? $matches[0] );
	}

	/**
	 * Pad both sides of a string with another.
	 *
	 * @param string $value
	 * @param int    $length
	 * @param string $pad
	 */
	public static function pad_both( string $value, $length, $pad = ' ' ): string {
		$short       = max( 0, $length - mb_strlen( $value ) );
		$short_left  = (int) floor( $short / 2 );
		$short_right = (int) ceil( $short / 2 );

		return mb_substr( str_repeat( $pad, $short_left ), 0, $short_left ) .
		$value .
		mb_substr( str_repeat( $pad, $short_right ), 0, $short_right );
	}

	/**
	 * Pad the left side of a string with another.
	 *
	 * @param string $value
	 * @param int    $length
	 * @param string $pad
	 */
	public static function pad_left( string $value, $length, $pad = ' ' ): string {
		$short = max( 0, $length - mb_strlen( $value ) );

		return mb_substr( str_repeat( $pad, $short ), 0, $short ) . $value;
	}

	/**
	 * Pad the right side of a string with another.
	 *
	 * @param string $value
	 * @param int    $length
	 * @param string $pad
	 */
	public static function pad_right( string $value, $length, $pad = ' ' ): string {
		$short = max( 0, $length - mb_strlen( $value ) );

		return $value . mb_substr( str_repeat( $pad, $short ), 0, $short );
	}

	/**
	 * Parse a Class[@]method style callback into class and method.
	 *
	 * @param string      $callback
	 * @param string|null $default
	 * @return array{0: string, 1: string|null}
	 */
	public static function parse_callback( string $callback, ?string $default = null ) {
		return static::contains( $callback, '@' ) ? explode( '@', $callback, 2 ) : [ $callback, $default ]; // @phpstan-ignore-line argument.type
	}

	/**
	 * Get the plural form of an English word.
	 *
	 * @param string                      $value Word to pluralize.
	 * @param int|array<mixed>|\Countable $count Optional. Number that decides between singular and plural.
	 * @param bool                        $prepend_count Optional. Start the result with the count, e.g. `3 posts`.
	 */
	public static function plural( string $value, int|array|\Countable $count = 2, bool $prepend_count = false ): string {
		if ( ! $prepend_count ) {
			return Pluralizer::plural( $value, $count );
		}

		if ( is_countable( $count ) ) {
			$count = count( $count );
		}

		$number = function_exists( 'number_format_i18n' ) ? number_format_i18n( $count ) : number_format( $count );

		return $number . ' ' . Pluralizer::plural( $value, $count );
	}

	/**
	 * Pluralize the last word of an English, studly caps case string.
	 *
	 * @param string                      $value
	 * @param int|array<mixed>|\Countable $count
	 */
	public static function plural_studly( $value, int|array|\Countable $count = 2 ): string {
		$parts = preg_split( '/(.)(?=[A-Z])/u', $value, -1, PREG_SPLIT_DELIM_CAPTURE ) ?: [];

		$last_word = array_pop( $parts );

		return implode( '', $parts ) . self::plural( (string) $last_word, $count );
	}

	/**
	 * Generate a random, secure password.
	 *
	 * @deprecated Use wp_generate_password() instead.
	 *
	 * @param int  $length Optional. Number of characters.
	 * @param bool $letters Optional. Not used: passwords always have letters.
	 * @param bool $numbers Optional. Not used: passwords always allow numbers.
	 * @param bool $symbols Optional. Allow symbols.
	 * @param bool $spaces Optional. Allow spaces. Passwords longer than one character get at least one.
	 */
	public static function password( $length = 32, $letters = true, $numbers = true, $symbols = true, bool $spaces = false ): string {
		$password = wp_generate_password( $length, $symbols, false );

		if ( ! $spaces ) {
			return $password;
		}

		$characters = strlen( $password );
		$guaranteed = $characters > 1 ? random_int( 0, $characters - 1 ) : -1;

		// Give a space the same odds as each character wp_generate_password() picks from.
		$pool = $symbols ? 72 : 62;

		for ( $i = 0; $i < $characters; $i++ ) {
			if ( $i === $guaranteed || 0 === random_int( 0, $pool ) ) {
				$password[ $i ] = ' ';
			}
		}

		return $password;
	}

	/**
	 * Generate a more truly "random" alpha-numeric string.
	 *
	 * @param int $length
	 * @return string
	 */
	public static function random( $length = 16 ) {
		return ( static::$random_string_factory ?? static function ( $length ): string {
			$string = '';

			while ( ( $len = strlen( $string ) ) < $length ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition, Generic.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition, Squiz.PHP.DisallowSizeFunctionsInLoops.Found
				$size = $length - $len;

				$bytes_size = (int) ceil( $size / 3 ) * 3;

				$bytes = random_bytes( max( 1, $bytes_size ) );

				$string .= substr( str_replace( [ '/', '+', '=' ], '', base64_encode( $bytes ) ), 0, $size );
			}

			return $string;
		} )( $length );
	}

	/**
	 * Set the callable that will be used to generate random strings.
	 *
	 * @param callable|null $factory
	 */
	public static function create_random_strings_using( ?callable $factory = null ): void {
		static::$random_string_factory = $factory;
	}

	/**
	 * Set the sequence that will be used to generate random strings.
	 *
	 * @param string[]      $sequence
	 * @param callable|null $when_missing
	 */
	public static function create_random_strings_using_sequence( array $sequence, $when_missing = null ): void {
		$next = 0;

		$when_missing ??= static function ( $length ) use ( &$next ) {
			$factory_cache = static::$random_string_factory;

			static::$random_string_factory = null;

			$random_string = static::random( $length );

			static::$random_string_factory = $factory_cache;

			$next++;

			return $random_string;
		};

		static::create_random_strings_using(
			static function ( $length ) use ( &$next, $sequence, $when_missing ) {
				if ( array_key_exists( $next, $sequence ) ) {
					return $sequence[ $next++ ];
				}

				return $when_missing( $length );
			}
		);
	}

	/**
	 * Indicate that random strings should be created normally and not using a custom factory.
	 */
	public static function create_random_strings_normally(): void {
		static::$random_string_factory = null;
	}

	/**
	 * Repeat the given string.
	 *
	 * @param string $string
	 * @param int    $times
	 */
	public static function repeat( string $string, int $times ): string {
		return str_repeat( $string, $times );
	}

	/**
	 * Replace a given value in the string sequentially with an array.
	 *
	 * @param string           $search
	 * @param iterable<string> $replace
	 * @param string           $subject
	 * @return string
	 */
	public static function replace_array( $search, $replace, $subject ) {
		if ( $replace instanceof Traversable ) {
			$replace = collect( $replace )->all();
		}

		if ( $search === '' ) {
			return $subject;
		}

		$segments = explode( $search, $subject );

		$result = array_shift( $segments );

		foreach ( $segments as $segment ) {
			$result .= ( array_shift( $replace ) ?? $search ) . $segment;
		}

		return $result;
	}

	/**
	 * Replace the given value in the given string.
	 *
	 * @param string|iterable<string> $search
	 * @param string|iterable<string> $replace
	 * @param string|iterable<string> $subject
	 * @param bool                    $case_sensitive
	 * @return string|array<string>
	 * @phpstan-return ($subject is string ? string : array<string>)
	 */
	public static function replace( $search, $replace, $subject, bool $case_sensitive = true ): string|array {
		if ( $search instanceof Traversable ) {
			$search = collect( $search )->all();
		}

		if ( $replace instanceof Traversable ) {
			$replace = collect( $replace )->all();
		}

		if ( $subject instanceof Traversable ) {
			$subject = collect( $subject )->all();
		}

		return $case_sensitive
				? str_replace( $search, $replace, $subject )
				: str_ireplace( $search, $replace, $subject );
	}

	/**
	 * Replace the first occurrence of a given value in the string.
	 *
	 * @param string $search
	 * @param string $replace
	 * @param string $subject
	 * @return string
	 */
	public static function replace_first( $search, $replace, $subject ) {
		$search = (string) $search;

		if ( '' === $search ) {
			return $subject;
		}

		$position = strpos( $subject, $search );

		if ( false !== $position ) {
			return substr_replace( $subject, $replace, $position, strlen( $search ) );
		}

		return $subject;
	}

	/**
	 * Replace the last occurrence of a given value in the string.
	 *
	 * @param string $search
	 * @param string $replace
	 * @param string $subject
	 * @return string
	 */
	public static function replace_last( $search, $replace, $subject ) {
		if ( '' === $search ) {
			return $subject;
		}

		$position = strrpos( $subject, $search );

		if ( $position !== false ) {
			return substr_replace( $subject, $replace, $position, strlen( $search ) );
		}

		return $subject;
	}

	/**
	 * Replace the first occurrence of the given value if it exists at the start of the string.
	 *
	 * @param string $search Text to look for.
	 * @param string $replace Text to put in its place.
	 * @param string $subject String to change.
	 */
	public static function replace_start( string $search, string $replace, string $subject ): string {
		return static::starts_with( $subject, $search )
			? static::replace_first( $search, $replace, $subject )
			: $subject;
	}

	/**
	 * Replace the last occurrence of a given value if it appears at the end of the string.
	 *
	 * @param string $search Text to look for.
	 * @param string $replace Text to put in its place.
	 * @param string $subject String to change.
	 */
	public static function replace_end( string $search, string $replace, string $subject ): string {
		return static::ends_with( $subject, $search )
			? static::replace_last( $search, $replace, $subject )
			: $subject;
	}

	/**
	 * Remove any occurrence of the given string in the subject.
	 *
	 * @param string|iterable<string> $search
	 * @param string                  $subject
	 * @param bool                    $case_sensitive
	 * @return string|array<string>
	 */
	public static function remove( $search, $subject, bool $case_sensitive = true ): string|array {
		if ( $search instanceof Traversable ) {
			$search = collect( $search )->all();
		}

		return $case_sensitive
					? str_replace( $search, '', $subject )
					: str_ireplace( $search, '', $subject );
	}

	/**
	 * Reverse the given string.
	 *
	 * @param string $value
	 */
	public static function reverse( string $value ): string {
		return implode( '', array_reverse( mb_str_split( $value ) ) );
	}

	/**
	 * Begin a string with a single instance of a given value.
	 *
	 * @param string $value
	 * @param string $prefix
	 */
	public static function start( $value, string $prefix ): string {
		$quoted = preg_quote( $prefix, '/' );

		return $prefix . preg_replace( '/^(?:' . $quoted . ')+/u', '', $value );
	}

	/**
	 * Convert the given string to upper-case.
	 *
	 * @param string $value
	 */
	public static function upper( $value ): string {
		return mb_strtoupper( $value, 'UTF-8' );
	}

	/**
	 * Convert the given string to title case.
	 *
	 * @param string $value
	 */
	public static function title( string $value ): string {
		return mb_convert_case( $value, MB_CASE_TITLE, 'UTF-8' );
	}

	/**
	 * Convert the given string to title case for each word.
	 *
	 * @param string $value
	 */
	public static function headline( string $value ): string {
		$parts = preg_split( '/\s+/u', $value, -1, PREG_SPLIT_NO_EMPTY );

		// Invalid UTF-8 can't be matched: split on plain spaces.
		if ( false === $parts ) {
			$parts = explode( ' ', $value );
		}

		$parts = count( $parts ) > 1
			? array_map( [ static::class, 'title' ], $parts )
			: array_map( [ static::class, 'title' ], static::ucsplit( implode( '_', $parts ) ) );

		$collapsed = static::replace( [ '-', '_', ' ' ], '_', implode( '_', $parts ) );

		return implode( ' ', array_filter( explode( '_', $collapsed ) ) );
	}

	/**
	 * Get the singular form of an English word.
	 *
	 * @param string $value
	 */
	public static function singular( string $value ): string {
		return Pluralizer::singular( $value );
	}

	/**
	 * Generate a URL friendly "slug" from a given string.
	 *
	 * @param string|null           $title
	 * @param string                $separator
	 * @param string|null           $language
	 * @param array<string, string> $dictionary
	 */
	public static function slug( ?string $title, string $separator = '-', ?string $language = 'en', array $dictionary = [ '@' => 'at' ] ): string {
		$title = $language ? static::ascii( $title, $language ) : $title;

		// Convert all dashes/underscores into separator.
		$flip = '-' === $separator ? '_' : '-';

		$title = preg_replace( '![' . preg_quote( $flip, null ) . ']+!u', $separator, (string) $title );

		// Replace dictionary words.
		foreach ( $dictionary as $key => $value ) {
			$dictionary[ $key ] = $separator . $value . $separator;
		}

		$title = str_replace( array_keys( $dictionary ), array_values( $dictionary ), (string) $title );

		// Remove all characters that are not the separator, letters, numbers, or whitespace.
		$title = preg_replace( '![^' . preg_quote( $separator, null ) . '\pL\pN\s]+!u', '', static::lower( $title ) );

		// Replace all separator characters and whitespace by a single separator.
		$title = preg_replace( '![' . preg_quote( $separator, null ) . '\s]+!u', $separator, (string) $title );

		return trim( (string) $title, $separator );
	}

	/**
	 * Convert a string to snake case.
	 *
	 * @param string $value
	 * @param string $delimiter
	 * @return string
	 */
	public static function snake( $value, string $delimiter = '_' ) {
		$key = $value;

		if ( isset( static::$snake_cache[ $key ][ $delimiter ] ) ) {
			return static::$snake_cache[ $key ][ $delimiter ];
		}

		if ( ! ctype_lower( $value ) ) {
			$value = preg_replace( '/\s+/u', '', ucwords( $value ) );

			$value = static::lower( (string) preg_replace( '/(.)(?=[A-Z])/u', '$1' . $delimiter, (string) $value ) );
		}

		return static::$snake_cache[ $key ][ $delimiter ] = $value;
	}

	/**
	 * Remove all "extra" blank space from the given string.
	 *
	 * @param string $value
	 * @return string
	 */
	public static function squish( $value ): ?string {
		return (string) preg_replace( '~(\s|\x{3164}|\x{1160})+~u', ' ', static::trim( (string) $value ) );
	}

	/**
	 * Strip characters from both ends of the string.
	 *
	 * @param string      $value String to strip.
	 * @param string|null $characters Optional. Characters to strip. Defaults to whitespace,
	 *                                including Unicode spaces and invisible characters.
	 */
	public static function trim( string $value, ?string $characters = null ): string {
		if ( null !== $characters ) {
			return trim( $value, $characters );
		}

		$space = '[\s' . self::INVISIBLE_CHARACTERS . " \n\r\t\v\0]";

		// The trailing match only starts at the first character of a run, which keeps it linear.
		return preg_replace( '~^' . $space . '+|' . $space . '(?<!' . $space . $space . ')' . $space . '*+$~u', '', $value ) ?? trim( $value );
	}

	/**
	 * Strip characters from the start of the string.
	 *
	 * @param string      $value String to strip.
	 * @param string|null $characters Optional. Characters to strip. See `trim()` for the default.
	 */
	public static function ltrim( string $value, ?string $characters = null ): string {
		if ( null !== $characters ) {
			return ltrim( $value, $characters );
		}

		return preg_replace( '~^[\s' . self::INVISIBLE_CHARACTERS . " \n\r\t\v\0]+~u", '', $value ) ?? ltrim( $value );
	}

	/**
	 * Strip characters from the end of the string.
	 *
	 * @param string      $value String to strip.
	 * @param string|null $characters Optional. Characters to strip. See `trim()` for the default.
	 */
	public static function rtrim( string $value, ?string $characters = null ): string {
		if ( null !== $characters ) {
			return rtrim( $value, $characters );
		}

		$space = '[\s' . self::INVISIBLE_CHARACTERS . " \n\r\t\v\0]";

		// The match only starts at the first character of a run, which keeps it linear.
		return preg_replace( '~' . $space . '(?<!' . $space . $space . ')' . $space . '*+$~u', '', $value ) ?? rtrim( $value );
	}

	/**
	 * Replace the patterns matching the given regular expression.
	 *
	 * @param string|string[]          $pattern Regular expression or expressions.
	 * @param \Closure|string|string[] $replace Replacement, or a closure that receives the matches and returns it.
	 * @param string|string[]          $subject String or strings to change.
	 * @param int                      $limit Optional. Maximum replacements per pattern, or -1 for no limit.
	 * @return string|string[]|null Null on a regex error.
	 * @phpstan-return ($subject is string ? string|null : array<string>|null)
	 */
	public static function replace_matches( string|array $pattern, Closure|string|array $replace, string|array $subject, int $limit = -1 ): string|array|null {
		if ( $replace instanceof Closure ) {
			return preg_replace_callback( $pattern, $replace, $subject, $limit );
		}

		return preg_replace( $pattern, $replace, $subject, $limit );
	}

	/**
	 * Determine if a given string starts with a given substring.
	 *
	 * @param string                  $haystack
	 * @param string|iterable<string> $needles
	 */
	public static function starts_with( $haystack, $needles ): bool {
		if ( ! is_iterable( $needles ) ) {
			$needles = [ $needles ];
		}

		foreach ( $needles as $needle ) {
			if ( '' !== (string) $needle && str_starts_with( $haystack, $needle ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Convert a value to studly caps case.
	 *
	 * @param string $value
	 * @return string
	 */
	public static function studly( $value ) {
		$key = $value;

		if ( isset( static::$studly_cache[ $key ] ) ) {
			return static::$studly_cache[ $key ];
		}

		$spaced = static::replace( [ '-', '_' ], ' ', $value );
		$words  = preg_split( '/\s+/u', $spaced, -1, PREG_SPLIT_NO_EMPTY );

		// Invalid UTF-8 can't be matched: split on plain spaces.
		if ( false === $words ) {
			$words = explode( ' ', $spaced );
		}

		$study_words = array_map( static::ucfirst( ... ), $words );

		return static::$studly_cache[ $key ] = implode( '', $study_words );
	}

	/**
	 * Convert a value to studly caps case while preserving spaces as underscores.
	 *
	 * @param string $value Value to studly.
	 */
	public static function studly_underscore( $value ): string {
		$value = ucwords( str_replace( [ '-', '_' ], ' ', $value ) );
		return str_replace( ' ', '_', $value );
	}

	/**
	 * Returns the portion of the string specified by the start and length parameters.
	 *
	 * @param string   $string
	 * @param int      $start
	 * @param int|null $length
	 * @param string   $encoding
	 */
	public static function substr( $string, $start, $length = null, $encoding = 'UTF-8' ): string {
		return mb_substr( $string, $start, $length, $encoding );
	}

	/**
	 * Returns the number of substring occurrences.
	 *
	 * @param string   $haystack
	 * @param string   $needle
	 * @param int      $offset
	 * @param int|null $length
	 */
	public static function substr_count( $haystack, $needle, $offset = 0, $length = null ): int {
		if ( ! is_null( $length ) ) {
			return substr_count( $haystack, $needle, $offset, $length );
		}

		return substr_count( $haystack, $needle, $offset );
	}

	/**
	 * Replace text within a portion of a string.
	 *
	 * @param string|string[] $string
	 * @param string|string[] $replace
	 * @param int|int[]       $offset
	 * @param int|int[]|null  $length
	 * @return string|string[]
	 */
	public static function substr_replace( $string, $replace, $offset = 0, $length = null ): array|string {
		$length ??= is_array( $string ) ? null : strlen( $string );

		return substr_replace( $string, $replace, $offset, $length );
	}

	/**
	 * Swap multiple keywords in a string with other keywords.
	 *
	 * @param array<string, string> $map
	 * @param string                $subject
	 */
	public static function swap( array $map, $subject ): string {
		return strtr( $subject, $map );
	}

	/**
	 * Make a string's first character lowercase.
	 *
	 * @param string $string
	 */
	public static function lcfirst( $string ): string {
		return static::lower( static::substr( $string, 0, 1 ) ) . static::substr( $string, 1 );
	}

	/**
	 * Make a string's first character uppercase.
	 *
	 * @param string $string
	 */
	public static function ucfirst( $string ): string {
		return static::upper( static::substr( $string, 0, 1 ) ) . static::substr( $string, 1 );
	}

	/**
	 * Split a string into pieces by uppercase characters.
	 *
	 * @param string $string
	 * @return string[]
	 */
	public static function ucsplit( $string ): array {
		return preg_split( '/(?=\p{Lu})/u', $string, -1, PREG_SPLIT_NO_EMPTY ) ?: [];
	}

	/**
	 * Get the number of words a string contains.
	 *
	 * @param string      $string
	 * @param string|null $characters
	 */
	public static function word_count( $string, $characters = null ): int {
		return str_word_count( $string, 0, $characters );
	}

	/**
	 * Generate a UUID (version 4).
	 */
	public static function uuid(): UuidInterface {
		return Uuid::uuid4();
	}

	/**
	 * Get the line number for a match from a character position.
	 *
	 * Useful inside of a regex match to determine the line number of the
	 * matched pair.
	 *
	 * The character position can be retrieved when matching against a string
	 * by passing `PREG_OFFSET_CAPTURE` to `preg_match_all()` as a flag.
	 *
	 * @param string $contents Contents used to match against.
	 * @param int    $char_pos Character position.
	 */
	public static function line_number( string $contents, int $char_pos ): int {
		$before = $char_pos > 0 ? substr( $contents, 0, $char_pos ) : '';
		return strlen( $before ) - strlen( str_replace( PHP_EOL, '', $before ) ) + 1;
	}

	/**
	 * Add a trailing slash to a string.
	 *
	 * @param string $string String to trail.
	 */
	public static function trailing_slash( string $string ): string {
		return rtrim( $string, '/' ) . '/';
	}

	/**
	 * Remove a trailing slash from a string.
	 *
	 * @param string $string String to untrail.
	 */
	public static function untrailing_slash( string $string ): string {
		return rtrim( $string, '/' );
	}

	/**
	 * Add a preceding slash to a string.
	 *
	 * @param string $string String to proceed.
	 */
	public static function preceding_slash( string $string ): string {
		return '/' . static::unpreceding_slash( $string );
	}

	/**
	 * Remove a preceding slash from a string.
	 *
	 * @param string $string String to proceed.
	 */
	public static function unpreceding_slash( string $string ): string {
		return ltrim( $string, '/\\' );
	}

	/**
	 * Remove all strings from the casing caches.
	 */
	public static function flush_cache(): void {
		static::$snake_cache  = [];
		static::$camel_cache  = [];
		static::$studly_cache = [];
	}
}
