=== Vouchsmith Coupon Codes for WooCommerce ===
Contributors: flintglade
Tags: woocommerce, coupons, coupon code, bulk coupons, voucher
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Choose the prefix, length and characters of the coupon codes WooCommerce makes, one at a time or in bulk.

== Description ==

WooCommerce can make up a coupon code for you, but you can't choose what it looks like without writing code. This plugin adds a settings page where you set:

* a prefix and a suffix, such as SPRING- at the start
* how many random characters follow, from 4 to 32
* which characters are used: letters and numbers without the ones people misread (0, O, 1, I, L), all letters and numbers, letters only, or numbers only
* a hyphen after every few characters, for codes made in bulk

= Where it applies =

* The "Generate coupon code" button on WooCommerce's own coupon page.
* [Coupon Generator for WooCommerce](https://wordpress.org/plugins/coupon-generator-for-woocommerce/) by Jeroen Sormani, which makes many coupons at once. The same choices appear among its generator options, so each batch can have its own prefix. That plugin always makes codes like XXXX-XXXX-XXXX by itself.

This plugin isn't made by or connected with WooCommerce or the author of Coupon Generator for WooCommerce.

= No repeated codes =

Codes made in bulk are checked against the coupons already in your store, so none is made twice. If there are too few short codes left for a batch, the plugin adds a character. The random characters come from PHP's cryptographically secure generator.

The plugin sends nothing to any other site. Its only stored data is the format you choose, which is removed when you delete the plugin.

== Installation ==

1. Install and activate the plugin. WooCommerce must be active.
2. Go to Marketing > Coupon code format, choose a format and save it.

== Frequently Asked Questions ==

= Can it change codes I've already made? =

No. It only affects new coupons.

= Why are codes made in bulk in lowercase? =

Coupon Generator for WooCommerce saves codes in lowercase. WooCommerce ignores case, so a customer can type VIP-UW27-RR35 or vip-uw27-rr35.

= Why can't I use spaces or a percent sign in the prefix? =

The bulk generator turns those into other characters when it saves the coupon, so the code you printed wouldn't match the one in the store. Letters, numbers, hyphens and underscores stay as they are.

= Are the codes case-sensitive? =

No. WooCommerce treats SPRING-7KQP and spring-7kqp as the same coupon.

== Screenshots ==

1. The settings page, with an example of a code.
2. The same choices for one batch in Coupon Generator for WooCommerce.
3. The "Generate coupon code" button on WooCommerce's coupon page.

== Changelog ==

= 1.0.0 =
* First version.
