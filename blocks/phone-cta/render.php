<?php
/**
 * 電話CTA（店舗別）の描画。リクエスト時の JST で受付時間内/外を判定して出し分ける。
 * 見た目は Figma「みんなの買取」コラム_PC / コラム_SP / 電話査定受付時間外 に合わせる。
 *
 * @var array $attributes
 */
if ( empty( $attributes['isVisible'] ) ) {
	return;
}
// サイトの主サービスと違うブロック（回収の記事に置く買取カードなど）は文言と色が変わる
$host_service = madoguchi_blocks_phone_cta_primary_service();
// サービス未指定のブロックはサイトの主サービス。設定が無ければ従来どおり買取
$service = Madoguchi_Blocks_Phone_Cta_Services::resolve(
	isset( $attributes['service'] ) ? $attributes['service'] : null,
	madoguchi_blocks_phone_cta_default_service()
);
// 本体と、下の別枠（別サービスのカード）で、それぞれ最大 3 枚まで出す
$items   = isset( $attributes['shops'] ) && is_array( $attributes['shops'] ) ? array_slice( $attributes['shops'], 0, 6 ) : array();
if ( empty( $items ) ) {
	return;
}

$repo  = Madoguchi_Blocks_Phone_Cta_Repository::default();
$now   = Madoguchi_Blocks_Phone_Cta_Reception::now_jst();
$texts = Madoguchi_Blocks_Phone_Cta_View::default_texts( $service, $host_service );
$show_pc_modal = ! isset( $attributes['showPcModal'] ) || $attributes['showPcModal']; // PC は tel: が押せないので番号と QR のモーダルを出す

$cards = array();
foreach ( $items as $item ) {
	if ( ! is_array( $item ) ) {
		continue;
	}
	// カードごとにサービスを変えられる（空ならブロックのサービス）。引く先のマスタとボタン文言が変わる
	$card_service = Madoguchi_Blocks_Phone_Cta_Services::resolve( isset( $item['service'] ) ? $item['service'] : null, $service );
	$is_manual    = Madoguchi_Blocks_Phone_Cta_Services::is_manual( $card_service );
	$has_uuid     = ! empty( $item['uuid'] );
	// 引越し業者など提携先の枠は、時間外に WEB のボタンへ差し替えるのを「時間外の扱い」が web のときだけにする
	$off_hours = isset( $item['offHours'] ) ? (string) $item['offHours'] : 'hide';
	if ( $is_manual && ! $has_uuid ) {
		// 店舗マスタから選んでいないカードは、ブロックに入れた値でカードを作る（店舗マスタに載る前に作った記事）
		if ( 'web' !== $off_hours ) {
			$item['webUrl'] = '';
		}
		$shop = Madoguchi_Blocks_Phone_Cta_View::manual_shop( $item );
	} elseif ( ! $has_uuid ) {
		continue;
	} else {
		// 引越しは回収の店舗マスタを借りる（Services::SOURCE_KEYS）。引く先の解決は Repository が行う
		$shop = $repo->find( $card_service, (string) $item['uuid'] );
		if ( null !== $shop && $is_manual && 'web' !== $off_hours ) {
			// マスタに WEB の遷移先があっても、web 指定でなければ使わない（card_state() が WEB に切り替えないように）
			$item['webUrl']           = '';
			$shop['web_fallback_url'] = '';
		}
	}
	if ( null === $shop ) {
		continue; // マスタに無い／非公開の店舗は出さない
	}
	$state = Madoguchi_Blocks_Phone_Cta_View::card_state( $shop, $item, $now, $card_service, $host_service );
	// 提携先の枠で受付時間（手入力は「表示する時間帯」、マスタは曜日別の受付時間）の外の扱い（offHours）:
	//   hide（既定）= カードごと出さない / closed = 受付時間外の見た目 / web = WEB のボタンに差し替え（URL が無ければ出さない）
	if ( null !== $state && $is_manual && ! $state['is_open'] ) {
		$keep = 'closed' === $off_hours || ( 'web' === $off_hours && 'web' === $state['mode'] );
		if ( ! $keep ) {
			continue;
		}
		if ( 'web' === $state['mode'] ) {
			// 提携先の URL は入れたまま使う（card_state() が付ける inflow を外す）。空ならマスタの値
			$web_url = isset( $item['webUrl'] ) ? trim( (string) $item['webUrl'] ) : '';
			$state['fallback_url'] = '' !== $web_url ? $web_url : trim( (string) ( isset( $shop['web_fallback_url'] ) ? $shop['web_fallback_url'] : '' ) );
		}
	}
	if ( null !== $state ) {
		$cards[] = $state;
	}
}
if ( empty( $cards ) ) {
	return;
}

