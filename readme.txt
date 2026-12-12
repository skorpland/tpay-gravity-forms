=== Tpay for Gravity Forms ===
Contributors: tpay
Tags: tpay, payments, upi, gravityforms, ecommerce
Requires at least: 3.9.2
Tested up to: 5.2.2
Stable tag: 1.1.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Allows you to use Tpay payment gateway with the Gravity Forms plugin.

== Description ==

This is the official Tpay payment gateway add-on for Gravity Forms. It uses seamless Tpay Checkout (`https://api.21t.cc/form/checkout.js`) so customers can pay via UPI, QR, credit/debit cards, netbanking, and wallets without leaving your site.

== Dependencies ==

1. WordPress v3.9.2 or later
2. Gravity Forms v1.9.3 or later
3. PHP v5.6.0 or later with `php-curl` extension enabled

== Installation ==

1. Upload the `tpay-gravity-forms` folder to your `/wp-content/plugins/` directory.
2. Activate **Gravity Forms Tpay Add-On** from the **Plugins** menu in WordPress.
3. Ensure `php-curl` is enabled on your server so the plugin can verify and capture payments with `https://api.21t.cc/api/v1/`.

== Get Your API Credentials ==

Obtain your **Tpay Key** (`Key ID`) and **Tpay Secret** (`Key Secret`) from:
https://21t.cc/payment-gateway/apis/apikey

== Configuration ==

1. Visit **Forms -> Settings -> Tpay** in WordPress Admin.
2. Enter your **Tpay Key** and **Tpay Secret** from https://21t.cc/payment-gateway/apis/apikey and click **Save Settings**.
3. Open your Gravity Form -> **Settings -> Tpay** and create a Tpay payment feed (map your total/amount and customer billing fields).

== Support ==

Visit [https://support.21t.cc](https://support.21t.cc) or [https://21t.cc](https://21t.cc) for support requests, or email integrations@21t.cc.

== License ==

The Tpay Gravity Forms plugin is released under the GPLv2 license, same as WordPress. See the LICENSE file for the complete LICENSE text.
