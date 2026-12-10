<?php
namespace n2n\validation\validator\impl;

use PHPUnit\Framework\TestCase;

class ValidationUtilsTest extends TestCase {


	public function testIsEmailValid() {
		$this->assertTrue(ValidationUtils::isEmail('holeradio@huii.ch'));
		$this->assertTrue(ValidationUtils::isEmail('hölerädio@huii.ch'));
	}

	public function testIsEmailInvalid() {
		$this->assertFalse(ValidationUtils::isEmail('holeradiohuii.ch'));
	}

	public function testIsUrlValid() {
		$this->assertTrue(ValidationUtils::isUrl('http://example.com'));
		$this->assertTrue(ValidationUtils::isUrl('https://example.com'));
		$this->assertTrue(ValidationUtils::isUrl('example.com', false));
		$this->assertTrue(ValidationUtils::isUrl('localhost', false));
		$this->assertTrue(ValidationUtils::isUrl('127.0.0.1', false));
		$this->assertTrue(ValidationUtils::isUrl('192.168.1.1', false));
		$this->assertTrue(ValidationUtils::isUrl('sub.example.com', false));
		$this->assertTrue(ValidationUtils::isUrl('www.example.com', false));
		$this->assertTrue(ValidationUtils::isUrl('https://sub.domain.example.com'));
		$this->assertTrue(ValidationUtils::isUrl('http://example.com:8080'));
		$this->assertTrue(ValidationUtils::isUrl('https://example.com/path'));
		$this->assertTrue(ValidationUtils::isUrl('https://example.com/path?query=value'));
		$this->assertTrue(ValidationUtils::isUrl('https://example.com/path#fragment'));
		$this->assertTrue(ValidationUtils::isUrl('https://user:pass@example.com'));
		$this->assertTrue(ValidationUtils::isUrl('ftp://files.example.com'));
		$this->assertTrue(ValidationUtils::isUrl('example-with-dash.com', false));
		$this->assertTrue(ValidationUtils::isUrl('123.example.com', false));
		$this->assertTrue(ValidationUtils::isUrl('xn--bcher-kva.de', false));
		$this->assertTrue(ValidationUtils::isUrl('xn--nxasmq6b.com', false));
	}

	public function testIsUrlUmlautDomains() {
		// absolute URLs with non-ASCII (Umlaut) hosts should be valid via IDNA/Punycode encoding
		$this->assertTrue(ValidationUtils::isUrl('http://bücher.ch'));
		$this->assertTrue(ValidationUtils::isUrl('https://bücher.ch'));
		$this->assertTrue(ValidationUtils::isUrl('https://bücher.ch/path'));
		$this->assertTrue(ValidationUtils::isUrl('https://bücher.ch/path?query=value'));
		$this->assertTrue(ValidationUtils::isUrl('https://bücher.ch/path#fragment'));
		$this->assertTrue(ValidationUtils::isUrl('http://bücher.ch:8080'));
		$this->assertTrue(ValidationUtils::isUrl('https://user:pass@bücher.ch'));
		$this->assertTrue(ValidationUtils::isUrl('http://müller.example.com'));
		$this->assertTrue(ValidationUtils::isUrl('https://sub.bücher.ch'));

		// relative (scheme-less) IDN domains
		$this->assertFalse(ValidationUtils::isUrl('bücher.ch', false));
		$this->assertFalse(ValidationUtils::isUrl('www.bücher.ch', false));
		$this->assertFalse(ValidationUtils::isUrl('bücher.ch/path', false));

		// mixed case Umlaut domain
		$this->assertTrue(ValidationUtils::isUrl('http://Bücher.CH'));

		// punycode (already ASCII) still works
		$this->assertTrue(ValidationUtils::isUrl('http://xn--bcher-kva.ch'));
	}

	public function testIsUrlInvalidUmlautUrls() {
		// spaces in an Umlaut host are still invalid
		$this->assertFalse(ValidationUtils::isUrl('http://bü cher.ch'));
		$this->assertFalse(ValidationUtils::isUrl('http://-bücher.ch'));
	}

	public function testIsUrlInvalid() {
		$this->assertFalse(ValidationUtils::isUrl(''));
		$this->assertFalse(ValidationUtils::isUrl('   '));
		$this->assertFalse(ValidationUtils::isUrl("\t\n\r"));
		$this->assertFalse(ValidationUtils::isUrl('not-a-url'));
		$this->assertFalse(ValidationUtils::isUrl('just-text'));
		$this->assertFalse(ValidationUtils::isUrl('no-domain-extension'));
		$this->assertFalse(ValidationUtils::isUrl('http://'));
		$this->assertFalse(ValidationUtils::isUrl('https://'));
		$this->assertFalse(ValidationUtils::isUrl('://example.com'));
		$this->assertFalse(ValidationUtils::isUrl('http:///'));
		$this->assertFalse(ValidationUtils::isUrl('http:///example.com'));
		$this->assertFalse(ValidationUtils::isUrl('ht!tp://example.com'));
		$this->assertFalse(ValidationUtils::isUrl('http://exam ple.com'));
		$this->assertFalse(ValidationUtils::isUrl('http://'));
		$this->assertFalse(ValidationUtils::isUrl('http://.'));
		$this->assertFalse(ValidationUtils::isUrl('http://.com'));
		$this->assertFalse(ValidationUtils::isUrl('http://..'));
		$this->assertFalse(ValidationUtils::isUrl('http://-example.com'));
		$this->assertFalse(ValidationUtils::isUrl('http://example-.com'));
		$this->assertFalse(ValidationUtils::isUrl('javascript:alert(1)'));
		$this->assertFalse(ValidationUtils::isUrl('data:text/html,<script>'));
		$this->assertFalse(ValidationUtils::isUrl('about:blank'));
		$this->assertFalse(ValidationUtils::isUrl('tel:+1234567890'));
		$this->assertFalse(ValidationUtils::isUrl('sms:+1234567890'));
	}

