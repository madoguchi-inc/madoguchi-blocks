/**
 * 電話CTAブロック — 1 店舗分の選択 UI（店舗 → 番号 → 文言上書き）。
 * サイドバー（Task 9）とフッター（Task 10）の両方から使う共通コンポーネント。
 * item: { service, uuid, numberId, leadText, webUrl }（ボタン文言は店名以外サービスごとに固定なので上書き項目は無い）
 * service は空なら「ブロックに従う」。入れるとそのカードだけ別サービスのマスタから店舗を引く。
 * 引越しなど提携先の業者のサービスは、別サービスのマスタ（引越しは回収）から店舗を選ぶ。
 * 選ばない（手入力の）ときは { name, logoUrl, tel, receptionText, isTollFree } をここで直接入れる。
 */

import { __, sprintf } from '@wordpress/i18n';
import {
	Button,
	CheckboxControl,
	Flex,
	FlexItem,
	Notice,
	SelectControl,
	Spinner,
	TextControl,
	TextareaControl,
	ToggleControl,
} from '@wordpress/components';
import { MediaUpload, MediaUploadCheck } from '@wordpress/block-editor';
import {
	useShopList,
	useShopDetail,
	useServices,
	MANUAL_SERVICES,
	isManualService,
} from './use-shops';

// 表示する時間帯の曜日（月曜始まりで並べる。値は日曜 0 始まり。PHP 側 Reception と同じ）
const WEEKDAYS = [
	[ 1, '月' ],
	[ 2, '火' ],
	[ 3, '水' ],
	[ 4, '木' ],
	[ 5, '金' ],
	[ 6, '土' ],
	[ 0, '日' ],
];
const DEFAULT_DISPLAY_HOURS = {
	enabled: false,
	days: [ 0, 1, 2, 3, 4, 5, 6 ],
	start: '09:00',
	end: '20:00',
};

/**
 * 表示する時間帯の入力欄。PHP 側 View::manual_hours() が読む形 { enabled, days, start, end } で持つ。
 *
 * @param {Object}   props
 * @param {Object}   props.item 手入力のカード。
 * @param {Function} props.set  item への部分更新。
 */
function DisplayHoursFields( { item, set } ) {
	const hours = { ...DEFAULT_DISPLAY_HOURS, ...( item.displayHours || {} ) };
	const setHours = ( patch ) =>
		set( { displayHours: { ...hours, ...patch } } );
	const days = Array.isArray( hours.days ) ? hours.days : [];
	const toggleDay = ( wday, on ) =>
		setHours( {
			days: on
				? [ ...new Set( [ ...days, wday ] ) ]
				: days.filter( ( d ) => d !== wday ),
		} );
	return (
		<>
			<ToggleControl
				label={ __( '表示する時間帯を指定する', 'madoguchi-blocks' ) }
				help={ __(
					'オフなら常に表示します。オンにすると、選んだ曜日・時間（日本時間）だけ表示します。',
					'madoguchi-blocks'
				) }
				checked={ !! hours.enabled }
				onChange={ ( enabled ) => setHours( { enabled } ) }
			/>
			{ hours.enabled && (
				<>
					<Flex wrap gap={ 2 } justify="flex-start">
						{ WEEKDAYS.map( ( [ wday, label ] ) => (
							<FlexItem key={ wday }>
								<CheckboxControl
									label={ label }
									checked={ days.includes( wday ) }
									onChange={ ( on ) => toggleDay( wday, on ) }
								/>
							</FlexItem>
						) ) }
					</Flex>
					<Flex>
						<FlexItem isBlock>
							<TextControl
								label={ __( '開始', 'madoguchi-blocks' ) }
								type="time"
								value={ hours.start || '' }
								onChange={ ( start ) => setHours( { start } ) }
							/>
						</FlexItem>
						<FlexItem isBlock>
							<TextControl
								label={ __( '終了', 'madoguchi-blocks' ) }
								type="time"
								value={ hours.end || '' }
								onChange={ ( end ) => setHours( { end } ) }
							/>
						</FlexItem>
					</Flex>
					<p className="description">
						{ __(
							'終了が開始より前なら翌日にまたぎます（例: 19:00〜08:00）。曜日を1つも選ばないときは常に表示します。',
							'madoguchi-blocks'
						) }
					</p>
					<OffHoursFields item={ item } set={ set } />
				</>
			) }
		</>
	);
}

