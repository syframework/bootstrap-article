<?php
namespace Sy\Bootstrap\Component\Article;

use Sy\Bootstrap\Wysiwyg\Preset\Bootstrap5;

/**
 * HugeRTE configuration for the article editor (Lot 3).
 *
 * The toolbar uses HugeRTE's own item names: `code` replaces `Sourcedialog`,
 * `creatediv` is the button shipped by `sy/bootstrap-wysiwyg` (HugeRTE has no
 * `CreateDiv`), `sytemplate` reads the neutral template list (dialog with a
 * preview styled by the site CSS). Presentation and
 * alignment are class-based — `image-class` and `align-classes` are applied by
 * the engine — because `HtmlSanitizer` drops every inline style on save.
 */
class EditorConfig {

	/**
	 * Sticky bar the HugeRTE toolbar is mounted in (`fixed_toolbar_container`).
	 *
	 * Inline editors draw their toolbar at the top of the editable element: on
	 * a long article it scrolls out of view. Docking it in this bar, which is
	 * `position: sticky`, keeps it on screen, like the CMS topbar.
	 */
	public const TOPBAR_ID = 'article-editor-toolbar';

	/**
	 * HugeRTE schema: every element and every attribute, no restriction.
	 *
	 * The security boundary is `HtmlSanitizer` on write, not the editor: the
	 * editor only has to keep what the author inserted, including the
	 * `data-sycomponent` wrappers. Inline styles are refused server-side, so
	 * the editor never offers them (`image-strip-style`, class-based formats).
	 */
	public const VALID_ELEMENTS = '*[*]';

	/** HugeRTE plugins the article toolbar needs (CDN build). */
	// No `hr`: HugeRTE 1.0.15 ships no such plugin (`plugins/hr` answers 404
	// on the CDN), the button would be dead and the console would log a
	// failed load. No `code` / `visualblocks` either: the insertion frame,
	// the hover ring, `Div…`, the templates and the dialogs cover what
	// authors used the source view for, and `Show blocks` duplicates the
	// frame. A project that wants the source view back adds `code` to its
	// own `extra-plugins` and to its toolbar.
	public const PLUGINS = 'anchor charmap image link lists media save searchreplace table';

