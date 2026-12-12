<?php

require_once ('tpay-sdk/Tpay.php');

use Tpay\Api\Api;
use Tpay\Api\Errors;

GFForms::include_payment_addon_framework();

class GFTpay extends GFPaymentAddOn
{
    /**
     * Tpay plugin config key ID and key secret
     */
    const GF_TPAY_KEY                  = 'gf_tpay_key';
    const GF_TPAY_SECRET               = 'gf_tpay_secret';

    /**
     * Tpay API attributes
     */
    const TPAY_ORDER_ID                = 'tpay_order_id';
    const TPAY_PAYMENT_ID              = 'tpay_payment_id';
    const TPAY_SIGNATURE               = 'tpay_signature';

    /**
     * Cookie set for one day
     */
    const COOKIE_DURATION                  = 86400;

    /**
     * Customer related fields
     */
    const CUSTOMER_FIELDS_NAME             = 'name';
    const CUSTOMER_FIELDS_EMAIL            = 'email';
    const CUSTOMER_FIELDS_CONTACT          = 'contact';

    // TODO: Check if all the variables below are needed

    /**
     * @var string Version of current plugin
     */
    protected $_version                    = GF_TPAY_VERSION;

    /**
     * @var string Minimum version of gravity forms
     */
    protected $_min_gravityforms_version   = '1.9.3';

    /**
     * @var string URL-friendly identifier used for form settings, add-on settings, text domain localization...
     */
    protected $_slug                       = 'tpay-gravity-forms';

    /**
     * @var string Relative path to the plugin from the plugins folder. Example "gravityforms/gravityforms.php"
     */
    protected $_path                       = 'tpay-gravity-forms/tpay.php';

    /**
     * @var string Full path the the plugin. Example: __FILE__
     */
    protected $_full_path                  = __FILE__;

    /**
     * @var string URL to the Gravity Forms website. Example: 'http://www.gravityforms.com' OR affiliate link.
     */
    protected $_url                        = 'http://www.gravityforms.com';

    /**
     * @var string Title of the plugin to be used on the settings page, form settings and plugins page. Example: 'Gravity Forms MailChimp Add-On'
     */
    protected $_title                      = 'Gravity Forms Tpay Add-On';

    /**
     * @var string Short version of the plugin title to be used on menus and other places where a less verbose string is useful. Example: 'MailChimp'
     */
    protected $_short_title                = 'Tpay';

    /**
     * Defines if the payment add-on supports callbacks.
     *
     * If set to true, callbacks/webhooks/IPN will be enabled and the appropriate database table will be created.
     *
     * @since  Unknown
     * @access protected
     *
     * @used-by GFPaymentAddOn::upgrade_payment()
     *
     * @var bool True if the add-on supports callbacks. Otherwise, false.
     */
    protected $_supports_callbacks         = true;


    /**
     * If true, feeds will be processed asynchronously in the background.
     *
     * @since 2.2
     * @var bool
     */
    public $_async_feed_processing         = false;

    // --------------------------------------------- Permissions Start -------------------------------------------------

    /**
     * @var string|array A string or an array of capabilities or roles that have access to the settings page
     */
    protected $_capabilities_settings_page = 'gravityforms_tpay';

    /**
     * @var string|array A string or an array of capabilities or roles that have access to the form settings
     */
    protected $_capabilities_form_settings = 'gravityforms_tpay';

    /**
     * @var string|array A string or an array of capabilities or roles that can uninstall the plugin
     */
    protected $_capabilities_uninstall     = 'gravityforms_tpay_uninstall';

    // --------------------------------------------- Permissions End ---------------------------------------------------

    /**
     * @var bool Used by Rocketgenius plugins to activate auto-upgrade.
     * @ignore
     */
    protected $_enable_rg_autoupgrade      = true;

    /**
     * @var GFTpay
     */
    private static $_instance              = null;

    public static function get_instance()
    {
        if (self::$_instance === null)
        {
            self::$_instance = new GFTpay();
        }

        return self::$_instance;
    }

    public function init_frontend()
    {
        parent::init_frontend();
        add_action('gform_after_submission', array($this, 'generate_tpay_order'), 10, 2);
    }

    public function plugin_settings_fields()
    {
        return array(
            array(
                'title'               => 'tpay_settings',
                'fields'              => array(
                    array(
                        'name'        => self::GF_TPAY_KEY,
                        'label'       => esc_html__('Tpay Key', $this->_slug),
                        'type'        => 'text',
                        'class'       => 'medium',
                    ),
                    array(
                        'name'        => self::GF_TPAY_SECRET,
                        'label'       => esc_html__('Tpay Secret', $this->_slug),
                        'type'        => 'text',
                        'class'       => 'medium',
                    ),
                    array(
                        'type'        => 'save',
                        'messages'    => array(
                            'success' => esc_html__('Settings have been updated.', $this->_slug)
                        ),
                    ),
                ),
            ),
        );
    }

