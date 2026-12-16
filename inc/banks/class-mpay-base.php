<?php
/*
*
* WC Base Payment Gateway
*
*/

if (!defined('ABSPATH')) exit;

if (!class_exists('WC_Payment_Gateway')) return;


abstract class WC_Base_Mpay extends WC_Payment_Gateway
{
	abstract public function configure_payment();

	/**
	 * Array of locales
	 *
	 * @var array
	 */
	public $locale;

	/**
	 * Constructor for the gateway.
	 */
	public function __construct()
	{

		$this->id                 = 'mpay_up_' . $this->bank_id;
		$this->icon =  apply_filters('woocommerce_icon_' . $this->bank_id, plugins_url('../../assets/' . $this->bank_id . '.png', __FILE__));
		$this->has_fields         = false;
		$this->init_form_fields();
		$this->init_settings();
		// Define user set variables.
		$this->title        = $this->get_option('title');
		$this->description  = $this->get_option('description');
		$this->instructions = $this->get_option('instructions');
		$this->order_content = '';
		global $wp_session;
		// handling cache and order information
		if (true || !isset($wp_session['mpay_banks_setting'])) {
			$this->plugin_settings = MpayPayment::get_settings();
			$this->oauth_settings = MpayPayment::oauth_get_settings();
			#$wp_session['mpay_banks_setting'] = $this->plugin_settings;
		} else {
			//$this->plugin_settings = $wp_session['mpay_banks_setting'];
		}
		// BACS account fields shown on the thanks page and in emails.
		$this->account_details = !empty($this->plugin_settings['bank_transfer_accounts'][$this->bank_id])? $this->plugin_settings['bank_transfer_accounts'][$this->bank_id]: array();
			/*array_filter(isset($this->plugin_settings['bank_transfer_accounts'])?$this->plugin_settings['bank_transfer_accounts']:[], function ($account, $k) {
				return $account['bank_name'] == $this->bank_id ;//&& $account['is_show'] == 'yes';
			}, ARRAY_FILTER_USE_BOTH);*/
		#if($this->bank_id=='acb')_print($this->account_details);
		// Actions.
		add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'save_account_details' ) );	
		#if(strpos($this->id,'momo')!==false)_print('woocommerce_thankyou_' .$this->id);
		add_action('woocommerce_thankyou_' . $this->id, array($this, 'thankyou_page'),100);
		add_action('woocommerce_email_before_order_table', array($this, 'email_instructions'), 10, 3);

		//add_action('admin_footer', array($this, 'print_footer'));
		// Customer Emails.

	}
	public function init_form_fields()
	{
		$this->form_fields = array(
			'enabled'         => array(
				'title'   => __('Enable/Disable', 'woocommerce'),
				'type'    => 'checkbox',
				'label'   => __('Enable bank transfer', 'woocommerce'),
				'default' => 'no',	//no,yes
			),
			'title'           => array(
				'title'       => __('Title', 'woocommerce'),
				'type'        => 'text',
				'description' => __('This controls the title which the user sees during checkout.', 'woocommerce'),
				'default'     => sprintf(__('Transfer %s', 'bck-verify-bank-transfer'),$this->bank_name),
				'desc_tip'    => true,
			),
			'description'     => array(
				'title'       => __('Description', 'woocommerce'),
				'type'        => 'textarea',
				'description' => __('Payment method description that the customer will see on your checkout.', 'woocommerce'),
				'default'     => sprintf(__("Transfer money to our account<b> %s</b>. The order will be confirmed immediately after the transfer", 'bck-verify-bank-transfer'), $this->bank_name),
				//'default'     => __('Make your payment directly into our bank account. Please use your Order ID as the payment reference. Your order will not be shipped until the funds have cleared in our account.', 'woocommerce'),
				'desc_tip'    => true,
			),
			'instructions'    => array(
				'title'       => __('Instructions', 'woocommerce'),
				'type'        => 'textarea',
				'description' => __('Instructions that will be added to the thank you page and emails.', 'woocommerce'),
				'default'     => '',
				'desc_tip'    => true,
			),
			'account_details' => array(
				'type' => 'account_details',
			),
		);
	}

	/**
	 * Ensure the gateway is only offered when configured with at least one bank account.
	 *
	 * @return bool
	 */
	public function is_available()
	{
		return parent::is_available() && ! empty( $this->account_details );
	}

	/**
	 * Generate account details html.
	 *
	 * @return string
	 */
	public function generate_account_details_html()
	{
		#die;
		ob_start();
		$country = WC()->countries->get_base_country();
		$locale  = $this->get_country_locale();
		// Get sortcode label in the $locale array and use appropriate one.
		$sortcode = isset($locale[$country]['sortcode']['label']) ? $locale[$country]['sortcode']['label'] : __('Sort code', 'woocommerce');

?>
		<tr valign="top">
			<th scope="row" class="titledesc"><?php esc_html_e('Account details:', 'woocommerce'); ?></th>
			<td class="forminp" id="bacs_accounts">
				<div class="wc_input_table_wrapper">
					<table class="widefat wc_input_table sortable" cellspacing="0">
						<thead>
							<tr>
								<th class="sort">&nbsp;</th>
								<th><?php esc_html_e('Account name', 'woocommerce'); ?></th>
								<th><?php esc_html_e('Account number', 'woocommerce'); ?></th>
								<!-- <th><?php #esc_html_e('Bank name', 'woocommerce'); ?></th> -->
							</tr>
						</thead>
						<tbody class="accounts">
							<?php
							$i = -1;
							if ($this->account_details) {
								foreach ($this->account_details as $account) {
									$i++;
									echo '<tr class="account">
										<td class="sort"></td>
										<td><input type="text" value="' . esc_attr(wp_unslash($account['account_name'])) . '" name="bacs_account_name[' . esc_attr($i) . ']" /></td>
										<td><input type="text" value="' . esc_attr($account['account_number']) . '" name="bacs_account_number[' . esc_attr($i) . ']" /></td>
										
									</tr>';
									//<td><input type="text" value="' . esc_attr(wp_unslash($account['bank_name'])) . '" name="bacs_bank_name[' . esc_attr($i) . ']" /></td>
								}
							}
							?>
						</tbody>
						<tfoot>
							<tr>
								<th colspan="7"><a href="#" class="add button"><?php esc_html_e('+ Add account', 'woocommerce'); ?></a> <a href="#" class="remove_rows button"><?php esc_html_e('Remove selected account(s)', 'woocommerce'); ?></a></th>
							</tr>
						</tfoot>
					</table>
				</div>
				<script type="text/javascript">
					jQuery(function() {
						jQuery('#bacs_accounts').on('click', 'a.add', function() {

							var size = jQuery('#bacs_accounts').find('tbody .account').length;

							jQuery('<tr class="account">\
									<td class="sort"></td>\
									<td><input type="text" name="bacs_account_name[' + size + ']" /></td>\
									<td><input type="text" name="bacs_account_number[' + size + ']" /></td>\
								</tr>').appendTo('#bacs_accounts table tbody');
							//<td><input type="text" name="bacs_bank_name[' + size + ']" /></td>\

							return false;
						});
					});
				</script>
			</td>
		</tr>
<?php
		return ob_get_clean();
	}

	/**
	 * Save account details table.
	 */
	public function save_account_details() {

		$accounts = array();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verification already handled in WC_Admin_Settings::save()
		if ( isset( $_POST['bacs_account_name'] ) && isset( $_POST['bacs_account_number'] )
			  ) { //&& isset( $_POST['bacs_bank_name'] && isset( $_POST['bacs_sort_code'] ) && isset( $_POST['bacs_iban'] ) && isset( $_POST['bacs_bic'] )

			$account_names   = wc_clean( wp_unslash( $_POST['bacs_account_name'] ) );
			$account_numbers = wc_clean( wp_unslash( $_POST['bacs_account_number'] ) );
			#$bank_names      = wc_clean( wp_unslash( $_POST['bacs_bank_name'] ) );
			#$sort_codes      = wc_clean( wp_unslash( $_POST['bacs_sort_code'] ) );
			#$ibans           = wc_clean( wp_unslash( $_POST['bacs_iban'] ) );
			#$bics            = wc_clean( wp_unslash( $_POST['bacs_bic'] ) );

			foreach ( $account_names as $i => $name ) {
				if ( ! isset( $account_names[ $i ] ) ) {
					continue;
				}
				//$account_numbers[ $i ] 
				$accounts[ ] = array(
					'account_name'   => $account_names[ $i ],
					'account_number' => $account_numbers[ $i ],
					'bank_name'      => $this->bank_id,
					#'sort_code'      => $sort_codes[ $i ],
					#'iban'           => $ibans[ $i ],
					#'bic'            => $bics[ $i ],
				);
			}
		}
		
		// phpcs:enable
		if(!empty($accounts)) {
			$this->plugin_settings['bank_transfer_accounts'][$this->bank_id] = $accounts;
			
			MpayPayment::update_settings($this->plugin_settings);
			
		}
		#update_option( 'woocommerce_bacs_accounts', $accounts );
	}

	/**
	 * Return canonical structured payment instruction data for an order.
	 *
	 * @param mixed $order Order object or ID.
	 * @return array<string,mixed>|null
	 */
	public function get_payment_instructions_data( $order )
	{
		if ( is_numeric( $order ) && function_exists( 'wc_get_order' ) ) {
			$order = wc_get_order( absint( $order ) );
		}
		if ( ! $order || ! method_exists( $order, 'get_id' ) ) {
			return null;
		}

		$order_id         = (int) $order->get_id();
		$settings         = ! empty( $this->plugin_settings ) ? $this->plugin_settings : MpayPayment::get_settings();
		$order_status     = (string) $order->get_status();
		$is_paid          = MpayPayment::is_order_paid_for_bck( $order, $settings );
		$is_underpaid     = MpayPayment::is_order_underpaid_for_bck( $order, $settings );
		$expected_paid    = isset( $settings['order_status']['order_status_after_paid'] ) ? (string) $settings['order_status']['order_status_after_paid'] : 'wc-completed';
		$underpaid_status = isset( $settings['order_status']['order_status_after_underpaid'] ) ? (string) $settings['order_status']['order_status_after_underpaid'] : 'wc-processing';
		$raw_total        = (float) $order->get_total();
		$amount           = (int) round( $raw_total );
		$formatted_amount = number_format( $raw_total, 0 );
		$transfer_content = MpayPayment::get_order_transfer_content( $order, $settings );
		$raw_received     = method_exists( $order, 'get_meta' ) ? $order->get_meta( '_bck_received_amount' ) : '';
		$received_amount  = ( '' !== $raw_received && is_numeric( $raw_received ) ) ? (float) $raw_received : null;

		$raw_accounts     = apply_filters( 'woocommerce_' . $this->bank_id . '_accounts', $this->account_details, $order_id );
		$payment_gateways = function_exists( 'WC' ) && WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();
		$banks_list       = MpayPayment::get_list_banks();
		$legacy_bin_list  = array_flip( MpayPayment::get_list_bin() );
		$accounts         = array();

		foreach ( is_array( $raw_accounts ) ? $raw_accounts : array() as $bacs_account ) {
			$bacs_account = (object) $bacs_account;
			$acct_bank_id = isset( $bacs_account->bank_name ) && '' !== $bacs_account->bank_name ? (string) $bacs_account->bank_name : (string) $this->bank_id;
			$acct_bin     = MpayPayment::get_bin_by_bank_id( $acct_bank_id );
			if ( '' === $acct_bin ) {
				$acct_bin = isset( $legacy_bin_list[ $acct_bank_id ] ) ? $legacy_bin_list[ $acct_bank_id ] : $acct_bank_id;
			}
			$display_bank_name = ! empty( $payment_gateways[ 'mpay_up_' . $acct_bank_id ] )
				? $payment_gateways[ 'mpay_up_' . $acct_bank_id ]->bank_name
				: ( isset( $banks_list[ $acct_bank_id ] ) ? $banks_list[ $acct_bank_id ] : strtoupper( $acct_bank_id ) );

			$account_fields = apply_filters(
				'woocommerce_hpc_account_fields',
				array(
					'bank_name'      => array(
						'label' => __( 'Bank', 'bck-verify-bank-transfer' ),
						'value' => $display_bank_name,
					),
					'account_number' => array(
						'label' => __( 'Account number', 'bck-verify-bank-transfer' ),
						'value' => isset( $bacs_account->account_number ) ? (string) $bacs_account->account_number : '',
					),
					'account_name'   => array(
						'label' => __( 'Account name', 'bck-verify-bank-transfer' ),
						'value' => isset( $bacs_account->account_name ) ? (string) $bacs_account->account_name : '',
					),
					'bin'            => array(
						'label' => __( 'Bin', 'bck-verify-bank-transfer' ),
						'value' => $acct_bin,
					),
					'amount'         => array(
						'label' => __( 'Amount', 'bck-verify-bank-transfer' ),
						'value' => $formatted_amount,
					),
					'raw_amount'     => array(
						'label' => __( 'Raw amount', 'bck-verify-bank-transfer' ),
						'value' => $amount,
					),
					'content'        => array(
						'label' => __( 'Content', 'bck-verify-bank-transfer' ),
						'value' => $transfer_content,
					),
				),
				$order_id
			);

			$resolved_bank_label = isset( $account_fields['bank_name']['value'] ) ? (string) $account_fields['bank_name']['value'] : $display_bank_name;
			if ( isset( $banks_list[ $resolved_bank_label ] ) ) {
				$resolved_bank_label = $banks_list[ $resolved_bank_label ];
			}
			$resolved_bin     = isset( $account_fields['bin']['value'] ) ? (string) $account_fields['bin']['value'] : $acct_bin;
			$resolved_acct_no = isset( $account_fields['account_number']['value'] ) ? (string) $account_fields['account_number']['value'] : '';
			$resolved_acct_nm = isset( $account_fields['account_name']['value'] ) ? (string) $account_fields['account_name']['value'] : '';
			$resolved_content = isset( $account_fields['content']['value'] ) ? (string) $account_fields['content']['value'] : $transfer_content;
			$resolved_amt_fmt = isset( $account_fields['amount']['value'] ) ? (string) $account_fields['amount']['value'] : $formatted_amount;

			$qr_urls    = $this->get_qrcode_vietqr_img_url( $account_fields );
			$qr_type    = 'none';
			$qr_payload = '';
			if ( preg_match( '/^\d{6}$/', $resolved_bin ) ) {
				$qr_type    = 'vietqr';
				$qr_payload = MpayPayment::build_vietqr_payload( $resolved_bin, $resolved_acct_no, $amount, $resolved_content );
			} elseif ( 'momo' === $resolved_bin || 'momo' === $acct_bank_id ) {
				$qr_type = 'momo';
			} elseif ( 'viettelpay' === $resolved_bin || 'viettelpay' === $acct_bank_id ) {
				$qr_type = 'viettelpay';
			}

			$accounts[] = array(
				'bank_id'          => $acct_bank_id,
				'bank_name'        => $resolved_bank_label,
				'bank_logo'        => MpayPayment::get_bank_icon( $acct_bank_id ),
				'bin'              => $resolved_bin,
				'account_number'   => $resolved_acct_no,
				'account_name'     => $resolved_acct_nm,
				'amount'           => $amount,
				'formatted_amount' => $resolved_amt_fmt,
				'transfer_content' => $resolved_content,
				'qr_type'          => $qr_type,
				'qr_payload'       => $qr_payload,
				'qr_url'           => isset( $qr_urls['img_url'] ) ? (string) $qr_urls['img_url'] : '',
				'pay_url'          => isset( $qr_urls['pay_url'] ) ? (string) $qr_urls['pay_url'] : '',
				'account_fields'   => $account_fields,
			);
		}

		$auto_check = ! empty( $settings['auto_check_status'] ) && ( (int) $settings['auto_check_status'] > 0 || 'yes' === $settings['auto_check_status'] || 'on' === $settings['auto_check_status'] );

		return array(
			'order_id'             => $order_id,
			'order_key'            => method_exists( $order, 'get_order_key' ) ? (string) $order->get_order_key() : '',
			'order_status'         => 'wc-' . $order_status,
			'is_paid'              => $is_paid,
			'is_underpaid'         => $is_underpaid,
			'expected_paid_status' => $expected_paid,
			'underpaid_status'     => $underpaid_status,
			'gateway_id'           => (string) $this->id,
			'bank_id'              => (string) $this->bank_id,
			'bank_name'            => (string) $this->bank_name,
			'title'                => (string) $this->title,
			'description'          => (string) $this->description,
			'instructions'         => (string) $this->instructions,
			'bank_logo'            => MpayPayment::get_bank_icon( $this->bank_id ),
			'currency'             => method_exists( $order, 'get_currency' ) ? (string) $order->get_currency() : 'VND',
			'amount'               => $amount,
			'formatted_amount'     => $formatted_amount,
			'transfer_content'     => $transfer_content,
			'received_amount'      => $received_amount,
			'auto_check_status'    => $auto_check,
			'accounts'             => $accounts,
		);
	}
	
	/**
	 * Output for the order received page.
	 *
	 * @param int $order_id Order ID.
	 */
	public function thankyou_page($order_id)
	{
		// The block order-confirmation extension renders these details itself.
		if ( class_exists( 'Mpay_Blocks' ) && Mpay_Blocks::is_block_order_confirmation() ) {
			return;
		}
		
		if ($this->instructions) {
			echo wp_kses_post(wpautop(wptexturize(wp_kses_post($this->instructions))));
		}
		#hpc_console_log($this->account_details);
		global $wp_session;
		if (0&& isset($wp_session['input_thank'])) {
		} else {
			//$wp_session['input_thank'] = true;
			$this->bank_details($order_id, false);
		}
	}

	/** Render the same gateway-specific instructions inside the block order confirmation. */
	public function render_block_payment_details($order_id)
	{
		ob_start();
		$this->bank_details($order_id, false);
		return ob_get_clean();
	}

	/**
	 * Add content to the WC emails.
	 *
	 * @param WC_Order $order Order object.
	 * @param bool     $sent_to_admin Sent to admin.
	 * @param bool     $plain_text Email format: plain text or HTML.
	 */
	public function email_instructions($order, $sent_to_admin, $plain_text = false)
	{
		if (!$sent_to_admin && $this->id === $order->get_payment_method() && $order->has_status('on-hold')) {
			if ( $plain_text ) {
				$data = $this->get_payment_instructions_data( $order );
				if ( $this->instructions ) {
					echo wp_strip_all_tags( $this->instructions ) . "\n\n";
				}
				if ( is_array( $data ) && ! empty( $data['accounts'] ) ) {
					echo wp_strip_all_tags( __( 'Our bank details', 'bck-verify-bank-transfer' ) ) . "\n";
					foreach ( $data['accounts'] as $account ) {
						echo wp_strip_all_tags( __( 'Account name', 'bck-verify-bank-transfer' ) ) . ': ' . $account['account_name'] . "\n";
						echo wp_strip_all_tags( __( 'Account number', 'bck-verify-bank-transfer' ) ) . ': ' . $account['account_number'] . "\n";
						echo wp_strip_all_tags( __( 'Bank', 'bck-verify-bank-transfer' ) ) . ': ' . $account['bank_name'] . "\n";
						echo wp_strip_all_tags( __( 'Amount', 'bck-verify-bank-transfer' ) ) . ': ' . $account['formatted_amount'] . " VND\n";
						echo wp_strip_all_tags( __( 'Content', 'bck-verify-bank-transfer' ) ) . ': ' . $account['transfer_content'] . "\n\n";
					}
				}
				return;
			}
			if ($this->instructions) {
				echo wp_kses_post(wpautop(wptexturize($this->instructions)) . PHP_EOL);
			}
			global $wp_session;
			if (0&& isset($wp_session['input_thank'])) {
			} else {
				//$wp_session['input_thank'] = true;
				$this->bank_details($order->get_id(), true);
			}
		}
	}

	/**
	 * Get bank details and place into a list format.
	 *
	 * @param int $order_id Order ID.
	 */
	private function bank_details($order_id = '', $is_sent_email = false)
	{
		if (empty($this->account_details)) {
			return;
		}
		$order = wc_get_order($order_id);
		if ( ! $order ) {
			return;
		}
		$instructions_data = $this->get_payment_instructions_data( $order );
		if ( ! is_array( $instructions_data ) || empty( $instructions_data['accounts'] ) ) {
			return;
		}

		$accounts      = $instructions_data['accounts'];
		$is_payment    = ! empty( $instructions_data['is_paid'] );
		$auto_check    = ! empty( $instructions_data['auto_check_status'] );
		$order_status  = (string) $order->get_status();
		$expected_paid = (string) $instructions_data['expected_paid_status'];
		$order_key     = (string) $instructions_data['order_key'];
		$order_content = empty( $this->order_content ) ? __( 'I have already paid', 'bck-verify-bank-transfer' ) : $this->order_content;
		$show_download = ! $is_sent_email && wp_is_mobile();

		$output = '';
		if ( count( $accounts ) > 1 ) {
			$output .= '<p>' . esc_html__( 'Thanh toán một trong các tài khoản dưới đây', 'bck-verify-bank-transfer' ) . '</p>';
		}
		if ( ! $is_payment ) {
			$output .= "<style>#image_loading{margin-left:auto;margin-right:auto;width:35%}#btnDownloadQR{width:100%;border-radius:0;padding-left:10px!important;padding-right:10px!important;border-color:#0274be;background-color:#0274be;color:#fff;line-height:1}td{width:25%}#qrcode canvas{border:2px solid #ccc;padding:20px}.woocommerce-mpay-bck-qr-scan{text-align:center;margin-top:0}.woocommerce-mpay-bck-bank-details{text-align:center;margin-top:10px}.woocommerce-mpay-bck-qr-scan img{margin:auto}.qhtp-timer{font-size:25px;}";
			if ( count( $accounts ) <= 1 ) {
				$output .= '#banks_details >h3{display:none;}';
			}
			$output .= '</style>';
		}
		$output .= '<div id="banks_details">';

		if ( $is_payment ) {
			$output .= '<div class="mpay-success"><img src="' . esc_url( MPAY_URL . '/assets/success-icon.png' ) . '" style="max-width: 100px; margin: 20px" alt="Paid" />';
			$output .= '<h2>' . esc_html__( 'Bạn đã thanh toán', 'bck-verify-bank-transfer' ) . '</h2>';
			$output .= '<a class="button wp-element-button mpay-home-button" href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Return to homepage', 'bck-verify-bank-transfer' ) . '</a>';
			$output .= '</div>';
		} else {
			foreach ( $accounts as $i => $account ) {
				$qrcode_url   = $account['qr_url'];
				$account_bank = $account['bank_id'];
				$showPayment  = '<div>';
				if ( $qrcode_url ) {
					$logo_style   = MpayPayment::noQRBankLogo( $account_bank ) ? 'display:none' : 'display:inline-block';
					$showPayment .= '<section class="woocommerce-mpay-bck-qr-scan">';
					$showPayment .= sprintf( '<img src="%s" class="bank-logo" style="%s" alt="" />', esc_url( $account['bank_logo'] ), esc_attr( $logo_style ) );
					$showPayment .= '<h2 class="wc-mpay-bck-bank-details-heading" style="text-align: center; margin-top: 20px">' . esc_html__( 'Bank transfer QR code', 'bck-verify-bank-transfer' ) . '</h2>';
					$showPayment .= '<div id="qrcode" style="text-align: center;"><img src="' . esc_url( $qrcode_url ) . '" onerror="qrcode_fallback(this)" alt="mpay-bck QR Image" width="400px" /></div>';
					$showPayment .= '</section>';
				} else {
					$showPayment .= sprintf( '<img src="%s" class="bank-logo" alt="" />', esc_url( $account['bank_logo'] ) );
				}

				if ( ! $is_sent_email ) {
					$showPayment .= '<span class="qhtp-timer" style="display:none" id="timer_' . esc_attr( $i ) . '">03:00</span>';
				}
				$showPayment .= '<section class="woocommerce-mpay-bck-bank-details">';
				$showPayment .= '<h2 class="wc-mpay-bck-bank-details-heading" style="text-align: center;">' . esc_html__( 'Our bank details', 'bck-verify-bank-transfer' ) . '</h2>';
				$showPayment .= '<div><h4 style="color: #856404; max-width: 750px; margin: auto; margin-bottom: 20px; background-color: #ffeeba; padding: 15px; border-radius: 7px;">' . sprintf( __( "Please transfer the correct content <b style='font-size: 20px;'>%s</b> for we can confirm the payment", 'bck-verify-bank-transfer' ), esc_html( $account['transfer_content'] ) ) . '</h4></div>';
				$showPayment .= '<table class="table table-bordered" style="font-size: 15px;max-width: 800px;margin-left: auto;margin-right: auto;"><tbody>';
				$showPayment .= '<tr><td class="text-right" style="text-align: right;"><strong style="color: black;">' . esc_html__( 'Account name', 'bck-verify-bank-transfer' ) . ':</strong><br></td><td class="text-left payment-instruction" style="text-align: left;"><div><span style="color: black;">' . esc_html( $account['account_name'] ) . '</span><br></div></td></tr>';
				$showPayment .= '<tr style="background-color:#FBFBFB;"><td class="text-right" style="text-align: right;"><strong style="color: black;">' . esc_html__( 'Account number', 'bck-verify-bank-transfer' ) . ':</strong></td><td class="text-left payment-instruction" style="text-align: left;"><span style="color: black;">' . esc_html( $account['account_number'] ) . '</span></td></tr>';
				$showPayment .= '<tr><td class="text-right" style="text-align: right;"><strong style="color: black;">' . esc_html__( 'Bank', 'bck-verify-bank-transfer' ) . ':</strong><br></td><td class="text-left payment-instruction" style="text-align: left;"><div><span style="color: black;">' . esc_html( $account['bank_name'] ) . '</span><br></div></td></tr>';
				$showPayment .= '<tr><td class="text-right" style="text-align: right;"><strong style="color: black;">' . esc_html__( 'Amount', 'bck-verify-bank-transfer' ) . ':</strong><br></td><td class="text-left payment-instruction" style="text-align: left;"><div><span style="color: black;">' . esc_html( $account['formatted_amount'] ) . ' <sup>vnđ</sup></span><br></div></td></tr>';
				$showPayment .= '<tr><td class="text-right" style="text-align: right;"><strong style="color: black;">' . esc_html__( 'Content', 'bck-verify-bank-transfer' ) . '*:</strong></td><td class="text-left payment-instruction" style="text-align: left;"><strong style="font-size: 20px;">' . esc_html( $account['transfer_content'] ) . '</strong></td></tr>';
				$showPayment .= '</tbody></table>';

				if ( ! $is_sent_email ) {
					$showPayment .= '<center style="margin-top: 20px;font-size: 15px;">';
					$showPayment .= '<form method="post" id="form-submit-pay">';
					$showPayment .= '<input name="bank_id" type="hidden" value="' . esc_attr( $account['account_number'] ) . '">';
					$showPayment .= '<input name="order_id" type="hidden" value="' . esc_attr( $order_id ) . '">';
					$showPayment .= '<button name="submit_paid" id="input_mpay" class="button wp-element-button submit_paid_' . esc_attr( $i ) . '" style="margin-bottom: 20px;" type="button">' . esc_html( $order_content ) . '</button>';
					$showPayment .= '</form></center>';
					$showPayment .= '<h5 style="color: red; display: none;" id="noTransaction_' . esc_attr( $i ) . '">' . esc_html__( 'No matching transfers were found. The system is still checking the transaction', 'bck-verify-bank-transfer' ) . '</h5>';
					$showPayment .= '<style>#downloadQR{z-index:333;position:fixed;left:0;right:0;bottom:0;display:' . ( $show_download ? 'block' : 'none' ) . '}</style>';
				} else {
					$showPayment .= '<style>.table-bordered{border:1px solid rgba(0,0,0,.1);}</style>';
				}
				$showPayment .= '</section></div>';

				$output .= $showPayment;
			}
		}

		$output .= '</div>';

		if ( ! $is_sent_email && ! $is_payment ) {
			$ajax_url = admin_url( 'admin-ajax.php' );
			$output  .= '<script>
			function startTimer(duration, display, cb) {
				var timer = duration, minutes, seconds, _t;
				_t = setInterval(function () {
					minutes = parseInt(timer / 60, 10);
					seconds = parseInt(timer % 60, 10);
					minutes = minutes < 10 ? "0" + minutes : minutes;
					seconds = seconds < 10 ? "0" + seconds : seconds;
					if (display) display.textContent = minutes + ":" + seconds;
					if (--timer < 0) {
						clearInterval(_t);
						if (cb) cb();
					}
				}, 1000);
				if (display) display.style.display = "inline-block";
				return _t;
			}
			var bckActivePollers = {};
			function fetchStatus(i) {
				var expected = ' . wp_json_encode( $expected_paid ) . ';
				var currentStatus = ' . wp_json_encode( 'wc-' . $order_status ) . ';
				if (expected !== "wc-default" && currentStatus === expected) {
					return;
				}
				if (bckActivePollers[i]) {
					clearInterval(bckActivePollers[i]);
				}
				var btn = document.querySelector(".submit_paid_" + i);
				var notice = document.getElementById("noTransaction_" + i);
				var timerEl = document.querySelector("#timer_" + i);
				if (btn) btn.style.display = "none";
				if (notice) notice.style.display = "none";
				var elapsedMs = 0;
				var countdownTimer = startTimer(60 * 3, timerEl, function () {
					if (notice) notice.style.display = "block";
					if (timerEl) timerEl.style.display = "none";
					if (btn) btn.style.display = "inline-block";
					if (bckActivePollers[i]) {
						clearInterval(bckActivePollers[i]);
						delete bckActivePollers[i];
					}
				});
				bckActivePollers[i] = setInterval(function () {
					if (elapsedMs >= 180000) {
						clearInterval(bckActivePollers[i]);
						clearInterval(countdownTimer);
						delete bckActivePollers[i];
						return;
					}
					elapsedMs += 3000;
					jQuery.ajax({
						url: ' . wp_json_encode( $ajax_url ) . ' + "?__tm=" + (+new Date()),
						type: "post",
						data: { action: "fetch_order_status_hpc", order_id: ' . absint( $order_id ) . ', order_key: ' . wp_json_encode( $order_key ) . ' },
						success: function (response) {
							if (expected === "wc-default" ? (response === "wc-processing" || response === "wc-completed") : response === expected) {
								clearInterval(bckActivePollers[i]);
								clearInterval(countdownTimer);
								window.location.reload();
							}
						}
					});
				}, 3000);
			}
			function qrcode_fallback(e) {
				jQuery(e).closest("#qrcode").hide();
				jQuery(e).closest(".woocommerce-mpay-bck-qr-scan").find(".wc-mpay-bck-bank-details-heading").hide();
				jQuery("img.bank-logo").css("display", "inline-block");
			}
			jQuery(document).ready(function ($) {
				$("[class*=\'submit_paid_\']").on("click", function () {
					var match = this.className.match(/submit_paid_(\d+)/);
					if (match) fetchStatus(parseInt(match[1], 10));
				});
				if (' . ( $auto_check ? 'true' : 'false' ) . ') {
					fetchStatus(0);
				}
			});
			</script>';
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Every dynamic value above is escaped with esc_html/esc_attr/esc_url/wp_json_encode.
		echo $output;
	}
	
	/**
	 * Process the payment and return the result.
	 *
	 * @param int $order_id Order ID.
	 * @return array
	 */
	public function process_payment($order_id)
	{

		$order = wc_get_order($order_id);
		if ( ! $order ) {
			return array(
				'result' => 'failure',
			);
		}

		if ($order->get_total() > 0) {
			// Mark as on-hold (we're awaiting the payment).
			$order->update_status(apply_filters('woocommerce_bacs_process_payment_order_status', 'on-hold', $order), __('Awaiting BACS payment', 'woocommerce'));
		} else {
			$order->payment_complete();
		}
		// Remove cart.
		if ( function_exists( 'WC' ) && WC()->cart ) {
			WC()->cart->empty_cart();
		}

		// Return thankyou redirect.
		return array(
			'result'   => 'success',
			'redirect' => $this->get_return_url($order),
		);
	}
	/**
	 * Get country locale if localized.
	 *
	 * @return array
	 */
	public function get_country_locale()
	{

		if (empty($this->locale)) {

			// Locale information to be used - only those that are not 'Sort Code'.
			$this->locale = apply_filters(
				'woocommerce_get_bacs_locale',
				array(
					'AU' => array(
						'sortcode' => array(
							'label' => __('BSB', 'woocommerce'),
						),
					),
					'CA' => array(
						'sortcode' => array(
							'label' => __('Bank transit number', 'woocommerce'),
						),
					),
					'IN' => array(
						'sortcode' => array(
							'label' => __('IFSC', 'woocommerce'),
						),
					),
					'IT' => array(
						'sortcode' => array(
							'label' => __('Branch sort', 'woocommerce'),
						),
					),
					'NZ' => array(
						'sortcode' => array(
							'label' => __('Bank code', 'woocommerce'),
						),
					),
					'SE' => array(
						'sortcode' => array(
							'label' => __('Bank code', 'woocommerce'),
						),
					),
					'US' => array(
						'sortcode' => array(
							'label' => __('Routing number', 'woocommerce'),
						),
					),
					'ZA' => array(
						'sortcode' => array(
							'label' => __('Branch code', 'woocommerce'),
						),
					),
				)
			);
		}

		return $this->locale;
	}
	public function get_qrcode_vietqr_img_url($account_fields)
	{
		$bank        = isset( $account_fields['bin']['value'] ) ? (string) $account_fields['bin']['value'] : '';
		$accountNo   = isset( $account_fields['account_number']['value'] ) ? (string) $account_fields['account_number']['value'] : '';
		$accountName = isset( $account_fields['account_name']['value'] ) ? (string) $account_fields['account_name']['value'] : '';
		$acqId       = $bank;
		$addInfo     = isset( $account_fields['content']['value'] ) ? (string) $account_fields['content']['value'] : '';
		if ( isset( $account_fields['raw_amount']['value'] ) && is_numeric( $account_fields['raw_amount']['value'] ) ) {
			$amount = (int) round( (float) $account_fields['raw_amount']['value'] );
		} else {
			$amount = (int) preg_replace( '/[^0-9]/', '', isset( $account_fields['amount']['value'] ) ? (string) $account_fields['amount']['value'] : '0' );
		}

		unset( $accountName );

		if ( is_numeric( $acqId ) ) {
			$format      = 'vietqr_net_2';
			$encodedAcct = rawurlencode( $accountNo );
			$encodedInfo = rawurlencode( $addInfo );
			$img_url     = "https://api.vietqr.io/{$acqId}/{$encodedAcct}/{$amount}/{$encodedInfo}/{$format}.jpg";
			$pay_url     = "https://api.vietqr.io/{$acqId}/{$encodedAcct}/{$amount}/{$encodedInfo}";
		} else {
			$img_url = '';
			$pay_url = '';
			if ( 'momo' === $bank ) {
				$img_url = get_rest_url( null, 'bck/v1/qrcode?app=momo&phone=' . urlencode( $accountNo ) . '&price=' . $amount . '&content=' . urlencode( $addInfo ) );
			} elseif ( 'viettelpay' === $bank ) {
				$img_url = get_rest_url( null, 'bck/v1/qrcode?app=viettelpay&phone=' . urlencode( $accountNo ) . '&price=' . $amount . '&content=' . urlencode( $addInfo ) );
			}
		}
		return array(
			'img_url' => $img_url,
			'pay_url' => $pay_url,
		);
	}
	public function get_qrcode_vietqr($account_fields)
	{
		global $wp;
		$url = 'https://api.vietqr.io/v1/generate';
		$body = array(
			"accountNo" => $account_fields['account_number']['value'],
			"accountName" => $account_fields['account_name']['value'] ?: 'QUACH QUANG HUY',
			"acqId" => $account_fields['bin']['value'],
			"addInfo" => $account_fields['content']['value'],
			"amount" => (int)preg_replace("/([^0-9\\.])/i", "", $account_fields['amount']['value']),
			"format" => "vietqr_net_2"
		);
		$args = array(
			'body'        => json_encode($body),
			'headers' => array(
				'x-api-key' => 'we-l0v3-v1et-qr',
				"x-client-id" => get_site_url(),
				"content-type" => "application/json",
				"referer" => home_url(add_query_arg(array(!empty($_GET)? $_GET:array()), $wp->request))
			)
		);
		$response = wp_remote_post($url, $args);
		#$body     = wp_remote_retrieve_body($response);
		if (is_wp_error($response)) {
			return null;
		}
		if ($response['response']['code'] == 200 || $response['response']['code'] == 201) {
			$body     = wp_remote_retrieve_body($response);
			return $body;
		}
		return null;
	}
	public function get_description()
	{
		$des = apply_filters('woocommerce_gateway_description', $this->description, $this->id);
		#if ($this->bank_id != "momo")
		#	$des .= __(" <div class='power_by'>Power by PaidChecker</div>", 'bck-verify-bank-transfer');
		return $des;
	}
	public static function payment_name($name) {
		return str_replace('mpay_up_', '', $name);
	}
}
