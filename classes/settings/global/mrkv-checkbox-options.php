<?php
/**
 * Exit if accessed directly.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'MRKV_CHECKBOX_OPTIONS' ) ) {

    /**
     * Class MRKV_CHECKBOX_OPTIONS
     * Manages plugin options registration and automated cashier authentication.
     */
    class MRKV_CHECKBOX_OPTIONS {

        /**
         * @var bool The settings form save of this request is already reported to morkva
         */
        private $settings_save_reported = false;

        public function __construct() {
            add_action( 'admin_init', [ $this, 'mrkv_checkbox_register_settings' ] );
            add_filter( 'pre_update_option_mrkv_checkbox', [ $this, 'mrkv_checkbox_process_changes' ], 10, 2 );
        }

        /**
         * Register settings with the WordPress Settings API.
         */
        public function mrkv_checkbox_register_settings() {
            register_setting( 'mrkv-checkbox-settings-group', 'mrkv_checkbox', [
                'sanitize_callback' => [ $this, 'mrkv_checkbox_sanitize_settings' ]
            ] );
        }

        /**
         * Recursive sanitization for complex settings arrays.
         */
        public function mrkv_checkbox_sanitize_settings( $value ) {
            if ( is_array( $value ) ) {
                return array_map( [ $this, 'mrkv_checkbox_sanitize_settings' ], $value );
            }
            return sanitize_text_field( wp_unslash( (string) $value ) );
        }

        /**
         * Process and intercept settings before saving.
         */
        public function mrkv_checkbox_process_changes( $new_value, $old_value ) {
            if ( ! is_array( $new_value ) ) {
                return $new_value;
            }

            $old_value = (array) $old_value;

            // 0. The page does not send secrets back to the browser: an empty one means "not changed"
            $new_value = $this->keep_unchanged_secrets( $new_value, $old_value );

            // 1. Process Production Cashiers
            if ( ! empty( $new_value['cashiers'] ) && is_array( $new_value['cashiers'] ) ) {
                foreach ( $new_value['cashiers'] as $slug => &$cashier ) {
                    $cashier = $this->handle_cashier_update( 
                        $cashier, 
                        $old_value['cashiers'][ $slug ] ?? null, 
                        false 
                    );
                }
            }

            // 2. Process Test Mode Cashier
            if ( isset( $new_value['test_mode'] ) && is_array( $new_value['test_mode'] ) ) {
                $new_value['test_mode'] = $this->handle_cashier_update( 
                    $new_value['test_mode'], 
                    $old_value['test_mode'] ?? null, 
                    true 
                );
            }

            $new_value = apply_filters( 'mrkv_checkbox_settings_before_save', $new_value, $old_value );

            // 3. Report to morkva once per save of the settings form, not on every write of the option
            // (shift status, token, receipts): those sent a request per cashier each time
            if ( $this->is_settings_form_save() && $this->has_cashier_login( $new_value ) ) {
                require_once MRKV_CHECKBOX_PLUGIN_PATH . 'classes/settings/admin/mrkv-checkbox-activation-deactivation.php';
                $activation = new MRKV_CHECKBOX_ACTIVATION_DEACTIVATION();

                do_action( 'mrkv_checkbox_before_sync_request', $new_value, $old_value );

                $activation->mrkv_checkbox_send_request( 'updated' );

                do_action( 'mrkv_checkbox_after_sync_request', $new_value );
            }

            return $new_value;
        }

        /**
         * The option is being saved by the plugin's settings form (options.php checked the nonce and the
         * capability already), once per request
         */
        private function is_settings_form_save() {
            if ( $this->settings_save_reported || ! $this->is_settings_form_request() ) {
                return false;
            }

            $this->settings_save_reported = true;

            return true;
        }

        /**
         * The current request is the plugin's settings form being saved
         */
        private function is_settings_form_request() {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- options.php verified the nonce
            $option_page = isset( $_POST['option_page'] ) ? sanitize_key( wp_unslash( $_POST['option_page'] ) ) : '';

            return 'mrkv-checkbox-settings-group' === $option_page;
        }

        /**
         * At least one cashier (or the test one) has a login: the report was sent only for such settings
         */
        private function has_cashier_login( $settings ) {
            foreach ( (array) ( $settings['cashiers'] ?? array() ) as $cashier ) {
                if ( is_array( $cashier ) && ! empty( $cashier['cashier_login'] ) ) {
                    return true;
                }
            }

            return is_array( $settings['test_mode'] ?? null ) && ! empty( $settings['test_mode']['cashier_login'] );
        }

        /**
         * Cashier password and cash register key are not printed into the settings page, so the form
         * posts them empty unless a new value was entered: keep the saved one. Before the migration
         * to mrkv_checkbox the saved one is in the legacy ppo_* options (the form showed those).
         */
        private function keep_unchanged_secrets( $new_value, $old_value ) {
            $secret_fields = [ 'cashier_password', 'register_key' ];
            $old_cashiers  = (array) ( $old_value['cashiers'] ?? [] );

            if ( empty( $old_cashiers ) ) {
                require_once MRKV_CHECKBOX_PLUGIN_PATH . 'classes/controller/mrkv-checkbox-old-data-checker.php';
                $old_checker  = new MRKV_CHECKBOX_OLD_CHECKER();
                $old_cashiers = [ 'default' => $old_checker->mrkv_checkbox_get_default_cashbox() ?: [] ];
            }

            $keep = function ( $cashier, $old_cashier ) use ( $secret_fields ) {
                if ( ! is_array( $cashier ) || ! is_array( $old_cashier ) ) {
                    return $cashier;
                }

                foreach ( $secret_fields as $field ) {
                    if ( '' === (string) ( $cashier[ $field ] ?? '' ) && ! empty( $old_cashier[ $field ] ) ) {
                        $cashier[ $field ] = $old_cashier[ $field ];
                    }
                }

                return $cashier;
            };

            if ( ! empty( $new_value['cashiers'] ) && is_array( $new_value['cashiers'] ) ) {
                foreach ( $new_value['cashiers'] as $slug => $cashier ) {
                    $new_value['cashiers'][ $slug ] = $keep( $cashier, $old_cashiers[ $slug ] ?? null );
                }
            }

            if ( isset( $new_value['test_mode'] ) ) {
                $new_value['test_mode'] = $keep( $new_value['test_mode'], $old_value['test_mode'] ?? null );
            }

            return $new_value;
        }

        /**
         * Logic to determine if credentials changed and request a new token.
         */
        private function handle_cashier_update( $cashier, $old_cashier, $is_dev ) {
            if ( ! is_array( $cashier ) || empty( $cashier['cashier_login'] ) ) {
                return $cashier;
            }

            $old_login = $old_cashier['cashier_login'] ?? '';
            $old_pass  = $old_cashier['cashier_password'] ?? '';

            // Check if credentials actually changed or if the token (signin) is missing
            $credentials_changed = ( $cashier['cashier_login'] !== $old_login || $cashier['cashier_password'] !== $old_pass );
            $token_missing       = empty( $cashier['signin'] );

            if ( $credentials_changed || $token_missing ) {
                $token_data = $this->mrkv_checkbox_get_new_auth_token( $cashier, $is_dev );
                
                if ( $token_data ) {
                    $cashier['signin'] = $token_data;
                } else {
                    // Optional: add a flag or error notice here if auth fails
                    do_action( 'mrkv_checkbox_auth_failed', $cashier );
                }
            } elseif ( $this->is_settings_form_request() ) {
                // The form posts the token it was opened with: keep the saved one, it may be newer.
                // Other writes of the option (receipt, shift) bring a token just received from Checkbox.
                $cashier['signin'] = $old_cashier['signin'] ?? '';
            }

            return $cashier;
        }

        /**
         * Communicates with Checkbox API to fetch a token.
         */
        private function mrkv_checkbox_get_new_auth_token( $data, $is_dev ) {
            $api_path = MRKV_CHECKBOX_PLUGIN_PATH . 'classes/controller/api/mrkv-checkbox-api.php';
            $auth_path = MRKV_CHECKBOX_PLUGIN_PATH . 'classes/controller/authorization/mrkv-checkbox-authorization.php';

            if ( ! file_exists( $api_path ) || ! file_exists( $auth_path ) ) {
                return false;
            }

            require_once $api_path;
            require_once $auth_path;
            
            $api = new MRKV_CHECKBOX_API( $data['register_key'] ?? '', '', $is_dev );
            $auth = new MRKV_CHECKBOX_AUTHORIZATION( '', $data['cashier_login'] ?? '', $data['cashier_password'] ?? '', $api );

            return $auth->mrkv_checkbox_get_authorization_token(); 
        }
    }
}