// ブロックのサービスと違うカード（回収の記事に混ぜる買取店など）は、
// 同じ並びに置かずブロックの下に別枠でまとめる。Figma の記事構成に合わせる
$main_cards   = array();
$cross_groups = array();
foreach ( $cards as $c ) {
	$card_service = isset( $c['service'] ) ? $c['service'] : $service;
	if ( $card_service === $service ) {
		if ( count( $main_cards ) < 3 ) {
			$main_cards[] = $c;
		}
		continue;
	}
	if ( ! isset( $cross_groups[ $card_service ] ) ) {
		$cross_groups[ $card_service ] = array(
			'heading' => madoguchi_blocks_phone_cta_kses( madoguchi_blocks_phone_cta_cross_heading( $attributes, $service, $card_service ) ),
			'cards'   => array(),
		);
	}
	if ( count( $cross_groups[ $card_service ]['cards'] ) < 3 ) {
		$cross_groups[ $card_service ]['cards'][] = $c;
	}
}

$heading     = madoguchi_blocks_phone_cta_kses( isset( $attributes['heading'] ) ? $attributes['heading'] : $texts['heading'] );
$description = madoguchi_blocks_phone_cta_kses( isset( $attributes['description'] ) ? $attributes['description'] : $texts['description'] );

// POINT バッジ（空文字は除外。属性が無ければサービス既定）
$points = isset( $attributes['points'] ) && is_array( $attributes['points'] ) ? $attributes['points'] : $texts['points'];
$points = array_values( array_filter( array_map( 'strval', $points ), static function ( $p ) {
	return '' !== trim( $p );
} ) );
$points = array_slice( $points, 0, 3 );

// 記事内で最初のブロックだけ id="phone-cta"（固定フッターの汎用リンク先）
$extra = array(
	'class'          => 'phone-cta phone-cta--cols-' . max( 1, count( $main_cards ) ),
	'data-phone-cta' => '',
	'data-service'   => $service,
	// サイトの主サービス。これと違うサービスのカードはクロスセル用の配色になる
	'data-host-service' => $host_service,
);
if ( madoguchi_blocks_phone_cta_once( 'first-block:' . (int) get_the_ID() ) ) {
	$extra['id'] = 'phone-cta';
}
$wrapper = get_block_wrapper_attributes( $extra );

$has_heading     = '' !== trim( wp_strip_all_tags( $heading ) );
$has_description = '' !== trim( wp_strip_all_tags( $description ) );

// バナー（同梱パターン／カスタム画像。既定はなし）。PC・SP・PC モーダルで画像を出し分ける
$banner       = Madoguchi_Blocks_Phone_Cta_Banners::resolve( $attributes, 'pc' );
$banner_sp    = Madoguchi_Blocks_Phone_Cta_Banners::resolve( $attributes, 'sp' );
$modal_banner = Madoguchi_Blocks_Phone_Cta_Banners::resolve( $attributes, 'modal' );

