<?php
/**
 * Standalone verification tests for BCK structured payment data and bug fixes.
 * Run with: php tests/payment-instructions.php
 */

namespace Automattic\WooCommerce\Blocks\Payments\Integrations {
	if ( ! class_exists( AbstractPaymentMethodType::class ) ) {
		abstract class AbstractPaymentMethodType {
			protected $name = '';
			protected $settings = array();
		}
	}
}

namespace {
	define( 'ABSPATH', __DIR__ . '/' );

	$GLOBALS['test_options']          = array();
	$GLOBALS['test_orders']           = array();
	$GLOBALS['test_enqueued_scripts'] = array();
	$GLOBALS['test_registered_scripts'] = array();
	$GLOBALS['test_inline_scripts']   = array();
	$GLOBALS['test_query_vars']       = array();
	$GLOBALS['test_logged_in']        = false;
	$GLOBALS['test_current_user_id']  = 0;

	if ( ! function_exists( 'plugin_dir_path' ) ) {
		function plugin_dir_path( $file ) {
			return rtrim( dirname( $file ), '/' ) . '/';
		}
	}
	if ( ! function_exists( 'plugins_url' ) ) {
		function plugins_url( $path = '', $plugin = '' ) {
			return 'https://example.test/wp-content/plugins/bck/' . ltrim( $path, '/' );
		}
	}
	if ( ! function_exists( 'plugin_basename' ) ) {
		function plugin_basename( $file ) {
			return basename( dirname( $file ) ) . '/' . basename( $file );
		}
	}
	if ( ! function_exists( 'add_action' ) ) {
		function add_action( $hook, $cb, $priority = 10, $args = 1 ) {}
	}
	if ( ! function_exists( 'add_filter' ) ) {
		function add_filter( $hook, $cb, $priority = 10, $args = 1 ) {}
	}
	if ( ! function_exists( 'apply_filters' ) ) {
		function apply_filters( $tag, $value ) {
			return $value;
		}
	}
	if ( ! function_exists( 'register_activation_hook' ) ) {
		function register_activation_hook( $file, $cb ) {}
	}
	if ( ! function_exists( 'register_deactivation_hook' ) ) {
		function register_deactivation_hook( $file, $cb ) {}
	}
	if ( ! function_exists( 'get_option' ) ) {
		function get_option( $option, $default = false ) {
			return array_key_exists( $option, $GLOBALS['test_options'] ) ? $GLOBALS['test_options'][ $option ] : $default;
		}
	}
	if ( ! function_exists( 'update_option' ) ) {
		function update_option( $option, $value ) {
			$GLOBALS['test_options'][ $option ] = $value;
			return true;
		}
	}
	if ( ! function_exists( 'wp_parse_args' ) ) {
		function wp_parse_args( $args, $defaults = array() ) {
			if ( is_array( $args ) && is_array( $defaults ) ) {
				return array_merge( $defaults, $args );
			}
			return is_array( $defaults ) ? $defaults : array();
		}
	}
	if ( ! function_exists( '__' ) ) {
		function __( $text, $domain = 'default' ) {
			return $text;
		}
	}
	if ( ! function_exists( 'esc_html' ) ) {
		function esc_html( $text ) {
			return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
		}
	}
	if ( ! function_exists( 'esc_html__' ) ) {
		function esc_html__( $text, $domain = 'default' ) {
			return esc_html( $text );
		}
	}
	if ( ! function_exists( 'esc_attr' ) ) {
		function esc_attr( $text ) {
			return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
		}
	}
	if ( ! function_exists( 'esc_url' ) ) {
		function esc_url( $url ) {
			return (string) $url;
		}
	}
	if ( ! function_exists( 'home_url' ) ) {
		function home_url( $path = '/' ) {
			return 'https://example.test/' . ltrim( (string) $path, '/' );
		}
	}
	if ( ! function_exists( 'admin_url' ) ) {
		function admin_url( $path = '' ) {
			return 'https://example.test/wp-admin/' . ltrim( (string) $path, '/' );
		}
	}
	if ( ! function_exists( 'get_rest_url' ) ) {
		function get_rest_url( $blog_id = null, $path = '/' ) {
			return 'https://example.test/wp-json/' . ltrim( (string) $path, '/' );
		}
	}
	if ( ! function_exists( 'add_query_arg' ) ) {
		function add_query_arg( $args, $url ) {
			$sep = strpos( $url, '?' ) === false ? '?' : '&';
			return $url . $sep . http_build_query( $args );
		}
	}
	if ( ! function_exists( 'wp_json_encode' ) ) {
		function wp_json_encode( $data ) {
			return json_encode( $data );
		}
	}
	if ( ! function_exists( 'wp_unslash' ) ) {
		function wp_unslash( $value ) {
			return $value;
		}
	}
	if ( ! function_exists( 'wc_clean' ) ) {
		function wc_clean( $var ) {
			return is_string( $var ) ? trim( $var ) : $var;
		}
	}
	if ( ! function_exists( 'sanitize_text_field' ) ) {
		function sanitize_text_field( $str ) {
			return trim( strip_tags( (string) $str ) );
		}
	}
	if ( ! function_exists( 'wp_kses_post' ) ) {
		function wp_kses_post( $data ) {
			return (string) $data;
		}
	}
	if ( ! function_exists( 'wpautop' ) ) {
		function wpautop( $text ) {
			return '<p>' . $text . '</p>';
		}
	}
	if ( ! function_exists( 'wptexturize' ) ) {
		function wptexturize( $text ) {
			return $text;
		}
	}
	if ( ! function_exists( 'wp_strip_all_tags' ) ) {
		function wp_strip_all_tags( $text ) {
			return strip_tags( (string) $text );
		}
	}
	if ( ! function_exists( 'wp_is_mobile' ) ) {
		function wp_is_mobile() {
			return false;
		}
	}
	if ( ! function_exists( 'absint' ) ) {
		function absint( $maybeint ) {
			return abs( (int) $maybeint );
		}
	}
	if ( ! function_exists( 'is_user_logged_in' ) ) {
		function is_user_logged_in() {
			return (bool) $GLOBALS['test_logged_in'];
		}
	}
	if ( ! function_exists( 'get_current_user_id' ) ) {
		function get_current_user_id() {
			return (int) $GLOBALS['test_current_user_id'];
		}
	}
	if ( ! function_exists( 'current_user_can' ) ) {
		function current_user_can( $cap ) {
			return false;
		}
	}
	if ( ! function_exists( 'get_query_var' ) ) {
		function get_query_var( $var ) {
			return $GLOBALS['test_query_vars'][ $var ] ?? '';
		}
	}
	if ( ! function_exists( 'wp_script_is' ) ) {
		function wp_script_is( $handle, $list = 'enqueued' ) {
			if ( 'registered' === $list ) {
				return ! empty( $GLOBALS['test_registered_scripts'][ $handle ] );
			}
			return ! empty( $GLOBALS['test_enqueued_scripts'][ $handle ] );
		}
	}
	if ( ! function_exists( 'wp_register_script' ) ) {
		function wp_register_script( $handle, $src, $deps = array(), $ver = false, $in_footer = false ) {
			$GLOBALS['test_registered_scripts'][ $handle ] = true;
		}
	}
	if ( ! function_exists( 'wp_add_inline_script' ) ) {
		function wp_add_inline_script( $handle, $data ) {
			$GLOBALS['test_inline_scripts'][ $handle ] = $data;
		}
	}
	if ( ! function_exists( 'wp_enqueue_script' ) ) {
		function wp_enqueue_script( $handle ) {
			$GLOBALS['test_enqueued_scripts'][ $handle ] = true;
		}
	}
	if ( ! function_exists( 'remove_accents' ) ) {
		function remove_accents( $string ) {
			return strtr(
				(string) $string,
				array(
					'Đ' => 'D',
					'đ' => 'd',
					'Á' => 'A',
					'á' => 'a',
					'À' => 'A',
					'à' => 'a',
					'Â' => 'A',
					'â' => 'a',
					'Ấ' => 'A',
					'ấ' => 'a',
					'Ổ' => 'O',
					'ổ' => 'o',
					'Ư' => 'U',
					'ư' => 'u',
				)
			);
		}
	}

