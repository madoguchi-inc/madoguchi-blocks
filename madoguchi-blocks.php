<?php
/**
 * Plugin Name:       Madoguchi Blocks（記事内コンテンツブロック集）
 * Description:        記事内に設置できるカスタムブロック集。チェックリスト型CTA・条件別カードリンク・買取業者比較テーブル・著者情報・口コミ。テーマ非依存で動作し、REST API 経由でもCSSを同梱して同一デザインを再現します。
 * Version:           1.14.1
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            Madoguchi Inc.
 * Text Domain:       madoguchi-blocks
 * Update URI:        https://github.com/madoguchi-inc/madoguchi-blocks
 *
 * 使い方:
 *   1. この「madoguchi-blocks」フォルダごと wp-content/plugins/ に置く
 *   2. 管理画面 > プラグイン で「Madoguchi Blocks」を有効化
 *   3. 投稿/固定ページの編集画面、ブロック挿入メニューのカテゴリー「Madoguchi Blocks」に各ブロックが追加される
 *   4. 管理画面 > 設定 > Madoguchi Blocks でメディア別のブランドカラーを設定できる
 *
 * 備考: ブロックの名前空間は madoguchi/* です（旧 fuyouhin/* から変更）。
 *       テーマ側が提供する fuyouhin/* ブロックとは名前が衝突しないため、併用できます。
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MADOGUCHI_BLOCKS_DIR', plugin_dir_path( __FILE__ ) );
define( 'MADOGUCHI_BLOCKS_URL', plugin_dir_url( __FILE__ ) );

require_once MADOGUCHI_BLOCKS_DIR . 'inc/color.php';
require_once MADOGUCHI_BLOCKS_DIR . 'inc/settings.php';
require_once MADOGUCHI_BLOCKS_DIR . 'inc/class-style-inliner.php';
require_once MADOGUCHI_BLOCKS_DIR . 'inc/review-avatars.php';
require_once MADOGUCHI_BLOCKS_DIR . 'inc/phone-cta/class-services.php';
require_once MADOGUCHI_BLOCKS_DIR . 'inc/phone-cta/class-reception.php';
require_once MADOGUCHI_BLOCKS_DIR . 'inc/phone-cta/class-tel.php';
require_once MADOGUCHI_BLOCKS_DIR . 'inc/phone-cta/class-view.php';
require_once MADOGUCHI_BLOCKS_DIR . 'inc/phone-cta/class-banners.php';
require_once MADOGUCHI_BLOCKS_DIR . 'inc/phone-cta/class-store.php';
require_once MADOGUCHI_BLOCKS_DIR . 'inc/phone-cta/class-repository.php';
require_once MADOGUCHI_BLOCKS_DIR . 'inc/phone-cta/render-helpers.php';
require_once MADOGUCHI_BLOCKS_DIR . 'inc/phone-cta/class-rest.php';

/**
 * GitHub リリースを更新元とした自動更新を有効化する。
 *
 * 専用リポジトリ madoguchi-inc/madoguchi-blocks の最新リリースを監視し、
 * リリースに添付したビルド済み zip を更新パッケージとして配信する。
 * これにより各サイトの「プラグイン」画面に WordPress 標準の更新通知が出る
 * （「自動更新を有効化」を ON にすれば wp-cron で完全自動更新になる）。
 */
function madoguchi_blocks_boot_update_checker() {
	require_once MADOGUCHI_BLOCKS_DIR . 'lib/plugin-update-checker/plugin-update-checker.php';

	$update_checker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
		'https://github.com/madoguchi-inc/madoguchi-blocks/',
		__FILE__,
		'madoguchi-blocks'
	);

	// リリースのタグ名をバージョンとして扱い、添付したビルド済み zip を
	// 更新パッケージとしてダウンロードさせる（ソースzipは使わない）。
	$update_checker->getVcsApi()->enableReleaseAssets();

	// private リポジトリへ切り替える場合の任意トークン。
	// public 配布では不要。wp-config.php に定数を定義した時だけ認証する。
	if ( defined( 'MADOGUCHI_BLOCKS_GH_TOKEN' ) && MADOGUCHI_BLOCKS_GH_TOKEN ) {
		$update_checker->setAuthentication( MADOGUCHI_BLOCKS_GH_TOKEN );
	}
}
madoguchi_blocks_boot_update_checker();

/**
 * ブロック挿入メニューに専用カテゴリー「Madoguchi Blocks」を追加する。
 *
 * 各ブロックの block.json は "category": "madoguchi" を指定しているため、
 * このカテゴリーを登録しておくと全ブロックが1か所にまとまって表示される。
 * 先頭に差し込み、挿入メニューで見つけやすくする。
 *
 * @param array $categories 既存のカテゴリー配列。
 * @return array
 */
function madoguchi_blocks_register_category( $categories ) {
	array_unshift(
		$categories,
		array(
			'slug'  => 'madoguchi',
			'title' => __( 'Madoguchi Blocks', 'madoguchi-blocks' ),
			'icon'  => null,
		)
	);

	return $categories;
}
add_filter( 'block_categories_all', 'madoguchi_blocks_register_category' );

/**
 * 共有スクリプト/スタイルを登録し、各ブロックを block.json から登録する。
 */
