( function($) {

    // wc_city_select_params_pa is required to continue, ensure the object exists
    // wc_country_select_params is used for select2 texts. This one is added by WC
    if ( typeof wc_country_select_params === 'undefined' || typeof wc_city_select_params_pa === 'undefined' ) {
        return false;
    }

    function getEnhancedSelectFormatString() {
        return  {
            formatMatches: function( matches ) {
                if ( 1 === matches ) {
                    return wc_country_select_params.i18n_matches_1;
                }

                return wc_country_select_params.i18n_matches_n.replace( '%qty%', matches );
            },
            formatNoMatches: function() {
                return wc_country_select_params.i18n_no_matches;
            },
            formatAjaxError: function() {
                return wc_country_select_params.i18n_ajax_error;
            },
            formatInputTooShort: function( input, min ) {
                const number = min - input.length;

                if ( 1 === number ) {
                    return wc_country_select_params.i18n_input_too_short_1;
                }

                return wc_country_select_params.i18n_input_too_short_n.replace( '%qty%', number );
            },
            formatInputTooLong: function( input, max ) {
                const number = input.length - max;

                if ( 1 === number ) {
                    return wc_country_select_params.i18n_input_too_long_1;
                }

                return wc_country_select_params.i18n_input_too_long_n.replace( '%qty%', number );
            },
            formatSelectionTooBig: function( limit ) {
                if ( 1 === limit ) {
                    return wc_country_select_params.i18n_selection_too_long_1;
                }

                return wc_country_select_params.i18n_selection_too_long_n.replace( '%qty%', limit );
            },
            formatLoadMore: function() {
                return wc_country_select_params.i18n_load_more;
            },
            formatSearching: function() {
                return wc_country_select_params.i18n_searching;
            }
        };
    }

    // Select2 Enhancement if it exists
    if ( $().selectWoo ) {
        const wc_city_select_select2 = function() {
            $( 'select.city_select:visible' ).each( function() {
                const select2_args = $.extend({
                    placeholderOption: 'first',
                    width: '100%'
                }, getEnhancedSelectFormatString() );
                $( this ).selectWoo( select2_args );
            });
        };

        wc_city_select_select2();

        $( document.body ).bind( 'city_to_select', function() {
            wc_city_select_select2();
        });
    }

    /* City select boxes */
    const cities_json = wc_city_select_params_pa.cities.replace( /&quot;/g, '"' );
    const codeCountry = wc_city_select_params_pa.codeCountry;
    const cities = $.parseJSON( cities_json );
    const elBodyDPWoo = $( 'body' );

    elBodyDPWoo.on( 'country_to_state_changing', function(e, country, $container) {
        const $statebox = $container.find( '#billing_state, #shipping_state, #calc_shipping_state, #vendor_state' );
        const state = $statebox.val();
        $( document.body ).trigger( 'state_changing', [country, state, $container ] );
    });

    elBodyDPWoo.on( 'change', 'select.state_select, #calc_shipping_state', function() {
        const $container = $( this ).closest( 'div.woocommerce-billing-fields, div.woocommerce-shipping-fields, form.woocommerce-shipping-calculator, form.mvx_shop_settings_form' );
        const country = $container.find( '#billing_country, #shipping_country, #calc_shipping_country, #vendor_country' ).val();
        const state = $( this ).val();
        $( document.body ).trigger( 'state_changing', [country, state, $container ] );
    });

    elBodyDPWoo.on( 'state_changing', function(e, country, state, $container) {
        const $citybox = $container.find( '#billing_city, #shipping_city, #calc_shipping_city, #vendor_city' );

        if(country !== codeCountry) {
            cityToInput( $citybox );
            return;
        }

        if ( cities[ country ] ) {
            /* if the country has no states */
            if( cities[country] instanceof Array) {
                cityToSelect( $citybox, cities[ country ] );
            } else if ( state ) {
                if ( cities[ country ][ state ] ) {
                    cityToSelect( $citybox, cities[ country ][ state ], state );
                } else {
                    cityToInput( $citybox );
                }
            } else {
                disableCity( $citybox );
            }
        } else {
            cityToInput( $citybox );
        }
    });

    /* Ajax replaces .cart_totals (child of .cart-collaterals) on shipping calculator */
    if ( $( '.cart-collaterals' ).length && $( '#calc_shipping_state' ).length ) {
        const calc_observer = new MutationObserver( function() {
            $( '#calc_shipping_state' ).change();
        });
        calc_observer.observe( document.querySelector( '.cart-collaterals' ), { childList: true });
    }

    function cityToInput( $citybox ) {
        if ( $citybox.is('input') ) {
            $citybox.prop( 'disabled', false );
            return;
        }

        const input_name = $citybox.attr( 'name' );
        const input_id = $citybox.attr( 'id' );
        const placeholder = $citybox.attr( 'placeholder' );

        $citybox.parent().find( '.select2-container' ).remove();

        $citybox.replaceWith( '<input type="text" class="input-text" name="' + input_name + '" id="' + input_id + '" placeholder="' + placeholder + '" />' );
    }

    function disableCity( $citybox ) {
        $citybox.val( '' ).change();
        $citybox.prop( 'disabled', true );
    }

    function cityToSelect( $citybox, current_cities, state = '' ) {
        const value = $citybox.val();

        if ( $citybox.is('input') ) {
            const input_name = $citybox.attr( 'name' );
            const input_id = $citybox.attr( 'id' );
            const placeholder = $citybox.attr( 'placeholder' );

            $citybox.replaceWith( '<select name="' + input_name + '" id="' + input_id + '" class="city_select" placeholder="' + placeholder + '"></select>' );
            //we have to assign the new object, because of replaceWith
            $citybox = $('#'+input_id);
        } else {
            $citybox.prop( 'disabled', false );
        }

        const sucursals = wc_city_select_params_pa.sucursals;
        const sucursalsOfState = sucursals[state] ?? [];
        current_cities = current_cities.filter(city => !sucursalsOfState.includes(city));

        let options = '';
        options = getCitiesOptions(sucursalsOfState, true);
        options += getCitiesOptions(current_cities);

        $citybox.html( '<option value="">' + wc_city_select_params_pa.i18n_select_city_text + '</option>' + options );

        if ( $('option[value="'+value+'"]', $citybox).length ) {
            $citybox.val( value ).change();
        } else {
            $citybox.val( '' ).change();
        }

        $( document.body ).trigger( 'city_to_select' );
    }

    function getCitiesOptions( cities, isScurusal = false) {
        let options = '';
        for( const index in cities ) {
            if ( cities.hasOwnProperty( index ) ) {
                const cityName = cities[ index ];
                let option = '<option value="' + cityName + '">' + cityName + '</option>';
                const indexCity = cities.indexOf(cityName);

                if (indexCity === 0 && isScurusal) {
                    option = '<optgroup label="Sucursal">' + option;
                }

                if (indexCity === cities.length - 1 && isScurusal) {
                    option += '</optgroup>';
                }

                options = options + option;
            }
        }
        return options;
    }
})(jQuery);