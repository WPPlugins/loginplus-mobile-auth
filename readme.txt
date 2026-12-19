=== LoginPlus Mobile Auth - لاگین پلاس ===
Contributors: mrazari
Tags: login, register, mobile, otp, woocommerce
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Customizable mobile login and registration with SMS OTP for WordPress and WooCommerce.

== Description ==

LoginPlus Mobile Auth provides a unified, customizable mobile login and registration experience for WordPress and WooCommerce, with a React-based interface.

= Features =

* Mobile number login and registration.
* SMS-based one-time password (OTP) authentication.
* Mobile number and password authentication.
* Customizable authentication forms and registration fields.
* WooCommerce integration.
* Welcome SMS messages.
* Optional Bale Safir integration.
* Optional IP-based country detection using an available Cloudflare country header or local WooCommerce geolocation data. If neither provides a country, no location notice is shown. LoginPlus does not send IP addresses to an external country lookup API.
* Optional hidden WordPress login route.
* Persian language and RTL support.

= Authentication =

LoginPlus creates a WordPress user only after a one-time code has verified control of the submitted mobile number. It creates the account through the standard WordPress user API and establishes the authenticated session using WordPress authentication cookies. Pre-verification responses do not disclose whether a mobile number belongs to an existing account.

= Supported SMS providers =

* Melipayamak (Meli Payamak)
* Faraz SMS (IranPayamak)
* IPPanel
* SMS.ir

SMS delivery requires a separately configured provider account. Third-party service charges may apply.

= Official website and legal documents =

* Plugin website: https://fa.mrazari.com/loginplus/
* LoginPlus Terms of Service: https://fa.mrazari.com/loginplus/terms/
* LoginPlus Privacy Policy: https://fa.mrazari.com/loginplus/privacy/

== Installation ==

1. Upload the `loginplus-mobile-auth` directory to `/wp-content/plugins/`, or install the plugin ZIP through the WordPress Plugins screen.
2. Activate LoginPlus Mobile Auth from the Plugins screen.
3. Open LoginPlus from the WordPress administration menu.

4. Select a supported SMS provider and enter the required credentials, sender information and template or pattern settings, as applicable.
5. Test the SMS gateway to confirm that verification messages can be delivered.
6. Configure the authentication method, login and registration form settings.
7. Explicitly select the account page in LoginPlus general settings if you want to replace its guest authentication form. No account page is selected automatically on fresh activation. In OTP-based modes the original account page remains available until the required SMS provider settings are present. Enable optional checkout integration or other features only as needed.
8. Save the settings and test login and registration before making the authentication flow available to visitors.

== Development ==

The readable React source for the administration and frontend applications is included under `assets/src/admin` and `assets/src/frontend`. Production files are generated into `build/admin` and `build/frontend`.

Prerequisites: Node.js 22.22.2 or newer and npm 10 or newer.

1. Run `npm ci` in the plugin directory.
2. Run `npm run build` to generate production JavaScript, CSS, and WordPress dependency asset files.
3. Run `npm run start` for development builds.

Dependency versions are pinned in `package.json` and `package-lock.json`. The generated files are included so npm is not required on production sites.

== Changelog ==

= 0.1.0 =
* Initial release.

== Third-party resources ==

Vazirmatn font, Copyright 2015 The Vazirmatn Project Authors.
Licensed under the SIL Open Font License 1.1.
Source: https://github.com/rastikerdar/vazirmatn

Estedad font, Copyright The Estedad Project Authors.
Licensed under the SIL Open Font License 1.1.
Source: https://github.com/aminabedi68/Estedad

Shabnam font, Copyright Saber Rastikerdar.
Licensed under the SIL Open Font License 1.1.
Source: https://github.com/rastikerdar/shabnam-font

Tanha font, Copyright Saber Rastikerdar.
Licensed under the SIL Open Font License 1.1.
Source: https://github.com/rastikerdar/tanha-font

== External services ==

LoginPlus uses the following external services for configured authentication and optional functionality. SMS providers require administrator configuration. Review the applicable provider agreements and privacy information before enabling external services.

= Bale Safir =