	class FakeWCOrder {
		private $id;
		private $key;
		private $status;
		private $total;
		private $customer_id;
		private $payment_method;
		private $meta = array();

		public function __construct( $id, $key, $status, $total, $customer_id = 0, $payment_method = 'mpay_up_vietcombank' ) {
			$this->id             = $id;
			$this->key            = $key;
			$this->status         = $status;
			$this->total          = $total;
			$this->customer_id    = $customer_id;
			$this->payment_method = $payment_method;
		}
		public function get_id() { return $this->id; }
		public function get_order_key() { return $this->key; }
		public function get_status() { return $this->status; }
		public function set_status( $status ) { $this->status = $status; }
		public function get_total() { return $this->total; }
		public function get_currency() { return 'VND'; }
		public function get_customer_id() { return $this->customer_id; }
		public function get_payment_method() { return $this->payment_method; }
		public function get_meta( $key ) { return $this->meta[ $key ] ?? ''; }
		public function update_meta_data( $key, $value ) { $this->meta[ $key ] = $value; }
		public function delete_meta_data( $key ) { unset( $this->meta[ $key ] ); }
		public function has_status( $status ) {
			return is_array( $status ) ? in_array( $this->status, $status, true ) : $this->status === $status;
		}
		public function is_paid() {
			return in_array( $this->status, array( 'processing', 'completed' ), true );
		}
		public function get_data() {
			return array( 'status' => $this->status );
		}
		public function save() { return $this->id; }
	}

