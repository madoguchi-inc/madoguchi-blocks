<?php
/**
 * 電話CTAで扱うサービス（事業）キーの定義。
 * キーは固定。サイトごとに設定画面で API URL だけを入れる。
 */
class Madoguchi_Blocks_Phone_Cta_Services {

	/** @var array<string,string> 店舗マスタ（estima の電話CTA API）を持つサービス。キー => 表示名 */
	const KEYS = array(
		'kaitori'  => '買取',
		'fuyouhin' => '回収',
		'osouji'   => '清掃',
	);

	/**
	 * 店舗マスタを持たず、記事のブロックで店舗情報（名前・ロゴ・電話番号など）を直接入れるサービス。
	 * 提携先の業者を別枠で載せる用途（回収の記事に載せる引越し業者など）。
	 * API URL の設定対象にも、サイトの主サービスの候補にもならない。
	 *
	 * @var array<string,string>
	 */
	const MANUAL_KEYS = array(
		'hikkoshi' => '引越し',
	);

	public static function is_valid( string $key ): bool {
		return isset( self::KEYS[ $key ] ) || isset( self::MANUAL_KEYS[ $key ] );
	}

	/** 店舗情報をブロックに直接入れるサービスか */
	public static function is_manual( string $key ): bool {
		return isset( self::MANUAL_KEYS[ $key ] );
	}

	public static function label( string $key ): string {
		if ( isset( self::KEYS[ $key ] ) ) {
			return self::KEYS[ $key ];
		}
		return isset( self::MANUAL_KEYS[ $key ] ) ? self::MANUAL_KEYS[ $key ] : $key;
	}

	/**
	 * 属性から来たサービスキーを解決する。空・不正な値は $fallback にする。
	 * ブロックの既定サービスと、カードごとの上書き（空なら「ブロックに従う」）の両方で使う。
	 *
	 * @param mixed  $value    属性の値（文字列とは限らない）
	 * @param string $fallback 解決できなかったときに使うキー
	 */
	public static function resolve( $value, string $fallback = 'kaitori' ): string {
		return is_string( $value ) && self::is_valid( $value ) ? $value : $fallback;
	}
}
