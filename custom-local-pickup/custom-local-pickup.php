<?php
/**
 * Plugin Name: Woocommerce Custom Local Pickup
 * Description: Custom Local Pickup is a WooCommerce plugin that allows customers to select a preferred pickup location during checkout. It also supports selecting pickup date and time slots and stores the details with the order for both admin and customer reference.
 * Author: Karthick M
 * Version: 1.0.0
 * Text Domain: custom-local-pickup
 * WC requires at least: 3.0.0
 */

require_once plugin_dir_path( __FILE__ ) . 'custom-local-pickup-blocks-initialize.php';

class Custom_Local_Pickup {

	public function __construct() {
		add_action( 'woocommerce_store_api_checkout_update_order_meta', array( $this, 'add_custom_pickup_location_to_order' ), 10, 2 );
		add_action( 'woocommerce_after_order_itemmeta', array( $this, 'show_custom_fields' ), 10, 2 );
		add_action( 'woocommerce_order_item_meta_end', array( $this, 'show_custom_pickup_location' ), 10, 4 );
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post', array( $this, 'save_post' ) );
		add_action( 'init', array( $this, 'register_meta_fields' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'custom_local_pickup_enqueue_scripts' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'custom_local_pickup_enqueue_styles' ));
	}

	public function custom_local_pickup_enqueue_styles() {
		// Enqueue datepicker.css from your plugin or theme directory
		wp_enqueue_style( 'custom-local-pickup-datepicker', plugins_url( '/datepicker.css', __FILE__ ) );
	
	}

	public function register_rest_routes() {
		register_rest_route(
			'custom-local-pickup/v1',
			'/booked-slots/',
			array(
				'methods'  => 'GET',
				'callback' => array( $this, 'get_booked_slots' ),
			)
		);
	}

	public function get_booked_slots() {
		global $wpdb;

		// Query to fetch post IDs with _custom_pickup_date and _custom_pickup_time meta
		$post_ids = $wpdb->get_col( // phpcs:ignore
			"SELECT post_id
			FROM {$wpdb->prefix}postmeta
			WHERE meta_key = '_custom_pickup_date' AND meta_value IS NOT NULL
		"
		);

		$booked_slots = array();

		// Loop through each post ID and fetch _custom_pickup_date and _custom_pickup_time
		foreach ( $post_ids as $post_id ) {
			$custom_date = get_post_meta( $post_id, '_custom_pickup_date', true );
			$custom_time = get_post_meta( $post_id, '_custom_pickup_time', true );

			// Add to booked slots array
			$booked_slots[] = array(
				'date' => $custom_date,
				'time' => $custom_time,
			);
		}

		return rest_ensure_response( $booked_slots );
	}

	public function show_custom_pickup_location( $item_id, $item, $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$order_id           = $order->get_id();
		$pickup_location_id = get_post_meta( $order_id, '_custom_pickup_location', true );
		if ( $pickup_location_id ) {
			$location = get_post( $pickup_location_id );
			if ( $location ) {
				$address     = get_post_meta( $pickup_location_id, '_local_pickup_address', true );
				$city        = get_post_meta( $pickup_location_id, '_local_pickup_city', true );
				$country     = get_post_meta( $pickup_location_id, '_local_pickup_country', true );
				$mobile      = get_post_meta( $pickup_location_id, '_local_pickup_mobile', true );
				$pickup_date = get_post_meta( $order_id, '_custom_pickup_date', true );
				$pickup_time = get_post_meta( $order_id, '_custom_pickup_time', true );

				echo '<div class="pickup-location-details">';
				echo '<p><strong>' . esc_html__( 'Pickup Location' ) . ':</strong> ' . esc_html( $location->post_title ) . '</p>';
				echo '<p>' . esc_html__( 'Address' ) . ': ' . esc_html( $address ) . '</p>';
				echo '<p>' . esc_html__( 'City' ) . ': ' . esc_html( $city ) . ', ' . esc_html( $country ) . '</p>';
				echo '<p>' . esc_html__( 'Mobile' ) . ': ' . esc_html( $mobile ) . '</p>';
				echo '<p>' . esc_html__( 'Pickup Date' ) . ': ' . esc_html( $pickup_date ) . '</p>';
				echo '<p>' . esc_html__( 'Pickup Time' ) . ': ' . esc_html( $pickup_time ) . '</p>';
				echo '</div>';
			}
		}
	}

