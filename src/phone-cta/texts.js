/**
 * 電話CTA 2 ブロック（店舗別／固定フッター）のサービス別既定文言。
 * inc/phone-cta/class-view.php の Madoguchi_Blocks_Phone_Cta_View::default_texts() と
 * 必ず一致させる（PHP 側は表示側の既定値、こちらはエディタでのサービス切替時のプリセット）。
 * 文言の出典: Figma「みんなの買取」202607_電話送客プロジェクト。
 */

const POINTS = [ '強引な営業なし', '個人情報必要なし', '相談だけでもOK' ];

// ステマ規制対応の広告表記（記事内カード・追従CTA 共通の固定文言）。
// PHP 側の Madoguchi_Blocks_Phone_Cta_View::PR_LABEL と必ず一致させる
export const PR_LABEL = 'PR';

export const DEFAULT_TEXTS = {
	kaitori: {
		description: '複数の買取店で査定してもらうことが高く売るコツ！',
		heading: '今すぐ電話でかんたん無料査定',
		points: POINTS,
		freeTag: '査定無料',
		balloon: 'その場でかんたん無料査定！',
		footerCatchBadge: '完全無料査定',
		footerCatch: '複数社で比較して1番高く売ろう',
		genericLabel: '電話で査定額を聞く',
		webLabel: 'WEBでカンタン無料査定はこちら',
		webButtonSub: '24時間年中無休で受付中！',
		webButton: 'オンライン無料一括査定',
		webButtonSp: 'オンライン一括査定',
		webButtonBadge: '', // 空なら WEB ボタンの頭はアイコン
		footerHasCatch: true, // 固定フッターにキャッチ行を出すか
		footerHasBalloon: true, // 固定フッターの電話ボタンに吹き出し行を出すか
		shopLabel: '{shop}に電話で査定額を聞く',
	},
	// 回収。Figma「不用品回収の窓口 サイトデザイン」コラム内テーブル・CTAデザイン。
	// 買取と違い POINT バッジと「査定無料」の縦書きタブを持たない
	fuyouhin: {
		description: '「いくらかかる？」「これも回収できる？」',
		heading: '不用品回収のお悩みを相談できる業者をご紹介します！',
		points: [],
		freeTag: '',
		balloon: 'その場でかんたん見積もり！',
		footerCatchBadge: '完全無料',
		footerCatch: '複数社で比較して1番安く済ませよう',
		genericLabel: '電話で相談する',
		webLabel: 'WEBでカンタン無料お見積もりはこちら',
		webButtonSub: '24時間年中無休で受付中！',
		// 固定フッターは Figma「追従CTA」どおり「[無料] WEB一括見積もり」（PC / SP 共通）
		webButton: 'WEB一括見積もり',
		webButtonSp: 'WEB一括見積もり',
		webButtonBadge: '無料',
		footerHasCatch: false, // 回収の追従CTA はキャッチ行・吹き出しを持たない
		footerHasBalloon: false,
		shopLabel: '{shop}に電話で相談する',
		// 回収の記事に載せる買取店（「回収予定の不用品、実は買取できるかも」の導線）
		cross: {
			kaitori: {
				shopLabel: '{shop}に買取できるか相談する',
				webLabel: 'WEB無料査定はこちら',
				// ブロックの下に別枠で出すときの見出し
				crossHeading: '▼ 回収予定の不用品、実は買取できるかもしれません！▼',
			},
			// 回収の記事に載せる引越し業者（Figma「引越し動線の追加」2563-78680）
			hikkoshi: {
				crossHeading: '不用品回収と一緒に、引越しの準備も進めませんか？',
			},
		},
	},
	other: {
		description: '複数の業者に見積もりを取ることが安く済ませるコツ！',
		heading: '今すぐ電話でかんたん無料見積もり',
		points: POINTS,
		freeTag: '見積無料',
		balloon: 'その場でかんたん無料見積もり！',
		footerCatchBadge: '完全無料',
		footerCatch: '複数社で比較して1番安く済ませよう',
		genericLabel: '電話で見積もりを聞く',
		webLabel: 'WEBでカンタン無料見積もりはこちら',
		webButtonSub: '24時間年中無休で受付中！',
		webButton: 'オンライン無料一括見積もり',
		webButtonSp: 'オンライン一括見積もり',
		webButtonBadge: '',
		footerHasCatch: true,
		footerHasBalloon: true,
		shopLabel: '{shop}に電話で見積もりを聞く',
	},
};

// 引越し（提携先の引越し業者。店舗マスタは持たずブロックに直接入れる）。
// ボタンは「［業者名］に／引越しの相談をしてみる」で、吹き出しと縦書きタブは無い
DEFAULT_TEXTS.hikkoshi = {
	...DEFAULT_TEXTS.other,
	balloon: '',
	freeTag: '',
	shopLabel: '{shop}に引越しの相談をしてみる',
	// 表示する時間帯の外で WEB のボタンに差し替えるときの文言（PHP は {業者}の／WEB無料見積もりはこちら）
	webLabel: 'WEB無料見積もりはこちら',
};

/**
 * ボタン文言を「店名＋助詞」と「残り」に分ける（PHP 側 View::label_parts と同じ規則）。
 * 表示側では各片を inline-block にして「おたからやに｜電話で査定額を聞く」で折り返す。
 *
 * @param {string} template '{shop}' を含む文言テンプレート。
 * @param {string} name     店名。
 * @return {[string, string]} [店名側, 残り]。テンプレートに {shop} が無ければ [ '', 全文 ]。
 */
export function splitLabel( template, name ) {
	const pos = template.indexOf( '{shop}' );
	if ( pos < 0 ) {
		return [ '', template ];
	}
	const prefix = template.slice( 0, pos );
	const suffix = template.slice( pos + '{shop}'.length );
	const m = suffix.match( /^([にのへでと])([\s\S]*)$/ );
	if ( m ) {
		return [ prefix + name + m[ 1 ], m[ 2 ] ];
	}
	return [ prefix + name, suffix ];
}

/**
 * サービスキーから既定文言セットを引く。文言セットを持たないサービスは 'other' に落ちる。
 *
 * @param {string} service     サービスキー（'kaitori' | 'fuyouhin' | 'osouji' 等）。
 * @param {string} hostService サイトの主サービス。service と違えばクロスセル用の上書きを当てる。
 * @return {Object} DEFAULT_TEXTS の該当エントリ（cross は除く）。
 */
export function textsFor( service, hostService = '' ) {
	const base = DEFAULT_TEXTS[ service ] || DEFAULT_TEXTS.other;
	const host = DEFAULT_TEXTS[ hostService ];
	const cross =
		hostService && hostService !== service && host && host.cross
			? host.cross[ service ]
			: null;
	const { cross: _omit, ...texts } = { ...base, ...( cross || {} ) };
	return texts;
}

/**
 * 別サービスのカードをブロックの下に別枠で出すときの見出し。
 * PHP 側 View::cross_heading() と必ず一致させる。
 *
 * @param {string} hostService ブロックのサービス。
 * @param {string} cardService カードのサービス。
 * @return {string} 見出し。組み合わせの定義が無ければ空文字。
 */
export function crossHeadingFor( hostService, cardService ) {
	const host = DEFAULT_TEXTS[ hostService ];
	return ( host && host.cross && host.cross[ cardService ]?.crossHeading ) || '';
}