	/**
	 * @param int|string $id
	 * @param string     $lang
	 * @param string     $csrf
	 * @param string     $content Sanitized initial HTML
	 * @param bool       $editable
	 * @param array      $urls               load, save, image_browse, image_upload, file_browse, file_upload, component_render, component_metadata
	 * @param array      $assets             engine, editorJs, templates, plugins
	 * @param array      $componentAllowlist Components the project authorizes
	 * @param string|null $uiLang            Editor UI language (defaults to the article language)
	 * @param string|null $theme             UI theme of the editor chrome: light, dark or auto; null keeps the engine default
	 * @return array
	 */
	public static function build($id, $lang, $csrf, $content, $editable, array $urls, array $assets, array $componentAllowlist = [], $uiLang = null, $theme = null) {
		$extraPlugins = ['creatediv'];
		if ($componentAllowlist !== []) $extraPlugins[] = 'sycomponent';

		return [
			'element-id' => 'article-content',
			'mode'       => 'inline',
			'driver'     => 'hugerte',
			'container'  => true,
			'editable'   => $editable,
			'content'    => $content,
			'load-url'   => $urls['load'],
			'load-data'  => ['id' => $id, 'lang' => $lang],
			'save-url'   => $urls['save'],
			'save-data'  => ['id' => $id, 'lang' => $lang],
			'csrf'       => $csrf,
			'upload'     => [
				'image' => [
					'browse' => $urls['image_browse'],
					'upload' => $urls['image_upload'],
					'mode'   => 'ajax',
					'window' => ['width' => 400, 'height' => 400],
				],
				'file' => [
					'browse' => $urls['file_browse'],
					'upload' => $urls['file_upload'],
					'mode'   => 'ajax',
					'window' => ['width' => 400, 'height' => 400],
				],
			],
			// Presentation and alignment: the engine writes classes, never
			// `style`, which the sanitizer would drop on save.
			'image-class'     => 'img-fluid',
			// Classes offered in the image dialog, on top of `img-fluid`
			// (always applied by the engine): the author picks one entry and
			// the attribute becomes `<img-fluid> <entry>`, never less.
			'image-classes'   => Bootstrap5::IMAGE_CLASSES,
			'link-classes'   => Bootstrap5::LINK_CLASSES,
			'blocks-indent'   => true,
			// Ghost insertion block between blocks and after the last one:
			// a trailing component can then be followed without the
			// "click, ArrowRight, Enter" detour.
			'insert-line'     => true,
			// Shared with the CMS and Place editors: one definition of the
			// Bootstrap 5 alignment classes and image classes.
			'align-classes'   => Bootstrap5::ALIGN_CLASSES,
			// Marges et paddings Bootstrap, offerts par le dialogue
			// `syspacing` (le même bouton dans les trois éditeurs).
			'spacing'         => Bootstrap5::SPACING,
			// The article toolbar is long: `wrap` grows the sticky bar with
			// extra rows instead of hiding the rest behind a `…` button whose
			// drawer floated over the top of the article.
			'toolbar-mode'    => 'wrap',
			// Neutral template list: no editor asset root to inject,
			// the JSON names its own list.
			'templates-json'  => [
				$assets['templates'] . '/article/' . $lang . '.json',
			],
			'extra-plugins'  => $extraPlugins,
			'components'     => [
				'enabled'      => $componentAllowlist !== [],
				'allowlist'    => $componentAllowlist,
				'render-url'   => $urls['component_render'] ?? null,
				'metadata-url' => $urls['component_metadata'] ?? null,
				// Opt-in: a project that wants failures to be visible.
				'strict'       => defined('WYSIWYG_COMPONENT_STRICT') && WYSIWYG_COMPONENT_STRICT,
			],
			'config'         => [
				// The editor UI follows the user preference, not the article
				// language: an English article can be edited by a French user.
				'language'         => $uiLang ?: $lang,
				'menubar'          => false,
				'statusbar'        => false,
				// Inline mode only: mount the toolbar in the sticky bar above the
				// article (see `Content.html`), not in the floating panel that
				// scrolls away with the content.
				'fixed_toolbar_container' => '#' . self::TOPBAR_ID,
				// Accents stay as typed: the save path sanitizes HTML, it does
				// not re-encode entities.
				'entity_encoding'  => 'raw',
				// The editor keeps what the author inserts; `HtmlSanitizer`
				// is the security boundary, on write.
				'valid_elements'   => self::VALID_ELEMENTS,
				'plugins'          => self::PLUGINS,
				'toolbar'          => self::toolbar($componentAllowlist !== []),
				'block_formats'    => 'Paragraphe=p;Titre 1=h1;Titre 2=h2;Titre 3=h3;Titre 4=h4;Titre 5=h5;Titre 6=h6;Bloc=div',
				'style_formats'    => [
					['title' => 'Chapô', 'selector' => 'p', 'classes' => 'lead'],
					['title' => 'Petit texte', 'selector' => 'p,div,span', 'classes' => 'small'],
					['title' => 'Texte atténué', 'selector' => 'p,div,span', 'classes' => 'text-muted'],
					['title' => 'Mise en avant', 'selector' => 'p,div', 'classes' => 'alert alert-info'],
				],
				'paste_data_images' => false,
				'browser_spellcheck' => true,
			],
			'autosave'     => ['interval' => 60000, 'on-blur' => true, 'on-dialog-close' => true],
			'guard-unload' => true,
			// UI theme of the editor chrome, resolved by the project from its
			// own cookie: HugeRTE reads `skin` once, at init.
			'theme'        => $theme,
			'assets'       => [
				'engine'    => $assets['engine'],
				'editor-js' => $assets['editorJs'],
				'plugins'   => $assets['plugins'],
			],
		];
	}

	/**
	 * HugeRTE toolbar: `|` separates groups.
	 *
	 * @param bool $withComponents
	 * @return string
	 */
	private static function toolbar($withComponents) {
		$insert = ['image', 'table', 'charmap', 'media'];
		if ($withComponents) array_unshift($insert, 'sycomponent');
		$insert[] = 'creatediv';

		return implode(' | ', [
			'save sytemplate',
			'undo redo',
			'cut copy paste pastetext',
			'bold italic underline strikethrough',
			'subscript superscript removeformat',
			'numlist bullist outdent indent blockquote',
			'alignleft aligncenter alignright alignjustify syspacing',
			'link unlink anchor',
			implode(' ', $insert),
			'styles blocks',
		]);
	}

}