/**
 * 提携先の業者（引越しなど）が受付時間外のときの扱い。PHP 側 render.php が offHours / webUrl を読む。
 *
 * @param {Object}   props
 * @param {Object}   props.item       カード。
 * @param {Function} props.set        item への部分更新。
 * @param {boolean}  props.fromMaster 店舗マスタから選んだカードか（WEB の遷移先が空ならマスタの値を使う）。
 */
function OffHoursFields( { item, set, fromMaster = false } ) {
	return (
		<>
			<SelectControl
				label={ __( '時間外の表示', 'madoguchi-blocks' ) }
				value={ item.offHours || 'hide' }
				options={ [
					{
						label: __( 'カードを出さない', 'madoguchi-blocks' ),
						value: 'hide',
					},
					{
						label: __( 'WEB のボタンに差し替える', 'madoguchi-blocks' ),
						value: 'web',
					},
					{
						label: __(
							'「現在は受付時間外です」と出す（ボタンはグレー）',
							'madoguchi-blocks'
						),
						value: 'closed',
					},
				] }
				onChange={ ( offHours ) => set( { offHours } ) }
				help={ __(
					'枠の業者がすべて時間外で出ないときは、見出しごと枠を出しません。',
					'madoguchi-blocks'
				) }
			/>
			{ item.offHours === 'web' && (
				<TextControl
					label={ __( '差し替え先の URL', 'madoguchi-blocks' ) }
					help={
						fromMaster
							? __(
									'時間外は「［業者名］のWEB無料見積もり」のボタンになり、この URL を新しいタブで開きます。空なら店舗マスタの「時間外の WEB の遷移先」を使い、それも空なら時間外はカードを出しません。',
									'madoguchi-blocks'
							  )
							: __(
									'時間外は「［業者名］のWEB無料見積もり」のボタンになり、この URL を新しいタブで開きます。空なら時間外はカードを出しません。',
									'madoguchi-blocks'
							  )
					}
					type="url"
					placeholder="https://"
					value={ item.webUrl || '' }
					onChange={ ( webUrl ) => set( { webUrl } ) }
				/>
			) }
		</>
	);
}

/**
 * 店舗マスタから選ばない（手入力の）提携先の業者の入力欄。表示側は View::manual_shop() が組み立てる。
 *
 * @param {Object}   props
 * @param {Object}   props.item     shops[] の 1 要素。
 * @param {Function} props.onChange 変更後の item を受け取る。
 */
