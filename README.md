# Vouchsmith Coupon Codes for WooCommerce

Choose the prefix, length and characters of the coupon codes WooCommerce makes. It works with the "Generate coupon code" button on WooCommerce's coupon page and with bulk codes from [Coupon Generator for WooCommerce](https://wordpress.org/plugins/coupon-generator-for-woocommerce/).

To try it, download the zip from [Releases](https://github.com/flintglade-tools/coupon-code-format/releases), then upload it under Plugins > Add New Plugin. Settings are under Marketing > Coupon code format.

`tests/run.sh` starts a WordPress with all three plugins, makes about 10,600 coupons and checks the codes. It needs `@wp-playground/cli` from npm.
