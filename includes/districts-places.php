<?php

class WC_Districts_Places_Panama
{

    const VERSION = '2.0.0';
    const CODE_COUNTRY = 'PA';
    private static ?array $districts;

    /**
     * Construct class
     */

    public static string $file;
    public static string $plugin_path;
    public static string $plugin_url;

    public function __construct($file)
    {
        self::$file = $file;
        $this->init();
    }

    /**
     * WC init
     */
    public function init(): void
    {
        $this->	init_districts();
    }

    /**
     * WC States init
     */
    public function init_districts(): void
    {
        add_filter( 'woocommerce_billing_fields', array( $this, 'wc_billing_fields' ), 10, 2 );
        add_filter( 'woocommerce_shipping_fields', array( $this, 'wc_shipping_fields' ), 10, 2 );
        add_filter( 'woocommerce_form_field_city', array( $this, 'wc_form_field_city' ), 10, 4 );

        add_action( 'wp_enqueue_scripts', array( $this, 'load_scripts' ) );
    }

    /**
     * Modify billing field
     * @param array $fields
     * @param string $country
     * @return array
     */
    public function wc_billing_fields( array $fields, string $country ): array
    {
        $fields['billing_city']['type'] = 'city';

        return $fields;
    }

    /**
     * Modify shipping field
     * @param array $fields
     * @param string $country
     * @return array
     */
    public function wc_shipping_fields( array $fields, string $country ): array
    {
        $fields['shipping_city']['type'] = 'city';

        return $fields;
    }

    /**
     * Implement places/city field
     * @param string $field
     * @param string $key
     * @param mixed $args
     * @param string $value
     * @return string
     */
    public function wc_form_field_city(string $field, string $key, mixed $args, string $value ): string
    {
// Do we need a clear div?
        if ( ( ! empty( $args['clear'] ) ) ) {
            $after = '<div class="clear"></div>';
        } else {
            $after = '';
        }

// Required markup
        if ( $args['required'] ) {
            $args['class'][] = 'validate-required';
            $required = ' <abbr class="required" title="' . esc_attr__( 'required', 'woocommerce'  ) . '">*</abbr>';
        } else {
            $required = '';
        }

// Custom attribute handling
        $custom_attributes = array();

        if ( ! empty( $args['custom_attributes'] ) && is_array( $args['custom_attributes'] ) ) {
            foreach ( $args['custom_attributes'] as $attribute => $attribute_value ) {
                $custom_attributes[] = esc_attr( $attribute ) . '="' . esc_attr( $attribute_value ) . '"';
            }
        }

// Validate classes
        if ( ! empty( $args['validate'] ) ) {
            foreach( $args['validate'] as $validate ) {
                $args['class'][] = 'validate-' . $validate;
            }
        }

// field p and label
        $field  = '<p class="form-row ' . esc_attr( implode( ' ', $args['class'] ) ) .'" data-priority="'.esc_attr__($args['priority']).'"  id="' . esc_attr( $args['id'] ) . '_field">';
        if ( $args['label'] ) {
            $field .= '<label for="' . esc_attr( $args['id'] ) . '" class="' . esc_attr( implode( ' ', $args['label_class'] ) ) .'">' . $args['label']. $required . '</label>';
        }

        // Get Country
        $country_key = $key == 'billing_city' ? 'billing_country' : 'shipping_country';
        $current_cc  = WC()->checkout->get_value( $country_key );

        $state_key = $key == 'billing_city' ? 'billing_state' : 'shipping_state';
        $current_sc  = WC()->checkout->get_value( $state_key );

        // Get country places
        $districts = self::get_districts( $current_cc );

        if ( is_array( $districts ) ) {

            $field .= '<select name="' . esc_attr( $key ) . '" id="' . esc_attr( $args['id'] ) . '" class="city_select ' . esc_attr( implode( ' ', $args['input_class'] ) ) .'" ' . implode( ' ', $custom_attributes ) . ' placeholder="' . esc_attr( $args['placeholder'] ) . '">';

            $field .= '<option value="">'. __( 'Select an option&hellip;', 'woocommerce' ) .'</option>';

            if ( $current_sc ) {
                $dropdown_places = $districts[ $current_sc ];
            } else if (isset($districts[0])) {
                $dropdown_places = array_reduce( $districts, 'array_merge', array() );
                sort( $dropdown_places );
            } else {
                $dropdown_places = $districts;
            }

            if (is_array( $dropdown_places )) {
                foreach ( $dropdown_places as $city_name ) {
                    if(!is_array($city_name)) {
                        $field .= '<option value="' . esc_attr( $city_name ) . '" '.selected( $value, $city_name, false ) . '>' . $city_name .'</option>';
                    }
                }
            }

            $field .= '</select>';

        } else {

            $field .= '<input type="text" class="input-text ' . esc_attr( implode( ' ', $args['input_class'] ) ) .'" value="' . esc_attr( $value ) . '"  placeholder="' . esc_attr( $args['placeholder'] ) . '" name="' . esc_attr( $key ) . '" id="' . esc_attr( $args['id'] ) . '" ' . implode( ' ', $custom_attributes ) . ' />';
        }

        // field description and close wrapper
        if ( $args['description'] ) {
            $field .= '<span class="description">' . esc_attr( $args['description'] ) . '</span>';
        }

        $field .= '</p>' . $after;

        return $field;
    }

    /**
     * Get districts
     * @param string|null $p_code(default:)
     * @return array|null
     */
    public static function get_districts(string $p_code = null ): ?array
    {
        if ( empty( self::$districts ) ) {
            self::load_country_districts();
        }

        if ( ! is_null( $p_code ) ) {
            return self::$districts[$p_code] ?? null;
        } else {
            return self::$districts;
        }
    }
    /**
     * Get country places
     */
    public static function load_country_districts(): void
    {
        global $districts;

        if ( ! isset( $districts[self::CODE_COUNTRY] ) && file_exists( self::get_plugin_path() . '/districts/' . self::CODE_COUNTRY . '.php' ) ) {
            include( self::get_plugin_path() . '/districts/' . self::CODE_COUNTRY . '.php' );
        }

        self::$districts = $districts;
    }


    /**
     * Load scripts
     */
    public function load_scripts(): void
    {
        $is_page = is_cart() || is_checkout() || is_wc_endpoint_url( 'edit-address' );
        if ( $is_page ) {
            $city_select_path = self::get_plugin_url() . 'js/district-select.js';
            wp_enqueue_script( 'wc-city-select-pa', $city_select_path, array( 'jquery', 'wc-country-select'), self::VERSION, ['strategy' => 'defer'] );

            $districts = json_encode( self::get_districts() );
            wp_localize_script( 'wc-city-select-pa', 'wc_city_select_params_pa', array(
                'cities' => $districts,
                'i18n_select_city_text' => esc_attr__( 'Select an option&hellip;', 'woocommerce' ),
                'codeCountry' => self::CODE_COUNTRY,
                'sucursals' => include(self::get_plugin_path() . '/includes/sucursals.php')
            ) );
        }
    }

    /**
     * Get plugin root path
     * @return string
     */
    private static function get_plugin_path(): string
    {
        if (isset(self::$plugin_path)) {
            return self::$plugin_path;
        }
        $path = self::$plugin_path = plugin_dir_path( self::$file );

        return untrailingslashit($path);
    }

    /**
     * Get plugin url
     * @return string
     */
    public function get_plugin_url(): string
    {

        if (isset(self::$plugin_url)) {
            return self::$plugin_url;
        }

        return self::$plugin_url = plugin_dir_url( self::$file );
    }
}