    public function get_customer_fields($form, $feed, $entry)
    {
        $fields = array();

        $billing_fields = $this->billing_info_fields();

        foreach ($billing_fields as $field)
        {
            $field_id = $feed['meta']['billingInformation_' . $field['name']];

            $value = $this->get_field_value($form, $entry, $field_id);

            $fields[$field['name']] = $value;
        }

        return $fields;
    }

    public function callback()
    {
        $tpayOrderId = isset($_COOKIE[self::TPAY_ORDER_ID]) ? sanitize_text_field($_COOKIE[self::TPAY_ORDER_ID]) : '';

        $key = $this->get_plugin_setting(self::GF_TPAY_KEY);

        $secret = $this->get_plugin_setting(self::GF_TPAY_SECRET);

        $api = new Api($key, $secret);

        if ($tpayOrderId === '')
        {
            return array(
                'type'  => 'fail_payment',
                'error' => 'Missing Tpay order reference cookie.',
            );
        }

        try
        {
            $order = $api->order->fetch($tpayOrderId);
        }
        catch (\Exception $e)
        {
            $action = array(
                'type'  => 'fail_payment',
                'error' => $e->getMessage()
            );

            return $action;
        }

        $entryId = $order['order_id'];

        $entry = GFAPI::get_entry($entryId);

        $attributes = $this->get_callback_attributes();

        $action = array(
            'id'             => $attributes[self::TPAY_PAYMENT_ID],
            'type'           => 'fail_payment',
            'transaction_id' => $attributes[self::TPAY_PAYMENT_ID],
            'amount'         => $entry['payment_amount'],
            'entry_id'       => $entry['id'],
            'error'          => 'Payment Failed',
        );

        $success = false;

        if ((empty($entry) === false) and
            (empty($attributes[self::TPAY_PAYMENT_ID]) === false) and
            (empty($attributes[self::TPAY_SIGNATURE]) === false))
        {
            try
            {
                $api->utility->verifyPaymentSignature($attributes);

                $success = true;
            }
            catch (Errors\SignatureVerificationError $e)
            {
                $action['error'] = $e->getMessage();

                return $action;
            }
        }

        if ($success === true)
        {
            $action['type'] = 'complete_payment';

            $action['error'] = null;
        }

        return $action;
    }

    public function get_callback_attributes()
    {
        return array(
            self::TPAY_ORDER_ID   => $_COOKIE[self::TPAY_ORDER_ID],
            self::TPAY_PAYMENT_ID => sanitize_text_field(rgpost(self::TPAY_PAYMENT_ID)),
            self::TPAY_SIGNATURE  => sanitize_text_field(rgpost(self::TPAY_SIGNATURE)),
        );
    }

    public function post_callback($callback_action, $callback_result)
    {
        $entry = null;

        $feed = null;

        if (isset($callback_action['entry_id']) === true)
        {
            $entry = GFAPI::get_entry($callback_action['entry_id']);

            $feed  = $this->get_payment_feed($entry);
        }
        if ($callback_action['type'] === 'fail_payment')
        {
            do_action('gform_tpay_fail_payment', $entry, $feed);

            echo $callback_action['error'];
        }
        else
        {

            do_action('gform_tpay_complete_payment', $callback_action['transaction_id'],
                $callback_action['amount'], $entry, $feed);

            echo ' Payment Successful. You transaction_id is ' . $callback_action['transaction_id'];
        }
    }

    public function generate_tpay_form($entry, $form)
    {
        $feed = $this->get_payment_feed($entry, $form);

        $customerFields = $this->get_customer_fields($form, $feed, $entry);

        $key = $this->get_plugin_setting(self::GF_TPAY_KEY);

        $gfCurrency = strtoupper((string) ($entry['currency'] ?: 'INR'));
        $gfAmount = (float) ($entry['payment_amount'] ?? 0);
        $checkoutAmount = ($gfCurrency === 'INR')
            ? number_format($gfAmount, 2, '.', '')
            : (int) round($gfAmount * 100);

        $tpayArgs = array(
            'key'         => $key,
            'name'        => get_bloginfo('name'),
            'amount'      => $checkoutAmount,
            'currency'    => $gfCurrency,
            'description' => $form['description'] ?? '',
            'prefill'     => array(
                'name'    => $customerFields[self::CUSTOMER_FIELDS_NAME] ?? '',
                'email'   => $customerFields[self::CUSTOMER_FIELDS_EMAIL] ?? '',
                'contact' => $customerFields[self::CUSTOMER_FIELDS_CONTACT] ?? '',
            ),
            'notes'       => array(
                'gravity_forms_order_id' => $entry['id']
            ),
            'order_id'    => $entry[self::TPAY_ORDER_ID],
            'integration' => 'gravityforms',
        );

        wp_enqueue_script('tpay_script',
                          plugin_dir_url(__FILE__). 'script.js',
                          array('checkout')
        );

        wp_localize_script('tpay_script',
                           'tpay_script_vars',
                           array(
                               'data' => $tpayArgs
                           )
        );

        wp_register_script('checkout',
                           'https://api.21t.cc/form/checkout.js',
                           null,
                           null
        );

        wp_enqueue_script('checkout');

        $redirect_url = '?page=gf_tpay_callback';

        return $this->generate_order_form($redirect_url);
    }

