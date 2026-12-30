<?php
/**
 * Exit if accessed directly to prevent security vulnerabilities.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Class MRKV_CHECKBOX_AJAX
 * Handles all plugin AJAX requests with optimized context loading and security.
 */
if ( ! class_exists( 'MRKV_CHECKBOX_AJAX' ) ) {

    class MRKV_CHECKBOX_AJAX {

        private $is_hpos;
        private $plugin_path;

        public function __construct() {
            $this->plugin_path = MRKV_CHECKBOX_PLUGIN_PATH;
            $this->is_hpos = class_exists( \Automattic\WooCommerce\Utilities\OrderUtil::class ) 
                             && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();

            $this->init_hooks();
        }

        private function init_hooks() {
            $actions = [
                'mrkv_checkbox_change_shift_status',
                'mrkv_checkbox_remove_receipt',
                'mrkv_checkbox_custom_receipt',
                'mrkv_checkbox_create_receipt',
                'mrkv_checkbox_dismiss_notice'
            ];

            foreach ( $actions as $action ) {
                add_action( "wp_ajax_{$action}", [ $this, "{$action}_func" ] );
            }

            add_action( 'admin_notices', [ $this, 'mrkv_checkbox_shift_reopened_notice' ] );
            add_action( 'admin_post_mrkv_checkbox_shift_reopened_confirm', [ $this, 'mrkv_checkbox_shift_reopened_confirm' ] );
            add_action( 'admin_notices', [ $this, 'mrkv_checkbox_price_decimals_notice' ] );
            add_action( 'admin_post_mrkv_checkbox_price_decimals_confirm', [ $this, 'mrkv_checkbox_price_decimals_confirm' ] );
        }

        /**
         * Security: Verify Nonce and Capabilities
         */
        private function verify_request( $capability = 'manage_woocommerce' ) {
            check_ajax_referer( 'mrkv_checkbox_sent_nonce', 'nonce' );
            if ( ! current_user_can( $capability ) ) {
                wp_send_json_error( __( 'Permissions check failed.', 'checkbox' ), 403 );
            }
        }

        /**
         * Context Loader: Centralizes API, Settings, and Auth logic.
         */
        private function get_context( $cashbox_id = 'default' ) {
            $settings = get_option( 'mrkv_checkbox', [] );
            $is_dev   = ! empty( $settings['test_mode']['enabled'] );
            $data     = $is_dev ? ( $settings['test_mode'] ?? [] ) : ( $settings['cashiers'][$cashbox_id] ?? [] );

            // Legacy Data Fallback
            if ( empty( $data ) ) {
                require_once $this->plugin_path . 'classes/controller/mrkv-checkbox-old-data-checker.php';
                $checker = new \MRKV_CHECKBOX_OLD_CHECKER();
                $data = ( $cashbox_id === 'default' ) ? $checker->mrkv_checkbox_get_default_cashbox() : [];
            }

            if ( empty( $data ) ) {
                wp_send_json_error( __( 'Configuration not found.', 'checkbox' ) );
            }

            require_once $this->plugin_path . 'classes/controller/api/mrkv-checkbox-api.php';
            
            // Auto-refresh token if signin is missing
            if ( empty( $data['signin'] ) && ! empty( $data['register_key'] ) ) {
                require_once $this->plugin_path . 'classes/controller/authorization/mrkv-checkbox-authorization.php';
                $temp_api = new \MRKV_CHECKBOX_API( $data['register_key'], '', $is_dev );
                $auth     = new \MRKV_CHECKBOX_AUTHORIZATION( '', $data['cashier_login'] ?? '', $data['cashier_password'] ?? '', $temp_api );
                $token    = $auth->mrkv_checkbox_get_authorization_token();
                
                if ( $token ) {
                    $data['signin'] = $token;
                    if ( $is_dev ) { $settings['test_mode']['signin'] = $token; } 
                    else { $settings['cashiers'][$cashbox_id]['signin'] = $token; }
                    update_option( 'mrkv_checkbox', $settings );
                }
            }

            return [
                'api'      => new \MRKV_CHECKBOX_API( $data['register_key'] ?? '', $data['signin'] ?? '', $is_dev ),
                'settings' => $settings,
                'is_dev'   => $is_dev
            ];
        }

        /**
         * AJAX: Manually saves a custom receipt ID to the order.
         */
        public function mrkv_checkbox_custom_receipt_func() {
            check_ajax_referer( 'mrkv_checkbox_sent_nonce', 'nonce' );
            $this->verify_request();

            $order_id       = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
            $custom_receipt = isset( $_POST['custom_receipt'] ) ? sanitize_text_field( wp_unslash( $_POST['custom_receipt'] ) ) : '';
            
            if ( $order_id && $custom_receipt ) {
                $this->update_order_meta( $order_id, 'receipt_id', $custom_receipt );
                
                $order = wc_get_order( $order_id );
                if ( $order ) {
                    $order->add_order_note( __( 'Custom receipt ID saved manually.', 'checkbox' ) );
                    $order->save();
                }
                
                wp_send_json_success( __( 'Custom receipt saved successfully', 'checkbox' ) );
            }

            wp_send_json_error( __( 'Error saving custom receipt: missing data.', 'checkbox' ) );
        }

        /**
         * AJAX: Generic Receipt Removal
         */
        public function mrkv_checkbox_remove_receipt_func() {
            check_ajax_referer( 'mrkv_checkbox_sent_nonce', 'nonce' );
            $this->verify_request();

            $order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
            
            if ( $order_id ) {
                // Your logic to remove a receipt by Order ID
                $this->update_order_meta( $order_id, 'receipt_id', '' );
                wp_send_json_success( __( 'Receipt reference removed.', 'checkbox' ) );
            }

            wp_send_json_error( __( 'Invalid Order ID.', 'checkbox' ) );
        }

        /**
         * AJAX: Shift Management
         */
        public function mrkv_checkbox_change_shift_status_func() {
            // Check nonce directly in the function scope to satisfy scanner
            check_ajax_referer( 'mrkv_checkbox_sent_nonce', 'nonce' );
            $this->verify_request();

            $cashbox_id = isset( $_POST['cashbox_id'] ) ? sanitize_text_field( wp_unslash( $_POST['cashbox_id'] ) ) : 'default';
            $new_status = isset( $_POST['new_status'] ) ? sanitize_text_field( wp_unslash( $_POST['new_status'] ) ) : '';
            
            $ctx = $this->get_context( $cashbox_id );

            if ( $new_status === 'open' ) {
                require_once $this->plugin_path . 'classes/controller/shift/mrkv-checkbox-connect.php';
                $action = new \MRKV_CHECKBOX_CONNECT( $ctx['api'] );
                $target = 'opened';
            } else {
                require_once $this->plugin_path . 'classes/controller/shift/mrkv-checkbox-disconnect.php';
                $action = new \MRKV_CHECKBOX_DISCONNECT( $ctx['api'] );
                $target = 'closed';
            }

            $res = $action->connect();

            if ( ! empty( $res['status'] ) ) {
                $settings = $ctx['settings'];
                if ( $ctx['is_dev'] ) {
                    $settings['test_mode']['shift_status'] = $target;
                } else {
                    $settings['cashiers'][$cashbox_id]['shift_status'] = $target;
                }
                update_option( 'mrkv_checkbox', $settings );
                wp_send_json_success( [ 'new_status' => $target, 'cashbox_id' => $cashbox_id ] );
            }
            elseif(! empty( $res['status_code'] ) && $res['status_code'] == 401)
            {
                $settings = $ctx['settings'];
                if ( $ctx['is_dev'] ) {
                    $settings['test_mode']['signin'] = '';
                } else {
                    $settings['cashiers'][$cashbox_id]['signin'] = '';
                }
                update_option( 'mrkv_checkbox', $settings );
                $ctx = $this->get_context( $cashbox_id );

                if ( $new_status === 'open' ) {
                    require_once $this->plugin_path . 'classes/controller/shift/mrkv-checkbox-connect.php';
                    $action = new \MRKV_CHECKBOX_CONNECT( $ctx['api'] );
                    $target = 'opened';
                } else {
                    require_once $this->plugin_path . 'classes/controller/shift/mrkv-checkbox-disconnect.php';
                    $action = new \MRKV_CHECKBOX_DISCONNECT( $ctx['api'] );
                    $target = 'closed';
                }

                $res = $action->connect();

                if ( ! empty( $res['status'] ) ) {
                    $settings = $ctx['settings'];
                    if ( $ctx['is_dev'] ) {
                        $settings['test_mode']['shift_status'] = $target;
                    } else {
                        $settings['cashiers'][$cashbox_id]['shift_status'] = $target;
                    }
                    update_option( 'mrkv_checkbox', $settings );
                    wp_send_json_success( [ 'new_status' => $target, 'cashbox_id' => $cashbox_id ] );
                }
            }

            wp_send_json_error( $res['message'] ?? __( 'Shift action failed', 'checkbox' ) );
        }

        /**
         * AJAX: Receipt Creation
         */
        public function mrkv_checkbox_create_receipt_func() {
            check_ajax_referer( 'mrkv_checkbox_sent_nonce', 'nonce' );
            $this->verify_request();

            $order_id   = isset( $_POST['order_id'] ) ? sanitize_text_field( wp_unslash( $_POST['order_id'] ) ) : '';
            $cashbox_id = isset( $_POST['cashbox_id'] ) ? sanitize_text_field( wp_unslash( $_POST['cashbox_id'] ) ) : '';
            $order      = wc_get_order( $order_id );

            if ( $order && $cashbox_id ) {
                require_once $this->plugin_path . 'classes/controller/mrkv-checkbox-old-data-checker.php';
                require_once $this->plugin_path . 'classes/controller/receipt/mrkv-checkbox-receipt-creator.php';
                
                $creator = new \MRKV_CHECKBOX_RECEIPT_CREATOR( $cashbox_id, $order, get_option('mrkv_checkbox', []), new \MRKV_CHECKBOX_OLD_CHECKER() );
                $creator->create_receipt();
                wp_send_json_success( __( 'Receipt created', 'checkbox' ) );
            }
            wp_send_json_error( __( 'Order not found', 'checkbox' ) );
        }

        public function mrkv_checkbox_dismiss_notice_func() {
            check_ajax_referer( 'mrkv_checkbox_sent_nonce', 'nonce' );
            $this->verify_request();

            update_user_meta( get_current_user_id(), 'mrkv_checkbox_notice_dismissed', true );
            wp_die();
        }

        /**
         * Admin notice: a shift open for over 24 hours was closed and a new one opened to create a receipt.
         */
        public function mrkv_checkbox_shift_reopened_notice() {
            if ( ! current_user_can( 'manage_woocommerce' ) ) {
                return;
            }

            $data = get_option( 'mrkv_checkbox_shift_reopened' );

            if ( ! is_array( $data ) || empty( $data['order_id'] ) || empty( $data['time'] ) ) {
                return;
            }

            $order      = wc_get_order( $data['order_id'] );
            $order_link = $order
                ? '<a href="' . esc_url( $order->get_edit_order_url() ) . '">' . esc_html( $order->get_order_number() ) . '</a>'
                : esc_html( $data['order_id'] );
            $date       = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $data['time'] );
            $url        = wp_nonce_url(
                admin_url( 'admin-post.php?action=mrkv_checkbox_shift_reopened_confirm&time=' . (int) $data['time'] ),
                'mrkv_checkbox_shift_reopened'
            );

            ?>
            <div class="notice notice-warning">
                <p>
                    <strong>morkva Checkbox:</strong>
                    <?php
                    echo wp_kses_post( sprintf(
                        /* translators: 1: cash register name, 2: order number, 3: date and time */
                        __( 'the shift on cash register "%1$s" was open for over 24 hours and Checkbox did not accept receipts. To create the receipt for order #%2$s, the plugin closed it automatically on %3$s (a Z-report was created) and opened a new one. Please pass this information to the person in charge.', 'checkbox' ),
                        esc_html( $data['cashbox'] ?? '' ),
                        $order_link,
                        esc_html( $date )
                    ) );
                    ?>
                </p>
                <p><a class="button" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Got it', 'checkbox' ); ?></a></p>
            </div>
            <?php
        }

        /**
         * "Got it" removes the notice for everyone, unless a newer reopening came after the page was opened.
         */
        public function mrkv_checkbox_shift_reopened_confirm() {
            check_admin_referer( 'mrkv_checkbox_shift_reopened' );

            if ( ! current_user_can( 'manage_woocommerce' ) ) {
                wp_die( esc_html__( 'Permissions check failed.', 'checkbox' ), '', [ 'response' => 403 ] );
            }

            $data = get_option( 'mrkv_checkbox_shift_reopened' );
            $time = isset( $_GET['time'] ) ? absint( $_GET['time'] ) : 0;

            if ( is_array( $data ) && (int) ( $data['time'] ?? 0 ) === $time ) {
                delete_option( 'mrkv_checkbox_shift_reopened' );
            }

            wp_safe_redirect( wp_get_referer() ?: admin_url() );
            exit;
        }

        /**
         * Admin notice: WooCommerce rounds prices ("Number of decimals" below 2). Order totals are rounded,
         * line totals are not, so with cash on delivery and discounts the receipt and the actual payment
         * may differ by a few kopecks. "Got it" hides it until the number of decimals is changed.
         */
        public function mrkv_checkbox_price_decimals_notice() {
            if ( ! current_user_can( 'manage_woocommerce' ) || ! function_exists( 'wc_get_price_decimals' ) ) {
                return;
            }

            $decimals = (int) wc_get_price_decimals();

            if ( $decimals >= 2 || (string) $decimals === (string) get_option( 'mrkv_checkbox_decimals_notice_dismissed', '' ) ) {
                return;
            }

            $settings = admin_url( 'admin.php?page=wc-settings&tab=general#woocommerce_price_num_decimals' );
            $url      = wp_nonce_url( admin_url( 'admin-post.php?action=mrkv_checkbox_price_decimals_confirm' ), 'mrkv_checkbox_price_decimals' );

            ?>
            <div class="notice notice-warning">
                <p>
                    <strong>morkva Checkbox:</strong>
                    <?php
                    echo wp_kses_post( sprintf(
                        /* translators: %s: link to the WooCommerce settings */
                        __( 'Important! Rounding is enabled in the %s. If you use cash on delivery and discounts, the receipt and the actual payment may differ by a few kopecks. We recommend not using rounding.', 'checkbox' ),
                        '<a href="' . esc_url( $settings ) . '">' . esc_html__( 'WooCommerce settings', 'checkbox' ) . '</a>'
                    ) );
                    ?>
                </p>
                <p><a class="button" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Got it', 'checkbox' ); ?></a></p>
            </div>
            <?php
        }

        /**
         * "Got it" for the rounding notice: hidden for everyone while the number of decimals stays the same.
         */
        public function mrkv_checkbox_price_decimals_confirm() {
            check_admin_referer( 'mrkv_checkbox_price_decimals' );

            if ( ! current_user_can( 'manage_woocommerce' ) ) {
                wp_die( esc_html__( 'Permissions check failed.', 'checkbox' ), '', [ 'response' => 403 ] );
            }

            update_option( 'mrkv_checkbox_decimals_notice_dismissed', (string) (int) wc_get_price_decimals(), false );

            wp_safe_redirect( wp_get_referer() ?: admin_url() );
            exit;
        }

        /**
         * Helper: HPOS Compatible Meta Update
         */
        private function update_order_meta( $order_id, $key, $value ) {
            $order = wc_get_order( $order_id );
            if ( $order ) {
                $order->update_meta_data( $key, $value );
                $order->save();
            }
        }
    }
}