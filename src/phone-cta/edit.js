/**
 * 電話CTA（店舗別） — エディタ表示
 * 店舗マスタから選んだ 1〜3 店舗の「電話で査定額を聞く」カードをプレビューする。
 * サービス／店舗の選択・番号・文言の上書きはサイドバーで行う。
 * マークアップは blocks/phone-cta/render.php と同じクラス構成にし、style.css を共有する。
 */

import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	RichText,
	InspectorControls,
	MediaUpload,
	MediaUploadCheck,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	ToggleControl,
	TextControl,
	Button,
	Notice,
} from '@wordpress/components';
import { useServices, useShopDetail, isManualService } from './use-shops';
import ShopPicker from './shop-picker';
import PhoneCtaIcon from './icons';
import {
	textsFor,
	splitLabel,
	crossHeadingFor as crossHeadingText,
	PR_LABEL,
} from './texts';

const MAX_SHOPS = 3;
const CUSTOM_BANNER = 'custom';

// 同梱バナーのパターン一覧（madoguchi-blocks.php が localize。未供給なら「なし」だけ）
// 同梱バナーのパターン一覧（madoguchi-blocks.php が localize。サービスごとに別セット）
const BANNER_PATTERNS_BY_SERVICE =
	( typeof window !== 'undefined' &&
		window.madoguchiBlocksData?.phoneCtaBanners ) ||
	{};
// サイトの主サービス（設定 > Madoguchi Blocks）。これと違うサービスのカードは
// クロスセル用の文言になる。例: 回収の記事に出す買取店は「買取できるか相談する」
const PRIMARY_SERVICE =
	( typeof window !== 'undefined' &&
		window.madoguchiBlocksData?.primaryService ) ||
	'';
const BANNER_FALLBACK = [
	{ value: '', label: 'バナーなし', url: '', alt: '' },
];

function bannerPatternsFor( service ) {
	return BANNER_PATTERNS_BY_SERVICE[ service ] || BANNER_FALLBACK;
}

function bannerPatternOf( service, preset ) {
	return bannerPatternsFor( service ).find( ( p ) => p.value === preset );
}

/**
 * カードの実効サービス。カード側が空なら（＝「ブロックに従う」）ブロックのサービスを使う。
 * render.php の Madoguchi_Blocks_Phone_Cta_Services::resolve と同じ決め方にする。
 *
 * @param {Object} item         shops[] の 1 要素。
 * @param {string} blockService ブロックの既定サービス。
 * @return {string} 実際に使うサービスキー。
 */
export function cardServiceOf( item, blockService ) {
	return item && item.service ? item.service : blockService;
}
const MAX_POINTS = 3;

/**
 * 提携先の業者（引越しなど）で店舗マスタから選んでいないカードを、ブロックの値から店舗の形にする。
 * PHP 側 View::manual_shop() と同じ決め方（業者名と電話番号の両方が要る）。
 *
 * @param {Object} item shops[] の 1 要素。
 * @return {Object|null} 店舗。足りなければ null。
 */
function manualShopOf( item ) {
	const name = String( item.name || '' ).trim();
	const tel = String( item.tel || '' ).trim();
	if ( ! name || ! tel ) {
		return null;
	}
	return {
		name,
		logo_url: item.logoUrl || '',
		lead_text: '',
		reception_text: String( item.receptionText || '' ).trim(),
		numbers: [ { id: '', phone_number: tel } ],
	};
}

