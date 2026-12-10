<?php
namespace Sy\Test\Component\Article;

use PHPUnit\Framework\TestCase;
use Sy\Bootstrap\Component\Article\EditorConfig;
use Sy\Bootstrap\Wysiwyg\Preset\Bootstrap5;

class ArticleEditorConfigTest extends TestCase {

	public function testTheSchemaKeepsEverythingTheSanitizerAllows() {
		$this->assertSame('*[*]', EditorConfig::VALID_ELEMENTS);
	}

	public function testTheSchemaTravelsInTheHugerteConfig() {
		$config = $this->build()['config'];

		$this->assertSame('*[*]', $config['valid_elements']);
		$this->assertArrayNotHasKey('allowedContent', $config);
	}

	public function testBuildMapsIdentityAndAssets() {
		$options = $this->build();

		$this->assertSame('article-content', $options['element-id']);
		$this->assertSame('inline', $options['mode']);
		// Lot 3: the article editor runs on HugeRTE, not on the CKEditor default.
		$this->assertSame('hugerte', $options['driver']);
		$this->assertSame('/api/article', $options['load-url']);
		$this->assertSame(['id' => 42, 'lang' => 'fr'], $options['save-data']);
		$this->assertSame(['id' => 42, 'lang' => 'fr'], $options['load-data']);
		$this->assertSame('/assets/js/wysiwyg.js', $options['assets']['engine']);
		$this->assertSame('/hugerte.min.js', $options['assets']['editor-js']);
		$this->assertArrayNotHasKey('ckeditor-js', $options['assets']);
		$this->assertArrayNotHasKey('ckeditor-root', $options['assets']);
		// The ACF dialect is gone with the CKEditor 4 driver: the schema is a
		// native HugeRTE key, carried by `config`.
		$this->assertArrayNotHasKey('allowed-content', $options);
		// Lot 1.1: presentation is engine-side.
		$this->assertSame('img-fluid', $options['image-class']);
		$this->assertTrue($options['blocks-indent']);
		// Insertion of a block below a trailing component.
		$this->assertTrue($options['insert-line']);
		// Lot 3: alignment writes Bootstrap classes, never `style`.
		$this->assertSame(['text-start', 'text-center', 'text-end', 'text-justify'], $options['align-classes']);
		// Image dialog: `img-fluid` is the base class, the entries add to it.
		$this->assertSame(Bootstrap5::IMAGE_CLASSES, $options['image-classes']);
		$this->assertSame(Bootstrap5::ALIGN_CLASSES, $options['align-classes']);
		$this->assertSame(Bootstrap5::SPACING, $options['spacing']);
		$this->assertSame(Bootstrap5::LINK_CLASSES, $options['link-classes']);
		// « Bouton » n'est plus un format (son sélecteur `a` ne s'appliquait
		// que le curseur dans un lien) : il est dans le dialogue du lien.
		$formats = array_column($options['config']['style_formats'], 'title');
		$this->assertNotContains('Bouton', $formats);
		$this->assertSame(['Chapô', 'Petit texte', 'Texte atténué', 'Mise en avant'], $formats);
		$this->assertSame([
			['title' => 'Pleine largeur', 'class' => ''],
			['title' => 'Arrondie', 'class' => 'rounded'],
			['title' => 'Ombre', 'class' => 'shadow'],
			['title' => 'Arrondie et ombre', 'class' => 'rounded shadow'],
			['title' => 'Bordure', 'class' => 'img-thumbnail'],
			['title' => 'Cercle', 'class' => 'rounded-circle'],
			['title' => 'Flottante à gauche', 'class' => 'float-start'],
			['title' => 'Flottante à droite', 'class' => 'float-end'],
			['title' => 'Centrée + marge basse', 'class' => 'mx-auto mb-4'],
			['title' => 'Petite marge basse', 'class' => 'mb-2'],
		], $options['image-classes']);
		// The toolbar wraps instead of hiding items behind a floating `…`.
		$this->assertSame('wrap', $options['toolbar-mode']);
		$this->assertArrayNotHasKey('image-strip-style', $options);
		$this->assertSame('/assets/wysiwyg/templates/article/fr.json', $options['templates-json'][0]);
		$this->assertArrayNotHasKey('templates-files', $options);
		$this->assertTrue($options['editable']);
		$this->assertFalse($options['components']['enabled']);
		$this->assertSame([], $options['components']['allowlist']);
		$this->assertSame('/editor/article/render', $options['components']['render-url']);
		$this->assertSame('/editor/article/metadata', $options['components']['metadata-url']);
		$this->assertFalse($options['components']['strict']);
		$this->assertSame('fr', $options['config']['language']);
		// The inline toolbar lives in the sticky bar rendered by Content.html,
		// otherwise it scrolls away with a long article.
		$this->assertSame('#article-editor-toolbar', $options['config']['fixed_toolbar_container']);
		$this->assertSame('article-editor-toolbar', EditorConfig::TOPBAR_ID);
		$this->assertArrayNotHasKey('CKEDITOR', $options);
	}