function ManualShopFields( { item, onChange } ) {
	const set = ( patch ) => onChange( { ...item, ...patch } );
	return (
		<>
			<TextControl
				label={ __( '業者名', 'madoguchi-blocks' ) }
				help={ __(
					'ボタンの「［業者名］に引越しの相談をしてみる」と、ロゴの代替テキストに使います。',
					'madoguchi-blocks'
				) }
				value={ item.name || '' }
				onChange={ ( name ) => set( { name } ) }
			/>
			<MediaUploadCheck>
				<MediaUpload
					onSelect={ ( media ) => set( { logoUrl: media.url } ) }
					allowedTypes={ [ 'image' ] }
					render={ ( { open } ) => (
						<Button variant="secondary" onClick={ open }>
							{ item.logoUrl
								? __( 'ロゴを変更', 'madoguchi-blocks' )
								: __( 'ロゴを選択', 'madoguchi-blocks' ) }
						</Button>
					) }
				/>
				{ item.logoUrl && (
					<Button
						variant="link"
						isDestructive
						onClick={ () => set( { logoUrl: '' } ) }
					>
						{ __( 'ロゴを削除', 'madoguchi-blocks' ) }
					</Button>
				) }
			</MediaUploadCheck>
			<TextControl
				label={ __( '電話番号', 'madoguchi-blocks' ) }
				help={ __(
					'ハイフンありでも可。SP はこの番号に発信し、PC はモーダルにこの番号を出します（QR は出ません）。',
					'madoguchi-blocks'
				) }
				type="tel"
				value={ item.tel || '' }
				onChange={ ( tel ) => set( { tel } ) }
			/>
			<TextControl
				label={ __( '受付時間', 'madoguchi-blocks' ) }
				help={ __(
					'「受付時間：」に続けて出す文言（表示用）。出す時間帯は下の「表示する時間帯」で決めます。',
					'madoguchi-blocks'
				) }
				placeholder="24時間（19時〜翌8時はAI受付）"
				value={ item.receptionText || '' }
				onChange={ ( receptionText ) => set( { receptionText } ) }
			/>
			<ToggleControl
				label={ __( '通話料無料の番号', 'madoguchi-blocks' ) }
				help={ __(
					'オフにすると「通話料はお客様のご負担となります」を出します。',
					'madoguchi-blocks'
				) }
				checked={ item.isTollFree !== false }
				onChange={ ( isTollFree ) => set( { isTollFree } ) }
			/>
			<TextareaControl
				label={ __( '紹介文', 'madoguchi-blocks' ) }
				value={ item.leadText || '' }
				onChange={ ( leadText ) => set( { leadText } ) }
			/>
			<DisplayHoursFields item={ item } set={ set } />
			{ ( ! item.name || ! item.tel ) && (
				<Notice status="warning" isDismissible={ false }>
					{ __(
						'業者名と電話番号の両方を入れるまで、表示側には出ません。',
						'madoguchi-blocks'
					) }
				</Notice>
			) }
		</>
	);
}

