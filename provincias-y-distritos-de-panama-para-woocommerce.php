<?php
/**
 * Plugin Name: Provincias y Distritos de Panamá para Woocommerce
 * Description: Plugin modificado con las provincias y distritos de Panamá
 * Version: 2.0.0
 * Author: Saúl Morales Pacheco
 * Author URI: https://saulmoralespa.com
 * License: GNU General Public License v3.0
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * WC tested up to: 10.2.2
 * WC requires at least: 8.9
 * Requires at least: 6.0
 * Tested up to: 6.8
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action('plugins_loaded','districts_panama_init');
add_action(
    'before_woocommerce_init',
    function () {
        if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__ );
        }
    }
);

function districts_places_panama_smp_notices($notice): void
{
    ?>
    <div class="error notice">
        <p><?php echo $notice; ?></p>
    </div>
    <?php
}

function districts_panama_init(): void
{

    if (!class_exists('WC_Districts_Places_Panama')) require_once ('includes/districts-places.php');

    /**
     * Instantiate class
     */
    new WC_Districts_Places_Panama(__FILE__);

    add_filter( 'woocommerce_default_address_fields', function( $fields ){
        if ($fields['city']['priority'] < $fields['state']['priority']){
            $state_priority = $fields['state']['priority'];
            $fields['state']['priority'] = $fields['city']['priority'];
            $fields['city']['priority'] = $state_priority;
        }
        return $fields;
    }, 1000, 1 );
}
