<?php
namespace n2n\validation\validator\impl;

use n2n\util\StringUtils;
use n2n\util\io\IoUtils;
use n2n\util\ex\IllegalStateException;
use n2n\io\managed\File;

class ValidationUtils {
	/**
	 * checks a string, if it is a valid e-mail address
	 *
	 * @param string $email
	 * @return bool
	 */
	public static function isEmail(string $email): bool {
		return false !== filter_var($email, FILTER_VALIDATE_EMAIL, FILTER_FLAG_EMAIL_UNICODE);
	}

	public static function isPhone(string $phone): bool {
		// E.164 define that max length is 15 digits. the plus is not counted
		// phone is ok if:
		// - "an optional leading plus sign followed by a one to three digits exist",
		// - "followed by an optional (0)",
		// - followed by "digits", "minus signs", "space characters"
		$phone = preg_replace('/^(\+[\d]{1,3})\s*\(0\)/', '$1 ', $phone);

		$digitsOnlyStr = preg_replace('/\D/', '', $phone);
		$noneDigitsOnlyStr = preg_replace('/\d/', '', $phone);
		if (strlen($digitsOnlyStr) > 15 || strlen($digitsOnlyStr) < 3 || strlen($noneDigitsOnlyStr) > strlen($digitsOnlyStr)) {
			return false;
		}

		return preg_match('/^\+?[0-9 -]+$/', $phone) === 1;
	}


	public static function isUrl(string $urlStr, bool $absoluteRequired = true): bool {
		if ($absoluteRequired) {
			return is_string(filter_var(self::idnEncodeHost($urlStr), FILTER_VALIDATE_URL));
		}

		$schemeStr = parse_url($urlStr, PHP_URL_SCHEME);
		$hostStr = parse_url($urlStr, PHP_URL_HOST);
		if (null !== $schemeStr && null !== $hostStr) {
			return is_string(filter_var(self::idnEncodeHost($urlStr), FILTER_VALIDATE_URL));
		}

		if ($schemeStr !== null && $hostStr === null) {
			throw new IllegalStateException('Could not handle url: ' . $urlStr);
		}

		if ($hostStr === null) {
			// parse_url detected neither scheme nor host. The input may still be a bare host
			// such as "example.com" or an IDN domain like "bücher.ch". If the leading segment
			// looks like a host, validate it as one (with IDN encoding) before falling back to
			// treating the input as a path.
			$firstSegment = preg_split('![/?#]!', ltrim($urlStr, '/'), 2)[0];
			if ($firstSegment !== '' && str_contains($firstSegment, '.')
					&& is_string(filter_var(self::idnEncodeHost('https://' . ltrim($urlStr, '/')), FILTER_VALIDATE_URL))) {
				return true;
			}
			$urlStr = 'https://example.ch/' . ltrim($urlStr, '/');
		} else if ($schemeStr === null) {
			$urlStr = 'https://' . ltrim($urlStr, '/');
		}

		return is_string(filter_var(self::idnEncodeHost($urlStr), FILTER_VALIDATE_URL));
	}