function CardPreview( { service, item } ) {
	const cardService = cardServiceOf( item, service );
	const texts = textsFor( cardService, PRIMARY_SERVICE );
	// 提携先の業者（引越しなど）で店舗マスタから選んでいないカードは手入力の値で出す
	const isManual = isManualService( cardService ) && ! item.uuid;
	const detail = useShopDetail( isManual ? '' : cardService, item.uuid );
	const manualShop = isManual ? manualShopOf( item ) : null;
	const { shop, loading, error } = isManual
		? { shop: manualShop, loading: false, error: null }
		: detail;
	if ( isManual && ! manualShop ) {
		return (
			<li className="phone-cta__card" data-service={ cardService }>
				<div className="phone-cta__lead">
					<p className="phone-cta__lead-text">
						{ __(
							'サイドバーで業者名と電話番号を入れてください',
							'madoguchi-blocks'
						) }
					</p>
				</div>
			</li>
		);
	}
	if ( ! isManual && ! item.uuid ) {
		return (
			<li className="phone-cta__card" data-service={ cardService }>
				<div className="phone-cta__lead">
					<p className="phone-cta__lead-text">
						{ __( '店舗を選択してください', 'madoguchi-blocks' ) }
					</p>
				</div>
			</li>
		);
	}
	if ( loading ) {
		return (
			<li className="phone-cta__card" data-service={ cardService }>
				<div className="phone-cta__lead">
					<p className="phone-cta__lead-text">
						{ __( '読み込み中…', 'madoguchi-blocks' ) }
					</p>
				</div>
			</li>
		);
	}
	if ( error || ! shop ) {
		return (
			<li className="phone-cta__card is-closed" data-service={ cardService }>
				<p className="phone-cta__notice">
					{ __( 'マスタに存在しません', 'madoguchi-blocks' ) }
				</p>
			</li>
		);
	}
	const number =
		( shop.numbers || [] ).find(
			( n ) => String( n.id ) === String( item.numberId )
		) ||
		( shop.numbers || [] ).find( ( n ) => n.is_default ) ||
		( shop.numbers || [] )[ 0 ];
	// ボタン文言は店名以外サービスごとに固定（PHP 側 View::label_parts と同じ）
	const [ labelShop, labelRest ] = splitLabel( texts.shopLabel, shop.name );
	const lead = item.leadText || shop.lead_text;
	return (
		<li className="phone-cta__card is-open" data-service={ cardService }>
			<div className="phone-cta__intro">
				<div className="phone-cta__logo-box">
					{ shop.logo_url ? (
						<img
							className="phone-cta__logo"
							src={ shop.logo_url }
							alt={ shop.name }
						/>
					) : (
						<p className="phone-cta__name">{ shop.name }</p>
					) }
				</div>
				{ lead && (
					<div className="phone-cta__lead">
						<p className="phone-cta__lead-text">{ lead }</p>
					</div>
				) }
			</div>
			<div className="phone-cta__action">
				<span className="phone-cta__button phone-cta__button--balloon">
					<span className="phone-cta__balloon">
						{ texts.balloon }
					</span>
					<span className="phone-cta__free">{ texts.freeTag }</span>
					<span className="phone-cta__button-body">
						<PhoneCtaIcon iconKey="phone" />
						<span className="phone-cta__button-label">
							{ labelShop && (
								<span className="phone-cta__button-head">
									{ labelShop }
								</span>
							) }
							<span className="phone-cta__button-tail">
								{ labelRest }
							</span>
						</span>
					</span>
					<span className="phone-cta__chevron" aria-hidden="true" />
				</span>
				{ shop.reception_text && (
					<p className="phone-cta__hours">
						<span className="phone-cta__hours-text">
							{ `受付時間：${ shop.reception_text }` }
						</span>
					</p>
				) }
			</div>
		</li>
	);
}

