<?php

use Razorpay\Api\Api;
use Razorpay\PaymentButtonElementor\Errors as BtnErrors;

require_once __DIR__ . '/../includes/rzp-payment-buttons.php';
require_once __DIR__ . '/../includes/errors/payment-button-error-code.php';

class RZP_Button_Action_Elementor
{
    public function __construct()
    {
        $this->razorpay = new RZP_Payment_Button_Elementor_Loader(false);

        $this->api = $this->razorpay->get_razorpay_api_instance();
    }

    /**
     * Generates admin page options using Settings API
    **/
    function process() 
    {
        // admin-post.php dispatches for any logged in user, so authorise here
        if (current_user_can('manage_options') === false)
        {
            wp_die('You are not allowed to perform this action.', 403);
        }

        check_admin_referer('rzp_btn_elementor_action', 'rzp_btn_elementor_nonce');

        $btn_id = isset($_POST['btn_id']) ? sanitize_text_field(wp_unslash($_POST['btn_id'])) : '';
        $action = isset($_POST['btn_action']) ? sanitize_text_field(wp_unslash($_POST['btn_action'])) : '';
        $paged = isset($_POST['paged']) ? max(1, absint($_POST['paged'])) : 1;

        if (RZP_Payment_Button_Elementor_Loader::is_valid_button_id($btn_id) === false)
        {
            wp_die('Invalid payment button id.', 400);
        }

        // The action is used as the SDK method name, only these two are allowed
        if (in_array($action, array('activate', 'deactivate'), true) === false)
        {
            wp_die('Invalid payment button action.', 400);
        }

        $page_url = add_query_arg(
            array(
                'page'  => 'rzp_button_view_elementor',
                'btn'   => $btn_id,
                'paged' => $paged,
            ),
            admin_url('admin.php')
        );

        try
        {
            $this->api->paymentPage->$action($btn_id);
        }
        catch (Exception $e)
        {
            wp_die(
                esc_html(BtnErrors\Payment_Button_Elementor_Error_Code::API_PAYMENT_BUTTON_ACTION_FAILED . ': ' . $e->getMessage()),
                400
            );
        }

        wp_safe_redirect($page_url);
        exit;
    }
}