function madoguchi_blocks_register() {

	$asset_file = MADOGUCHI_BLOCKS_DIR . 'build/index.asset.php';
	$asset      = file_exists( $asset_file )
		? include $asset_file
		: array( 'dependencies' => array(), 'version' => '1.1.0' );

	// エディタ用スクリプト（全ブロックをまとめて登録）
	wp_register_script(
		'madoguchi-blocks-editor',
		MADOGUCHI_BLOCKS_URL . 'build/index.js',
		$asset['dependencies'],
		$asset['version'],
		true
	);

	// エディタへ供給するデータ（著者テンプレート＝著者情報ブロック / 電話CTAのバナーパターン）。
	$editor_data = array();
	if ( function_exists( 'madoguchi_blocks_author_templates' ) ) {
		$editor_data['authorTemplates'] = array_values( madoguchi_blocks_author_templates() );
	}
	if ( class_exists( 'Madoguchi_Blocks_Phone_Cta_Banners' ) ) {
		$editor_data['phoneCtaBanners'] = Madoguchi_Blocks_Phone_Cta_Banners::options();
	}
	// 主サービスと違うサービスのカードは文言が変わる（クロスセル）。編集画面でも同じ文言を出す
	if ( function_exists( 'madoguchi_blocks_phone_cta_primary_service' ) ) {
		$editor_data['primaryService'] = madoguchi_blocks_phone_cta_primary_service();
	}
	// 店舗マスタを持たず、ブロックで店舗情報を直接入れるサービス（引越しなど）。カードのサービスの選択肢に出す
	if ( class_exists( 'Madoguchi_Blocks_Phone_Cta_Services' ) ) {
		$editor_data['phoneCtaManualServices'] = Madoguchi_Blocks_Phone_Cta_Services::MANUAL_KEYS;
	}
	if ( ! empty( $editor_data ) ) {
		wp_localize_script( 'madoguchi-blocks-editor', 'madoguchiBlocksData', $editor_data );
	}

	// フロント＋エディタ共通スタイル
	// CSSのみ変更したときもキャッシュが切れるよう、style.css のファイル更新時刻をバージョンに使う
	$style_file = MADOGUCHI_BLOCKS_DIR . 'build/style.css';
	$style_ver  = file_exists( $style_file ) ? (string) filemtime( $style_file ) : $asset['version'];
	wp_register_style(
		'madoguchi-blocks-style',
		MADOGUCHI_BLOCKS_URL . 'build/style.css',
		array(),
		$style_ver
	);

	// ブロックエディタ用スタイル（rem→px 変換済み）。
	// エディタのキャンバスは root が 16px のため、rem 前提の style.css だけだと 1.6 倍になり崩れる。
	// block.json の editorStyle から参照し、style.css の後に読み込ませて px 値で上書きする。
	$editor_style_file = MADOGUCHI_BLOCKS_DIR . 'build/style-editor.css';
	if ( file_exists( $editor_style_file ) ) {
		wp_register_style(
			'madoguchi-blocks-editor-style',
			MADOGUCHI_BLOCKS_URL . 'build/style-editor.css',
			array( 'madoguchi-blocks-style' ),
			(string) filemtime( $editor_style_file )
		);
	}

	// ブランドカラーをカスタムプロパティとして通常フロント/エディタへ供給する。
	// （REST API 経由の場合は class-style-inliner.php 側でインライン注入する）
	wp_add_inline_style(
		'madoguchi-blocks-style',
		':root{--md-brand:' . madoguchi_blocks_brand_color() . ';}'
	);

	// フロント用スクリプト（チェックリストのチェックトグル）
	wp_register_script(
		'madoguchi-blocks-view',
		MADOGUCHI_BLOCKS_URL . 'build/view.js',
		array(),
		$asset['version'],
		true
	);

	// 静的ブロック（save 済みマークアップ）:
	//   子（condition-card）→ 親（condition-cards）→ checklist の順に登録
	// 動的ブロック（render.php でサーバー生成）:
	//   author-box / review-section / comparison-table
	$blocks = array(
		'condition-card',
		'condition-cards',
		'checklist-cta',
		'author-box',
		'review-section',
		'comparison-row',
		'comparison-table',
		'cta-button',
		'recommend-card',
		'phone-cta',
		'phone-cta-footer',
	);
	foreach ( $blocks as $block ) {
		$dir = MADOGUCHI_BLOCKS_DIR . 'blocks/' . $block;
		// 未ビルドのブロックはスキップ（部分ビルド時の警告を防ぐ）
		if ( file_exists( $dir . '/block.json' ) ) {
			register_block_type( $dir );
		}
	}
}
add_action( 'init', 'madoguchi_blocks_register' );

/**
 * REST API 経由の取得時に CSS を出力へインライン同梱する。
 */
function madoguchi_blocks_boot_style_inliner() {
	$inliner = new Madoguchi_Blocks_Style_Inliner();
	$inliner->init();
}
add_action( 'init', 'madoguchi_blocks_boot_style_inliner' );

/**
 * 電話CTA: エディタ向け中継 REST を登録する。
 */
function madoguchi_blocks_boot_phone_cta_rest() {
	$rest = new Madoguchi_Blocks_Phone_Cta_Rest();
	$rest->init();
}
add_action( 'init', 'madoguchi_blocks_boot_phone_cta_rest' );