	/**
	 * The toolbar is HugeRTE's own syntax: `|` separated groups of item names,
	 * no CKEditor group arrays.
	 */
	public function testToolbarIsHugeRteSyntax() {
		$toolbar = $this->build()['config']['toolbar'];

		$this->assertIsString($toolbar);
		$this->assertStringContainsString('save sytemplate', $toolbar);
		// The source view and « Show blocks » left the toolbars.
		$this->assertStringNotContainsString('code', $toolbar);
		$this->assertStringNotContainsString('visualblocks', $toolbar);
		$this->assertStringContainsString('alignleft aligncenter alignright alignjustify', $toolbar);
		// The spacing dialog sits with the alignment classes it completes.
		$this->assertStringContainsString('alignjustify syspacing', $toolbar);
		$this->assertStringContainsString('creatediv', $toolbar);
		$this->assertStringNotContainsString('Sourcedialog', $toolbar);
		$this->assertStringNotContainsString('JustifyLeft', $toolbar);
		$this->assertStringNotContainsString('Sycomponent', $toolbar);
		// No component, no component button.
		$this->assertStringNotContainsString('sycomponent', $toolbar);
		// `hr` has no HugeRTE plugin: no dead button (and no 404 in console).
		$this->assertStringNotContainsString(' hr', $toolbar . ' ');
		$this->assertNotContains('hr', explode(' ', EditorConfig::PLUGINS));
	}

	public function testToolbarGetsTheComponentButtonWhenComponentsAreAllowed() {
		$options = $this->build(['Project\\Component\\Article\\Map']);

		$this->assertStringContainsString('sycomponent', $options['config']['toolbar']);
		$this->assertContains('sycomponent', $options['extra-plugins']);
		$this->assertContains('creatediv', $options['extra-plugins']);
		$this->assertTrue($options['components']['enabled']);
		$this->assertSame(['Project\\Component\\Article\\Map'], $options['components']['allowlist']);
	}

	/**
	 * `style_formats` is class-based on purpose: `HtmlSanitizer` drops every
	 * inline style, so a style that writes `style="..."` would lose the
	 * author's formatting on save.
	 */
	public function testStyleFormatsAreClassBased() {
		$config = $this->build()['config'];

		$this->assertStringContainsString('Titre 1=h1', $config['block_formats']);
		$this->assertNotEmpty($config['style_formats']);
		foreach ($config['style_formats'] as $format) {
			$this->assertArrayNotHasKey('styles', $format);
			$this->assertArrayHasKey('classes', $format);
		}
		$this->assertSame('raw', $config['entity_encoding']);
		$this->assertFalse($config['menubar']);
		$this->assertFalse($config['statusbar']);
	}

	public function testUiLanguageIsSeparateFromTheArticleLanguage() {
		$options = $this->build([], [], 'fr', 'en');

		$this->assertSame('fr', $options['config']['language']);
		// The inline toolbar lives in the sticky bar rendered by Content.html,
		// otherwise it scrolls away with a long article.
		$this->assertSame('#article-editor-toolbar', $options['config']['fixed_toolbar_container']);
		$this->assertSame('article-editor-toolbar', EditorConfig::TOPBAR_ID);
		$this->assertSame(['id' => 42, 'lang' => 'en'], $options['save-data']);
		$this->assertSame('/assets/wysiwyg/templates/article/en.json', $options['templates-json'][0]);
	}

	public function testTheThemeIsForwardedWhenTheProjectNamesOne() {
		// HugeRTE reads `skin` once, at init: the article editor chrome follows
		// the theme the page is painted on, `auto` resolved by the browser.
		$this->assertNull($this->build()['theme']);
		$this->assertSame('dark', $this->build(theme: 'dark')['theme']);
		$this->assertSame('auto', $this->build(theme: 'auto')['theme']);
	}

	private function build(array $allowlist = [], array $assets = [], $uiLang = null, $lang = 'fr', $theme = null) {
		return EditorConfig::build(
			42,
			$lang,
			'csrf',
			'<p>safe</p>',
			true,
			[
				'load'               => '/api/article',
				'save'               => '/api/article',
				'image_browse'       => '/editor/article/browse',
				'image_upload'       => '/editor/article/upload',
				'file_browse'        => '/editor/article/browse',
				'file_upload'        => '/editor/article/upload',
				'component_render'   => '/editor/article/render',
				'component_metadata' => '/editor/article/metadata',
			],
			$assets + [
				'engine'    => '/assets/js/wysiwyg.js',
				'editorJs'  => '/hugerte.min.js',
				'templates' => '/assets/wysiwyg/templates',
				'plugins'   => '/assets/js/plugins',
			],
			$allowlist,
			$uiLang,
			$theme ?? null
		);
	}

}