	class FakePaymentGateways {
		public $gateways = array();
		public function payment_gateways() {
			return $this->gateways;
		}
	}

	class FakeCountries {
		public function get_base_country() { return 'VN'; }
	}

	class FakeWC {
		public $payment_gateways;
		public $countries;
		public function __construct() {
			$this->payment_gateways = new FakePaymentGateways();
			$this->countries        = new FakeCountries();
		}
		public function payment_gateways() {
			return $this->payment_gateways;
		}
	}

	$GLOBALS['fake_wc'] = new FakeWC();
	function WC() { return $GLOBALS['fake_wc']; }
	function wc_get_order( $order_id ) {
		return $GLOBALS['test_orders'][ (int) $order_id ] ?? false;
	}

	class WC_Payment_Gateway {
		public $id = '';
		public $icon = '';
		public $has_fields = false;
		public $method_title = '';
		public $method_description = '';
		public $title = '';
		public $description = '';
		public $enabled = 'yes';
		public $form_fields = array();
		public function init_settings() {}
		public function get_option( $key, $empty_value = '' ) {
			return $this->form_fields[ $key ]['default'] ?? $empty_value;
		}
		public function is_available() {
			return 'yes' === $this->enabled;
		}
	}

	require dirname( __DIR__ ) . '/bck-verify-bank-transfer.php';
	require dirname( __DIR__ ) . '/inc/banks/class-mpay-base.php';
	require dirname( __DIR__ ) . '/inc/banks/class-mpay-vietcombank.php';
	require dirname( __DIR__ ) . '/inc/class-mpay-blocks.php';

	$assert = static function ( $cond, $message ) {
		if ( ! $cond ) {
			throw new \RuntimeException( 'Assertion failed: ' . $message );
		}
	};

	// 1. BIN lookup fixes (including clobbered sacombank/timoplus & new cake/tnex).
	$assert( '970403' === MpayPayment::get_bin_by_bank_id( 'sacombank' ), 'sacombank BIN' );
	$assert( '970429' === MpayPayment::get_bin_by_bank_id( 'scb' ), 'scb BIN' );
	$assert( '970454' === MpayPayment::get_bin_by_bank_id( 'timoplus' ), 'timoplus BIN' );
	$assert( '970454' === MpayPayment::get_bin_by_bank_id( 'vietcapitalbank' ), 'vietcapitalbank BIN' );
	$assert( '546034' === MpayPayment::get_bin_by_bank_id( 'cake' ), 'cake BIN' );
	$assert( '970426' === MpayPayment::get_bin_by_bank_id( 'tnex' ), 'tnex BIN' );
	$assert( '970436' === MpayPayment::get_bin_by_bank_id( 'vietcombank' ), 'vietcombank BIN' );
	$legacy_bins = MpayPayment::get_list_bin();
	$assert( 'sacombank' === ( $legacy_bins['970403'] ?? '' ), 'legacy list_bin includes sacombank' );