	public function testIsUrlEdgeCases() {
		$this->assertFalse(ValidationUtils::isUrl('0'));
		$this->assertFalse(ValidationUtils::isUrl('1'));
		$this->assertFalse(ValidationUtils::isUrl('false'));
		$this->assertFalse(ValidationUtils::isUrl('true'));
		$this->assertFalse(ValidationUtils::isUrl('null'));
		$this->assertFalse(ValidationUtils::isUrl('undefined'));
		$this->assertFalse(ValidationUtils::isUrl('/path/only'));
		$this->assertFalse(ValidationUtils::isUrl('?query=only'));
		$this->assertFalse(ValidationUtils::isUrl('#fragment-only'));
		$this->assertFalse(ValidationUtils::isUrl('//example.com'));
		$this->assertFalse(ValidationUtils::isUrl('.com'));
		$this->assertFalse(ValidationUtils::isUrl('http:/'));
		$this->assertFalse(ValidationUtils::isUrl('http'));
		$this->assertFalse(ValidationUtils::isUrl('://'));
	}

	public function testIsUrlPortNumbers() {
		$this->assertTrue(ValidationUtils::isUrl('http://example.com:80'));
		$this->assertTrue(ValidationUtils::isUrl('https://example.com:443'));
		$this->assertTrue(ValidationUtils::isUrl('http://example.com:8080'));
		$this->assertTrue(ValidationUtils::isUrl('http://example.com:3000'));
		$this->assertTrue(ValidationUtils::isUrl('//example.com:8080', false));
		$this->assertFalse(ValidationUtils::isUrl('http://example.com:99999'));
		$this->assertFalse(ValidationUtils::isUrl('http://example.com:-1'));
		$this->assertFalse(ValidationUtils::isUrl('http://example.com:abc'));
	}

	public function testIsUrlComplexValidUrls() {
		$complexUrls = [
				'https://user:password@sub.domain.example.com:8080/path/to/resource?param1=value1&param2=value2#section',
				'http://192.168.1.1:3000/api/v1/users?filter=active&sort=name',
				'https://api.example.com/v2/users/123/posts?include=comments&page=2',
				'ftp://username:password@ftp.example.com:21/directory/file.txt',
				'http://localhost:8000/admin/dashboard',
				'https://cdn.example.com/assets/images/logo.png',
		];

		foreach ($complexUrls as $url) {
			$this->assertTrue(ValidationUtils::isUrl($url), "URL should be valid: $url");
		}
	}

	public function testIsUrlSecurityConcerns() {
		$maliciousUrls = [
				'data:text/html;base64,PHNjcmlwdD5hbGVydCgiWFNTIik8L3NjcmlwdD4=',
				'vbscript:msgbox("XSS")',
				'about:blank',
		];

		foreach ($maliciousUrls as $url) {
			$this->assertFalse(ValidationUtils::isUrl($url), "Potentially malicious URL should be invalid: $url");
		}
	}

	public function testIsUrlSpecialCharacters() {
		$this->assertFalse(ValidationUtils::isUrl('http://example.com/path?query=value with spaces'));
		$this->assertFalse(ValidationUtils::isUrl('http://example.com/path with spaces'));
		$this->assertFalse(ValidationUtils::isUrl('http://example.com/path#anchor with spaces'));

		$this->assertTrue(ValidationUtils::isUrl('http://example.com/path%20with%20encoded%20spaces'));

		$this->assertFalse(ValidationUtils::isUrl('http://exam ple.com'));
		$this->assertFalse(ValidationUtils::isUrl('http://example.com<script>'));
		$this->assertFalse(ValidationUtils::isUrl('http://example.com"onclick="alert(1)"'));
	}

	public function testValidColorHex() {
		$this->assertTrue(ValidationUtils::isColorHex('#FFAABB')); // true
		$this->assertFalse(ValidationUtils::isColorHex('#FFAABB', false)); // false, because prefix = false
		$this->assertTrue(ValidationUtils::isColorHex('FFAABB', false)); // true, because $hasPrefix = false
		$this->assertTrue(ValidationUtils::isColorHex('#FFAABBCC', true, true)); // true
		$this->assertFalse(ValidationUtils::isColorHex('#FFAA')); // false because not 6 Chars
		$this->assertFalse(ValidationUtils::isColorHex('#FFQQBB')); // false because not Hex Chars
	}

	public function testValidPhoneNumber() {
		$this->assertTrue(ValidationUtils::isPhone('079 123 45 67'));
		$this->assertTrue(ValidationUtils::isPhone('+41 52 233 79 77'));
		$this->assertTrue(ValidationUtils::isPhone('+49 (0)228-997799-0'));
		$this->assertTrue(ValidationUtils::isPhone('+41 79 123 45 67'));
		$this->assertTrue(ValidationUtils::isPhone('+41 12 123 45 67'));
		$this->assertFalse(ValidationUtils::isPhone('a0791234567'));
		$this->assertFalse(ValidationUtils::isPhone('+ (0)791234567'));
		$this->assertFalse(ValidationUtils::isPhone('(0)791234567'));
	}
}