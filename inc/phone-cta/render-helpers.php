<?php
/**
 * 電話CTA 2 ブロックの render.php が共有する小さなヘルパー。
 */

/**
 * アイコン SVG。phone は cta-button / recommend-card と同じ図形（Figma phone-filled）。
 * icons.js 側にも同じ図形があるので、変更時は両方を同期する（block-design.md）。
 */
function madoguchi_blocks_phone_cta_icon( $key ) {
	// Figma から書き出した図形をそのまま持つ（色は currentColor に追従。白丸は CSS 側で描く）。
	// src/phone-cta/icons.js と同じものを持つので、変更時は必ず両方を同期する。
	$icons = array(
		'phone' => array(
			'viewbox' => '0 0 22.5882 22.5882',
			'path'    => 'M14.6419 13.088L14.2132 13.5142C14.2132 13.5142 13.1943 14.5274 10.4131 11.7619C7.63197 8.99654 8.65087 7.98342 8.65087 7.98342L8.9208 7.71501C9.58584 7.05379 9.64852 5.99221 9.06828 5.21722L7.88152 3.6319C7.16342 2.67269 5.77582 2.54598 4.95276 3.36437L3.47548 4.83325C3.06737 5.23905 2.79388 5.76509 2.82705 6.34863C2.9119 7.84154 3.58735 11.0537 7.35644 14.8013C11.3534 18.7755 15.1037 18.9335 16.6373 18.7905C17.1224 18.7453 17.5442 18.4983 17.8842 18.1602L19.2212 16.8309C20.1237 15.9335 19.8692 14.395 18.7145 13.7674L16.9164 12.7898C16.1582 12.3777 15.2345 12.4987 14.6419 13.088Z',
		),
		// 指でタップ（WEB 査定ボタン用）
		'touch' => array(
			'viewbox' => '0 0 23 23',
			'path'    => 'M4.64376 1.1299H12.6578C12.7569 1.17076 12.888 1.18062 12.9962 1.21737C13.4893 1.38488 13.8919 1.73566 14.1079 2.21193C14.1902 2.39242 14.2418 2.58539 14.2606 2.78287C14.2822 3.01748 14.2722 3.3499 14.2721 3.59331L14.2716 4.95771L14.2719 7.1947C14.272 7.5721 14.2808 7.9884 14.2705 8.3617C14.6257 8.3376 14.7946 8.3534 15.126 8.5007C15.1847 8.1961 15.3832 7.912 15.6399 7.7402C15.9149 7.5585 16.2505 7.4931 16.5734 7.5582C16.7532 7.5956 16.9226 7.6723 17.0693 7.7829C17.205 7.8844 17.3615 8.0516 17.4852 8.1755L18.0773 8.7689L19.1027 9.794C19.6406 10.331 20.0749 10.7432 20.4892 11.3958C20.8477 11.9441 21.0967 12.548 21.2971 13.1694C21.3381 13.3235 21.4478 13.5162 21.4186 13.6765C21.3843 13.8512 21.2033 13.9681 21.0303 13.9202C20.8689 13.8754 20.8191 13.7626 20.7719 13.6159C20.5824 13.0267 20.392 12.4789 20.076 11.9425C19.892 11.6268 19.6784 11.3293 19.4383 11.054C19.2475 10.8343 19.0144 10.6087 18.8078 10.4018L17.9058 9.4994L17.1364 8.7302C16.9944 8.5883 16.8542 8.443 16.7055 8.308C16.5376 8.1557 16.2342 8.1439 16.0386 8.2455C15.7591 8.3908 15.6456 8.7745 15.7996 9.0475C15.9113 9.2453 16.1778 9.3624 16.1095 9.6227C16.0867 9.7134 16.0369 9.7736 15.958 9.8204C15.8868 9.8635 15.8006 9.8743 15.721 9.85C15.6136 9.8174 15.528 9.7218 15.4508 9.6442L15.1516 9.343C14.9432 9.1351 14.785 8.9786 14.4661 8.9927C14.1686 9.0058 13.9257 9.1856 13.8298 9.4686C13.7454 9.7177 13.8092 9.9848 13.9891 10.1747C14.1132 10.308 14.3014 10.449 14.2337 10.6569C14.2069 10.7407 14.1334 10.8234 14.0549 10.8617C13.9857 10.8954 13.9057 10.899 13.8338 10.8717C13.7199 10.829 13.6624 10.7472 13.5802 10.672C13.3109 10.426 13.0946 10.0792 12.6854 10.1084C12.5904 10.1152 12.5202 10.1246 12.4325 10.1613C12.2616 10.2341 12.127 10.372 12.0585 10.5445C11.9813 10.7409 11.9941 10.9495 12.0902 11.1391C12.2056 11.3668 12.5522 11.4924 12.4382 11.7965C12.4078 11.8777 12.3464 11.9434 12.2675 11.9791C12.1376 12.037 12.0161 11.9987 11.9172 11.9047C11.7906 11.7845 11.6686 11.6601 11.5453 11.5365L10.8734 10.8635L8.806 8.7965C8.6284 8.6189 8.2033 8.1546 8.0195 8.0568C7.8432 7.9631 7.6084 7.9518 7.4215 8.0198C7.2481 8.0828 7.1029 8.2213 7.0263 8.3883C6.9452 8.5672 6.9382 8.7709 7.007 8.9549C7.0864 9.1617 7.504 9.5378 7.6792 9.7129L8.6611 10.6939L11.733 13.7659L12.3267 14.3582C12.4751 14.5061 12.6535 14.6621 12.7663 14.8364C12.8235 14.9247 12.8177 15.1267 12.7723 15.2174C12.5284 15.7053 12.0681 15.4226 11.7242 15.2917L10.4748 14.8164C9.9351 14.6105 9.3676 14.2909 8.8073 14.6253C8.6737 14.7051 8.459 14.8547 8.5385 15.0337C8.5905 15.1506 8.887 15.2861 9.0061 15.3519L9.732 15.7538L10.9893 16.4528C11.4965 16.7355 11.9682 17.0031 12.5069 17.225C13.181 17.5084 13.8844 17.7161 14.6043 17.8443L15.7314 18.0374C15.9022 18.0679 16.1135 18.0964 16.2771 18.1443C16.665 18.2577 16.5506 18.8309 16.1118 18.7541C15.7764 18.6954 15.4355 18.639 15.1002 18.5755C14.8403 18.5245 14.5211 18.4925 14.2722 18.4354C14.2744 18.5753 14.2759 18.7263 14.2718 18.8662C14.2631 19.169 14.2894 19.4974 14.2615 19.7968C14.2212 20.2112 14.0414 20.5996 13.7516 20.8984C13.5383 21.1193 13.252 21.2977 12.9551 21.382C12.9008 21.3974 12.7 21.4396 12.6684 21.4593H4.65409C4.59156 21.4306 4.42822 21.4024 4.35342 21.3821C4.26695 21.3585 4.22568 21.3405 4.14121 21.3031C3.68304 21.1021 3.32616 20.7236 3.15235 20.2544C2.99157 19.8304 3.03735 19.1877 3.03736 18.7248L3.03737 16.9206L3.0374 11.4328L3.03745 5.7588L3.03715 3.90873C3.03709 3.59421 3.02675 3.21432 3.04105 2.90534C3.04986 2.66631 3.1048 2.43123 3.20285 2.21306C3.40826 1.75854 3.78844 1.4062 4.25723 1.23588C4.38028 1.19111 4.52564 1.17742 4.64376 1.1299ZM10.5776 3.27521C11.049 3.24771 11.033 2.6467 10.5814 2.6468C10.399 2.64684 10.2149 2.64157 10.0315 2.64157L9.0173 2.64165L7.5287 2.64198C7.2788 2.64201 6.9908 2.63538 6.7438 2.64315C6.6337 2.65042 6.5268 2.66302 6.4533 2.75022C6.3467 2.87675 6.3592 3.09544 6.4917 3.20023C6.5656 3.25878 6.6169 3.2635 6.708 3.27183C6.8632 3.27978 7.0293 3.27648 7.1858 3.27635L8.0455 3.27592C8.885 3.27586 9.7394 3.28421 10.5776 3.27521ZM9.0424 20.1192C9.1668 20.118 9.2593 20.115 9.3542 20.016C9.4146 19.9535 9.4466 19.8688 9.4429 19.7819C9.4343 19.5371 9.2187 19.4868 9.0176 19.4869C8.7731 19.487 8.5287 19.4875 8.2842 19.4887C8.1525 19.4915 8.0435 19.4861 7.9431 19.5914C7.8845 19.653 7.8543 19.7361 7.8597 19.8208C7.8647 19.9067 7.9055 19.9866 7.9722 20.041C8.0144 20.0755 8.0645 20.099 8.1181 20.1092C8.203 20.1261 8.3811 20.1209 8.4743 20.1207L9.0424 20.1192Z',
		),
	);
	$key  = isset( $icons[ $key ] ) ? $key : 'phone';
	$icon = $icons[ $key ];
	return '<span class="phone-cta__icon" aria-hidden="true"><svg viewBox="' . esc_attr( $icon['viewbox'] ) . '" fill="currentColor" focusable="false"><path d="' . esc_attr( $icon['path'] ) . '"/></svg></span>';
}