	// 2. Deterministic EMVCo VietQR payload & CRC16-CCITT-FALSE check.
	$assert( '29B1' === MpayPayment::crc16_ccitt( '123456789' ), 'CRC16-CCITT standard vector' );
	$emv = MpayPayment::build_vietqr_payload( '970436', '0123456789', 199000, 'IELTS42' );
	$assert( str_starts_with( $emv, '000201010212' ), 'EMVCo prefix' );
	$assert( str_contains( $emv, 'A000000727' ), 'NAPAS AID' );
	$assert( str_contains( $emv, '970436' ), 'EMVCo BIN' );
	$assert( str_contains( $emv, '530370454061990005802VN' ), 'EMVCo currency, amount, country' );
	$assert( str_contains( $emv, '62110807IELTS426304' ), 'EMVCo memo + CRC header' );
	$expected_crc = MpayPayment::crc16_ccitt( substr( $emv, 0, -4 ) );
	$assert( substr( $emv, -4 ) === $expected_crc, 'EMVCo CRC trailer matches' );

	// 3. QR URL encoding with spaces & clean integer amount parsing.
	$GLOBALS['test_options']['mpay'] = array(
		'bank_transfer'          => array(
			'enabled'               => 'yes',
			'transaction_prefix'    => 'IELTS',
			'extra_text'            => "Chuyen khoan\nThanh toan",
			'acceptable_difference' => 1000,
			'secure_token'          => 'secret-token',
			'case_insensitive'      => 'no',
		),
		'bank_transfer_accounts' => array(
			'vietcombank' => array(
				array(
					'account_name'   => 'IELTS SCIENCE',
					'account_number' => '1234567890',
					'bank_name'      => 'vietcombank',
				),
			),
		),
		'order_status'           => array(
			'order_status_after_paid'      => 'wc-completed',
			'order_status_after_underpaid' => 'wc-processing',
		),
	);

	$gateway = new WC_Gateway_Mpay_Vietcombank();
	$GLOBALS['fake_wc']->payment_gateways->gateways['mpay_up_vietcombank'] = $gateway;

	$qr_urls = $gateway->get_qrcode_vietqr_img_url(
		array(
			'bin'            => array( 'value' => '970436' ),
			'account_number' => array( 'value' => '1234567890' ),
			'account_name'   => array( 'value' => 'IELTS SCIENCE' ),
			'amount'         => array( 'value' => '199.000' ),
			'raw_amount'     => array( 'value' => 199000 ),
			'content'        => array( 'value' => 'Chuyen khoan IELTS42' ),
		)
	);
	$assert(
		'https://api.vietqr.io/970436/1234567890/199000/Chuyen%20khoan%20IELTS42/vietqr_net_2.jpg' === $qr_urls['img_url'],
		'VietQR URL encodes spaces and parses integer amount'
	);

	// 4. Persisted transfer memo stays deterministic across repeated calls.
	$order = new FakeWCOrder( 42, 'wc_order_secret_42', 'on-hold', 199000, 7 );
	$GLOBALS['test_orders'][42] = $order;
	$memo_first  = MpayPayment::get_order_transfer_content( $order );
	$memo_second = MpayPayment::get_order_transfer_content( $order );
	$assert( '' !== $memo_first && $memo_first === $memo_second, 'Persisted transfer memo does not randomize across calls' );
	$assert( str_contains( $memo_first, 'IELTS42' ), 'Persisted transfer memo includes prefix + order ID' );

