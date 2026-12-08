<?php
namespace Sy\Test\Component\Article;

use PHPUnit\Framework\TestCase;

/**
 * The article templates are a neutral JSON list (Lot 1.3), not a CKEditor
 * script: no `CKEDITOR.addTemplates`, no `window.SY_CKEDITOR_ROOT`, no asset
 * root baked in. The engine loads the file and each driver maps it.
 */
class ArticleTemplateAssetsTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../assets/wysiwyg/templates/article';

	private function json($lang) {
		return self::ROOT . '/' . $lang . '.json';
	}

	/**
	 * @param string $lang
	 * @return array
	 */
	private function list($lang) {
		$decoded = json_decode((string) file_get_contents($this->json($lang)), true);
		$this->assertIsArray($decoded, "$lang.json is not valid JSON");
		return $decoded;
	}

	public function testLanguageTemplatesExist() {
		$this->assertFileExists($this->json('fr'));
		$this->assertFileExists($this->json('en'));
	}

	public function testTheListIsNeutral() {
		foreach (['fr', 'en'] as $lang) {
			$raw = (string) file_get_contents($this->json($lang));

			$this->assertStringNotContainsString('CKEDITOR', $raw);
			$this->assertStringNotContainsString('SY_CKEDITOR_ROOT', $raw);
			$this->assertStringNotContainsString('/assets/ckeditor', $raw);
		}
	}

	public function testTheListDescribesItself() {
		foreach (['fr', 'en'] as $lang) {
			$list = $this->list($lang);

			// The engine registers the list under this name and sets
			// `config.templates` from it.
			$this->assertSame('bootstrap-article', $list['name']);
			// No `imagesPath`: the editor shows no screenshot for a template,
			// so the neutral list carries title, description and content only.
			$this->assertArrayNotHasKey('imagesPath', $list);
		}
	}

	public function testEveryTemplateIsUsable() {
		foreach (['fr', 'en'] as $lang) {
			$list = $this->list($lang);
			$this->assertNotEmpty($list['templates']);

			foreach ($list['templates'] as $template) {
				$this->assertArrayHasKey('title', $template);
				$this->assertNotSame('', $template['title']);
				$this->assertArrayHasKey('content', $template);
				$this->assertNotSame('', $template['content']);
				// `html` is the CKEditor name: the neutral format is `content`.
				$this->assertArrayNotHasKey('html', $template);

				// The screenshot was CKEditor-only: the editor draws the
				// preview from `content`, and the GIFs are gone.
				$this->assertArrayNotHasKey('image', $template);
			}
		}
	}

	public function testBothLanguagesHaveTheSameTemplates() {
		$fr = $this->list('fr');
		$en = $this->list('en');

		// The two lists are translations of one another: same templates, in the
		// same order, with the same keys. The strings themselves differ.
		$this->assertCount(count($fr['templates']), $en['templates']);
		$this->assertSame(
			array_map('array_keys', $fr['templates']),
			array_map('array_keys', $en['templates'])
		);
	}

	public function testTheLegacyCkeditorTemplateScriptsAreGone() {
		$this->assertDirectoryDoesNotExist(__DIR__ . '/../../../assets/ckeditor');
	}

	public function testNoTemplateScreenshotIsShipped() {
		$this->assertDirectoryDoesNotExist(self::ROOT . '/img');
	}

}
