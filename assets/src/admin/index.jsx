import './index.css';
import apiFetch from '@wordpress/api-fetch';
import * as element from '@wordpress/element';

( function ( element, apiFetch ) {
	'use strict';

	var h = element.createElement;
	var useEffect = element.useEffect;
	var useRef = element.useRef;
	var useState = element.useState;
	var config = window.loginPlusAdmin || {};
	var tabs = [ [ 'general', 'عمومی' ], [ 'fields', 'ورود و ثبت‌نام' ], [ 'provider', 'درگاه پیامک' ], [ 'design', 'ظاهر و برند' ], [ 'bale', 'بله' ], [ 'welcome', 'پیامک خوش‌آمدگویی' ], [ 'protected', 'صفحات محافظت‌شده' ], [ 'redirects', 'تغییر مسیرها' ], [ 'security', 'امنیت' ] ];
	var fonts = [ [ 'vazirmatn', 'وزیرمتن' ], [ 'estedad', 'استعداد' ], [ 'shabnam', 'شبنم' ], [ 'tanha', 'تنها' ] ];
	var colorLabels = { page_background: 'پس‌زمینه صفحه', card_background: 'پس‌زمینه کارت', primary: 'رنگ اصلی', primary_hover: 'رنگ Hover دکمه', primary_disabled: 'رنگ دکمه غیرفعال', button_text: 'متن روی دکمه', text: 'متن اصلی', muted_text: 'متن فرعی', placeholder: 'Placeholder', border: 'خطوط و حاشیه‌ها', field_background: 'پس‌زمینه فیلد' };
	var textLabels = { title: 'عنوان اصلی', subtitle: 'توضیح زیر عنوان', phone_label: 'عنوان فیلد شماره', phone_placeholder: 'Placeholder شماره', continue_button: 'متن دکمه ادامه', terms_prefix: 'متن قبل از لینک قوانین', terms_link: 'متن لینک قوانین', terms_suffix: 'متن بعد از لینک قوانین', otp_title: 'عنوان کد تأیید', otp_description: 'توضیح کد تأیید (از {phone} برای شماره استفاده کنید)', verify_button: 'متن دکمه تأیید و ادامه', resend_button: 'متن ارسال مجدد', method_title: 'عنوان انتخاب روش ورود', otp_method: 'دکمه ورود پیامکی', password_method: 'دکمه ورود با رمز', password_label: 'عنوان فیلد رمز', password_placeholder: 'Placeholder رمز', password_submit: 'دکمه ورود با رمز', change_phone: 'متن تغییر شماره', registration_title: 'عنوان تکمیل ثبت‌نام', registration_submit: 'دکمه ساخت حساب', registration_password_label: 'عنوان رمز عبور ثبت‌نام', registration_password_placeholder: 'Placeholder رمز عبور ثبت‌نام' };
	var faDigits = '۰۱۲۳۴۵۶۷۸۹';
	var arDigits = '٠١٢٣٤٥٦٧٨٩';

	function normalizeDigits( value ) {
		return value.replace( /[۰-۹]/g, function ( digit ) { return String( faDigits.indexOf( digit ) ); } ).replace( /[٠-٩]/g, function ( digit ) { return String( arDigits.indexOf( digit ) ); } ).replace( /\D/g, '' );
	}

	function TabIcon( props ) {
		var common = { width: 19, height: 19, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 1.8, strokeLinecap: 'round', strokeLinejoin: 'round', 'aria-hidden': 'true' };
		if ( props.name === 'general' ) { return h( 'svg', common, h( 'path', { d: 'M4 7h10M18 7h2M4 17h2M10 17h10' } ), h( 'circle', { cx: 16, cy: 7, r: 2 } ), h( 'circle', { cx: 8, cy: 17, r: 2 } ) ); }
		if ( props.name === 'fields' ) { return h( 'svg', common, h( 'circle', { cx: 9, cy: 8, r: 3 } ), h( 'path', { d: 'M3.5 19c.6-3.1 2.4-5 5.5-5s4.9 1.9 5.5 5M16 8h5M18.5 5.5v5' } ) ); }
		if ( props.name === 'provider' ) { return h( 'svg', common, h( 'path', { d: 'M4 5h16v11H8l-4 3V5Z' } ), h( 'path', { d: 'M8 9h8M8 12h5' } ) ); }
		if ( props.name === 'bale' ) { return h( 'svg', common, h( 'path', { d: 'M5 5.5h14v10H9l-4 3v-13Z' } ), h( 'path', { d: 'm9 10 2 2 4-4' } ) ); }
		if ( props.name === 'welcome' ) { return h( 'svg', common, h( 'path', { d: 'M4 6h16v12H4z' } ), h( 'path', { d: 'm4 8 8 5 8-5M17 3v4M15 5h4' } ) ); }
		if ( props.name === 'design' ) { return h( 'svg', common, h( 'path', { d: 'M12 3a9 9 0 1 0 0 18h1.2a1.8 1.8 0 0 0 0-3.6h-.7a1.7 1.7 0 0 1 0-3.4H15a6 6 0 0 0 0-12h-3Z' } ), h( 'circle', { cx: 7.5, cy: 10, r: .8 } ), h( 'circle', { cx: 10, cy: 6.5, r: .8 } ), h( 'circle', { cx: 15, cy: 7, r: .8 } ) ); }
		if ( props.name === 'protected' ) { return h( 'svg', common, h( 'path', { d: 'M6 3h8l4 4v14H6V3Z' } ), h( 'path', { d: 'M14 3v5h5M9 14v-1a3 3 0 0 1 6 0v1M9 14h6v4H9z' } ) ); }
		if ( props.name === 'redirects' ) { return h( 'svg', common, h( 'path', { d: 'M5 7h13M15 4l3 3-3 3M19 17H6M9 14l-3 3 3 3' } ) ); }
		return h( 'svg', common, h( 'path', { d: 'M12 3 20 6v5c0 5-3.4 8.5-8 10-4.6-1.5-8-5-8-10V6l8-3Z' } ), h( 'path', { d: 'm9 12 2 2 4-5' } ) );
	}

	apiFetch.use( apiFetch.createNonceMiddleware( config.nonce ) );

	function CustomSelect( props ) {
		var openState = useState( false );
		var open = openState[ 0 ];
		var setOpen = openState[ 1 ];
		var rootRef = useRef( null );
		var selected = props.options.filter( function ( option ) { return String( option.value ) === String( props.value ); } )[ 0 ];

		useEffect( function () {
			if ( ! open ) { return undefined; }
			function closeOnOutsideClick( event ) {
				if ( rootRef.current && ! rootRef.current.contains( event.target ) ) { setOpen( false ); }
			}
			document.addEventListener( 'pointerdown', closeOnOutsideClick );
			return function () { document.removeEventListener( 'pointerdown', closeOnOutsideClick ); };
		}, [ open ] );

		return h( 'div', { className: 'loginplus-select', ref: rootRef },
			h( 'button', { type: 'button', className: 'loginplus-select__trigger', 'aria-haspopup': 'listbox', 'aria-expanded': open, onClick: function () { setOpen( ! open ); }, onKeyDown: function ( event ) { if ( event.key === 'Escape' ) { setOpen( false ); } } },
				h( 'span', null, selected ? selected.label : props.placeholder ),
				h( 'svg', { width: 18, height: 18, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 2, strokeLinecap: 'round', strokeLinejoin: 'round', 'aria-hidden': 'true' }, h( 'path', { d: 'm6 9 6 6 6-6' } ) )
			),
			open ? h( 'div', { className: 'loginplus-select__menu', role: 'listbox' },
				props.options.map( function ( option ) {
					var active = String( option.value ) === String( props.value );
					return h( 'button', { key: option.value, type: 'button', role: 'option', 'aria-selected': active, className: active ? 'is-selected' : '', onClick: function () { props.onChange( option.value ); setOpen( false ); } }, h( 'span', null, option.label ), active ? h( 'span', { 'aria-hidden': 'true' }, '✓' ) : null );
				} )
			) : null
		);
	}

	function PageSelect( props ) {
		var options = [ { value: 0, label: '— انتخاب صفحه —' } ].concat( props.pages.map( function ( page ) { return { value: page.id, label: page.title }; } ) );
		return h( 'div', { className: 'loginplus-admin__field' },
			h( 'span', { className: 'loginplus-admin__field-label' }, props.label ),
			h( CustomSelect, { value: Number( props.value || 0 ), options: options, placeholder: '— انتخاب صفحه —', onChange: props.onChange } ),
			h( 'small', { className: 'loginplus-admin__help' }, props.help )
		);
	}

	function SearchableSelect( props ) {
		var openState = useState( false );
		var open = openState[ 0 ];
		var setOpen = openState[ 1 ];
		var rootRef = useRef( null );
		var selected = props.options.filter( function ( option ) { return String( option.value ) === String( props.value ); } )[ 0 ];

		useEffect( function () {
			if ( ! open ) { return undefined; }
			function closeOnOutsideClick( event ) { if ( rootRef.current && ! rootRef.current.contains( event.target ) ) { setOpen( false ); } }
			document.addEventListener( 'pointerdown', closeOnOutsideClick );
			return function () { document.removeEventListener( 'pointerdown', closeOnOutsideClick ); };
		}, [ open ] );

		return h( 'div', { className: 'loginplus-select loginplus-search-select', ref: rootRef },
			h( 'div', { className: 'loginplus-search-select__control' }, h( 'input', { type: 'search', disabled: props.disabled, value: open ? props.search : ( selected ? selected.label : props.search ), placeholder: props.placeholder, 'aria-expanded': open, 'aria-haspopup': 'listbox', onFocus: function ( event ) { setOpen( true ); event.target.select(); }, onChange: function ( event ) { props.onSearch( event.target.value ); setOpen( true ); }, onKeyDown: function ( event ) { if ( event.key === 'Escape' ) { setOpen( false ); event.currentTarget.blur(); } } } ), h( 'svg', { width: 18, height: 18, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 2, strokeLinecap: 'round', strokeLinejoin: 'round', 'aria-hidden': 'true' }, h( 'circle', { cx: 11, cy: 11, r: 7 } ), h( 'path', { d: 'm20 20-3.5-3.5' } ) ) ),
			open ? h( 'div', { className: 'loginplus-select__menu', role: 'listbox' }, props.loading ? h( 'p', { className: 'loginplus-search-select__empty' }, 'در حال جست‌وجو…' ) : props.options.length ? props.options.map( function ( option ) { var active = String( option.value ) === String( props.value ); return h( 'button', { key: option.value, type: 'button', role: 'option', 'aria-selected': active, className: active ? 'is-selected' : '', onClick: function () { props.onChange( option.value ); props.onSearch( '' ); setOpen( false ); } }, option.label ); } ) : h( 'p', { className: 'loginplus-search-select__empty' }, props.disabled ? 'ابتدا نوع محتوا را انتخاب کنید.' : 'موردی پیدا نشد.' ) ) : null
		);
	}

	function GeneralSettings( props ) {
		return h( 'section', { className: 'loginplus-settings-block' },
			h( 'div', { className: 'loginplus-section-heading' }, h( 'h3', null, 'صفحات افزونه' ), h( 'p', null, 'صفحات مورد استفاده فرم ورود و لینک قوانین را مشخص کنید.' ) ),
			h( 'div', { className: 'loginplus-form-grid' },
				h( PageSelect, { label: 'صفحه حساب کاربری', value: props.values.account_page_id, pages: props.pages, onChange: function ( value ) { props.change( 'account_page_id', value ); }, help: 'برای مهمان، قالب مستقل لاگین پلاس جایگزین کامل این صفحه می‌شود.' } ),
				h( PageSelect, { label: 'صفحه قوانین', value: props.values.terms_page_id, pages: props.pages, onChange: function ( value ) { props.change( 'terms_page_id', value ); }, help: 'لینک قوانین داخل فرم به این صفحه متصل می‌شود.' } )
			),
			h( 'div', { className: 'loginplus-settings-divider' } ),
			h( 'div', { className: 'loginplus-section-heading' }, h( 'h3', null, 'سازگاری و ساخت حساب' ), h( 'p', null, 'رفتار افزونه برای کاربران قدیمی و نام کاربری حساب‌های جدید را تعیین کنید.' ) ),
			h( 'label', { className: 'loginplus-toggle-row' }, h( 'span', null, h( 'strong', null, 'هماهنگ‌سازی با افزونه Digits' ), h( 'small', null, 'کاربران قبلی Digits با همان حساب وارد می‌شوند و حساب جدید ساخته نمی‌شود.' ) ), h( 'input', { type: 'checkbox', checked: !! props.values.digits_compat, onChange: function ( event ) { props.change( 'digits_compat', event.target.checked ); } } ), h( 'span', { className: 'loginplus-toggle', 'aria-hidden': 'true' } ) ),
			h( 'div', { className: 'loginplus-form-grid' },
				h( 'div', { className: 'loginplus-admin__field' }, h( 'span', { className: 'loginplus-admin__field-label' }, 'ساخت نام کاربری کاربران جدید' ), h( CustomSelect, { value: props.values.username_format || 'mobile_local', placeholder: 'انتخاب روش', options: [ { value: 'mobile_local', label: 'شماره موبایل همراه با 0 اول' }, { value: 'mobile_98', label: 'شماره موبایل با فرمت 98' }, { value: 'random', label: '۸ کاراکتر تصادفی از حروف و اعداد' } ], onChange: function ( value ) { props.change( 'username_format', value ); } } ) ),
				h( 'div', { className: 'loginplus-admin__field' }, h( 'span', { className: 'loginplus-admin__field-label' }, 'نقش کاربران جدید' ), h( CustomSelect, { value: props.values.registration_role || '', placeholder: 'انتخاب نقش کاربری', options: props.roles || [], onChange: function ( value ) { props.change( 'registration_role', value ); } } ), h( 'small', { className: 'loginplus-admin__help' }, 'این نقش پس از ثبت‌نام به حساب جدید اختصاص داده می‌شود. نقش‌های مدیریتی حساس برای امنیت قابل انتخاب نیستند.' ) )
			)
		);
	}

	function ToggleField( props ) {
		return h( 'div', { className: 'loginplus-field-row' }, h( 'div', null, h( 'strong', null, props.label ), props.help ? h( 'small', null, props.help ) : null ), h( 'label', { className: 'loginplus-mini-check' }, h( 'input', { type: 'checkbox', checked: !! props.value.enabled, onChange: function ( event ) { props.change( { enabled: event.target.checked, required: event.target.checked && !! props.value.required } ); } } ), h( 'span', null, 'فعال' ) ), h( 'label', { className: 'loginplus-mini-check' }, h( 'input', { type: 'checkbox', checked: !! props.value.required, disabled: ! props.value.enabled, onChange: function ( event ) { props.change( { enabled: !! props.value.enabled, required: event.target.checked } ); } } ), h( 'span', null, 'اجباری' ) ) );
	}

	function FieldsSettings( props ) {
		var registration = props.values.registration_fields || {};
		var custom = props.values.custom_fields || [];
		function updateRegistration( key, value ) { var next = Object.assign( {}, registration ); next[ key ] = value; props.change( Object.assign( {}, props.values, { registration_fields: next } ) ); }
		function updateCustom( index, key, value ) { var next = custom.slice(); next[ index ] = Object.assign( {}, next[ index ] ); next[ index ][ key ] = value; props.change( Object.assign( {}, props.values, { custom_fields: next } ) ); }
		function addCustom() { props.change( Object.assign( {}, props.values, { custom_fields: custom.concat( [ { id: 'field_' + Date.now(), label: '', key: '', placeholder: '', enabled: true, required: false } ] ) } ) ); }
		function removeCustom( index ) { props.change( Object.assign( {}, props.values, { custom_fields: custom.filter( function ( item, itemIndex ) { return itemIndex !== index; } ) } ) ); }
		return h( 'div', null,
			h( 'section', { className: 'loginplus-settings-block' }, h( 'div', { className: 'loginplus-section-heading' }, h( 'h3', null, 'روش ورود کاربران' ), h( 'p', null, 'روش ورود کاربران موجود را انتخاب کنید.' ) ), h( 'div', { className: 'loginplus-login-modes' }, [ [ 'otp', 'ورود با کد پیامکی', 'ارسال مستقیم کد تأیید' ], [ 'password', 'ورود با رمز', 'دریافت رمز پس از شماره موبایل' ], [ 'mixed', 'ورود ترکیبی', 'انتخاب کد پیامکی یا رمز توسط کاربر' ] ].map( function ( mode ) { var selected = ( props.values.login_mode || 'otp' ) === mode[ 0 ]; return h( 'button', { key: mode[ 0 ], type: 'button', className: selected ? 'is-selected' : '', 'aria-pressed': selected, onClick: function () { props.change( Object.assign( {}, props.values, { login_mode: mode[ 0 ] } ) ); } }, h( 'strong', null, mode[ 1 ] ), h( 'small', null, mode[ 2 ] ) ); } ) ),
				h( 'label', { className: 'loginplus-toggle-row loginplus-persistent-login' }, h( 'span', null, h( 'strong', null, 'ماندگاری ورود کاربران' ), h( 'small', null, 'کاربر تا یک سال در این مرورگر وارد می‌ماند؛ مگر اینکه خارج شود، کوکی‌ها را پاک کند، رمز را تغییر دهد یا نشست او باطل شود.' ) ), h( 'input', { type: 'checkbox', checked: !! props.values.persistent_login, onChange: function ( event ) { props.change( Object.assign( {}, props.values, { persistent_login: event.target.checked } ) ); } } ), h( 'span', { className: 'loginplus-toggle', 'aria-hidden': 'true' } ) ) ),
			h( 'section', { className: 'loginplus-settings-block' }, h( 'div', { className: 'loginplus-section-heading' }, h( 'h3', null, 'فیلدهای ثبت‌نام' ), h( 'p', null, 'اطلاعاتی که از کاربر جدید دریافت می‌شود را مشخص کنید.' ) ),
				h( ToggleField, { label: 'نام', value: registration.first_name || {}, change: function ( value ) { updateRegistration( 'first_name', value ); } } ),
				h( ToggleField, { label: 'نام خانوادگی', value: registration.last_name || {}, change: function ( value ) { updateRegistration( 'last_name', value ); } } ),
				h( ToggleField, { label: 'ایمیل', value: registration.email || {}, change: function ( value ) { updateRegistration( 'email', value ); } } ),
				h( ToggleField, { label: 'کد ملی', help: 'در user meta با کلید loginplus_national_id ذخیره می‌شود.', value: registration.national_id || {}, change: function ( value ) { updateRegistration( 'national_id', value ); } } ),
				h( ToggleField, { label: 'رمز عبور', help: 'رمز حداقل ۸ کاراکتر است و فقط به‌صورت هش استاندارد وردپرس ذخیره می‌شود.', value: registration.password || {}, change: function ( value ) { updateRegistration( 'password', value ); } } )
			),
			h( 'section', { className: 'loginplus-settings-block' }, h( 'div', { className: 'loginplus-section-heading loginplus-section-heading--action' }, h( 'div', null, h( 'h3', null, 'فیلدهای سفارشی' ), h( 'p', null, 'حداکثر ۲۰ فیلد با Meta Key اختصاصی لاگین پلاس.' ) ), h( 'button', { type: 'button', className: 'loginplus-button loginplus-button--secondary', onClick: addCustom, disabled: custom.length >= 20 }, 'افزودن فیلد' ) ),
				custom.length ? custom.map( function ( field, index ) { return h( 'div', { className: 'loginplus-repeater', key: field.id || index }, h( 'div', { className: 'loginplus-repeater__head' }, h( 'strong', null, field.label || 'فیلد جدید' ), h( 'button', { type: 'button', onClick: function () { removeCustom( index ); } }, 'حذف' ) ), h( 'div', { className: 'loginplus-form-grid' }, h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'نام فارسی / لیبل' ), h( 'input', { type: 'text', value: field.label || '', onChange: function ( event ) { updateCustom( index, 'label', event.target.value ); } } ) ), h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'نام انگلیسی' ), h( 'input', { type: 'text', dir: 'ltr', value: field.key || '', placeholder: 'company_name', onChange: function ( event ) { updateCustom( index, 'key', event.target.value.toLowerCase().replace( /[^a-z0-9_]/g, '' ) ); } } ) ), h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'Placeholder' ), h( 'input', { type: 'text', value: field.placeholder || '', onChange: function ( event ) { updateCustom( index, 'placeholder', event.target.value ); } } ) ) ), h( 'div', { className: 'loginplus-repeater__checks' }, h( 'label', { className: 'loginplus-mini-check' }, h( 'input', { type: 'checkbox', checked: !! field.enabled, onChange: function ( event ) { updateCustom( index, 'enabled', event.target.checked ); } } ), h( 'span', null, 'فعال' ) ), h( 'label', { className: 'loginplus-mini-check' }, h( 'input', { type: 'checkbox', checked: !! field.required, disabled: ! field.enabled, onChange: function ( event ) { updateCustom( index, 'required', event.target.checked ); } } ), h( 'span', null, 'اجباری' ) ), h( 'code', null, 'loginplus_' + ( field.key || 'meta_key' ) ) ) ); } ) : h( 'p', { className: 'loginplus-admin__placeholder' }, 'هنوز فیلد سفارشی اضافه نشده است.' )
			)
		);
	}

	function ThemeCards( props ) {
		return h( 'div', { className: 'loginplus-theme-grid' }, [ 1, 2, 3 ].map( function ( number ) {
			var available = number <= 3;
			var selected = Number( props.value || 1 ) === number;
			var preview = ( config.themePreviews || [] )[ number - 1 ] || '';
			return h( 'button', { key: number, type: 'button', disabled: ! available, onClick: function () { if ( available ) { props.onChange( number ); } }, className: 'loginplus-theme-card ' + ( selected ? 'is-active' : ( available ? '' : 'is-disabled' ) ), 'aria-pressed': selected },
				h( 'span', { className: 'loginplus-theme-card__preview' }, preview ? h( 'img', { src: preview, alt: 'پیش‌نمایش تم شماره ' + number, loading: 'lazy' } ) : null ),
				h( 'strong', null, 'تم شماره ' + number ), h( 'small', null, selected ? 'انتخاب‌شده' : ( available ? 'انتخاب تم' : 'به‌زودی' ) )
			);
		} ) );
	}

	function DesignSettings( props ) {
		var activeTheme = Number( props.values.active_theme || 1 );
		var themeKey = 'theme_' + activeTheme;
		var theme = props.values[ themeKey ] || {};
		var colors = theme.colors || {};
		var texts = theme.texts || {};
		var themeColorLabels = activeTheme === 2 ? Object.assign( {}, colorLabels, { page_background: 'پس‌زمینه ستون تصویر', card_background: 'پس‌زمینه ستون فرم', back_text: 'رنگ دکمه بازگشت' } ) : colorLabels;
		var themeTextLabels = activeTheme === 2 ? Object.assign( {}, textLabels, { back_label: 'متن دکمه بازگشت' } ) : textLabels;
		if ( activeTheme === 3 ) {
			themeColorLabels = Object.assign( {}, colorLabels, { card_background: 'پس‌زمینه ستون فرم', back_text: 'رنگ دکمه بازگشت', panel_start: 'ابتدای گرادیان پنل', panel_end: 'انتهای گرادیان پنل', panel_text: 'متن اصلی پنل', panel_muted: 'متن فرعی پنل', panel_accent: 'رنگ تأکیدی پنل' } );
			themeTextLabels = Object.assign( {}, textLabels, { back_label: 'متن دکمه بازگشت', visual_badge: 'نشان بالای پنل', visual_title: 'عنوان پنل گرافیکی', visual_subtitle: 'توضیح پنل گرافیکی', visual_footer: 'متن پایین پنل' } );
		}

		function updateTheme( key, value ) {
			var patch = {};
			patch[ key ] = value;
			var next = Object.assign( {}, props.values ); next[ themeKey ] = Object.assign( {}, theme, patch ); props.change( next );
		}

		function updateGroup( group, key, value ) {
			var nextGroup = Object.assign( {}, theme[ group ] || {} );
			nextGroup[ key ] = value;
			updateTheme( group, nextGroup );
		}

		function updateLogo( attachment ) {
			var nextTheme = Object.assign( {}, theme, { logo_id: attachment ? Number( attachment.id ) : 0, logo_url: attachment ? attachment.url || '' : '', logo_alt: attachment ? attachment.alt || attachment.title || '' : '' } );
			var next = Object.assign( {}, props.values ); next[ themeKey ] = nextTheme; props.change( next );
		}

		function chooseLogo() {
			if ( ! window.wp || ! window.wp.media ) { return; }
			var frame = window.wp.media( { title: 'انتخاب لوگو', button: { text: 'استفاده از این تصویر' }, library: { type: 'image' }, multiple: false } );
			frame.on( 'select', function () { updateLogo( frame.state().get( 'selection' ).first().toJSON() ); } );
			frame.open();
		}

		function updateBackground( attachment ) {
			var nextTheme = Object.assign( {}, theme, { background_id: attachment ? Number( attachment.id ) : 0, background_url: attachment ? attachment.url || '' : '', background_alt: attachment ? attachment.alt || attachment.title || '' : '' } );
			var next = Object.assign( {}, props.values ); next[ themeKey ] = nextTheme; props.change( next );
		}

		function chooseBackground() {
			if ( ! window.wp || ! window.wp.media ) { return; }
			var frame = window.wp.media( { title: 'انتخاب تصویر تم دوم', button: { text: 'استفاده از این تصویر' }, library: { type: 'image' }, multiple: false } );
			frame.on( 'select', function () { updateBackground( frame.state().get( 'selection' ).first().toJSON() ); } );
			frame.open();
		}

		return h( 'div', null,
			h( 'section', { className: 'loginplus-settings-block' }, h( 'div', { className: 'loginplus-section-heading' }, h( 'h3', null, 'انتخاب تم' ), h( 'p', null, 'تم فعال فرم ورود و عضویت را انتخاب کنید.' ) ), h( ThemeCards, { value: activeTheme, onChange: function ( number ) { props.change( Object.assign( {}, props.values, { active_theme: number } ) ); } } ) ),
			h( 'section', { className: 'loginplus-settings-block' },
				h( 'div', { className: 'loginplus-section-heading' }, h( 'h3', null, 'لوگو و فونت' ), h( 'p', null, 'هویت بصری تم شماره ' + activeTheme + ' را تنظیم کنید.' ) ),
				h( 'div', { className: 'loginplus-brand-row' },
					h( 'div', { className: 'loginplus-logo-control' },
						h( 'div', { className: 'loginplus-logo-preview' }, h( 'img', { src: theme.logo_url || config.defaultIcon, alt: theme.logo_alt || '' } ) ),
						h( 'div', { className: 'loginplus-logo-actions' }, h( 'strong', null, theme.logo_url ? 'لوگوی انتخاب‌شده' : 'لوگوی پیش‌فرض' ), h( 'small', null, 'تصویر با نسبت اصلی و بدون برش نمایش داده می‌شود.' ), h( 'div', null, h( 'button', { type: 'button', className: 'loginplus-button loginplus-button--secondary', onClick: chooseLogo }, theme.logo_url ? 'تغییر لوگو' : 'انتخاب لوگو' ), theme.logo_url ? h( 'button', { type: 'button', className: 'loginplus-text-button', onClick: function () { updateLogo( null ); } }, 'حذف' ) : null ) )
					),
					h( 'label', { className: 'loginplus-logo-width' }, h( 'span', null, h( 'strong', null, 'عرض نمایش لوگو' ), h( 'output', null, Number( theme.logo_width || 100 ) + ' پیکسل' ) ), h( 'input', { type: 'range', min: 32, max: 320, step: 1, value: Number( theme.logo_width || 100 ), onChange: function ( event ) { updateTheme( 'logo_width', Number( event.target.value ) ); } } ), h( 'small', null, 'عرض لوگو در فرم ورود؛ ارتفاع متناسب با تصویر محاسبه می‌شود.' ) ),
					h( 'div', { className: 'loginplus-font-options', role: 'group', 'aria-label': 'انتخاب فونت تم' }, fonts.map( function ( font ) { var currentFont = fonts.some( function ( item ) { return item[ 0 ] === theme.font; } ) ? theme.font : 'vazirmatn'; var selected = currentFont === font[ 0 ]; return h( 'button', { key: font[ 0 ], type: 'button', className: 'loginplus-font-card ' + ( selected ? 'is-selected' : '' ), 'aria-pressed': selected, onClick: function () { updateTheme( 'font', font[ 0 ] ); } }, h( 'strong', null, font[ 1 ] ), h( 'small', null, selected ? 'انتخاب‌شده' : 'انتخاب فونت' ) ); } ) )
				)
			),
			activeTheme === 2 ? h( 'section', { className: 'loginplus-settings-block' }, h( 'div', { className: 'loginplus-section-heading' }, h( 'h3', null, 'تصویر پس‌زمینه تم دوم' ), h( 'p', null, 'تصویر بخش تصویری قالب دو ستونه را انتخاب کنید.' ) ), h( 'div', { className: 'loginplus-split-image-control' }, h( 'img', { src: theme.background_url || config.splitBackground, alt: theme.background_alt || '' } ), h( 'div', null, h( 'button', { type: 'button', className: 'loginplus-button loginplus-button--secondary', onClick: chooseBackground }, theme.background_url ? 'تغییر تصویر' : 'انتخاب تصویر' ), theme.background_url ? h( 'button', { type: 'button', className: 'loginplus-text-button', onClick: function () { updateBackground( null ); } }, 'بازگشت به تصویر پیش‌فرض' ) : null ) ) ) : null,
			h( 'section', { className: 'loginplus-settings-block' }, h( 'div', { className: 'loginplus-section-heading' }, h( 'h3', null, 'شعاع گوشه‌های رابط' ), h( 'p', null, 'میزان انحنای فیلدها، دکمه‌ها، کارت‌ها و ستون‌های هر سه تم را تعیین کنید.' ) ), h( 'label', { className: 'loginplus-radius-field' }, h( 'span', null, h( 'output', null, Number( props.values.border_radius === undefined ? 10 : props.values.border_radius ) + ' پیکسل' ) ), h( 'input', { type: 'range', min: 0, max: 40, step: 1, value: Number( props.values.border_radius === undefined ? 10 : props.values.border_radius ), onChange: function ( event ) { props.change( Object.assign( {}, props.values, { border_radius: Number( event.target.value ) } ) ); } } ), h( 'small', { className: 'loginplus-admin__help' }, 'مقدار مجاز بین ۰ تا ۴۰ پیکسل است و برای همه تم‌ها اعمال می‌شود.' ) ) ),
			h( 'section', { className: 'loginplus-settings-block' }, h( 'div', { className: 'loginplus-section-heading' }, h( 'h3', null, 'رنگ‌های تم' ), h( 'p', null, 'تمام رنگ‌های تم شماره ' + activeTheme + ' را شخصی‌سازی کنید.' ) ),
				h( 'div', { className: 'loginplus-color-grid' }, Object.keys( themeColorLabels ).map( function ( key ) {
					return h( 'label', { className: 'loginplus-color-field', key: key }, h( 'span', null, themeColorLabels[ key ] ), h( 'div', null, h( 'input', { type: 'color', value: colors[ key ] || '#664BE4', onChange: function ( event ) { updateGroup( 'colors', key, event.target.value.toUpperCase() ); } } ), h( 'code', null, colors[ key ] || '#664BE4' ) ) );
				} ) )
			),
			h( 'section', { className: 'loginplus-settings-block' }, h( 'div', { className: 'loginplus-section-heading' }, h( 'h3', null, 'جایگزینی متن‌ها' ), h( 'p', null, 'متن جایگزین هر بخش از فرم را وارد کنید.' ) ),
				h( 'div', { className: 'loginplus-text-grid' }, Object.keys( themeTextLabels ).map( function ( key ) {
					return h( 'label', { className: 'loginplus-admin__field', key: key }, h( 'span', { className: 'loginplus-admin__field-label' }, themeTextLabels[ key ] ), h( 'input', { type: 'text', value: texts[ key ] || '', onChange: function ( event ) { updateGroup( 'texts', key, event.target.value ); } } ) );
				} ) )
			)
		);
	}

	function ProviderSettings( props ) {
		var passwordState = useState( false );
		var showPassword = passwordState[ 0 ];
		var setShowPassword = passwordState[ 1 ];
		var testMobileState = useState( '' );
		var testMobile = testMobileState[ 0 ];
		var setTestMobile = testMobileState[ 1 ];
		var testStateValue = useState( { type: 'idle', message: '' } );
		var testState = testStateValue[ 0 ];
		var setTestState = testStateValue[ 1 ];
		var activeProvider = props.values.active_provider || 'melipayamak';
		var provider = props.values[ activeProvider ] || {};

		function update( key, value ) {
			var nextProvider = Object.assign( {}, provider );
			nextProvider[ key ] = value;
			var next = Object.assign( {}, props.values ); next.active_provider = activeProvider; next[ activeProvider ] = nextProvider; props.change( next );
		}

		function selectProvider( name ) {
			props.change( Object.assign( {}, props.values, { active_provider: name } ) );
		}

		function sendTest() {
			setTestState( { type: 'loading', message: 'در حال ارسال پیامک آزمایشی…' } );
			var data = activeProvider === 'farazsms' ? { api_key: provider.api_key || '', pattern_code: provider.pattern_code || '', variable_name: provider.variable_name || 'code', line_number: provider.line_number || '90008361', otp_length: Number( provider.otp_length || 4 ), mobile: normalizeDigits( testMobile ) } : activeProvider === 'ippanel' ? { auth_method: provider.auth_method || 'api_key', api_key: provider.api_key || '', username: provider.username || '', password: provider.password || '', pattern_code: provider.pattern_code || '', variable_name: provider.variable_name || 'code', from_number: provider.from_number || '', otp_length: Number( provider.otp_length || 4 ), mobile: normalizeDigits( testMobile ) } : activeProvider === 'smsir' ? { api_key: provider.api_key || '', template_id: Number( provider.template_id || 0 ), parameter_name: provider.parameter_name || 'Code', otp_length: Number( provider.otp_length || 4 ), mobile: normalizeDigits( testMobile ) } : { username: provider.username || '', password: provider.password || '', body_id: Number( provider.body_id || 0 ), otp_length: Number( provider.otp_length || 4 ), mobile: normalizeDigits( testMobile ) };
			var testPath = activeProvider === 'farazsms' ? config.farazTestPath : ( activeProvider === 'ippanel' ? config.ippanelTestPath : ( activeProvider === 'smsir' ? config.smsirTestPath : config.providerTestPath ) );
			apiFetch( { path: testPath, method: 'POST', data: data } )
				.then( function ( data ) { setTestState( { type: 'success', message: data.message || 'پیامک آزمایشی ارسال شد.' } ); } )
				.catch( function ( error ) { setTestState( { type: 'error', message: error.message || 'ارسال پیامک آزمایشی ناموفق بود.' } ); } );
		}

		return h( 'div', null,
			h( 'section', { className: 'loginplus-settings-block' },
				h( 'div', { className: 'loginplus-section-heading' }, h( 'h3', null, 'انتخاب درگاه' ), h( 'p', null, 'سرویس ارسال پیامک افزونه را انتخاب کنید.' ) ),
				h( 'div', { className: 'loginplus-provider-grid' }, [ [ 'melipayamak', 'M', 'ملی پیامک' ], [ 'farazsms', 'F', 'فراز اس‌ام‌اس' ], [ 'ippanel', 'IP', 'آی‌پی‌پنل' ], [ 'smsir', 'S', 'SMS.ir' ] ].map( function ( item ) { var selected = activeProvider === item[ 0 ]; return h( 'button', { key: item[ 0 ], type: 'button', className: 'loginplus-provider-card ' + ( selected ? 'is-active' : '' ), 'aria-pressed': selected, onClick: function () { selectProvider( item[ 0 ] ); } }, h( 'span', { className: 'loginplus-provider-card__mark' }, item[ 1 ] ), h( 'strong', null, item[ 2 ] ), h( 'small', null, selected ? 'درگاه فعال' : 'انتخاب درگاه' ) ); } ) )
			),
			h( 'section', { className: 'loginplus-settings-block' },
				h( 'div', { className: 'loginplus-section-heading' }, h( 'h3', null, 'تنظیمات اتصال' ), h( 'p', null, activeProvider === 'farazsms' ? 'اطلاعات API جدید فراز اس‌ام‌اس روی ایران پیامک را وارد کنید.' : ( activeProvider === 'ippanel' ? 'اطلاعات Edge API و الگوی تأییدشده آی‌پی‌پنل را وارد کنید.' : ( activeProvider === 'smsir' ? 'اطلاعات REST API پنل جدید و قالب ارسال سریع SMS.ir را وارد کنید.' : 'اطلاعات وب‌سرویس و الگوی تأییدشده ملی پیامک را وارد کنید.' ) ) ) ),
				h( 'p', { className: 'loginplus-admin__notice' }, 'برای تکمیل خودکار کد در اندروید، انتهای الگوی پیامک باید مطابق Web OTP شامل @دامنه-سایت #کد باشد؛ نمونه: @example.com #1234' ),
				activeProvider === 'smsir' ? h( 'div', { className: 'loginplus-form-grid' },
					h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'API Key' ), h( 'span', { className: 'loginplus-password-field' }, h( 'input', { type: showPassword ? 'text' : 'password', autoComplete: 'new-password', dir: 'ltr', value: provider.api_key || '', onChange: function ( event ) { update( 'api_key', event.target.value ); } } ), h( 'button', { type: 'button', onClick: function () { setShowPassword( ! showPassword ); } }, showPassword ? 'مخفی' : 'نمایش' ) ) ),
					h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'شناسه قالب (Template ID)' ), h( 'input', { type: 'number', min: 1, dir: 'ltr', value: provider.template_id || '', onChange: function ( event ) { update( 'template_id', Number( event.target.value ) ); } } ) ),
					h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'نام پارامتر کد' ), h( 'input', { type: 'text', dir: 'ltr', placeholder: 'Code', value: provider.parameter_name || 'Code', onChange: function ( event ) { update( 'parameter_name', event.target.value.replace( /[^a-zA-Z0-9_]/g, '' ) ); } } ) )
				) : activeProvider === 'ippanel' ? h( 'div', null,
					h( 'div', { className: 'loginplus-admin__field loginplus-provider-auth' }, h( 'span', null, 'روش اتصال' ), h( 'div', { className: 'loginplus-choice', role: 'group', 'aria-label': 'روش اتصال آی‌پی‌پنل' },
						h( 'button', { type: 'button', className: ( provider.auth_method || 'api_key' ) === 'api_key' ? 'is-selected' : '', 'aria-pressed': ( provider.auth_method || 'api_key' ) === 'api_key', onClick: function () { update( 'auth_method', 'api_key' ); } }, 'API Key' ),
						h( 'button', { type: 'button', className: provider.auth_method === 'credentials' ? 'is-selected' : '', 'aria-pressed': provider.auth_method === 'credentials', onClick: function () { update( 'auth_method', 'credentials' ); } }, 'نام کاربری و رمز عبور' )
					) ),
					h( 'div', { className: 'loginplus-form-grid loginplus-provider-auth-fields' },
						provider.auth_method === 'credentials' ? h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'نام کاربری' ), h( 'input', { type: 'text', autoComplete: 'off', dir: 'ltr', value: provider.username || '', onChange: function ( event ) { update( 'username', event.target.value ); } } ) ) : h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'API Key' ), h( 'span', { className: 'loginplus-password-field' }, h( 'input', { type: showPassword ? 'text' : 'password', autoComplete: 'new-password', dir: 'ltr', value: provider.api_key || '', onChange: function ( event ) { update( 'api_key', event.target.value ); } } ), h( 'button', { type: 'button', onClick: function () { setShowPassword( ! showPassword ); } }, showPassword ? 'مخفی' : 'نمایش' ) ) ),
						provider.auth_method === 'credentials' ? h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'رمز عبور' ), h( 'span', { className: 'loginplus-password-field' }, h( 'input', { type: showPassword ? 'text' : 'password', autoComplete: 'new-password', dir: 'ltr', value: provider.password || '', onChange: function ( event ) { update( 'password', event.target.value ); } } ), h( 'button', { type: 'button', onClick: function () { setShowPassword( ! showPassword ); } }, showPassword ? 'مخفی' : 'نمایش' ) ) ) : null,
						h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'کد الگو' ), h( 'input', { type: 'text', dir: 'ltr', value: provider.pattern_code || '', onChange: function ( event ) { update( 'pattern_code', event.target.value ); } } ) ),
						h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'نام متغیر کد' ), h( 'input', { type: 'text', dir: 'ltr', placeholder: 'code', value: provider.variable_name || 'code', onChange: function ( event ) { update( 'variable_name', event.target.value.replace( /[^a-zA-Z0-9_]/g, '' ) ); } } ) ),
						h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'شماره خط ارسال‌کننده' ), h( 'input', { type: 'text', dir: 'ltr', placeholder: '+983000505', value: provider.from_number || '', onChange: function ( event ) { update( 'from_number', event.target.value.replace( /[^+0-9۰-۹٠-٩]/g, '' ) ); } } ) )
					),
					provider.auth_method === 'credentials' ? h( 'p', { className: 'loginplus-admin__notice loginplus-provider-auth-warning' }, 'روش اتصال با نام کاربری و رمز عبور قدیمی است و ممکن است به‌زودی توسط IPPanel منسوخ شود. برای جلوگیری از اختلال در ارسال پیامک‌ها، پیشنهاد می‌شود در اولین فرصت از روش API Key استفاده کنید.' ) : null
				) : activeProvider !== 'melipayamak' ? h( 'div', { className: 'loginplus-form-grid' },
					h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'API Key' ), h( 'span', { className: 'loginplus-password-field' }, h( 'input', { type: showPassword ? 'text' : 'password', autoComplete: 'new-password', dir: 'ltr', value: provider.api_key || '', onChange: function ( event ) { update( 'api_key', event.target.value ); } } ), h( 'button', { type: 'button', onClick: function () { setShowPassword( ! showPassword ); } }, showPassword ? 'مخفی' : 'نمایش' ) ) ),
					h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'کد الگو' ), h( 'input', { type: 'text', dir: 'ltr', value: provider.pattern_code || '', onChange: function ( event ) { update( 'pattern_code', event.target.value ); } } ) ),
					h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'نام متغیر کد' ), h( 'input', { type: 'text', dir: 'ltr', placeholder: 'code', value: provider.variable_name || 'code', onChange: function ( event ) { update( 'variable_name', event.target.value.replace( /[^a-zA-Z0-9_]/g, '' ) ); } } ) ),
					h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'شماره خط ارسال‌کننده' ), h( 'input', { type: 'text', dir: 'ltr', placeholder: activeProvider === 'ippanel' ? '+983000505' : '90008361', value: activeProvider === 'ippanel' ? ( provider.from_number || '' ) : ( provider.line_number || '90008361' ), onChange: function ( event ) { update( activeProvider === 'ippanel' ? 'from_number' : 'line_number', event.target.value.replace( /[^+0-9۰-۹٠-٩]/g, '' ) ); } } ) )
				) : h( 'div', { className: 'loginplus-form-grid' },
					h( 'label', { className: 'loginplus-admin__field' }, h( 'span', { className: 'loginplus-admin__field-label' }, 'نام کاربری' ), h( 'input', { type: 'text', autoComplete: 'off', value: provider.username || '', onChange: function ( event ) { update( 'username', event.target.value ); } } ) ),
					h( 'label', { className: 'loginplus-admin__field' }, h( 'span', { className: 'loginplus-admin__field-label' }, 'رمز عبور یا API Key' ), h( 'span', { className: 'loginplus-password-field' }, h( 'input', { type: showPassword ? 'text' : 'password', autoComplete: 'new-password', value: provider.password || '', onChange: function ( event ) { update( 'password', event.target.value ); } } ), h( 'button', { type: 'button', 'aria-label': showPassword ? 'مخفی کردن رمز' : 'نمایش رمز', 'aria-pressed': showPassword, onClick: function () { setShowPassword( ! showPassword ); } }, showPassword ? 'مخفی' : 'نمایش' ) ) ),
					h( 'label', { className: 'loginplus-admin__field' }, h( 'span', { className: 'loginplus-admin__field-label' }, 'شناسه الگو (Body ID)' ), h( 'input', { type: 'number', min: 1, value: provider.body_id || '', onChange: function ( event ) { update( 'body_id', Number( event.target.value ) ); } } ) )
			),
			 h( 'div', { className: 'loginplus-admin__field' }, h( 'span', { className: 'loginplus-admin__field-label' }, 'تعداد ارقام کد تأیید' ), h( 'div', { className: 'loginplus-choice', role: 'group', 'aria-label': 'تعداد ارقام کد تأیید' }, [ 4, 5, 6 ].map( function ( length ) { var selected = Number( provider.otp_length || 4 ) === length; return h( 'button', { key: length, type: 'button', className: selected ? 'is-selected' : '', 'aria-pressed': selected, onClick: function () { update( 'otp_length', length ); } }, length + ' رقم' ); } ) ) )
			, h( 'div', { className: 'loginplus-form-grid loginplus-provider-security' },
				h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'زمان انقضای کد (ثانیه)' ), h( 'input', { type: 'number', min: 60, max: 600, value: provider.otp_expiry || 60, onChange: function ( event ) { update( 'otp_expiry', Number( event.target.value ) ); } } ), h( 'small', { className: 'loginplus-admin__help' }, 'بین ۶۰ تا ۶۰۰ ثانیه' ) ),
				h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'حداکثر دریافت پیامک در یک ساعت' ), h( 'input', { type: 'number', min: 1, max: 20, value: provider.hourly_limit || 5, onChange: function ( event ) { update( 'hourly_limit', Number( event.target.value ) ); } } ), h( 'small', { className: 'loginplus-admin__help' }, 'بین ۱ تا ۲۰ درخواست' ) ),
				h( 'div', { className: 'loginplus-admin__field' }, h( 'span', null, 'اعمال محدودیت براساس' ), h( CustomSelect, { value: provider.limit_by || 'both', options: [ { value: 'mobile', label: 'شماره موبایل' }, { value: 'ip', label: 'آدرس IP' }, { value: 'both', label: 'شماره موبایل و IP' } ], onChange: function ( value ) { update( 'limit_by', value ); } } ) )
			)
			),
			h( 'section', { className: 'loginplus-settings-block' },
				h( 'div', { className: 'loginplus-section-heading' }, h( 'h3', null, 'ارسال آزمایشی' ), h( 'p', null, 'یک کد تصادفی با الگوی تنظیم‌شده به شماره زیر ارسال می‌شود.' ) ),
				h( 'div', { className: 'loginplus-test-row' }, h( 'input', { type: 'tel', inputMode: 'numeric', placeholder: '09123456789', value: testMobile, onChange: function ( event ) { setTestMobile( normalizeDigits( event.target.value ).slice( 0, 11 ) ); } } ), h( 'button', { type: 'button', className: 'loginplus-button loginplus-button--secondary', disabled: testState.type === 'loading' || ! /^09\d{9}$/.test( testMobile ), onClick: sendTest }, testState.type === 'loading' ? 'در حال ارسال…' : 'ارسال پیامک تست' ) ),
				testState.type !== 'idle' ? h( 'p', { className: 'loginplus-test-message is-' + testState.type, role: 'status' }, testState.message ) : null
			)
		);
	}

	function BaleSettings( props ) {
		var showSecretState = useState( false );
		var showSecret = showSecretState[ 0 ];
		var setShowSecret = showSecretState[ 1 ];
		var mobileState = useState( '' );
		var testMobile = mobileState[ 0 ];
		var setTestMobile = mobileState[ 1 ];
		var testStateValue = useState( { type: 'idle', message: '' } );
		var testState = testStateValue[ 0 ];
		var setTestState = testStateValue[ 1 ];
		var version = props.values.api_version || 'v3';

		function change( key, value ) {
			var next = Object.assign( {}, props.values );
			next[ key ] = value;
			props.change( next );
		}

		function sendTest() {
			setTestState( { type: 'loading', message: 'در حال ارسال کد آزمایشی…' } );
			apiFetch( { path: config.baleTestPath, method: 'POST', data: { mobile: normalizeDigits( testMobile ) } } )
				.then( function ( data ) { setTestState( { type: 'success', message: data.message || 'کد آزمایشی در بله ارسال شد.' } ); } )
				.catch( function ( error ) { setTestState( { type: 'error', message: error.message || 'ارسال آزمایشی بله انجام نشد.' } ); } );
		}

		return h( 'div', null,
			h( 'section', { className: 'loginplus-settings-block' },
				h( 'div', { className: 'loginplus-section-heading' }, h( 'h3', null, 'ارسال کد تأیید در بله' ), h( 'p', null, 'بله به‌عنوان کانال مکمل درگاه پیامک استفاده می‌شود.' ) ),
				h( 'label', { className: 'loginplus-toggle-row' }, h( 'span', null, h( 'strong', null, 'فعال‌سازی ارسال در بله' ), h( 'small', null, 'با فعال‌سازی این گزینه، کد تأیید هم‌زمان با پیامک داخل اپلیکیشن بله نیز برای کاربر ارسال می‌شود.' ) ), h( 'input', { type: 'checkbox', checked: !! props.values.enabled, onChange: function ( event ) { change( 'enabled', event.target.checked ); } } ), h( 'span', { className: 'loginplus-toggle', 'aria-hidden': 'true' } ) )
			),
			props.values.enabled ? h( 'section', { className: 'loginplus-settings-block' },
				h( 'div', { className: 'loginplus-section-heading' }, h( 'h3', null, 'تنظیمات اتصال سفیر بله' ), h( 'p', null, 'اطلاعات دریافتی از پنل سفیر بله را وارد کنید. نسخه ۳ برای حساب‌های جدید پیشنهاد می‌شود.' ) ),
				h( 'div', { className: 'loginplus-admin__field' }, h( 'span', null, 'نسخه API' ), h( 'div', { className: 'loginplus-choice', role: 'group', 'aria-label': 'نسخه API سفیر بله' },
					h( 'button', { type: 'button', className: version === 'v3' ? 'is-selected' : '', 'aria-pressed': version === 'v3', onClick: function () { change( 'api_version', 'v3' ); } }, 'نسخه جدید (v3)' ),
					h( 'button', { type: 'button', className: version === 'v2' ? 'is-selected' : '', 'aria-pressed': version === 'v2', onClick: function () { change( 'api_version', 'v2' ); } }, 'نسخه قدیمی (v2)' )
				) ),
				version === 'v2' ? h( 'div', { className: 'loginplus-form-grid loginplus-bale-fields' },
					h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'Client ID' ), h( 'input', { type: 'text', dir: 'ltr', autoComplete: 'off', value: props.values.client_id || '', onChange: function ( event ) { change( 'client_id', event.target.value ); } } ) ),
					h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'Client Secret' ), h( 'span', { className: 'loginplus-password-field' }, h( 'input', { type: showSecret ? 'text' : 'password', dir: 'ltr', autoComplete: 'new-password', value: props.values.client_secret || '', onChange: function ( event ) { change( 'client_secret', event.target.value ); } } ), h( 'button', { type: 'button', onClick: function () { setShowSecret( ! showSecret ); } }, showSecret ? 'مخفی' : 'نمایش' ) ) )
				) : h( 'div', { className: 'loginplus-form-grid loginplus-bale-fields' },
					h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'API Access Key' ), h( 'span', { className: 'loginplus-password-field' }, h( 'input', { type: showSecret ? 'text' : 'password', dir: 'ltr', autoComplete: 'new-password', value: props.values.api_key || '', onChange: function ( event ) { change( 'api_key', event.target.value ); } } ), h( 'button', { type: 'button', onClick: function () { setShowSecret( ! showSecret ); } }, showSecret ? 'مخفی' : 'نمایش' ) ) ),
					h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'Bot ID' ), h( 'input', { type: 'number', min: 1, dir: 'ltr', value: props.values.bot_id || '', onChange: function ( event ) { change( 'bot_id', Number( event.target.value ) ); } } ) )
				),
				h( 'p', { className: 'loginplus-admin__notice' }, 'ارسال فقط برای شماره‌ای انجام می‌شود که در پیام‌رسان بله حساب فعال داشته باشد. شکست ارسال بله مانع ارسال پیامک و ورود کاربر نمی‌شود.' )
			) : null,
			props.values.enabled ? h( 'section', { className: 'loginplus-settings-block' },
				h( 'div', { className: 'loginplus-section-heading' }, h( 'h3', null, 'ارسال آزمایشی' ), h( 'p', null, 'ابتدا تنظیمات این تب را ذخیره کنید، سپس یک کد چهاررقمی آزمایشی بفرستید.' ) ),
				h( 'div', { className: 'loginplus-test-row' }, h( 'input', { type: 'tel', inputMode: 'numeric', placeholder: '09123456789', value: testMobile, onChange: function ( event ) { setTestMobile( normalizeDigits( event.target.value ).slice( 0, 11 ) ); } } ), h( 'button', { type: 'button', className: 'loginplus-button loginplus-button--secondary', disabled: testState.type === 'loading' || ! /^09\d{9}$/.test( testMobile ), onClick: sendTest }, testState.type === 'loading' ? 'در حال ارسال…' : 'ارسال تست در بله' ) ),
				testState.type !== 'idle' ? h( 'p', { className: 'loginplus-test-message is-' + testState.type, role: 'status' }, testState.message ) : null
			) : null
		);
	}

	function WelcomeSettings( props ) {
		var providers = { melipayamak: 'ملی پیامک', farazsms: 'فراز اس‌ام‌اس', ippanel: 'آی‌پی‌پنل', smsir: 'SMS.ir' };
		var activeProvider = props.values.active_provider || 'melipayamak';
		var patterns = props.values.patterns || {};
		var pattern = patterns[ activeProvider ] || { pattern_id: '', parameter_name: activeProvider === 'smsir' ? 'Name' : 'name', value_source: 'display_name' };

		function changeEnabled( enabled ) {
			props.change( Object.assign( {}, props.values, { enabled: enabled } ) );
		}

		function updatePattern( key, value ) {
			var nextPattern = Object.assign( {}, pattern );
			nextPattern[ key ] = value;
			var nextPatterns = Object.assign( {}, patterns );
			nextPatterns[ activeProvider ] = nextPattern;
			props.change( Object.assign( {}, props.values, { patterns: nextPatterns } ) );
		}

		var numericPattern = activeProvider === 'melipayamak' || activeProvider === 'smsir';
		var patternLabel = activeProvider === 'melipayamak' ? 'شناسه الگو (Body ID)' : ( activeProvider === 'smsir' ? 'شناسه قالب (Template ID)' : 'کد پترن' );
		return h( 'div', null,
			h( 'section', { className: 'loginplus-settings-block' },
				h( 'div', { className: 'loginplus-section-heading' }, h( 'h3', null, 'پیامک بعد از ثبت‌نام' ), h( 'p', null, 'پس از ساخته‌شدن حساب جدید، پیام خوش‌آمدگویی با درگاه فعال ارسال می‌شود.' ) ),
				h( 'label', { className: 'loginplus-toggle-row' }, h( 'span', null, h( 'strong', null, 'فعال‌سازی پیامک خوش‌آمدگویی' ), h( 'small', null, 'ارسال فقط برای کاربرانی انجام می‌شود که از این پس ثبت‌نام می‌کنند.' ) ), h( 'input', { type: 'checkbox', checked: !! props.values.enabled, onChange: function ( event ) { changeEnabled( event.target.checked ); } } ), h( 'span', { className: 'loginplus-toggle', 'aria-hidden': 'true' } ) )
			),
			props.values.enabled ? h( 'section', { className: 'loginplus-settings-block' },
				h( 'div', { className: 'loginplus-section-heading' }, h( 'h3', null, 'تنظیمات پترن ' + ( providers[ activeProvider ] || '' ) ), h( 'p', null, 'اطلاعات اتصال و خط ارسال‌کننده از تب «درگاه پیامک» خوانده می‌شود.' ) ),
				h( 'div', { className: 'loginplus-form-grid' },
					h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, patternLabel ), h( 'input', { type: numericPattern ? 'number' : 'text', min: numericPattern ? 1 : undefined, dir: 'ltr', value: pattern.pattern_id || '', onChange: function ( event ) { updatePattern( 'pattern_id', numericPattern ? event.target.value.replace( /\D/g, '' ) : event.target.value ); } } ) ),
					activeProvider !== 'melipayamak' ? h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'نام پارامتر پترن' ), h( 'input', { type: 'text', dir: 'ltr', placeholder: activeProvider === 'smsir' ? 'Name' : 'name', value: pattern.parameter_name || '', onChange: function ( event ) { updatePattern( 'parameter_name', event.target.value.replace( /[^a-zA-Z0-9_]/g, '' ) ); } } ) ) : null,
					h( 'div', { className: 'loginplus-admin__field' }, h( 'span', null, 'مقدار پارامتر خوش‌آمدگویی' ), h( CustomSelect, { value: pattern.value_source || 'display_name', options: [ { value: 'display_name', label: 'نام نمایشی کاربر' }, { value: 'first_name', label: 'نام' }, { value: 'full_name', label: 'نام و نام خانوادگی' }, { value: 'username', label: 'نام کاربری' }, { value: 'mobile', label: 'شماره موبایل' } ], onChange: function ( value ) { updatePattern( 'value_source', value ); } } ), h( 'small', { className: 'loginplus-admin__help' }, activeProvider === 'melipayamak' ? 'این مقدار به‌عنوان اولین متغیر الگو ارسال می‌شود.' : 'نام پارامتر بالا باید دقیقاً با متغیر تعریف‌شده در پترن یکسان باشد.' ) )
				)
			) : null
		);
	}

	function RedirectSettings( props ) {
		function change( key, value ) { var next = Object.assign( {}, props.values ); next[ key ] = value; props.change( next ); }
		return h( 'section', { className: 'loginplus-settings-block' },
			h( 'div', { className: 'loginplus-section-heading' }, h( 'h3', null, 'قوانین تغییر مسیر' ), h( 'p', null, 'رفتار کاربران در فروشگاه و مقصد پس از احراز هویت را تنظیم کنید.' ) ),
			h( 'label', { className: 'loginplus-toggle-row' }, h( 'span', null, h( 'strong', null, 'انتقال مستقیم به تسویه حساب بعد از افزودن محصول' ), h( 'small', null, 'بعد از افزودن محصول، کاربر به Checkout منتقل می‌شود.' ) ), h( 'input', { type: 'checkbox', checked: !! props.values.cart_to_checkout, onChange: function ( event ) { change( 'cart_to_checkout', event.target.checked ); } } ), h( 'span', { className: 'loginplus-toggle', 'aria-hidden': 'true' } ) ),
			h( 'label', { className: 'loginplus-toggle-row loginplus-toggle-row--spaced' }, h( 'span', null, h( 'strong', null, 'اجبار ورود در صفحه تسویه حساب' ), h( 'small', null, 'Checkout برای مهمان بسته و پس از ورود همان صفحه دوباره باز می‌شود.' ) ), h( 'input', { type: 'checkbox', checked: !! props.values.require_checkout_login, onChange: function ( event ) { change( 'require_checkout_login', event.target.checked ); } } ), h( 'span', { className: 'loginplus-toggle', 'aria-hidden': 'true' } ) ),
			h( 'label', { className: 'loginplus-admin__field loginplus-redirect-url' }, h( 'span', null, 'URL تغییر مسیر بعد از ورود و ثبت‌نام' ), h( 'input', { type: 'url', dir: 'ltr', placeholder: window.location.origin + '/dashboard/', value: props.values.after_auth_url || '', onChange: function ( event ) { change( 'after_auth_url', event.target.value ); } } ), h( 'small', { className: 'loginplus-admin__help' }, 'مقصد Checkout همیشه اولویت بالاتری از این URL دارد.' ) )
		);
	}

	function ProtectedRuleRow( props ) {
		var searchState = useState( '' );
		var search = searchState[ 0 ];
		var setSearch = searchState[ 1 ];
		var optionsState = useState( [] );
		var options = optionsState[ 0 ];
		var setOptions = optionsState[ 1 ];
		var loadingState = useState( false );
		var loading = loadingState[ 0 ];
		var setLoading = loadingState[ 1 ];

		useEffect( function () {
			if ( ! props.rule.post_type ) { setOptions( [] ); return undefined; }
			var cancelled = false;
			var timer = window.setTimeout( function () {
				setLoading( true );
				var base = config.contentItemsPath + '?post_type=' + encodeURIComponent( props.rule.post_type ) + '&search=' + encodeURIComponent( search );
				var requests = [ apiFetch( { path: base } ) ];
				if ( props.rule.post_id ) { requests.push( apiFetch( { path: config.contentItemsPath + '?post_type=' + encodeURIComponent( props.rule.post_type ) + '&include=' + Number( props.rule.post_id ) } ) ); }
				Promise.all( requests ).then( function ( results ) {
					if ( cancelled ) { return; }
					var merged = [];
					results.forEach( function ( list ) { ( list || [] ).forEach( function ( item ) { if ( ! merged.some( function ( current ) { return String( current.value ) === String( item.value ); } ) ) { merged.push( item ); } } ); } );
					setOptions( merged ); setLoading( false );
				} ).catch( function () { if ( ! cancelled ) { setOptions( [] ); setLoading( false ); } } );
			}, 250 );
			return function () { cancelled = true; window.clearTimeout( timer ); };
		}, [ props.rule.post_type, props.rule.post_id, search ] );

		return h( 'div', { className: 'loginplus-protected-rule' },
			h( 'div', { className: 'loginplus-protected-rule__head' }, h( 'strong', null, 'محتوای محافظت‌شده' ), h( 'button', { type: 'button', onClick: props.remove }, 'حذف' ) ),
			h( 'div', { className: 'loginplus-protected-rule__grid' },
				h( 'div', { className: 'loginplus-admin__field' }, h( 'span', null, 'نوع محتوا' ), h( CustomSelect, { value: props.rule.post_type || '', placeholder: 'انتخاب نوع محتوا', options: config.postTypes || [], onChange: function ( value ) { setSearch( '' ); props.change( Object.assign( {}, props.rule, { post_type: value, post_id: 0 } ) ); } } ) ),
				h( 'div', { className: 'loginplus-admin__field loginplus-protected-rule__item' }, h( 'span', null, 'انتخاب محتوا' ), h( SearchableSelect, { value: props.rule.post_id || '', disabled: ! props.rule.post_type, search: search, loading: loading, placeholder: props.rule.post_type ? 'نام محتوا را جست‌وجو کنید…' : 'ابتدا نوع محتوا را انتخاب کنید', options: options, onSearch: setSearch, onChange: function ( value ) { props.change( Object.assign( {}, props.rule, { post_id: Number( value ) } ) ); } } ) )
			)
		);
	}

	function ProtectedSettings( props ) {
		var rules = props.values.rules || [];
		function update( index, rule ) { var next = rules.slice(); next[ index ] = rule; props.change( { rules: next } ); }
		function remove( index ) { props.change( { rules: rules.filter( function ( rule, current ) { return current !== index; } ) } ); }
		function add() { props.change( { rules: rules.concat( [ { id: 'rule_' + Date.now(), post_type: '', post_id: 0 } ] ) } ); }
		return h( 'section', { className: 'loginplus-settings-block' },
			h( 'div', { className: 'loginplus-section-heading loginplus-section-heading--action' }, h( 'div', null, h( 'h3', null, 'صفحات محافظت‌شده' ), h( 'p', null, 'محتواهایی را مشخص کنید که فقط کاربران واردشده بتوانند مشاهده کنند.' ) ), h( 'button', { type: 'button', className: 'loginplus-button loginplus-button--secondary', onClick: add }, 'افزودن محتوا' ) ),
			rules.length ? rules.map( function ( rule, index ) { return h( ProtectedRuleRow, { key: rule.id || index, rule: rule, change: function ( value ) { update( index, value ); }, remove: function () { remove( index ); } } ); } ) : h( 'p', { className: 'loginplus-admin__placeholder' }, 'هنوز محتوای محافظت‌شده‌ای انتخاب نشده است.' )
		);
	}

	function SecuritySettings( props ) {
		function change( key, value ) { var next = Object.assign( {}, props.values ); next[ key ] = value; props.change( next ); }
		return h( 'div', null,
			h( 'section', { className: 'loginplus-settings-block' },
				h( 'div', { className: 'loginplus-section-heading' }, h( 'h3', null, 'مخفی‌سازی ورود وردپرس' ), h( 'p', null, 'آدرس پیش‌فرض ورود وردپرس و دسترسی مهمان به wp-admin را پنهان کنید.' ) ),
				h( 'label', { className: 'loginplus-toggle-row' }, h( 'span', null, h( 'strong', null, 'بستن مسیرهای پیش‌فرض وردپرس' ), h( 'small', null, 'wp-login.php و wp-admin برای کاربران مهمان پاسخ 404 خواهند داشت.' ) ), h( 'input', { type: 'checkbox', checked: !! props.values.hide_wp_login, onChange: function ( event ) { change( 'hide_wp_login', event.target.checked ); } } ), h( 'span', { className: 'loginplus-toggle', 'aria-hidden': 'true' } ) ),
				h( 'label', { className: 'loginplus-admin__field loginplus-login-slug' }, h( 'span', null, 'آدرس جدید ورود وردپرس' ), h( 'div', { className: 'loginplus-login-slug__input' }, h( 'code', null, config.homeUrl || '/' ), h( 'input', { type: 'text', dir: 'ltr', value: props.values.login_slug || 'loginplus-login', onChange: function ( event ) { change( 'login_slug', event.target.value.toLowerCase().replace( /[^a-z0-9-]/g, '' ) ); } } ) ), h( 'small', { className: 'loginplus-admin__help' }, 'قبل از فعال‌سازی، این آدرس را ذخیره یا Bookmark کنید.' ) )
			),
			h( 'section', { className: 'loginplus-settings-block' },
				h( 'div', { className: 'loginplus-section-heading' }, h( 'h3', null, 'محدودیت تلاش ورود' ), h( 'p', null, 'تلاش‌های ناموفق ورود با رمز و کد تأیید را مستقل از محدودیت ارسال پیامک کنترل کنید.' ) ),
				h( 'div', { className: 'loginplus-form-grid loginplus-security-limits' },
					h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'حداکثر رمز اشتباه' ), h( 'input', { type: 'number', min: 1, max: 20, value: props.values.password_attempts || 5, onChange: function ( event ) { change( 'password_attempts', Number( event.target.value ) ); } } ), h( 'small', { className: 'loginplus-admin__help' }, 'محدودیت به‌صورت مستقل برای شماره موبایل و IP محاسبه می‌شود.' ) ),
					h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'مدت مسدودسازی ورود با رمز (دقیقه)' ), h( 'input', { type: 'number', min: 1, max: 1440, value: props.values.password_window_minutes || 15, onChange: function ( event ) { change( 'password_window_minutes', Number( event.target.value ) ); } } ), h( 'small', { className: 'loginplus-admin__help' }, 'پس از رسیدن هرکدام از شمارنده‌های شماره یا IP به حد مجاز، ورود با رمز تا این مدت مسدود می‌شود.' ) ),
					h( 'label', { className: 'loginplus-admin__field' }, h( 'span', null, 'حداکثر کد تأیید اشتباه' ), h( 'input', { type: 'number', min: 1, max: 10, value: props.values.otp_attempts || 5, onChange: function ( event ) { change( 'otp_attempts', Number( event.target.value ) ); } } ) )
				)
			),
			h( 'section', { className: 'loginplus-settings-block' },
				h( 'div', { className: 'loginplus-section-heading' }, h( 'h3', null, 'هشدار IP غیرایرانی' ), h( 'p', null, 'در صورت تشخیص IP خارج از ایران، یک هشدار در فرم ورود نمایش داده می‌شود.' ) ),
				h( 'label', { className: 'loginplus-toggle-row' }, h( 'span', null, h( 'strong', null, 'فعال‌سازی هشدار IP غیرایرانی' ), h( 'small', null, 'IPv4 و IPv6 بررسی می‌شوند؛ نتیجه نامشخص باعث نمایش هشدار نمی‌شود.' ) ), h( 'input', { type: 'checkbox', checked: !! props.values.location_enabled, onChange: function ( event ) { change( 'location_enabled', event.target.checked ); } } ), h( 'span', { className: 'loginplus-toggle', 'aria-hidden': 'true' } ) ),
				h( 'label', { className: 'loginplus-admin__field loginplus-location-message' }, h( 'span', null, 'متن هشدار' ), h( 'textarea', { rows: 4, value: props.values.location_message || '', onChange: function ( event ) { change( 'location_message', event.target.value ); } } ), h( 'small', { className: 'loginplus-admin__help' }, 'این تشخیص براساس کشور IP است و وجود VPN را به‌صورت قطعی اثبات نمی‌کند.' ) )
			)
		);
	}

	function App() {
		var activeState = useState( 'general' );
		var active = activeState[ 0 ];
		var setActive = activeState[ 1 ];
		var valuesState = useState( {} );
		var values = valuesState[ 0 ];
		var setValues = valuesState[ 1 ];
		var pagesState = useState( [] );
		var pages = pagesState[ 0 ];
		var setPages = pagesState[ 1 ];
		var rolesState = useState( [] );
		var roles = rolesState[ 0 ];
		var setRoles = rolesState[ 1 ];
		var statusState = useState( 'idle' );
		var status = statusState[ 0 ];
		var setStatus = statusState[ 1 ];

		useEffect( function () { setStatus( 'loading' ); apiFetch( { path: config.restPath + '/' + active } ).then( function ( data ) { setValues( data || {} ); setStatus( 'idle' ); } ).catch( function () { setStatus( 'error' ); } ); }, [ active ] );
		useEffect( function () { apiFetch( { path: config.pagesPath } ).then( function ( data ) { setPages( data || [] ); } ); }, [] );
		useEffect( function () { apiFetch( { path: config.rolesPath } ).then( function ( data ) { setRoles( data || [] ); } ); }, [] );
		useEffect( function () { if ( status !== 'saved' ) { return undefined; } var timer = window.setTimeout( function () { setStatus( 'idle' ); }, 5000 ); return function () { window.clearTimeout( timer ); }; }, [ status ] );

		function saveCurrentTab() {
			setStatus( 'saving' );
			apiFetch( { path: config.restPath + '/' + active, method: 'POST', data: { values: values } } ).then( function ( data ) { setValues( data.values || values ); setStatus( 'saved' ); } ).catch( function () { setStatus( 'error' ); } );
		}

		function renderContent() {
			if ( status === 'loading' ) { return h( 'p', { className: 'loginplus-admin__placeholder' }, 'در حال دریافت تنظیمات این بخش…' ); }
			if ( active === 'general' ) { return h( GeneralSettings, { values: values, pages: pages, roles: roles, change: function ( key, value ) { var next = Object.assign( {}, values ); next[ key ] = value; setValues( next ); } } ); }
			if ( active === 'design' ) { return h( DesignSettings, { values: values, change: setValues } ); }
			if ( active === 'provider' ) { return h( ProviderSettings, { values: values, change: setValues } ); }
			if ( active === 'bale' ) { return h( BaleSettings, { values: values, change: setValues } ); }
			if ( active === 'welcome' ) { return h( WelcomeSettings, { values: values, change: setValues } ); }
			if ( active === 'fields' ) { return h( FieldsSettings, { values: values, change: setValues } ); }
			if ( active === 'redirects' ) { return h( RedirectSettings, { values: values, change: setValues } ); }
			if ( active === 'protected' ) { return h( ProtectedSettings, { values: values, change: setValues } ); }
			if ( active === 'security' ) { return h( SecuritySettings, { values: values, change: setValues } ); }
			return h( 'p', { className: 'loginplus-admin__placeholder' }, 'تنظیمات این بخش در مرحله مربوط به آن اضافه می‌شود.' );
		}

		var currentLabel = tabs.filter( function ( tab ) { return tab[ 0 ] === active; } )[ 0 ][ 1 ];
		return h( 'div', { className: 'loginplus-admin', dir: 'rtl' },
			status === 'saved' ? h( 'div', { className: 'loginplus-toast', role: 'status', 'aria-live': 'polite' }, h( 'span', { className: 'loginplus-toast__icon', 'aria-hidden': 'true' }, '✓' ), h( 'span', null, 'تنظیمات با موفقیت ذخیره شد.' ) ) : null,
			h( 'header', { className: 'loginplus-admin__header' }, h( 'div', null, h( 'img', { className: 'loginplus-admin__brand-logo', src: config.adminLogo, alt: 'لاگین پلاس' } ), h( 'p', null, 'ورود و عضویت هوشمند با شماره موبایل' ) ), h( 'span', { className: 'loginplus-admin__version' }, 'نسخه 0.1.0' ) ),
			h( 'div', { className: 'loginplus-admin__layout' }, h( 'nav', { className: 'loginplus-admin__tabs', 'aria-label': 'بخش‌های تنظیمات' }, tabs.map( function ( tab ) { return h( 'button', { key: tab[ 0 ], type: 'button', className: active === tab[ 0 ] ? 'is-active' : '', onClick: function () { setActive( tab[ 0 ] ); } }, h( 'span', { className: 'loginplus-admin__tab-icon' }, h( TabIcon, { name: tab[ 0 ] } ) ), h( 'span', { className: 'loginplus-admin__tab-label' }, tab[ 1 ] ) ); } ) ),
				h( 'main', { className: 'loginplus-admin__content' }, h( 'h2', null, currentLabel ), renderContent(), h( 'div', { className: 'loginplus-admin__actions' }, h( 'button', { type: 'button', className: 'loginplus-button loginplus-button--primary', disabled: status === 'saving' || status === 'loading', onClick: saveCurrentTab }, status === 'saving' ? 'در حال ذخیره…' : 'ذخیره همین بخش' ), status === 'error' ? h( 'span', { className: 'loginplus-admin__error' }, 'انجام درخواست ممکن نشد.' ) : null ) ) )
		);
	}

	var rootNode = document.getElementById( 'loginplus-admin-root' );
	if ( rootNode ) { element.createRoot( rootNode ).render( h( App ) ); }
} )( element, apiFetch );
