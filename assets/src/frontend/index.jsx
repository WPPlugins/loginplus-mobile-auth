import './index.css';
import * as element from '@wordpress/element';

( function ( element ) {
	'use strict';

	var h = element.createElement;
	var useEffect = element.useEffect;
	var useRef = element.useRef;
	var useState = element.useState;
	var config = window.loginPlusFrontend || {};
	var texts = config.texts || {};
	var faDigits = '۰۱۲۳۴۵۶۷۸۹';
	var arDigits = '٠١٢٣٤٥٦٧٨٩';

	function normalize( value, limit ) {
		return value.replace( /[۰-۹]/g, function ( digit ) { return String( faDigits.indexOf( digit ) ); } ).replace( /[٠-٩]/g, function ( digit ) { return String( arDigits.indexOf( digit ) ); } ).replace( /\D/g, '' ).slice( 0, limit );
	}

	function toFaDigits( value ) {
		return String( value === undefined || value === null ? '' : value ).replace( /\d/g, function ( digit ) { return faDigits[ Number( digit ) ]; } );
	}

	Object.keys( texts ).forEach( function ( key ) {
		if ( typeof texts[ key ] === 'string' ) { texts[ key ] = toFaDigits( texts[ key ] ); }
	} );

	function formatPhone( value ) {
		return [ value.slice( 0, 4 ), value.slice( 4, 7 ), value.slice( 7, 11 ) ].filter( Boolean ).join( ' ' );
	}

	function request( url, data ) {
		return window.fetch( url, { method: 'POST', credentials: 'same-origin', cache: 'no-store', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify( data ) } ).then( function ( response ) {
			return response.json().catch( function () { return {}; } ).then( function ( payload ) {
				if ( ! response.ok ) { throw new Error( payload.message || 'انجام درخواست ممکن نشد.' ); }
				return payload;
			} );
		} );
	}

	function Logo() {
		return h( 'a', { className: 'loginplus-auth__logo', href: config.homeUrl || '/', 'aria-label': config.logoAlt || 'صفحه اصلی' }, h( 'img', { src: config.logoUrl, alt: config.logoAlt || '' } ) );
	}

	function AuthThemeOne() {
		var phoneState = useState( '' );
		var phone = phoneState[ 0 ];
		var setPhone = phoneState[ 1 ];
		var stepState = useState( 'phone' );
		var step = stepState[ 0 ];
		var setStep = stepState[ 1 ];
		var challengeState = useState( '' );
		var challenge = challengeState[ 0 ];
		var setChallenge = challengeState[ 1 ];
		var lengthState = useState( 4 );
		var otpLength = lengthState[ 0 ];
		var setOtpLength = lengthState[ 1 ];
		var codeState = useState( [] );
		var code = codeState[ 0 ];
		var setCode = codeState[ 1 ];
		var statusState = useState( { type: 'idle', message: '' } );
		var status = statusState[ 0 ];
		var setStatus = statusState[ 1 ];
		var countdownState = useState( 0 );
		var countdown = countdownState[ 0 ];
		var setCountdown = countdownState[ 1 ];
		var passwordState = useState( '' );
		var password = passwordState[ 0 ];
		var setPassword = passwordState[ 1 ];
		var showPasswordState = useState( false );
		var showPassword = showPasswordState[ 0 ];
		var setShowPassword = showPasswordState[ 1 ];
		var showRegistrationPasswordState = useState( false );
		var showRegistrationPassword = showRegistrationPasswordState[ 0 ];
		var setShowRegistrationPassword = showRegistrationPasswordState[ 1 ];
		var registrationState = useState( { token: '', schema: null, values: {}, collected: false } );
		var registration = registrationState[ 0 ];
		var setRegistration = registrationState[ 1 ];
		var locationNoticeState = useState( '' );
		var locationNotice = locationNoticeState[ 0 ];
		var setLocationNotice = locationNoticeState[ 1 ];
		var inputRefs = useRef( [] );
		var abortRef = useRef( null );
		var valid = /^09\d{9}$/.test( phone );

		function fillCode( value ) {
			var digits = normalize( value, otpLength ).split( '' );
			setCode( digits );
			if ( digits.length === otpLength ) { window.setTimeout( function () { verify( digits.join( '' ) ); }, 0 ); }
		}

		useEffect( function () {
			if ( step !== 'otp' || ! ( 'OTPCredential' in window ) || ! navigator.credentials ) { return undefined; }
			var controller = new AbortController();
			abortRef.current = controller;
			navigator.credentials.get( { otp: { transport: [ 'sms' ] }, signal: controller.signal } ).then( function ( credential ) {
				if ( credential && credential.code ) { fillCode( credential.code ); }
			} ).catch( function () {} );
			return function () { controller.abort(); };
		}, [ step, otpLength ] );

		useEffect( function () {
			if ( step !== 'otp' || countdown <= 0 ) { return undefined; }
			var timer = window.setTimeout( function () { setCountdown( countdown - 1 ); }, 1000 );
			return function () { window.clearTimeout( timer ); };
		}, [ step, countdown ] );

		useEffect( function () {
			if ( ! config.locationEnabled || ! config.locationStatusUrl ) { return undefined; }
			var controller = new AbortController();
			window.fetch( config.locationStatusUrl, { credentials: 'same-origin', cache: 'no-store', signal: controller.signal } ).then( function ( response ) { return response.ok ? response.json() : {}; } ).then( function ( data ) { if ( data.show && data.message ) { setLocationNotice( data.message ); } } ).catch( function () {} );
			return function () { controller.abort(); };
		}, [] );

		useEffect( function () {
			if ( status.type !== 'error' && status.type !== 'success' ) { return undefined; }
			var timer = window.setTimeout( function () { setStatus( { type: 'idle', message: '' } ); }, 5000 );
			return function () { window.clearTimeout( timer ); };
		}, [ status.type, status.message ] );

		function redirectWithToast( url, message ) {
			setStatus( { type: 'success', message: message } );
			window.setTimeout( function () { window.location.assign( url || config.homeUrl ); }, 700 );
		}

		function identify( event ) {
			event.preventDefault();
			if ( ! valid || status.type === 'loading' ) { return; }
			setStatus( { type: 'loading', message: 'در حال بررسی شماره…' } );
			request( config.identifyUrl, { mobile: phone } ).then( function ( data ) {
				setStatus( { type: 'idle', message: '' } );
				if ( data.next === 'registration' ) { setRegistration( { token: '', schema: data.fields || null, values: {}, collected: false } ); setStep( 'registration' ); }
				else if ( data.next === 'password' ) { setStep( 'password' ); }
				else if ( data.next === 'mixed' ) { setStep( 'method' ); }
				else { sendCode(); }
			} ).catch( function ( error ) { setStatus( { type: 'error', message: error.message } ); } );
		}

		function sendCode( event ) {
			if ( event && event.preventDefault ) { event.preventDefault(); }
			if ( ! valid || status.type === 'loading' ) { return; }
			setStatus( { type: 'loading', message: 'در حال ارسال کد تأیید…' } );
			request( config.challengeUrl, { mobile: phone, redirect_to: config.redirectTo || '' } ).then( function ( data ) {
				setChallenge( data.challenge );
				setOtpLength( Number( data.length || 4 ) );
				setCode( [] );
				setCountdown( Number( data.expires_in || 180 ) );
				setStep( 'otp' );
				setStatus( { type: 'success', message: 'کد تأیید ارسال شد.' } );
				window.setTimeout( function () { if ( inputRefs.current[ 0 ] ) { inputRefs.current[ 0 ].focus(); } }, 80 );
			} ).catch( function ( error ) { setStatus( { type: 'error', message: error.message } ); } );
		}

		function verify( suppliedCode ) {
			var value = suppliedCode || code.join( '' );
			if ( value.length !== otpLength || status.type === 'loading' ) { return; }
			if ( abortRef.current ) { abortRef.current.abort(); }
			setStatus( { type: 'loading', message: 'در حال بررسی کد…' } );
			request( config.verifyUrl, { challenge: challenge, code: value } ).then( function ( data ) {
				if ( data.authenticated ) { redirectWithToast( data.redirect, 'ورود موفق بود؛ در حال انتقال…' ); return; }
				if ( data.registration_required ) {
					if ( registration.collected || ! hasRegistrationFields( data.fields ) ) { completeRegistration( data.token, registration.values ); return; }
					setRegistration( { token: data.token, schema: data.fields, values: {}, collected: false } ); setStep( 'registration' ); setStatus( { type: 'success', message: 'شماره موبایل تأیید شد.' } ); return;
				}
				setStatus( { type: 'success', message: data.message || 'شماره موبایل تأیید شد.' } );
			} ).catch( function ( error ) { setStatus( { type: 'error', message: error.message } ); } );
		}

		function passwordLogin( event ) {
			event.preventDefault();
			if ( ! password || status.type === 'loading' ) { return; }
			setStatus( { type: 'loading', message: 'در حال ورود…' } );
			request( config.passwordUrl, { mobile: phone, password: password, redirect_to: config.redirectTo || '' } ).then( function ( data ) { redirectWithToast( data.redirect, 'ورود موفق بود؛ در حال انتقال…' ); } ).catch( function ( error ) { setStatus( { type: 'error', message: error.message } ); } );
		}

		function updateRegistration( key, value ) {
			var values = Object.assign( {}, registration.values ); values[ key ] = value; setRegistration( Object.assign( {}, registration, { values: values } ) );
		}

		function submitRegistration( event ) {
			event.preventDefault();
			var validationMessage = validateRegistration();
			if ( validationMessage ) { setStatus( { type: 'error', message: validationMessage } ); return; }
			if ( ! registration.token ) {
				setRegistration( Object.assign( {}, registration, { collected: true } ) );
				sendCode();
				return;
			}
			completeRegistration( registration.token, registration.values );
		}

		function validateRegistration() {
			var schema = registration.schema || {};
			var fields = schema.registration_fields || {};
			var missing = Object.keys( fields ).some( function ( key ) { return fields[ key ].enabled && fields[ key ].required && ! String( registration.values[ key ] || '' ).trim(); } );
			missing = missing || ( schema.custom_fields || [] ).some( function ( field ) { return field.enabled && field.required && ! String( registration.values[ 'custom_' + field.key ] || '' ).trim(); } );
			if ( missing ) { return 'لطفاً تمام فیلدهای اجباری را تکمیل کنید.'; }
			var passwordValue = String( registration.values.password || '' );
			if ( fields.password && fields.password.enabled && passwordValue && Array.from( passwordValue ).length < 8 ) { return 'رمز عبور باید حداقل ۸ کاراکتر باشد.'; }
			var emailValue = String( registration.values.email || '' ).trim();
			if ( fields.email && fields.email.enabled && emailValue && ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( emailValue ) ) { return 'ایمیل واردشده معتبر نیست.'; }
			var nationalIdValue = String( registration.values.national_id || '' );
			if ( fields.national_id && fields.national_id.enabled && nationalIdValue && ! /^\d{10}$/.test( nationalIdValue ) ) { return 'کد ملی باید دقیقاً ۱۰ رقم باشد.'; }
			return '';
		}

		function completeRegistration( token, values ) {
			setStatus( { type: 'loading', message: 'در حال ساخت حساب…' } );
			request( config.registerUrl, { token: token, fields: values || {} } ).then( function ( data ) { redirectWithToast( data.redirect, 'ثبت‌نام با موفقیت انجام شد؛ در حال انتقال…' ); } ).catch( function ( error ) { setStatus( { type: 'error', message: error.message } ); } );
		}

		function hasRegistrationFields( schema ) {
			if ( ! schema ) { return false; }
			return Object.keys( schema.registration_fields || {} ).some( function ( key ) { return !! schema.registration_fields[ key ].enabled; } ) || ( schema.custom_fields || [] ).some( function ( field ) { return !! field.enabled; } );
		}

		function registrationFields() {
			if ( ! registration.schema ) { return null; }
			var labels = { first_name: 'نام', last_name: 'نام خانوادگی', email: 'ایمیل', national_id: 'کد ملی', password: texts.registration_password_label || 'رمز عبور' };
			var inputs = [];
			Object.keys( registration.schema.registration_fields || {} ).forEach( function ( key ) { var field = registration.schema.registration_fields[ key ]; if ( field.enabled ) { var placeholder = key === 'password' ? ( texts.registration_password_placeholder || field.placeholder || 'حداقل ۸ کاراکتر' ) : ( field.placeholder || '' ); var input = h( 'input', { type: key === 'email' ? 'email' : ( key === 'password' ? ( showRegistrationPassword ? 'text' : 'password' ) : 'text' ), inputMode: key === 'national_id' ? 'numeric' : undefined, autoComplete: key === 'password' ? 'new-password' : undefined, minLength: key === 'password' ? 8 : undefined, maxLength: key === 'national_id' ? 10 : undefined, pattern: key === 'national_id' ? '[0-9۰-۹٠-٩]{10}' : undefined, required: !! field.required, placeholder: placeholder, value: key === 'national_id' ? toFaDigits( registration.values[ key ] || '' ) : ( registration.values[ key ] || '' ), onChange: function ( event ) { updateRegistration( key, key === 'national_id' ? normalize( event.target.value, 10 ) : event.target.value ); } } ); inputs.push( h( 'label', { className: 'loginplus-auth__register-field', key: key }, h( 'span', null, labels[ key ] + ( field.required ? ' *' : '' ) ), key === 'password' ? h( 'span', { className: 'loginplus-auth__password-field' }, input, h( 'button', { type: 'button', 'aria-label': showRegistrationPassword ? 'مخفی کردن رمز عبور' : 'نمایش رمز عبور', 'aria-pressed': showRegistrationPassword, onClick: function () { setShowRegistrationPassword( ! showRegistrationPassword ); } }, showRegistrationPassword ? 'مخفی' : 'نمایش' ) ) : input ) ); } } );
			( registration.schema.custom_fields || [] ).forEach( function ( field ) { if ( field.enabled ) { var key = 'custom_' + field.key; inputs.push( h( 'label', { className: 'loginplus-auth__register-field', key: key }, h( 'span', null, field.label + ( field.required ? ' *' : '' ) ), h( 'input', { type: 'text', required: !! field.required, placeholder: field.placeholder || '', value: registration.values[ key ] || '', onChange: function ( event ) { updateRegistration( key, event.target.value ); } } ) ) ); } } );
			return inputs;
		}

		function updateDigit( index, value ) {
			var digit = normalize( value, 1 );
			var next = code.slice();
			next[ index ] = digit;
			setCode( next );
			if ( digit && index < otpLength - 1 && inputRefs.current[ index + 1 ] ) { inputRefs.current[ index + 1 ].focus(); }
			if ( next.join( '' ).length === otpLength ) { window.setTimeout( function () { verify( next.join( '' ) ); }, 0 ); }
		}

		function otpDescription() {
			var template = texts.otp_description || 'کد ارسال‌شده به شماره {phone} را وارد کنید';
			var parts = template.split( '{phone}' );
			return h( 'p', null, parts[ 0 ], h( 'bdi', { className: 'loginplus-auth__number' }, toFaDigits( formatPhone( phone ) ) ), parts.slice( 1 ).join( '{phone}' ) );
		}

		function countdownText() {
			var minutes = Math.floor( countdown / 60 );
			var seconds = String( countdown % 60 ).padStart( 2, '0' );
			return toFaDigits( minutes + ':' + seconds );
		}

		var isSplitTheme = Number( config.theme || 1 ) === 2;
		var isOptionsTheme = Number( config.theme || 1 ) === 3;
		var backContent = isSplitTheme || isOptionsTheme ? [
			h( 'svg', { key: 'arrow', width: 14, height: 14, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 1.8, strokeLinecap: 'round', strokeLinejoin: 'round', 'aria-hidden': 'true' }, h( 'path', { d: 'M9 18l6-6-6-6' } ) ),
			h( 'span', { key: 'label' }, texts.back_label || 'بازگشت' )
		] : h( 'svg', { width: 20, height: 20, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 2, strokeLinecap: 'round', strokeLinejoin: 'round', 'aria-hidden': 'true' }, h( 'path', { d: 'M9 18l6-6-6-6' } ) );
		return h( 'main', { className: 'loginplus-auth ' + ( isSplitTheme ? 'is-theme-2' : ( isOptionsTheme ? 'is-theme-3' : 'is-theme-1' ) ), dir: 'rtl' },
			h( 'section', { className: 'loginplus-auth__card', 'aria-labelledby': 'loginplus-title' },
				h( 'div', { className: 'loginplus-auth__top' }, h( 'button', { type: 'button', className: 'loginplus-auth__back', 'aria-label': 'بازگشت', onClick: function () { if ( step !== 'phone' ) { setStep( 'phone' ); setStatus( { type: 'idle', message: '' } ); } else { window.history.back(); } } }, backContent ) ),
				h( Logo ),
				step === 'phone' ? h( element.Fragment, null,
					h( 'div', { className: 'loginplus-auth__head' }, h( 'h1', { id: 'loginplus-title' }, texts.title || 'خوش آمدید' ), h( 'p', null, texts.subtitle || 'برای ادامه، شماره موبایل خود را وارد کنید' ) ),
					h( 'form', { noValidate: true, onSubmit: identify }, h( 'label', { className: 'loginplus-auth__label', htmlFor: 'loginplus-phone' }, texts.phone_label || 'شماره موبایل' ), h( 'div', { className: 'loginplus-auth__phone' }, h( 'input', { id: 'loginplus-phone', type: 'tel', inputMode: 'numeric', autoComplete: 'tel-national', value: toFaDigits( formatPhone( phone ) ), placeholder: toFaDigits( texts.phone_placeholder || '0912 345 6789' ), maxLength: 13, onChange: function ( event ) { setPhone( normalize( event.target.value, 11 ) ); } } ) ), h( 'button', { className: 'loginplus-auth__submit', type: 'submit', disabled: ! valid || status.type === 'loading' }, status.type === 'loading' ? 'در حال بررسی…' : texts.continue_button || 'ادامه' ) ),
					isSplitTheme && locationNotice ? h( 'div', { className: 'loginplus-auth__location-notice', role: 'alert' }, h( 'span', { 'aria-hidden': 'true' }, '!' ), h( 'p', null, locationNotice ) ) : null,
					config.termsUrl ? h( 'p', { className: 'loginplus-auth__terms' }, ( texts.terms_prefix || 'ادامه به معنای پذیرش' ) + ' ', h( 'a', { href: config.termsUrl, target: '_blank', rel: 'noopener noreferrer' }, texts.terms_link || 'قوانین و مقررات' ), ' ' + ( texts.terms_suffix || 'است' ) ) : null,
					! isSplitTheme && locationNotice ? h( 'div', { className: 'loginplus-auth__location-notice', role: 'alert' }, h( 'span', { 'aria-hidden': 'true' }, '!' ), h( 'p', null, locationNotice ) ) : null
				) : step === 'method' ? h( element.Fragment, null, h( 'div', { className: 'loginplus-auth__head' }, h( 'h1', { id: 'loginplus-title' }, texts.method_title || 'روش ورود را انتخاب کنید' ), h( 'p', null, h( 'bdi', { className: 'loginplus-auth__number' }, toFaDigits( formatPhone( phone ) ) ) ) ), h( 'div', { className: 'loginplus-auth__methods' }, h( 'button', { type: 'button', onClick: sendCode }, texts.otp_method || 'ورود با کد پیامکی' ), h( 'button', { type: 'button', onClick: function () { setStep( 'password' ); } }, texts.password_method || 'ورود با رمز عبور' ) ) ) : step === 'password' ? h( element.Fragment, null, h( 'div', { className: 'loginplus-auth__head' }, h( 'h1', { id: 'loginplus-title' }, texts.password_method || 'ورود با رمز عبور' ), h( 'button', { type: 'button', className: 'loginplus-auth__change-number', onClick: function () { setStep( 'phone' ); } }, texts.change_phone || 'تغییر شماره' ) ), h( 'form', { onSubmit: passwordLogin }, h( 'label', { className: 'loginplus-auth__label', htmlFor: 'loginplus-password' }, texts.password_label || 'رمز عبور' ), h( 'div', { className: 'loginplus-auth__phone loginplus-auth__password-field' }, h( 'input', { id: 'loginplus-password', type: showPassword ? 'text' : 'password', autoComplete: 'current-password', value: password, placeholder: texts.password_placeholder || '', onChange: function ( event ) { setPassword( event.target.value ); } } ), h( 'button', { type: 'button', 'aria-label': showPassword ? 'مخفی کردن رمز عبور' : 'نمایش رمز عبور', 'aria-pressed': showPassword, onClick: function () { setShowPassword( ! showPassword ); } }, showPassword ? 'مخفی' : 'نمایش' ) ), h( 'button', { className: 'loginplus-auth__submit', type: 'submit', disabled: ! password || status.type === 'loading' }, texts.password_submit || 'ورود به حساب' ) ) ) : step === 'registration' ? h( element.Fragment, null, h( 'div', { className: 'loginplus-auth__head' }, h( 'h1', { id: 'loginplus-title' }, texts.registration_title || 'تکمیل ثبت‌نام' ) ), h( 'form', { className: 'loginplus-auth__registration', noValidate: true, onSubmit: submitRegistration }, registrationFields(), h( 'button', { className: 'loginplus-auth__submit', type: 'submit', disabled: status.type === 'loading' }, registration.token ? ( texts.registration_submit || 'ساخت حساب کاربری' ) : ( texts.continue_button || 'ادامه' ) ) ) ) : h( element.Fragment, null,
					h( 'div', { className: 'loginplus-auth__head' }, h( 'h1', { id: 'loginplus-title' }, texts.otp_title || 'کد تأیید' ), otpDescription(), h( 'button', { type: 'button', className: 'loginplus-auth__change-number', onClick: function () { setStep( 'phone' ); setCode( [] ); setStatus( { type: 'idle', message: '' } ); } }, texts.change_phone || 'تغییر شماره' ) ),
					h( 'form', { noValidate: true, onSubmit: function ( event ) { event.preventDefault(); verify(); } },
						h( 'div', { className: 'loginplus-auth__otp', dir: 'ltr' }, Array.from( { length: otpLength }, function ( unused, index ) { return h( 'input', { key: index, ref: function ( node ) { inputRefs.current[ index ] = node; }, type: 'text', inputMode: 'numeric', autoComplete: index === 0 ? 'one-time-code' : 'off', maxLength: 1, value: toFaDigits( code[ index ] || '' ), 'aria-label': 'رقم ' + toFaDigits( index + 1 ), onChange: function ( event ) { updateDigit( index, event.target.value ); }, onKeyDown: function ( event ) { if ( event.key === 'Backspace' && ! code[ index ] && index > 0 ) { inputRefs.current[ index - 1 ].focus(); } }, onPaste: function ( event ) { event.preventDefault(); fillCode( event.clipboardData.getData( 'text' ) ); } } ); } ) ),
						h( 'button', { className: 'loginplus-auth__submit', type: 'submit', disabled: code.join( '' ).length !== otpLength || status.type === 'loading' }, texts.verify_button || 'تأیید و ادامه' ),
						countdown > 0 ? h( 'p', { className: 'loginplus-auth__countdown' }, 'اعتبار کد ', h( 'bdi', null, countdownText() ) ) : h( 'button', { type: 'button', className: 'loginplus-auth__resend', disabled: status.type === 'loading', onClick: sendCode }, texts.resend_button || 'ارسال مجدد کد' )
					)
				)
			),
			isSplitTheme ? h( 'aside', { className: 'loginplus-auth__visual', 'aria-hidden': 'true' } ) : null,
			isOptionsTheme ? h( 'aside', { className: 'loginplus-auth__options-visual' },
				h( 'div', { className: 'loginplus-auth__visual-badge' }, h( 'span', { 'aria-hidden': 'true' } ), texts.visual_badge || 'ورود سریع و امن' ),
				h( 'h2', null, texts.visual_title || 'همه‌چیز برای شروع آماده است' ),
				h( 'p', null, texts.visual_subtitle || 'با ورود به حساب کاربری، به امکانات و اطلاعات خود دسترسی داشته باشید.' ),
				h( 'div', { className: 'loginplus-auth__orbit', 'aria-hidden': 'true' }, h( 'span', { className: 'is-one' } ), h( 'span', { className: 'is-two' } ), h( 'span', { className: 'is-three' } ), h( 'div', null, h( 'svg', { viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 1.8, strokeLinecap: 'round', strokeLinejoin: 'round' }, h( 'path', { d: 'M12 3 20 6v5c0 5-3.4 8.5-8 10-4.6-1.5-8-5-8-10V6l8-3Z' } ), h( 'path', { d: 'm9 12 2 2 4-5' } ) ) ) ),
				h( 'div', { className: 'loginplus-auth__visual-footer' }, texts.visual_footer || 'امن، سریع و ساده' )
			) : null,
			status.type !== 'idle' && status.message ? h( 'div', { className: 'loginplus-auth__toast is-' + status.type, role: status.type === 'error' ? 'alert' : 'status', 'aria-live': status.type === 'error' ? 'assertive' : 'polite' }, h( 'span', { className: 'loginplus-auth__toast-mark', 'aria-hidden': 'true' }, status.type === 'loading' ? '…' : ( status.type === 'error' ? '!' : '✓' ) ), h( 'span', null, status.message ) ) : null
		);
	}

	var rootNode = document.getElementById( 'loginplus-frontend-root' );
	if ( rootNode ) { element.createRoot( rootNode ).render( h( AuthThemeOne ) ); }
} )( element );
