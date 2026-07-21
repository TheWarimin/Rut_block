<?php
/**
 * Plugin Name:  RUT Chileno para WooCommerce
 * Description:  Campo RUT validado en el checkout de WooCommerce.
 * Version:      1.1
 * Author:       Warimin
 * Requires Plugins: woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class STK_RUT_Chileno {
    public static function init() {
        if ( ! class_exists( 'WooCommerce' ) ) {
            return;
        }
        add_action( 'woocommerce_init', array( __CLASS__, 'register_field' ) );
    }

    public static function register_field() {
        if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
            return;
        }
        woocommerce_register_additional_checkout_field( array(
            'id'                => 'stk-store/rut',
            'label'             => 'RUT',
            'location'          => 'contact',
            'required'          => true,
            'type'              => 'text',
            'sanitize_callback' => array( __CLASS__, 'sanitize' ),
            'validate_callback' => array( __CLASS__, 'validate' ),
            'attributes'        => array(
                'placeholder' => 'Ej: 12.345.678-9',
                'maxlength'   => 12,
            ),
        ) );
    }

    public static function sanitize( $value ) {
        $value = strtoupper( sanitize_text_field( $value ) );
        $clean = preg_replace( '/[.\-\s]/', '', $value );
        if ( strlen( $clean ) < 2 ) {
            return $value;
        }
        $body = substr( $clean, 0, -1 );
        $dv   = substr( $clean, -1 );
        if ( ! ctype_digit( $body ) ) {
            return $value;
        }
        return number_format( (int) $body, 0, '', '.' ) . '-' . $dv;
    }

    public static function validate( $value ) {
        $clean = strtoupper( preg_replace( '/[.\-\s]/', '', $value ) );
        if ( strlen( $clean ) < 2 ) {
            return new WP_Error( 'invalid_rut', 'Por favor ingresa un RUT válido.' );
        }
        $body = substr( $clean, 0, -1 );
        $dv   = substr( $clean, -1 );
        if ( ! ctype_digit( $body ) ) {
            return new WP_Error( 'invalid_rut', 'El RUT ingresado no es válido.' );
        }
        $body_int = (int) $body;
        if ( $body_int < 1000000 || $body_int > 99999999 ) {
            return new WP_Error( 'invalid_rut', 'El RUT ingresado no es válido.' );
        }
        if ( $dv !== self::calc_dv( $body_int ) ) {
            return new WP_Error( 'invalid_rut', 'El dígito verificador del RUT no es correcto.' );
        }
    }

    private static function calc_dv( $rut ) {
        $sum    = 0;
        $factor = 2;
        while ( $rut > 0 ) {
            $sum   += ( $rut % 10 ) * $factor;
            $rut    = (int) ( $rut / 10 );
            $factor = ( $factor < 7 ) ? $factor + 1 : 2;
        }
        $remainder = 11 - ( $sum % 11 );
        if ( $remainder === 11 ) {
            return '0';
        }
        if ( $remainder === 10 ) {
            return 'K';
        }
        return (string) $remainder;
    }
}
add_action( 'plugins_loaded', array( 'STK_RUT_Chileno', 'init' ) );