<?php
namespace Sy\Test\Lib\Url;

use PHPUnit\Framework\TestCase;
use Sy\Bootstrap\Lib\Url\ArticleConverter;

/**
 * The reject paths of the converter.
 *
 * A null or empty URL is not this converter's business: it returns false before
 * parse_url(), which rejects null since PHP 8.1. A bare WEB_ROOT carries no
 * article alias, so it is rejected as well. Neither case reaches the service
 * container, so the test needs no stub beyond the bootstrap file.
 */
class ArticleConverterTest extends TestCase {

	public function testRejectsAMissingUrl(): void {
		$converter = new ArticleConverter();

		$this->assertFalse($converter->urlToParams(null));
		$this->assertFalse($converter->urlToParams(''));
		$this->assertFalse($converter->urlToParams('   '));
	}

	public function testRejectsTheRootUrl(): void {
		$converter = new ArticleConverter();

		$this->assertFalse($converter->urlToParams(WEB_ROOT));
		$this->assertFalse($converter->urlToParams(WEB_ROOT . '/'));
	}

	public function testRejectsAPrefixedUrlWithoutAlias(): void {
		$converter = new ArticleConverter();

		$this->assertFalse($converter->urlToParams(WEB_ROOT . '/a/'));
		$this->assertFalse($converter->urlToParams(WEB_ROOT . '/p/'));
	}

	public function testRejectsAUrlWithoutAPath(): void {
		$converter = new ArticleConverter();

		// parse_url() reports no path for a bare query string or a host-only
		// URL: that null must not reach substr().
		$this->assertFalse($converter->urlToParams('?page=2'));
		$this->assertFalse($converter->urlToParams('http://example.com'));
	}

}
