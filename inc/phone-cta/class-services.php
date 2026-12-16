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
	 * 提携先の業者を別枠で載せるサービス（回収の記事に載せる引越し業者など）。
	 * API URL の設定対象にも、サイトの主サービスの候補にもならない。
	 *
	 * 店舗は SOURCE_KEYS の先のサービスの店舗マスタから選ぶ。選んでいないカードは、
	 * 記事のブロックに入れた店舗情報（名前・ロゴ・電話番号など）で出す（店舗マスタに載る前に作った記事との互換）。
	 *
	 * @var array<string,string>
	 */
	const MANUAL_KEYS = array(
		'hikkoshi' => '引越し',
	);

	/**
	 * 別のサービスの店舗マスタ（estima の電話CTA API）を借りるサービス。キー => 借りる先のサービス。
	 * 引越し業者は回収の estima に加盟店として登録し、その電話CTA設定を使う（2026-12-16 決定）。
	 *
	 * @var array<string,string>
	 */
	const SOURCE_KEYS = array(
		'hikkoshi' => 'fuyouhin',
	);

	public static function is_valid( string $key ): bool {
		return isset( self::KEYS[ $key ] ) || isset( self::MANUAL_KEYS[ $key ] );
	}

	/** 店舗情報をブロックに直接入れるサービスか */
	public static function is_manual( string $key ): bool {
		return isset( self::MANUAL_KEYS[ $key ] );
	}

	/**
	 * 店舗マスタを引くときのサービス（API URL とキャッシュのキーに使う）。
	 * 自前のマスタを持つサービスはそのまま、借りるサービスは借りる先。どちらでもなければ null。
	 */
	public static function api_service( string $key ): ?string {
		if ( isset( self::KEYS[ $key ] ) ) {
			return $key;
		}
		return isset( self::SOURCE_KEYS[ $key ] ) ? self::SOURCE_KEYS[ $key ] : null;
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