/**
 * 同じキーでは 1 回だけ true を返す（記事内で最初のブロックだけ id を付ける、フッターは 1 つだけ等）。
 * render.php はブロックごとに include されるため、ファイル内の static 変数ではなく関数の static に持つ。
 *
 * REST の投稿一覧レスポンスでは the_content が 1 リクエスト中に複数の投稿分連続で走るため、
 * 呼び出し側は必ず投稿単位でキーを分ける（例: 'first-block:' . get_the_ID(), 'footer:' . get_the_ID()）。
 * 固定文字列だけをキーにすると 2 件目以降の投稿でフッター／id="phone-cta" が出なくなる。
 */
function madoguchi_blocks_phone_cta_once( $key ) {
	static $done = array();
	if ( isset( $done[ $key ] ) ) {
		return false;
	}
	$done[ $key ] = true;
	return true;
}

/**
 * 1 リクエスト内で通し番号を振る。同じ id の要素を二度出さないために使う。
 *
 * 記事に電話CTAブロックを複数置いた場合や、1 つのブロックで同じ店舗を 2 回選んだ場合、
 * 投稿ID＋店舗UUID だけではモーダルのチェックボックス id が衝突する。CSS の兄弟セレクタで
 * 開く仕組みなので、衝突すると別のカードのモーダルが開いてしまう。
 *
 * @return int 0 から始まる通し番号
 */