	public function show_custom_fields( $item_id, $item ) {
		$order              = $item->get_order();
		$order_id           = $order->get_id();
		$pickup_location_id = get_post_meta( $order_id, '_custom_pickup_location', true );
		if ( $pickup_location_id ) {
			$location = get_post( $pickup_location_id );
			if ( $location ) {
				$address     = get_post_meta( $pickup_location_id, '_local_pickup_address', true );
				$city        = get_post_meta( $pickup_location_id, '_local_pickup_city', true );
				$country     = get_post_meta( $pickup_location_id, '_local_pickup_country', true );
				$mobile      = get_post_meta( $pickup_location_id, '_local_pickup_mobile', true );
				$pickup_date = get_post_meta( $order_id, '_custom_pickup_date', true );
				$pickup_time = get_post_meta( $order_id, '_custom_pickup_time', true );

				echo '<div class="pickup-location-details">';
				echo '<p><strong>' . esc_html__( 'Pickup Location' ) . ':</strong> ' . esc_html( $location->post_title ) . '</p>';
				echo '<p>' . esc_html__( 'Address' ) . ': ' . esc_html( $address ) . '</p>';
				echo '<p>' . esc_html__( 'City' ) . ': ' . esc_html( $city ) . ', ' . esc_html( $country ) . '</p>';
				echo '<p>' . esc_html__( 'Mobile' ) . ': ' . esc_html( $mobile ) . '</p>';
				echo '<p>' . esc_html__( 'Pickup Date' ) . ': ' . esc_html( $pickup_date ) . '</p>';
				echo '<p>' . esc_html__( 'Pickup Time' ) . ': ' . esc_html( $pickup_time ) . '</p>';
				echo '</div>';
			}
		}

	}

	public function add_custom_pickup_location_to_order( $order ) {
		$order_id = $order->get_id();

		// Retrieve the raw POST data from the request body
        $json_payload = file_get_contents('php://input'); // phpcs:ignore

		// Decode the JSON payload
		$data = json_decode( $json_payload, true );

		if ( isset( $data['extensions']['custom-local-pickup']['selected_pickup_location'] ) ) {
			$selected_pickup_location = $data['extensions']['custom-local-pickup']['selected_pickup_location'];
			$selected_pickup_date     = $data['extensions']['custom-local-pickup']['selected_pickup_datetime']['date'];
			$selected_pickup_time     = $data['extensions']['custom-local-pickup']['selected_pickup_datetime']['time'];

			// Sanitize and update the post meta
			update_post_meta( $order_id, '_custom_pickup_location', sanitize_text_field( $selected_pickup_location ) );
			update_post_meta( $order_id, '_custom_pickup_date', sanitize_text_field( $selected_pickup_date ) );
			update_post_meta( $order_id, '_custom_pickup_time', sanitize_text_field( $selected_pickup_time ) );
		}
	}

	public static function register_post_type() {
		$labels = array(
			'name'               => __( 'Local Pickups', 'woocommerce-local-pickup' ),
			'singular_name'      => __( 'Local Pickup', 'woocommerce-local-pickup' ),
			'menu_name'          => __( 'Local Pickups', 'woocommerce-local-pickup' ),
			'name_admin_bar'     => __( 'Local Pickup', 'woocommerce-local-pickup' ),
			'add_new'            => __( 'Add New', 'woocommerce-local-pickup' ),
			'add_new_item'       => __( 'Add New Local Pickup', 'woocommerce-local-pickup' ),
			'new_item'           => __( 'New Local Pickup', 'woocommerce-local-pickup' ),
			'edit_item'          => __( 'Edit Local Pickup', 'woocommerce-local-pickup' ),
			'view_item'          => __( 'View Local Pickup', 'woocommerce-local-pickup' ),
			'all_items'          => __( 'All Local Pickups', 'woocommerce-local-pickup' ),
			'search_items'       => __( 'Search Local Pickups', 'woocommerce-local-pickup' ),
			'not_found'          => __( 'No local pickups found.', 'woocommerce-local-pickup' ),
			'not_found_in_trash' => __( 'No local pickups found in Trash.', 'woocommerce-local-pickup' ),
		);

		$args = array(
			'labels'             => $labels,
			'public'             => true,
			'publicly_queryable' => true,
			'show_ui'            => true,
			'show_in_menu'       => true,
			'query_var'          => true,
			'rewrite'            => array( 'slug' => 'local-pickup' ),
			'capability_type'    => 'post',
			'has_archive'        => true,
			'hierarchical'       => false,
			'menu_position'      => null,
			'supports'           => array( 'title', 'editor', 'custom-fields' ),
			'show_in_rest'       => true,
		);

		register_post_type( 'local_pickup', $args );
	}