	/**
	 * Converts the host portion of a URL to its IDNA ASCII (Punycode) representation so that
	 * URLs containing non-ASCII characters (e.g. Umlaute like "http://bücher.ch") can be
	 * validated by {@see filter_var()} with FILTER_VALIDATE_URL, which only accepts ASCII hosts.
	 *
	 * @param string $urlStr
	 * @return string the URL with its host encoded as Punycode, or the unchanged input if the
	 *     host has no non-ASCII characters, the intl extension is unavailable, or encoding fails
	 */
	private static function idnEncodeHost(string $urlStr): string {
		$host = parse_url($urlStr, PHP_URL_HOST);
		if ($host === null || $host === false || !preg_match('/[^\x20-\x7E]/', $host)) {
			return $urlStr;
		}

		if (!function_exists('idn_to_ascii')) {
			return $urlStr;
		}

		$asciiHost = idn_to_ascii($host, IDNA_NONTRANSITIONAL_TO_ASCII, INTL_IDNA_VARIANT_UTS46);
		if ($asciiHost === false || $asciiHost === $host) {
			return $urlStr;
		}

		$schemeEnd = strpos($urlStr, '://');
		$searchStart = $schemeEnd === false ? 0 : $schemeEnd + 3;
		$pos = strpos($urlStr, $host, $searchStart);
		if ($pos === false) {
			return $urlStr;
		}

		return substr($urlStr, 0, $pos) . $asciiHost . substr($urlStr, $pos + strlen($host));
	}
	
//	/**
//	 * checks a string, if it is a valid url address
//	 *
//	 * @param string $url
//	 * @return bool
//	 */
//	public static function isUrl(string $url): bool {
//		if (empty(trim($url))) {
//			return false;
//		}
//
//		// Check if URL ends with invalid characters
//		if (preg_match('/[.:]$/', trim($url))) {
//			return false;
//		}
//
//		if (!parse_url($url, PHP_URL_SCHEME)) {
//			$url = 'http://' . $url;
//		}
//
//		try {
//			$url = Url::create($url)->toIdnaAsciiString();
//		} catch (\InvalidArgumentException $e) {
//			return false;
//		}
//
//		// Check if parse_url can handle the URL (not seriously malformed)
//		$parsedUrl = parse_url($url);
//		if ($parsedUrl === false) {
//			return false;
//		}
//
//		// Ensure we have both scheme and host, and host is not empty
//		$scheme = parse_url($url, PHP_URL_SCHEME);
//		$host = parse_url($url, PHP_URL_HOST);
//
//		if (!$scheme || !$host || empty(trim($host))) {
//			return false;
//		}
//
//		// Validate hostname format (must contain dot or be localhost/IP)
//		if (!filter_var($host, FILTER_VALIDATE_IP) &&
//				$host !== 'localhost' &&
//				!str_contains($host, '.')) {
//			return false;
//		}
//
//		// Final validation with PHP's built-in filter
//		if (!filter_var($url, FILTER_VALIDATE_URL)) {
//			return false;
//		}
//
//		return true;
//	}

	static function isLowerCaseOnly(string $str): bool {
		return mb_strtolower($str) === $str;
	}

	static function isUpperCaseOnly(string $str): bool {
		return mb_strtoupper($str) === $str;
	}

	static function minlength(string $str, int $minlength): bool {
		return mb_strlen($str) >= $minlength;
	}
	
	static function isNotShorterThan(string $str, int $minlength): bool {
		return mb_strlen($str) >= $minlength;
	}
	
	static function maxlength(string $str, int $maxlength): bool {
		return mb_strlen($str) <= $maxlength;
	}
	
	static function isNotLongerThen(string $str, int $maxlength): bool {
		return mb_strlen($str) <= $maxlength;
	}
	
	static function isNotEmpty(?string $str): bool {
		return $str !== null && !StringUtils::isEmpty($str);
	}
	
	static function isFileTypeSupported(File $file, ?array $allowedMimeTypes, ?array $allowedExtensions = null): bool {
		return ($allowedMimeTypes === null && $allowedExtensions === null)
				|| ($allowedExtensions !== null && in_array($file->getOriginalExtension(), $allowedExtensions))
				|| ($allowedMimeTypes !== null && in_array($file->getFileSource()->getMimeType(), $allowedMimeTypes));
	}
	
	const RESERVATED_MEMORY_SIZE = 1048576;
	
	/**
	 * @param ImageFile $imageFile
	 */
	static function isImageResolutionManagable(ImageFile $imageFile): bool {
		$memoryLimit = IoUtils::determinMemoryLimit();
		$requiredMemorySize = $imageFile->getImageSource()->calcResourceMemorySize();

		return !(self::RESERVATED_MEMORY_SIZE + ($requiredMemorySize * 2) > $memoryLimit);
	}

	static function isColorHex(string $color, bool $prefixRequired = true, bool $hasAlphaChannel = false): bool {
		$pattern = '/^' . ($prefixRequired ? '#' : '') . '([0-9A-Fa-f]{2}){' . ($hasAlphaChannel ? 4 : 3) . '}$/';

		return preg_match($pattern, $color) === 1;
	}
}