function madoguchi_blocks_phone_cta_seq() {
	static $seq = 0;
	return $seq++;
}

/**
 * API から受け取った QR の SVG を安全な要素・属性だけに絞って返す。
 * 自社 API の出力だが、記事 HTML に生で差し込むため許可リストを通す。
 * SVG でない・スクリプトを含む場合は空文字（＝QR を出さない）。
 */
function madoguchi_blocks_phone_cta_qr_svg( $svg ) {
	$svg = trim( (string) $svg );
	if ( '' === $svg || 0 !== strpos( $svg, '<svg' ) ) {
		return '';
	}
	if ( preg_match( '/<script|javascript:|\son[a-z]+\s*=/i', $svg ) ) {
		return '';
	}
	$shape = array(
		'd'               => array(),
		'x'               => array(),
		'y'               => array(),
		'width'           => array(),
		'height'          => array(),
		'fill'            => array(),
		'stroke'          => array(),
		'stroke-width'    => array(),
		'transform'       => array(),
		'shape-rendering' => array(),
	);
	return wp_kses( $svg, array(
		'svg'  => array(
			'xmlns'           => array(),
			'xmlns:xlink'     => array(),
			'version'         => array(),
			'viewbox'         => array(),
			'class'           => array(),
			'role'            => array(),
			'aria-label'      => array(),
			'width'           => array(),
			'height'          => array(),
			'shape-rendering' => array(),
			'fill'            => array(),
		),
		'g'    => $shape,
		'path' => $shape,
		'rect' => $shape,
	) );
}

/**
 * 表示テキスト用の許可リスト（RichText のインライン書式を活かす）。
 */
function madoguchi_blocks_phone_cta_kses( $html ) {
	return wp_kses( (string) $html, array(
		'br'     => array(),
		'strong' => array(),
		'em'     => array(),
		'a'      => array( 'href' => array(), 'target' => array(), 'rel' => array() ),
	) );
}

/**
 * サイトの主サービス。回収のサイトに買取店のカードを載せる（クロスセル）ときの
 * 文言と色を決めるのに使う。設定されていなければ空文字＝従来どおり。
 */
function madoguchi_blocks_phone_cta_primary_service() {
	$value = get_option( 'madoguchi_blocks_primary_service', '' );
	$value = is_string( $value ) ? $value : '';
	return isset( Madoguchi_Blocks_Phone_Cta_Services::KEYS[ $value ] ) ? $value : ''; // 店舗マスタを持つサービスだけ（引越しなど手入力のサービスは主サービスにしない）
}