export default function ShopPicker( {
	service,
	item,
	index,
	onChange,
	onRemove,
	onMove,
	canMoveUp,
	canMoveDown,
	showLead = true,
	showWebUrl = true,
	showService = true,
} ) {
	// カードが自分でサービスを持っていればそれを使い、空ならブロックのサービスに従う
	const cardService = item.service || service;
	// 提携先の業者（引越しなど）。店舗マスタ（引越しは回収のもの）から選ぶか、選ばずに手入力する
	const isPartner = isManualService( cardService );
	// 店舗を選んでいない提携先のカードは手入力（店舗マスタに載る前に作った記事との互換）
	const isManual = isPartner && ! item.uuid;
	const { services: apiServices } = useServices();
	// 店舗マスタのあるサービスに、提携先のサービス（引越しなど）を足して選べるようにする
	const services = { ...apiServices, ...MANUAL_SERVICES };
	const { shops, loading: listLoading } = useShopList( cardService );
	const {
		shop,
		loading: detailLoading,
		error,
	} = useShopDetail( cardService, item.uuid );

	const serviceOptions = [
		{
			label: sprintf(
				/* translators: %s: ブロックで選択中のサービス名 */
				__( 'ブロックに従う（%s）', 'madoguchi-blocks' ),
				services[ service ] || service
			),
			value: '',
		},
		...Object.entries( services ).map( ( [ value, label ] ) => ( {
			label,
			value,
		} ) ),
	];

	const shopOptions = [
		{
			label: isPartner
				? __( '選ばずに手入力する', 'madoguchi-blocks' )
				: __( '店舗を選択…', 'madoguchi-blocks' ),
			value: '',
		},
		...shops.map( ( s ) => ( { label: s.name, value: s.uuid } ) ),
	];
	const numberOptions = [
		{ label: __( '既定の番号', 'madoguchi-blocks' ), value: '' },
		...( shop?.numbers || [] ).map( ( n ) => ( {
			label: `${ n.label }（${ n.phone_number }）`,
			value: String( n.id ),
		} ) ),
	];

	return (
		<div
			style={ {
				border: '1px solid #ddd',
				borderRadius: 4,
				padding: 8,
				marginBottom: 8,
			} }
		>
			<Flex justify="space-between" align="center">
				<FlexItem>
					<strong>
						{ index !== undefined ? `${ index + 1 }. ` : '' }
						{ ( isManual ? item.name : shop?.name ) ||
							__( '店舗', 'madoguchi-blocks' ) }
					</strong>
				</FlexItem>
				<FlexItem>
					{ onMove && (
						<Button
							size="small"
							icon="arrow-up-alt2"
							label={ __( '上へ', 'madoguchi-blocks' ) }
							disabled={ ! canMoveUp }
							onClick={ () => onMove( -1 ) }
						/>
					) }
					{ onMove && (
						<Button
							size="small"
							icon="arrow-down-alt2"
							label={ __( '下へ', 'madoguchi-blocks' ) }
							disabled={ ! canMoveDown }
							onClick={ () => onMove( 1 ) }
						/>
					) }
					{ onRemove && (
						<Button
							size="small"
							icon="trash"
							isDestructive
							label={ __( '削除', 'madoguchi-blocks' ) }
							onClick={ onRemove }
						/>
					) }
				</FlexItem>
			</Flex>
			{ showService && (
				<SelectControl
					label={ __( 'サービス', 'madoguchi-blocks' ) }
					value={ item.service || '' }
					options={ serviceOptions }
					onChange={ ( next ) =>
						onChange( {
							...item,
							service: next,
							uuid: '',
							numberId: null,
						} )
					}
					help={ __(
						'このカードだけ別のサービスの店舗を出したいときに変えます。変えると店舗の選択はリセットされます。',
						'madoguchi-blocks'
					) }
				/>
			) }
			{ listLoading && <Spinner /> }
			<SelectControl
				label={ __( '店舗', 'madoguchi-blocks' ) }
				value={ item.uuid || '' }
				options={ shopOptions }
				onChange={ ( uuid ) =>
					onChange( { ...item, uuid, numberId: null } )
				}
				help={
					isPartner
						? __(
								'回収の店舗マスタ（estima の電話CTA設定）から選びます。店名・ロゴ・電話番号・受付時間はマスタの値を使います。',
								'madoguchi-blocks'
						  )
						: undefined
				}
			/>
			{ isManual && (
				<ManualShopFields item={ item } onChange={ onChange } />
			) }
			{ item.uuid && error && (
				<Notice status="warning" isDismissible={ false }>
					{ __(
						'この店舗はマスタに存在しないか、非公開です。表示側ではスキップされます。',
						'madoguchi-blocks'
					) }
				</Notice>
			) }
			{ detailLoading && <Spinner /> }
			{ shop && (
				<>
					<SelectControl
						label={ __( '電話番号', 'madoguchi-blocks' ) }
						value={
							item.numberId === null ||
							item.numberId === undefined
								? ''
								: String( item.numberId )
						}
						options={ numberOptions }
						onChange={ ( v ) =>
							onChange( {
								...item,
								numberId: v === '' ? null : v,
							} )
						}
					/>
					{ isPartner && (
						<OffHoursFields
							item={ item }
							set={ ( patch ) => onChange( { ...item, ...patch } ) }
							fromMaster
						/>
					) }
					{ showWebUrl && ! isPartner && (
						<TextControl
							label={ __(
								'WEB査定のリンク（任意）',
								'madoguchi-blocks'
							) }
							help={ __(
								'受付時間外に出す「WEBでカンタン無料査定」の遷移先。空なら店舗マスタの値を使います。',
								'madoguchi-blocks'
							) }
							value={ item.webUrl || '' }
							onChange={ ( webUrl ) =>
								onChange( { ...item, webUrl } )
							}
						/>
					) }
					{ showLead && (
						<TextareaControl
							label={ __( '紹介文の上書き', 'madoguchi-blocks' ) }
							help={ __(
								'空ならマスタの紹介文。',
								'madoguchi-blocks'
							) }
							value={ item.leadText || '' }
							onChange={ ( leadText ) =>
								onChange( { ...item, leadText } )
							}
						/>
					) }
				</>
			) }
		</div>
	);
}
