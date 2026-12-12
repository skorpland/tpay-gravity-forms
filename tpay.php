<?php

/*
Plugin Name: Gravity Forms for Tpay
Plugin URI: http://www.gravityforms.com
Description: Integrates Gravity Forms with Tpay Payments, enabling end users to purchase goods and services through Gravity Forms.
Version: 1.0
Author: tpay
Text Domain: tpay-gravity-forms
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

== Description ==

This is the official Tpay payment gateway plugin for Gravity Forma. Allows you to accept credit cards, debit cards, netbanking and wallet with the gravity form plugin. It uses a seamles integration, allowing the customer to pay on your website without being redirected away from your website.

*/

define('GF_TPAY_VERSION', '1.0');

add_action('gform_loaded', array('GF_Tpay_Bootstrap', 'load'), 5);

class GF_Tpay_Bootstrap
{
    public static function load()
    {
        if (method_exists('GFForms', 'include_payment_addon_framework') === false)
        {
            return;
        }

        require_once('class-gf-tpay.php');

        GFAddOn::register('GFTpay');

        add_filter('gform_currencies', function (array $currencies) {
            $currencies['USD'] = array(
                'name'               => __( 'US Dollar', 'gravityforms' ),
                'symbol_left'        => '$',
                'symbol_right'       => '',
                'symbol_padding'     => ' ',
                'thousand_separator' => ',',
                'decimal_separator'  => '.',
                'decimals'           => 2
            );

            return $currencies;
        });
    }
}

function gf_tpay()
{
    return GFTpay::get_instance();
}