	public static function add_meta_boxes() {
		add_meta_box(
			'local_pickup_details',
			__( 'Pickup Details', 'woocommerce-local-pickup' ),
			array( __CLASS__, 'render_meta_box' ),
			'local_pickup',
			'normal',
			'high'
		);
	}

	public static function render_meta_box( $post ) {
		wp_nonce_field( 'save_local_pickup_details', 'local_pickup_nonce' );

		$address    = get_post_meta( $post->ID, '_local_pickup_address', true );
		$city       = get_post_meta( $post->ID, '_local_pickup_city', true );
		$country    = get_post_meta( $post->ID, '_local_pickup_country', true );
		$mobile     = get_post_meta( $post->ID, '_local_pickup_mobile', true );
		$start_time = get_post_meta( $post->ID, '_local_pickup_start_time', true );
		$end_time   = get_post_meta( $post->ID, '_local_pickup_end_time', true );
		$dates      = get_post_meta( $post->ID, '_dates', true );

		?>
		<p>
			<label for="local_pickup_address"><?php esc_html_e( 'Address', 'woocommerce-local-pickup' ); ?></label>
			<input type="text" id="local_pickup_address" name="local_pickup_address" value="<?php echo esc_attr( $address ); ?>" />
		</p>
		<p>
			<label for="local_pickup_city"><?php esc_html_e( 'City', 'woocommerce-local-pickup' ); ?></label>
			<input type="text" id="local_pickup_city" name="local_pickup_city" value="<?php echo esc_attr( $city ); ?>" />
		</p>
		<p>
			<label for="local_pickup_country"><?php esc_html_e( 'Country', 'woocommerce-local-pickup' ); ?></label>
			<input type="text" id="local_pickup_country" name="local_pickup_country" value="<?php echo esc_attr( $country ); ?>" />
		</p>
		<p>
			<label for="local_pickup_mobile"><?php esc_html_e( 'Mobile Number', 'woocommerce-local-pickup' ); ?></label>
			<input type="text" id="local_pickup_mobile" name="local_pickup_mobile" value="<?php echo esc_attr( $mobile ); ?>" />
		</p>
		<p>
			<label for="local_pickup_start_time"><?php esc_html_e( 'Start Time', 'woocommerce-local-pickup' ); ?></label>
			<input type="time" id="local_pickup_start_time" name="local_pickup_start_time" value="<?php echo esc_attr( $start_time ); ?>" />
		</p>
		<p>
			<label for="local_pickup_end_time"><?php esc_html_e( 'End Time', 'woocommerce-local-pickup' ); ?></label>
			<input type="time" id="local_pickup_end_time" name="local_pickup_end_time" value="<?php echo esc_attr( $end_time ); ?>" />
		</p>
		<p>
			<label for="dates"><?php esc_html_e( 'Select Dates', 'woocommerce-local-pickup' ); ?></label>
			<input type="text" id="dates" name="dates" value="<?php echo esc_attr( $dates ); ?>" />
		</p>
		<?php
	}

