<?php

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

require_once __DIR__.'/../razorpay-payment-buttons.php';
require_once __DIR__.'/../razorpay-sdk/Razorpay.php';

use Razorpay\Api\Api;
use Razorpay\Api\Errors;
 
if (! defined('ABSPATH')) exit; // Exit if accessed directly

/**
 * @since 1.1.0
 */
class RazorpayElementsButton extends Widget_Base
{

    /**
     * Retrieve the widget name.
     *
     * @since 1.1.0
     *
     * @access public
     *
     * @return string Widget name.
     */
    public function get_name()
    {
        return 'razorpay_button';
    }

    /**
     * Retrieve the widget title.
     *
     * @since 1.1.0
     *
     * @access public
     *
     * @return string Widget title.
     */
    public function get_title()
    {
        return __('Razorpay Button', 'payments-for-elementor');
    }

    /**
     * Retrieve the widget icon.
     *
     * @since 1.1.0
     *
     * @access public
     *
     * @return string Widget icon.
     */
    public function get_icon()
    {
        return 'fa fa-credit-card-alt';
    }

    /**
     * Retrieve the list of categories the widget belongs to.
     *
     * Used to determine where to display the widget in the editor.
     *
     * Note that currently Elementor supports only one category.
     * When multiple categories passed, Elementor uses the first one.
     *
     * @since 1.1.0
     *
     * @access public
     *
     * @return array Widget categories.
     */
    public function get_categories()
    {
        return array('general');
    }

    /**
     * Register the widget controls.
     *
     * Adds different input fields to allow the user to change and customize the widget settings.
     *
     * @since 3.1.0
     *
     * @access protected
     */
    protected function register_controls()
    {
        $this->start_controls_section(
            'razorpay_button',
            array(
                'label' => __( 'Razorpay Button', 'payments-for-elementor' )
            )
        );

        $this->add_control(
            'select_button',
            [
                'label' => __( 'Select Button', 'plugin-domain' ),
                'type' => Controls_Manager::SELECT,
                'default' => 'select',
                'options' => $this->get_buttons(),
            ]
        );

        $this->end_controls_section();
    }

    /**
     * The button list is the merchant's Razorpay catalog, so it is only loaded
     * for site admins inside wp-admin (which is where the Elementor editor gets
     * its controls from). Controls are also registered while rendering public
     * pages, and there the list is neither needed nor fetched.
     */
    protected function can_list_buttons()
    {
        return (is_admin() === true) and (current_user_can('manage_options') === true);
    }

    public function get_buttons()
    {
        $buttons = array('select' => 'select');

        if ($this->can_list_buttons() === false)
        {
            return $buttons;
        }

        $key = get_option('key_id_field');

        $secret = get_option('key_secret_field');

        if (empty($key) === true or empty($secret) === true)
        {
            $buttons['select'] = __('Set Razorpay Key Id and Secret in plugin settings', 'payments-for-elementor');

            return $buttons;
        }

        // A failure here must never take the page or the editor down with it
        try
        {
            $api = new Api($key, $secret);

            $items = $api->paymentPage->all(['view_type' => 'button', "status" => 'active','count'=> 100]);
        }
        catch (\Exception $e)
        {
            $buttons['select'] = __('Unable to load Razorpay payment buttons', 'payments-for-elementor');

            return $buttons;
        }

        if ($items and isset($items['items']) === true)
        {
            foreach ($items['items'] as $item)
            {
                if (RZP_Payment_Button_Elementor_Loader::is_valid_button_id($item['id']) === false)
                {
                    continue;
                }

                // Elementor prints option labels as raw HTML in the editor
                $buttons[$item['id']] = esc_html($item['title']);
            }
        }

        return $buttons;
    }

    /**
     * Render the widget output on the frontend.
     *
     * Written in PHP and used to generate the final HTML.
     *
     * @since 1.1.0
     *
     * @access protected
     */
    protected function render()
    {
        if (\Elementor\Plugin::instance()->editor->is_edit_mode())
        {
            return;
        }

        $settings = $this->get_settings_for_display();

        if (isset($settings['select_button']) === true)
        {
            if (! function_exists('get_plugin_data'))
            {
                require_once(ABSPATH . 'wp-admin/includes/plugin.php');
            }

            $mod_version = get_plugin_data(plugin_dir_path(__DIR__) . 'razorpay-payment-buttons.php')['Version'];

            $dataPlugin = "wordpress-payment-button-elementor-".$mod_version;
            ?>
            <form>
                <script src="https://cdn.razorpay.com/static/widget/payment-button.js" data-plugin="<?php esc_attr_e($dataPlugin) ?>" data-payment_button_id="<?php esc_attr_e(! empty($settings['select_button']) ? $settings['select_button'] : '' ); ?>"> </script>
            </form>
            <?php
        }
    }

    /**
     * Render the widget output in the editor.
     *
     * Written as a Backbone JavaScript template and used to generate the live preview.
     *
     * @since 2.9.0
     *
     * @access protected
     */
    protected function content_template()
    {
        ?>
            <# if ( settings.select_button === 'select') { #>
                <div class="elementor-counter-title">Please select payment button.</div>
            <# } else { #>
                <img src=" <?php echo esc_url(plugin_dir_url(__FILE__).'../public/image/elementorSVG.svg');?>" alt="Razorpay" >
            <# } #>
        <?php
    }
}