/**
 * サービス未指定のブロック・カードに使う既定サービス。
 *
 * block.json から service の既定値を外したので、属性にサービスが入っていない
 * ブロックが普通にある。そのときはサイトの主サービスに寄せる（設定が無ければ従来どおり買取）。
 * バナーの解決・店舗の収集・フッターで必ずこれを使う。片方だけ買取に落ちると、
 * 回収のサイトでバナーが出ない・LPに渡す店舗のサービスがずれる、といった形で壊れる。
 */
function madoguchi_blocks_phone_cta_default_service() {
	$primary = madoguchi_blocks_phone_cta_primary_service();
	return '' !== $primary ? $primary : 'kaitori';
}

/**
 * 記事内のすべての電話CTAブロックが出している店舗を、本文に現れる順で集める。
 *
 * キャンペーンLPは「記事で見ていた店舗をそのまま STEP に並べる」ので、バナーの
 * リンクには記事全体の店舗を載せたい。ところがブロックは本文順に 1 つずつ描画され、
 * バナーを持つブロックの時点では後続ブロック（クロスセルの買取店など）がまだ分からない。
 * そこで描画結果ではなく本文の属性を直接読んで組み立てる。
 *
 * 番号は属性の numberId をそのまま載せる。空ならブロックと同じ既定選択ロジックが
 * LP 側でも働くので、記事と同じ番号になる。
 *
 * @param int $post_id 投稿ID
 * @return array<int,array{uuid:string,number_id:string,service:string}> shops_param() に渡せる形
 */
function madoguchi_blocks_phone_cta_post_shops( $post_id ) {
	$post_id = (int) $post_id;
	if ( $post_id <= 0 ) {
		return array();
	}
	static $cache = array();
	if ( isset( $cache[ $post_id ] ) ) {
		return $cache[ $post_id ];
	}

	$content = get_post_field( 'post_content', $post_id );
	$found   = array();
	if ( is_string( $content ) && '' !== $content ) {
		madoguchi_blocks_phone_cta_walk_blocks( parse_blocks( $content ), $found );
	}

	$cache[ $post_id ] = $found;
	return $found;
}

/**
 * parse_blocks() の結果を再帰で辿り、電話CTAブロックの店舗指定を $found に積む。
 * 再利用ブロックやグループの中に入っていても拾えるよう innerBlocks まで見る。
 *
 * @param array $blocks parse_blocks() の結果
 * @param array $found  参照渡しの収集先
 */
function madoguchi_blocks_phone_cta_walk_blocks( array $blocks, array &$found ) {
	foreach ( $blocks as $block ) {
		$name  = isset( $block['blockName'] ) ? $block['blockName'] : '';
		$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();

		if ( 'madoguchi/phone-cta' === $name && ( ! isset( $attrs['isVisible'] ) || $attrs['isVisible'] ) ) {
			// サービス未指定ならサイトの主サービス。render.php の解決と揃える
			$service = Madoguchi_Blocks_Phone_Cta_Services::resolve(
				isset( $attrs['service'] ) ? $attrs['service'] : null,
				madoguchi_blocks_phone_cta_default_service()
			);
			$shops   = isset( $attrs['shops'] ) && is_array( $attrs['shops'] ) ? array_slice( $attrs['shops'], 0, 3 ) : array();
			foreach ( $shops as $item ) {
				if ( ! is_array( $item ) || empty( $item['uuid'] ) ) {
					continue;
				}
				$card_service = Madoguchi_Blocks_Phone_Cta_Services::resolve( isset( $item['service'] ) ? $item['service'] : null, $service );
				if ( Madoguchi_Blocks_Phone_Cta_Services::is_manual( $card_service ) ) {
					continue; // 引越し業者など提携先の枠は LP に渡さない（View::shops_param() と同じ）
				}
				$found[] = array(
					'uuid'      => (string) $item['uuid'],
					'number_id' => isset( $item['numberId'] ) && '' !== $item['numberId'] ? (string) $item['numberId'] : '',
					'service'   => $card_service,
				);
			}
		}

		if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
			madoguchi_blocks_phone_cta_walk_blocks( $block['innerBlocks'], $found );
		}
	}
}

