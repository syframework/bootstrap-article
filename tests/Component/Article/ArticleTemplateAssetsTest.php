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
			// Relative to the JSON file, resolved by the engine.
			$this->assertSame('img/', $list['imagesPath']);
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

				$this->assertArrayHasKey('image', $template);
				$this->assertFileExists(self::ROOT . '/' . $list['imagesPath'] . $template['image']);
			}
		}
	}

	public function testBothLanguagesHaveTheSameTemplates() {
		$fr = $this->list('fr');
		$en = $this->list('en');

		$this->assertSame(
			array_column($fr['templates'], 'image'),
			array_column($en['templates'], 'image')
		);
	}

	public function testTheLegacyCkeditorTemplateScriptsAreGone() {
		$this->assertDirectoryDoesNotExist(__DIR__ . '/../../../assets/ckeditor');
	}

}