When the optional Bale setting is enabled, LoginPlus sends the user's Iranian mobile number and the same one-time verification code used by the SMS challenge to Bale Safir. For Safir API v3, the configured API access key and bot ID are also sent. For legacy API v2, the configured client ID and client secret are first sent to Bale to obtain a temporary access token, which is cached locally until shortly before expiry. Bale delivery runs as a complementary channel; a Bale failure does not stop successful SMS authentication. This feature is disabled by default and requires an account with Bale Safir.

* Service: https://safir.bale.ai/gateway
* API endpoints: https://safir.bale.ai/api/v3/send_message, https://safir.bale.ai/api/v2/auth/token, https://safir.bale.ai/api/v2/send_otp
* Provider website: https://bale.ai/
* Terms of Service: https://bale.ai/terms
* Privacy Policy: A separate public privacy policy URL has not been confirmed. Site administrators should review the current Safir service agreement and contact the provider for privacy information before enabling this optional channel.

= IPPanel =

When IPPanel is selected as the SMS provider, LoginPlus sends the recipient mobile number, sender number, pattern code and OTP or welcome-message parameters to IPPanel. It also sends either the configured API key in the authorization header or the configured username and password to authenticate the request. API-key connections use the IPPanel Edge endpoint. Username/password connections use the legacy pattern endpoint for compatibility with existing IPPanel reseller accounts and integrations such as Digits. These requests occur only when an administrator tests the gateway, a site visitor requests an OTP, or the optional welcome message is triggered. LoginPlus does not contact this service merely because the plugin is activated.

* Service: https://ippanel.co/
* API endpoints: https://edge.ippanel.com/v1/api/send, https://ippanel.com/patterns/pattern
* API documentation: https://apidoc.ippanel.com/
* Terms of Service and privacy-related rules: https://ippanel.co/privacy/ (published rules for the ippanel.co service).
* Main panel: https://ippanel.com/login
* Privacy Policy: A separate policy covering the IPPanel Edge and legacy API endpoints has not been confirmed. Administrators should review their account agreement and contact their provider before enabling this integration.

= Faraz SMS (IranPayamak) =

When Faraz SMS (IranPayamak) is selected, LoginPlus sends the administrator's API key in the request header and sends the recipient mobile number, pattern code, configured sender line, pattern parameter names, and OTP or welcome-message values in the request body. A request is made only when an administrator tests this gateway, a visitor requests an OTP, or the optional welcome message is triggered. LoginPlus does not contact this service merely because the plugin is activated.

* Service: https://iranpayamak.com/
* API endpoint: https://api.iranpayamak.com/ws/v1/sms/pattern
* API documentation: https://docs.iranpayamak.com/send-pattern-based-sms-13925177e0
* Terms of Service: https://farazsms.com/terms-conditions/
* Privacy Policy: A separate public privacy policy URL has not been confirmed. Refer to the provider's terms and contact the provider for information about its data handling practices.

= SMS.ir =

When SMS.ir is selected, LoginPlus sends the administrator's API key in the X-API-KEY header and sends the recipient mobile number, template ID, parameter names, and OTP or welcome-message values to the SMS.ir verification endpoint. A request is made only when an administrator tests this gateway, a visitor requests an OTP, or the optional welcome message is triggered. LoginPlus does not contact this service merely because the plugin is activated.

* Service: https://sms.ir/
* API endpoint: https://api.sms.ir/v1/send/verify
* Terms of Service: https://sms.ir/terms-and-conditions/
* Privacy Policy: A separate public privacy policy URL has not been confirmed. Refer to the provider's terms and contact the provider for information about its data handling practices.

= Melipayamak (Meli Payamak) =

When Melipayamak (Meli Payamak) is selected, LoginPlus sends the administrator's configured username and password or API key, the recipient mobile number, body/pattern ID, and OTP or welcome-message parameter values. A request is made only when an administrator tests this gateway, a visitor requests an OTP, or the optional welcome message is triggered. LoginPlus does not contact this service merely because the plugin is activated.

* Service: https://www.melipayamak.com/
* API endpoint: https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber
* Terms of Service: https://www.melipayamak.com/rules/
* Privacy Policy: A separate public privacy policy URL has not been confirmed. Refer to the provider's official terms or contact Melipayamak for information about its data handling practices.

== Credits ==

The optional hidden WordPress login route is inspired by the GPL-licensed WPS Hide Login plugin by WPServeur, NicolasKulka, and wpformation. LoginPlus uses its own implementation and does not modify WordPress core files.