export default function Edit( { attributes, setAttributes } ) {
	const {
		service: savedService,
		heading: savedHeading,
		description: savedDescription,
		points: savedPoints,
		crossHeading,
		crossHeadings,
		shops,
		showPcModal,
		bannerPreset,
		bannerImageUrl,
		bannerImageAlt,
		bannerLinkUrl,
		isVisible,
	} = attributes;
	// block.json に既定値を置かず、未設定ならサービス別の文言に落とす。
	// 既定値を買取で固定すると、回収のサイトに置いたときに「無料査定」で始まってしまう
	const service = savedService || PRIMARY_SERVICE || 'kaitori';
	const texts = textsFor( service, PRIMARY_SERVICE );
	const heading = savedHeading ?? texts.heading;
	const description = savedDescription ?? texts.description;
	const points = savedPoints ?? texts.points;

	const { services, loading: servicesLoading } = useServices();
	const serviceOptions = Object.entries( services ).map(
		( [ value, label ] ) => ( {
			label,
			value,
		} )
	);
	const noServices = ! servicesLoading && serviceOptions.length === 0;
	const pointList = Array.isArray( points ) ? points : [];
	const visiblePoints = pointList
		.filter( ( p ) => String( p || '' ).trim() !== '' )
		.slice( 0, MAX_POINTS );

	const updateShop = ( i, next ) =>
		setAttributes( {
			shops: shops.map( ( s, j ) => ( j === i ? next : s ) ),
		} );
	const removeShop = ( i ) =>
		setAttributes( { shops: shops.filter( ( _, j ) => j !== i ) } );
	const moveShop = ( i, dir ) => {
		const j = i + dir;
		if ( j < 0 || j >= shops.length ) {
			return;
		}
		const next = [ ...shops ];
		[ next[ i ], next[ j ] ] = [ next[ j ], next[ i ] ];
		setAttributes( { shops: next } );
	};
	const addShop = () =>
		setAttributes( {
			shops: [
				...shops,
				{
					service: '',
					uuid: '',
					numberId: null,
					leadText: '',
					webUrl: '',
				},
			],
		} );
	const updatePoint = ( i, value ) => {
		const next = [ ...pointList ];
		while ( next.length < MAX_POINTS ) {
			next.push( '' );
		}
		next[ i ] = value;
		setAttributes( { points: next } );
	};

	// サービス切替時、見出し／説明が「切替前サービスの既定文言のまま」なら新サービスの既定文言に
	// 差し替える。ユーザーが書き換え済みのカスタム文言は上書きしない。
	const changeService = ( next ) => {
		const prevTexts = textsFor( service, PRIMARY_SERVICE );
		const nextTexts = textsFor( next, PRIMARY_SERVICE );
		// サービスを明示しているカードは別マスタなのでそのまま残し、
		// 「ブロックに従う」カードだけ店舗の選択をリセットする（引く先が変わるため）
		const patch = {
			service: next,
			shops: shops.map( ( item ) =>
				item.service ? item : { ...item, uuid: '', numberId: null }
			),
		};
		// 切替後のサービスに無いバナーパターンは「なし」に戻す（カスタム画像はそのまま使える）
		if (
			bannerPreset &&
			bannerPreset !== CUSTOM_BANNER &&
			! bannerPatternOf( next, bannerPreset )
		) {
			patch.bannerPreset = '';
		}
		// 未設定（＝既定文言のまま）か、切替前サービスの既定文言のままなら差し替える
		if ( savedHeading === undefined || savedHeading === prevTexts.heading ) {
			patch.heading = nextTexts.heading;
		}
		if ( savedDescription === undefined || savedDescription === prevTexts.description ) {
			patch.description = nextTexts.description;
		}
		setAttributes( patch );
	};

	// 挿入直後だけ、サイトの主サービスに寄せる。block.json の既定値は買取のままなので
	// （既定値を変えると買取の既存記事の保存内容と食い違う）、回収のサイトで置いたときに
	// 見出しが「無料査定」で始まってしまうのを避ける。
	// 店舗を選び始めたブロックには触らない（編集中の内容を勝手に変えないため）。
	// 表示側と同じ振り分け。ブロックのサービスと違うカードは下の別枠にまとめる
	const mainShops = shops.filter(
		( item ) => cardServiceOf( item, service ) === service
	);
	const crossGroups = shops.reduce( ( acc, item ) => {
		const cardService = cardServiceOf( item, service );
		if ( cardService === service ) {
			return acc;
		}
		if ( ! acc[ cardService ] ) {
			acc[ cardService ] = [];
		}
		acc[ cardService ].push( item );
		return acc;
	}, {} );
	const crossServices = Object.keys( crossGroups );
	// 見出しは枠（サービス）ごとに書き換えられる。PHP 側 madoguchi_blocks_phone_cta_cross_heading() と同じ決め方。
	// 以前の 1 つだけの crossHeading は買取の枠にだけ使う（既存の記事は買取の枠しか持たない）
	const crossHeadingFor = ( cross ) => {
		const own = crossHeadings?.[ cross ];
		if ( typeof own === 'string' && own !== '' ) {
			return own;
		}
		if ( cross === 'kaitori' && crossHeading ) {
			return crossHeading;
		}
		return crossHeadingText( service, cross );
	};
	const setCrossHeading = ( cross, v ) =>
		setAttributes( {
			crossHeadings: { ...( crossHeadings || {} ), [ cross ]: v },
		} );

	// プレビューに出すバナー（カスタムは選択済み画像、パターンは同梱画像）
	const bannerPatterns = bannerPatternsFor( service );
	const bannerPattern = bannerPatternOf( service, bannerPreset );
	const previewBanner =
		bannerPreset === CUSTOM_BANNER
			? bannerImageUrl
				? { url: bannerImageUrl, alt: bannerImageAlt }
				: null
			: bannerPattern?.url
			? {
					url: bannerPattern.url,
					alt: bannerImageAlt || bannerPattern.alt,
			  }
			: null;

	// 表示側（render.php）と同じ data 属性を出す。これが無いとエディタのプレビューだけ
	// 配色がサービスに追従しない（CSS が [data-service] で分岐しているため）
	const blockProps = useBlockProps( {
		className: `phone-cta phone-cta--cols-${ Math.max(
			1,
			Math.min( 3, shops.length )
		) }`,
		'data-service': service,
		'data-host-service': PRIMARY_SERVICE,
	} );

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( '店舗の設定', 'madoguchi-blocks' ) }
					initialOpen
				>
					{ noServices && (
						<Notice status="warning" isDismissible={ false }>
							{ __(
								'設定 > Madoguchi Blocks で電話CTAの API URL を設定してください。',
								'madoguchi-blocks'
							) }
						</Notice>
					) }
					<SelectControl
						label={ __( 'サービス', 'madoguchi-blocks' ) }
						value={ service }
						options={
							serviceOptions.length
								? serviceOptions
								: [ { label: service, value: service } ]
						}
						onChange={ changeService }
						help={ __(
							'サービスを変えると店舗の選択はリセットされます。',
							'madoguchi-blocks'
						) }
					/>
					{ shops.map( ( item, i ) => (
						<ShopPicker
							key={ i }
							service={ service }
							item={ item }
							index={ i }
							onChange={ ( next ) => updateShop( i, next ) }
							onRemove={ () => removeShop( i ) }
							onMove={ ( dir ) => moveShop( i, dir ) }
							canMoveUp={ i > 0 }
							canMoveDown={ i < shops.length - 1 }
						/>
					) ) }
					<Button
						variant="secondary"
						onClick={ addShop }
						disabled={ shops.length >= MAX_SHOPS }
					>
						{ shops.length >= MAX_SHOPS
							? __( '店舗は 3 件まで', 'madoguchi-blocks' )
							: __( '店舗を追加', 'madoguchi-blocks' ) }
					</Button>
				</PanelBody>
				<PanelBody
					title={ __( '先頭のバナー', 'madoguchi-blocks' ) }
					initialOpen={ false }
				>
					<SelectControl
						label={ __( 'バナーのパターン', 'madoguchi-blocks' ) }
						value={ bannerPreset }
						options={ bannerPatterns.map( ( p ) => ( {
							label: p.label,
							value: p.value,
						} ) ) }
						help={ __(
							'画像はサービスごとに用意します（PC・SP・PCモーダルの 3 枚を自動で出し分け）。',
							'madoguchi-blocks'
						) }
						onChange={ ( v ) =>
							setAttributes( { bannerPreset: v } )
						}
					/>
					{ bannerPreset === CUSTOM_BANNER && (
						<MediaUploadCheck>
							<MediaUpload
								onSelect={ ( media ) =>
									setAttributes( {
										bannerImageUrl: media.url,
										bannerImageAlt:
											bannerImageAlt || media.alt || '',
									} )
								}
								allowedTypes={ [ 'image' ] }
								render={ ( { open } ) => (
									<Button
										variant="secondary"
										onClick={ open }
									>
										{ bannerImageUrl
											? __(
													'バナー画像を変更',
													'madoguchi-blocks'
											  )
											: __(
													'バナー画像を選択',
													'madoguchi-blocks'
											  ) }
									</Button>
								) }
							/>
							{ bannerImageUrl && (
								<Button
									variant="link"
									isDestructive
									onClick={ () =>
										setAttributes( { bannerImageUrl: '' } )
									}
								>
									{ __(
										'バナー画像を削除',
										'madoguchi-blocks'
									) }
								</Button>
							) }
						</MediaUploadCheck>
					) }
					{ bannerPreset !== '' && (
						<>
							<TextControl
								label={ __(
									'代替テキスト',
									'madoguchi-blocks'
								) }
								help={ __(
									'空ならパターン既定の文言。',
									'madoguchi-blocks'
								) }
								value={ bannerImageAlt || '' }
								onChange={ ( v ) =>
									setAttributes( { bannerImageAlt: v } )
								}
							/>
							<TextControl
								label={ __(
									'リンク先（任意）',
									'madoguchi-blocks'
								) }
								help={ __(
									'空ならリンクなしの画像として出します。',
									'madoguchi-blocks'
								) }
								value={ bannerLinkUrl || '' }
								onChange={ ( v ) =>
									setAttributes( { bannerLinkUrl: v } )
								}
							/>
						</>
					) }
				</PanelBody>
				<PanelBody
					title={ __( 'POINT バッジ', 'madoguchi-blocks' ) }
					initialOpen={ false }
				>
					{ [ 0, 1, 2 ].map( ( i ) => (
						<TextControl
							key={ i }
							label={ `POINT${ i + 1 }` }
							value={ pointList[ i ] || '' }
							onChange={ ( v ) => updatePoint( i, v ) }
						/>
					) ) }
					<p className="description">
						{ __(
							'空にしたバッジは表示されません。',
							'madoguchi-blocks'
						) }
					</p>
				</PanelBody>
				<PanelBody
					title={ __( '表示', 'madoguchi-blocks' ) }
					initialOpen={ false }
				>
					<ToggleControl
						label={ __(
							'PC で電話番号のモーダルを出す',
							'madoguchi-blocks'
						) }
						help={ __(
							'PC は tel: リンクを押せないため、押下時に電話番号と QR コードのモーダルを開きます。SP はそのまま発信します。',
							'madoguchi-blocks'
						) }
						checked={ showPcModal }
						onChange={ ( v ) =>
							setAttributes( { showPcModal: v } )
						}
					/>
					<ToggleControl
						label={ __( 'このブロックを表示', 'madoguchi-blocks' ) }
						help={ __(
							'オフにするとブロックを残したまま表示側から消えます。',
							'madoguchi-blocks'
						) }
						checked={ isVisible }
						onChange={ ( v ) => setAttributes( { isVisible: v } ) }
					/>
				</PanelBody>
			</InspectorControls>

			<section { ...blockProps }>
				{ previewBanner && (
					<div className="phone-cta__banner">
						<img
							className="phone-cta__banner-image"
							src={ previewBanner.url }
							alt={ previewBanner.alt }
						/>
					</div>
				) }
				<header className="phone-cta__header">
					<div className="phone-cta__titles">
						<RichText
							tagName="p"
							className="phone-cta__description"
							value={ description }
							onChange={ ( v ) =>
								setAttributes( { description: v } )
							}
							placeholder={ __( '小見出し', 'madoguchi-blocks' ) }
						/>
						{ /* フロント（render.php）と同じく p。h2 だと目次プラグインが記事の最初の見出しとみなすため */ }
						<RichText
							tagName="p"
							className="phone-cta__heading"
							value={ heading }
							onChange={ ( v ) =>
								setAttributes( { heading: v } )
							}
							placeholder={ __( '見出し', 'madoguchi-blocks' ) }
						/>
					</div>
					{ visiblePoints.length > 0 && (
						<ul className="phone-cta__points">
							{ visiblePoints.map( ( p, i ) => (
								<li key={ i } className="phone-cta__point">
									<span className="phone-cta__point-label">
										{ `POINT${ i + 1 }` }
									</span>
									<span className="phone-cta__point-text">
										{ p }
									</span>
								</li>
							) ) }
						</ul>
					) }
				</header>
				{ shops.length === 0 ? (
					<p className="phone-cta__note">
						{ __(
							'サイドバーから店舗を追加してください。',
							'madoguchi-blocks'
						) }
					</p>
				) : (
					<>
						{ mainShops.length > 0 && (
							<p className="phone-cta__pr">{ PR_LABEL }</p>
						) }
						{ mainShops.length > 0 && (
							<ul className="phone-cta__list">
								{ mainShops.map( ( item, i ) => (
									<CardPreview
										key={ `main-${ i }` }
										service={ service }
										item={ item }
									/>
								) ) }
							</ul>
						) }
						{ crossServices.map( ( cross ) => (
							<div
								key={ cross }
								className={ `phone-cta__cross phone-cta__cross--${ cross }` }
							>
								<RichText
									tagName="p"
									className="phone-cta__cross-heading"
									value={ crossHeadingFor( cross ) }
									onChange={ ( v ) =>
										setCrossHeading( cross, v )
									}
									placeholder={ __(
										'別サービスのカードの見出し',
										'madoguchi-blocks'
									) }
								/>
								<p
									className={ `phone-cta__pr phone-cta__pr--cols-${ Math.min(
										3,
										crossGroups[ cross ].length
									) }` }
								>
									{ PR_LABEL }
								</p>
								<ul
									className={ `phone-cta__list phone-cta__list--cols-${ Math.min(
										3,
										crossGroups[ cross ].length
									) }` }
								>
									{ crossGroups[ cross ].map( ( item, i ) => (
										<CardPreview
											key={ `${ cross }-${ i }` }
											service={ service }
											item={ item }
										/>
									) ) }
								</ul>
							</div>
						) ) }
					</>
				) }
				<p className="phone-cta__note">
					{ __(
						'※ 表示側では受付時間で電話／WEB査定ボタンが自動で切り替わります（プレビューは受付時間内の見た目）',
						'madoguchi-blocks'
					) }
					{ shops.some(
						( item ) =>
							item.displayHours?.enabled ||
							( isManualService( cardServiceOf( item, service ) ) &&
								item.uuid )
					) &&
						__(
							' / 引越しなど提携先の業者は、時間外だと設定に応じて「出さない／WEB のボタン／受付時間外の見た目」になります',
							'madoguchi-blocks'
						) }
					{ showPcModal &&
						__(
							' / PC では押下時に電話番号と QR のモーダルが開きます',
							'madoguchi-blocks'
						) }
				</p>
				{ ! isVisible && (
					<p className="phone-cta__notice">
						{ __(
							'このブロックは非表示に設定されています',
							'madoguchi-blocks'
						) }
					</p>
				) }
			</section>
		</>
	);
}