	public static function save_post( $post_id ) {
		if ( ! isset( $_POST['local_pickup_nonce'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( $_POST['local_pickup_nonce'] );

		if ( ! wp_verify_nonce( $nonce, 'save_local_pickup_details' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$address    = isset( $_POST['local_pickup_address'] ) ? sanitize_text_field( $_POST['local_pickup_address'] ) : '';
		$city       = isset( $_POST['local_pickup_city'] ) ? sanitize_text_field( $_POST['local_pickup_city'] ) : '';
		$country    = isset( $_POST['local_pickup_country'] ) ? sanitize_text_field( $_POST['local_pickup_country'] ) : '';
		$mobile     = isset( $_POST['local_pickup_mobile'] ) ? sanitize_text_field( $_POST['local_pickup_mobile'] ) : '';
		$start_time = isset( $_POST['local_pickup_start_time'] ) ? sanitize_text_field( $_POST['local_pickup_start_time'] ) : '';
		$end_time   = isset( $_POST['local_pickup_end_time'] ) ? sanitize_text_field( $_POST['local_pickup_end_time'] ) : '';
		$dates      = isset( $_POST['dates'] ) ? sanitize_text_field( $_POST['dates'] ) : '';

		update_post_meta( $post_id, '_local_pickup_address', $address );
		update_post_meta( $post_id, '_local_pickup_city', $city );
		update_post_meta( $post_id, '_local_pickup_country', $country );
		update_post_meta( $post_id, '_local_pickup_mobile', $mobile );
		update_post_meta( $post_id, '_local_pickup_start_time', $start_time );
		update_post_meta( $post_id, '_local_pickup_end_time', $end_time );
		update_post_meta( $post_id, '_dates', $dates ); // Save the date range

	}


	public function register_meta_fields() {
		register_meta(
			'post',
			'_local_pickup_address',
			array(
				'show_in_rest' => true,
				'single'       => true,
				'type'         => 'string',
			)
		);

		register_meta(
			'post',
			'_local_pickup_city',
			array(
				'show_in_rest' => true,
				'single'       => true,
				'type'         => 'string',
			)
		);

		register_meta(
			'post',
			'_local_pickup_country',
			array(
				'show_in_rest' => true,
				'single'       => true,
				'type'         => 'string',
			)
		);

		register_meta(
			'post',
			'_local_pickup_mobile',
			array(
				'show_in_rest' => true,
				'single'       => true,
				'type'         => 'string',
			)
		);

		register_meta(
			'post',
			'_local_pickup_start_time',
			array(
				'show_in_rest' => true,
				'single'       => true,
				'type'         => 'string',
			)
		);

		register_meta(
			'post',
			'_local_pickup_end_time',
			array(
				'show_in_rest' => true,
				'single'       => true,
				'type'         => 'string',
			)
		);

		register_meta(
			'post',
			'_dates',
			array(
				'show_in_rest' => true,
				'single'       => true,
				'type'         => 'string',
			)
		);
	}

	public function custom_local_pickup_enqueue_scripts() {
		// Enqueue jQuery from CDN
		wp_enqueue_script( 'jquery', 'https://cdn.jsdelivr.net/jquery/latest/jquery.min.js', array(), null, false );

		// Enqueue Moment.js from CDN
		wp_enqueue_script( 'moment', 'https://cdn.jsdelivr.net/momentjs/latest/moment.min.js', array( 'jquery' ), null, false );

		// Enqueue DateRangePicker JS from CDN
		wp_enqueue_script( 'daterangepicker', 'https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js', array( 'jquery', 'moment' ), null, false );

		// Enqueue style.css
		wp_enqueue_style( 'custom-local-pickup-css', plugin_dir_url( plugin_basename( __FILE__ ) ) . 'css/style.css', array(), null );

		// Enqueue DateRangePicker CSS from CDN
		wp_enqueue_style( 'daterangepicker-css', 'https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css', array(), null );

		// Enqueue your custom script
		wp_enqueue_script( 'custom-local-pickup-script', plugin_dir_url( __FILE__ ) . 'js/custom-datepicker.js', array( 'jquery', 'daterangepicker' ), '1.0.0', true );

		// Localize the script with new data
		$translation_array = array(
			'date_picker_label' => __( 'Select Date Range', 'custom-local-pickup' ),
		);
		wp_localize_script( 'custom-local-pickup-script', 'customLocalPickup', $translation_array );
	}


}

new Custom_Local_Pickup();

?>