	// 5. is_available checks non-empty account_details.
	$assert( true === $gateway->is_available(), 'Gateway with accounts is available' );
	$gateway->account_details = array();
	$assert( false === $gateway->is_available(), 'Gateway without accounts is unavailable' );
	$gateway->account_details = $GLOBALS['test_options']['mpay']['bank_transfer_accounts']['vietcombank'];

	// 6. Structured payment instructions payload & status edge cases (including wc-default & underpaid).
	$instructions = $gateway->get_payment_instructions_data( $order );
	$assert( is_array( $instructions ) && false === $instructions['is_paid'] && false === $instructions['is_underpaid'], 'Unpaid status flags' );
	$assert( 'vietqr' === $instructions['accounts'][0]['qr_type'], 'VietQR account qr_type' );
	$assert( '970436' === $instructions['accounts'][0]['bin'], 'VietQR account BIN' );
	$assert( '' !== $instructions['accounts'][0]['qr_payload'], 'VietQR account EMVCo payload' );

	$order->update_meta_data( '_bck_underpaid', 'yes' );
	$order->set_status( 'processing' );
	$assert( true === MpayPayment::is_order_underpaid_for_bck( $order ), 'Underpaid processing order detected as underpaid' );
	$assert( false === MpayPayment::is_order_paid_for_bck( $order ), 'Underpaid processing order is NOT treated as paid' );
	$order->delete_meta_data( '_bck_underpaid' );
	$assert( true === MpayPayment::is_order_paid_for_bck( $order ), 'Normal processing order treated as paid' );
	$order->set_status( 'on-hold' );

	// 7. Authenticated fetch_order_status polling response.
	$mpay = new MpayPayment();
	$missing_res = $mpay->resolve_order_status_response( 9999, 'wc_order_secret_42' );
	$assert( 404 === $missing_res['http_status'], 'Missing order returns 404 without fatal' );
	$unauth_res = $mpay->resolve_order_status_response( 42, 'wrong_key' );
	$assert( 403 === $unauth_res['http_status'], 'Wrong order_key returns 403' );
	$ok_res = $mpay->resolve_order_status_response( 42, 'wc_order_secret_42' );
	$assert( 200 === $ok_res['http_status'] && 'wc-on-hold' === $ok_res['body'], 'Valid order_key returns wc-on-hold' );

	// 8. Email instructions emit zero <script> or <form> tags.
	ob_start();
	$gateway->email_instructions( $order, false, false );
	$html_email = ob_get_clean();
	$assert( false === stripos( $html_email, '<script' ), 'HTML email must not contain <script>' );
	$assert( false === stripos( $html_email, '<form' ), 'HTML email must not contain <form>' );
	ob_start();
	$gateway->email_instructions( $order, false, true );
	$plain_email = ob_get_clean();
	$assert( str_contains( $plain_email, $memo_first ) && false === stripos( $plain_email, '<table' ), 'Plain email contains memo without HTML tables' );

	// 9. Block confirmation poller skips paid orders and passes order_key on unpaid orders.
	$GLOBALS['test_query_vars']['order-received'] = 42;
	$_GET['key']                                  = 'wc_order_secret_42';
	$GLOBALS['test_enqueued_scripts']             = array();
	$GLOBALS['test_registered_scripts']           = array();
	$GLOBALS['test_inline_scripts']               = array();
	Mpay_Blocks::render_order_confirmation();
	$assert( ! empty( $GLOBALS['test_enqueued_scripts']['bck-block-order-status'] ), 'Block poller enqueues for unpaid order' );
	$assert( str_contains( $GLOBALS['test_inline_scripts']['bck-block-order-status'] ?? '', 'wc_order_secret_42' ), 'Block poller passes order_key' );

	$order->set_status( 'completed' );
	$GLOBALS['test_enqueued_scripts']   = array();
	$GLOBALS['test_registered_scripts'] = array();
	$GLOBALS['test_inline_scripts']     = array();
	Mpay_Blocks::render_order_confirmation();
	$assert( empty( $GLOBALS['test_enqueued_scripts']['bck-block-order-status'] ), 'Block poller MUST NOT enqueue for already paid order' );

	echo "BCK payment instructions & fixes: all assertions passed.\n";
}