    function generate_order_form($redirect_url)
    {
        $html = <<<EOT
<form id ='tpayform' name='tpayform' action="$redirect_url" method='POST'>
    <input type='hidden' name='tpay_payment_id' id='tpay_payment_id'>
    <input type='hidden' name='tpay_signature'  id='tpay_signature' >
</form>
<p id='msg-tpay-success'  style='display:none'>
    Please wait while we are processing your payment.
</p>
<p>
    <button id='btn-tpay'>Pay With Tpay</button>
    <button id='btn-tpay-cancel' onclick='document.tpayform.submit()'>Cancel</button>
</p>
EOT;
        return $html;
    }

    public function is_callback_valid()
    {
        // Will check if the return url is valid
        if (rgget('page') !== 'gf_tpay_callback')
        {
            return false;
        }

        return true;
    }

    public function generate_tpay_order($entry, $form)
    {
        //gravity form method to get value of payment_amount key from entry
        $paymentAmount = rgar($entry, 'payment_amount' );

        //It will be null first time in the entry
        if (empty($paymentAmount) === true)
        {
            $paymentAmount = GFCommon::get_order_total($form, $entry);
            gform_update_meta($entry['id'], 'payment_amount', $paymentAmount);
            $entry['payment_amount'] = $paymentAmount;
        }

        $key = $this->get_plugin_setting(self::GF_TPAY_KEY);

        $secret = $this->get_plugin_setting(self::GF_TPAY_SECRET);

        $api = new Api($key, $secret);

        $data = array(
            'order_id'        => (string) $entry['id'],
            'amount'          => round((float) $paymentAmount, 2),
            'currency'        => strtoupper((string) ($entry['currency'] ?: 'INR')),
            'payment_capture' => 1
        );

        try
        {
            $tpayOrder = $api->order->create($data);
            $createdOrderId = (string) ($tpayOrder['id'] ?? $entry['id']);
        }
        catch (\Exception $e)
        {
            $createdOrderId = (string) $entry['id'];
        }

        gform_update_meta($entry['id'], self::TPAY_ORDER_ID, $createdOrderId);

        $entry[self::TPAY_ORDER_ID] = $createdOrderId;

        GFAPI::update_entry($entry);

        setcookie(self::TPAY_ORDER_ID, $entry[self::TPAY_ORDER_ID],
            time() + self::COOKIE_DURATION, COOKIEPATH, COOKIE_DOMAIN, false, true);

        echo $this->generate_tpay_form($entry, $form);
    }

    public function billing_info_fields()
    {
        $fields = array(
            array( 'name' => self::CUSTOMER_FIELDS_NAME, 'label' => esc_html__( 'Name', 'gravityforms' ), 'required' => false ),
            array( 'name' => self::CUSTOMER_FIELDS_EMAIL, 'label' => esc_html__( 'Email', 'gravityforms' ), 'required' => false ),
            array( 'name' => self::CUSTOMER_FIELDS_CONTACT, 'label' => esc_html__( 'Phone', 'gravityforms' ), 'required' => false ),
        );

        return $fields;
    }

    public function init()
    {
        add_filter( 'gform_notification_events', array( $this, 'notification_events' ), 10, 2 );

        // Supports frontend feeds.
        $this->_supports_frontend_feeds = true;

        parent::init();

    }

    // Added custom event to provide option to chose event to send notifications.
    public function notification_events($notification_events, $form)
    {
        $has_tpay_feed = function_exists( 'gf_tpay' ) ? gf_tpay()->get_feeds( $form['id'] ) : false;

        if ($has_tpay_feed) {
            $payment_events = array(
                'complete_payment'          => __('Payment Completed', 'gravityforms'),
            );

            return array_merge($notification_events, $payment_events);
        }

        return $notification_events;

    }

    //Add post payment action after payment success.
    public function post_payment_action($entry, $action)
    {
        $form = GFAPI::get_form( $entry['form_id'] );

        GFAPI::send_notifications( $form, $entry, rgar( $action, 'type' ) );
    }

}
