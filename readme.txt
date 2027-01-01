=== Vouchsmith Coupon Codes for WooCommerce ===
Contributors: flintglade
Tags: woocommerce, coupons, coupon code, bulk coupons, voucher
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Choose the prefix, length and characters of the coupon codes WooCommerce makes, one at a time or in bulk.

== Description ==

Set what your coupon codes look like:

* a prefix and a suffix, such as SPRING- at the start
* 4 to 32 random characters
* letters and numbers without the ones people misread (0, O, 1, I, L), all letters and numbers, letters only, or numbers only
* a hyphen after every few characters, for codes made in bulk

The format is used by the "Generate coupon code" button on WooCommerce's coupon page. It's also used by [Coupon Generator for WooCommerce](https://wordpress.org/plugins/coupon-generator-for-woocommerce/) by Jeroen Sormani, which makes many coupons at once. You can change it there for each batch, so one batch can start with VIP- and the next with SPRING-.

Every code made in bulk is different from the coupons already in your store. When short codes run out, new ones get an extra character.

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

1. Choose the format of your coupon codes.
2. Choose a format for one batch in Coupon Generator for WooCommerce.
3. Press "Generate coupon code" on a coupon.

== Changelog ==

= 1.0.1 =
* Check the store manager’s permission and the bulk form’s security token before using a custom format.

= 1.0.0 =
* First version.