/**
 * 店舗カード 1 枚の HTML。記事内のブロックとキャンペーンLP が同じものを使う。
 *
 * @param array      $card          card_state() の戻り値
 * @param bool       $show_pc_modal PC で番号と QR のモーダルを出すか
 * @param array|null $modal_banner  モーダルの下に出すキャンペーンバナー
 * @return string
 */
function madoguchi_blocks_phone_cta_card_html( array $card, $show_pc_modal = true, $modal_banner = null ) {
	$c             = $card;
	$show_pc_modal = (bool) $show_pc_modal;
	$modal_banner  = is_array( $modal_banner ) ? $modal_banner : null;
	ob_start();
	include MADOGUCHI_BLOCKS_DIR . 'inc/phone-cta/card.php';
	return ob_get_clean();
}

/**
 * `?s=` の値から、カードの表示状態を本文と同じ並びで作る。キャンペーンLP が使う。
 *
 * 記事の電話CTAブロックはバナーのリンクに `?s=<uuid>[:<numberId>][@<service>],...` を付ける。
 * LP はそれを読み、同じ店舗を同じ順で出す。引けなかった店舗（削除済み・非公開・
 * 番号なし）は黙って落とすので、呼び出し側は戻り値の件数で出し分ける。
 *
 * @param string $param           クエリ `s` の値
 * @param string $default_service `@service` が無い要素に使うサービス。空ならサイトの主サービス
 * @param int    $max             最大件数
 * @return array<int,array> card_state() の配列
 */
function madoguchi_blocks_phone_cta_cards_from_param( $param, $default_service = '', $max = 3 ) {
	if ( ! class_exists( 'Madoguchi_Blocks_Phone_Cta_View' ) ) {
		return array();
	}
	$param = is_string( $param ) ? $param : '';
	if ( '' === trim( $param ) ) {
		return array();
	}
	$default = Madoguchi_Blocks_Phone_Cta_Services::resolve(
		$default_service,
		madoguchi_blocks_phone_cta_default_service()
	);

	$picks = Madoguchi_Blocks_Phone_Cta_View::parse_shops_param( $param, $default, (int) $max );
	if ( empty( $picks ) ) {
		return array();
	}

	$repo  = Madoguchi_Blocks_Phone_Cta_Repository::default();
	$now   = Madoguchi_Blocks_Phone_Cta_Reception::now_jst();
	// サイトの主サービス。これと違うサービスのカードはクロスセル用の文言・配色になる
	$host  = madoguchi_blocks_phone_cta_primary_service();
	$cards = array();
	foreach ( $picks as $pick ) {
		$shop = $repo->find( $pick['service'], $pick['uuid'] );
		if ( null === $shop ) {
			continue;
		}
		$item  = '' !== $pick['number_id'] ? array( 'numberId' => $pick['number_id'] ) : array();
		$state = Madoguchi_Blocks_Phone_Cta_View::card_state( $shop, $item, $now, $pick['service'], $host );
		if ( null !== $state ) {
			$cards[] = $state;
		}
	}
	return $cards;
}

/**
 * 別サービスのカードをまとめた枠の見出し。
 *
 * 見出しは枠（サービス）ごとに書き換えられる（属性 crossHeadings: { service: 文言 }）。
 * 以前は 1 つの crossHeading を全部の枠で共有していたので、その値は買取の枠にだけ使う
 * （既存の記事は買取の枠しか持たないため、見た目は変わらない）。どちらも無ければ既定文言。
 *
 * @param array  $attributes   ブロック属性
 * @param string $service      ブロックのサービス
 * @param string $card_service 枠のサービス
 * @return string 表示用の文言（kses 前）
 */
function madoguchi_blocks_phone_cta_cross_heading( array $attributes, $service, $card_service ) {
	$by_service = isset( $attributes['crossHeadings'] ) && is_array( $attributes['crossHeadings'] ) ? $attributes['crossHeadings'] : array();
	if ( isset( $by_service[ $card_service ] ) && is_string( $by_service[ $card_service ] ) && '' !== $by_service[ $card_service ] ) {
		return $by_service[ $card_service ];
	}
	if ( 'kaitori' === $card_service && isset( $attributes['crossHeading'] ) && is_string( $attributes['crossHeading'] ) && '' !== $attributes['crossHeading'] ) {
		return $attributes['crossHeading'];
	}
	return Madoguchi_Blocks_Phone_Cta_View::cross_heading( (string) $service, (string) $card_service );
}
