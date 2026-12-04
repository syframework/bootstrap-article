<?php
namespace Sy\Bootstrap\Component\Article;

/**
 * CKEditor configuration for the article editor.
 *
 * `styles` is false on purpose: HtmlSanitizer removes inline styles, so the
 * editor must not offer content that the save path would silently discard.
 * Layout is expressed with Bootstrap classes.
 */
class EditorConfig {

	public const ALLOWED_CONTENT = [
		'$1' => [
			'elements'   => ['@dtd' => true],
			'attributes' => true,
			'styles'     => false,
			'classes'    => true,
		],
	];

	/**
	 * @param int|string $id
	 * @param string     $lang
	 * @param string     $csrf
	 * @param string     $content Sanitized initial HTML
	 * @param bool       $editable
	 * @param array      $urls               load, save, image_browse, image_upload, file_browse, file_upload, component_render, component_metadata
	 * @param array      $assets             engine, ckeditorJs, templates, plugins
	 * @param array      $componentAllowlist Components the project authorizes
	 * @param string|null $uiLang            CKEditor UI language (defaults to the article language)
	 * @return array
	 */
	public static function build($id, $lang, $csrf, $content, $editable, array $urls, array $assets, array $componentAllowlist = [], $uiLang = null) {
		$extraPlugins = ['sourcedialog', 'tableresize', 'uploadimage', 'uploadfile'];
		$insertItems  = ['Image', 'Table', 'HorizontalRule', 'SpecialChar', 'Iframe'];
		if ($componentAllowlist !== []) {
			$extraPlugins[] = 'sycomponent';
			array_unshift($insertItems, 'Sycomponent');
		}

		return [
			'element-id' => 'article-content',
			'mode'       => 'inline',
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
			'allowed-content' => self::ALLOWED_CONTENT,
			// Presentation: the engine owns it, not the Content.js handler.
			'image-class'     => 'img-fluid',
			'blocks-indent'   => true,
			// Neutral template list (Lot 1.3): no editor asset root, no
			// `window.SY_CKEDITOR_ROOT`, the JSON names its own list.
			'templates-json'  => [
				$assets['templates'] . '/article/' . $lang . '.json',
			],
			'extra-plugins'  => $extraPlugins,
			'remove-plugins' => ['about', 'exportpdf', 'bidi', 'font', 'forms', 'language', 'pagebreak', 'newpage', 'wsc', 'scayt', 'flash', 'smiley'],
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
				'language' => $uiLang ?: $lang,
				'toolbar'  => [
					['name' => 'document', 'items' => ['Sourcedialog', '-', 'Save', '-', 'Templates']],
					['name' => 'clipboard', 'items' => ['Cut', 'Copy', 'Paste', 'PasteText', 'PasteFromWord', '-', 'Undo', 'Redo']],
					['name' => 'basicstyles', 'items' => ['Bold', 'Italic', 'Underline', 'Strike', 'Subscript', 'Superscript', '-', 'CopyFormatting', 'RemoveFormat']],
					'/',
					['name' => 'paragraph', 'items' => ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote', 'CreateDiv', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock']],
					['name' => 'links', 'items' => ['Link', 'Unlink', 'Anchor']],
					['name' => 'insert', 'items' => $insertItems],
					'/',
					['name' => 'styles', 'items' => ['Styles', 'Format']],
					['name' => 'colors', 'items' => ['TextColor', 'BGColor']],
					['name' => 'tools', 'items' => ['ShowBlocks']],
				],
				'justifyClasses'           => ['text-left', 'text-center', 'text-right', 'text-justify'],
				'disallowedContent'        => 'script; *[on*]; *{*}; img{width,height}',
				'templates_replaceContent' => false,
				'title'                    => false,
				'startupFocus'             => true,
				'linkShowAdvancedTab'      => false,
				'clipboard_handleImages'   => false,
			],
			'autosave'     => ['interval' => 60000, 'on-blur' => true, 'on-dialog-close' => true],
			'guard-unload' => true,
			'assets'       => [
				'engine'      => $assets['engine'],
				'ckeditor-js' => $assets['ckeditorJs'],
				'plugins'     => $assets['plugins'],
			],
		];
	}

}