// 遷移先のキャンペーンLPで同じ店舗を出せるよう、記事で出している店舗をリンクに載せる。
// 記事に電話CTAブロックを複数置く構成（回収のカード群＋クロスセルの買取カード）があるので、
// このブロックのカードだけでなく本文全体から集める。1 つしか置いていなければ結果は同じ。
// 編集画面で utm 付きの URL を入れていても壊さないよう add_query_arg で連結する
$post_shops  = madoguchi_blocks_phone_cta_post_shops( get_the_ID() );
$shops_param = Madoguchi_Blocks_Phone_Cta_View::shops_param(
	! empty( $post_shops ) ? $post_shops : $cards,
	$service
);
if ( '' !== $shops_param ) {
	if ( null !== $banner && '' !== $banner['link'] ) {
		$banner['link'] = add_query_arg( Madoguchi_Blocks_Phone_Cta_View::SHOPS_QUERY_KEY, $shops_param, $banner['link'] );
	}
	if ( null !== $modal_banner && '' !== $modal_banner['link'] ) {
		$modal_banner['link'] = add_query_arg( Madoguchi_Blocks_Phone_Cta_View::SHOPS_QUERY_KEY, $shops_param, $modal_banner['link'] );
	}
}
?>
<section <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( null !== $banner ) : ?>
		<?php
		// SP 用画像があれば <picture> で幅に応じて差し替える（SPA でも JS なしで効く）
		$banner_sp_source = '';
		if ( null !== $banner_sp && $banner_sp['src'] !== $banner['src'] ) {
			$banner_sp_source = sprintf(
				'<source media="(max-width: %1$dpx)" srcset="%2$s"%3$s%4$s>',
				(int) Madoguchi_Blocks_Phone_Cta_Banners::SP_MAX_WIDTH,
				esc_attr( '' !== $banner_sp['srcset'] ? $banner_sp['srcset'] : $banner_sp['src'] ),
				$banner_sp['width'] > 0 ? ' width="' . (int) $banner_sp['width'] . '"' : '',
				$banner_sp['height'] > 0 ? ' height="' . (int) $banner_sp['height'] . '"' : ''
			);
		}
		$banner_img = sprintf(
			'<picture class="phone-cta__banner-picture">%1$s<img class="phone-cta__banner-image" src="%2$s"%3$s alt="%4$s"%5$s%6$s loading="lazy" decoding="async"></picture>',
			$banner_sp_source,
			esc_url( $banner['src'] ),
			'' !== $banner['srcset'] ? ' srcset="' . esc_attr( $banner['srcset'] ) . '"' : '',
			esc_attr( $banner['alt'] ),
			$banner['width'] > 0 ? ' width="' . (int) $banner['width'] . '"' : '',
			$banner['height'] > 0 ? ' height="' . (int) $banner['height'] . '"' : ''
		);
		?>
		<div class="phone-cta__banner">
			<?php if ( '' !== $banner['link'] ) : ?>
				<a class="phone-cta__banner-link" href="<?php echo esc_url( $banner['link'] ); ?>">
					<?php echo $banner_img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
			<?php else : ?>
				<?php echo $banner_img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php endif; ?>
		</div>
	<?php endif; ?>
	<?php if ( $has_heading || $has_description || ! empty( $points ) ) : ?>
		<header class="phone-cta__header">
			<?php if ( $has_heading || $has_description ) : ?>
				<div class="phone-cta__titles">
					<?php if ( $has_description ) : ?>
						<p class="phone-cta__description"><?php echo $description; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
					<?php endif; ?>
					<?php if ( $has_heading ) : ?>
						<?php
						// 見出しタグ（h2）にしない。記事の先頭に置かれると、目次プラグイン（Easy Table of Contents 等）が
						// これを記事の最初の見出しとみなし、目次を CTA の中に入れ、目次の項目にも載せてしまうため。
						// p にしておけば文言に関係なく目次の対象から外れ、目次は CTA の直下（本文の最初の見出しの前）に入る。
						?>
						<p class="phone-cta__heading"><?php echo $heading; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
					<?php endif; ?>
				</div>
			<?php endif; ?>
			<?php if ( ! empty( $points ) ) : ?>
				<ul class="phone-cta__points">
					<?php foreach ( $points as $i => $point ) : ?>
						<li class="phone-cta__point">
							<span class="phone-cta__point-label"><?php echo esc_html( 'POINT' . ( $i + 1 ) ); ?></span>
							<span class="phone-cta__point-text"><?php echo esc_html( $point ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</header>
	<?php endif; ?>
	<?php if ( ! empty( $main_cards ) ) : ?>
		<?php // ステマ規制対応の PR 表記。カード一覧全体にかける（枠は付けない）。編集で消せないよう固定文言 ?>
		<p class="phone-cta__pr"><?php echo esc_html( Madoguchi_Blocks_Phone_Cta_View::PR_LABEL ); ?></p>
		<ul class="phone-cta__list">
			<?php foreach ( $main_cards as $c ) : ?>
				<?php echo madoguchi_blocks_phone_cta_card_html( $c, $show_pc_modal, $modal_banner ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<?php foreach ( $cross_groups as $cross_service => $group ) : ?>
		<div class="phone-cta__cross phone-cta__cross--<?php echo esc_attr( $cross_service ); ?>">
			<?php if ( '' !== $group['heading'] ) : ?>
				<p class="phone-cta__cross-heading"><?php echo $group['heading']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
			<?php endif; ?>
			<p class="phone-cta__pr phone-cta__pr--cols-<?php echo (int) count( $group['cards'] ); ?>"><?php echo esc_html( Madoguchi_Blocks_Phone_Cta_View::PR_LABEL ); ?></p>
			<ul class="phone-cta__list phone-cta__list--cols-<?php echo (int) count( $group['cards'] ); ?>">
				<?php foreach ( $group['cards'] as $c ) : ?>
					<?php echo madoguchi_blocks_phone_cta_card_html( $c, $show_pc_modal, $modal_banner ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endforeach; ?>
</section>
