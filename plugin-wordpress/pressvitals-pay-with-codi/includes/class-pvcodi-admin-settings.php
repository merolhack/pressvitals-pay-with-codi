<?php
/**
 * Ajustes: Ajustes → PressVitals CoDi.
 *
 * @package PressVitalsPayWithCoDi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PVCODI_Admin_Settings {

	/**
	 * Inicializa los hooks de administración.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_post_pvcodi_test_connection', array( __CLASS__, 'test_connection' ) );
	}

	/**
	 * Migra una sola vez las opciones heredadas con prefijo corto a pvcodi_.
	 */
	public static function maybe_migrate_options(): void {
		if ( '' === (string) get_option( 'pvcodi_api_url', '' ) ) {
			$map = array(
				'pvc_api_url'       => 'pvcodi_api_url',
				'pvc_shared_secret' => 'pvcodi_shared_secret',
				'pvc_mode'          => 'pvcodi_mode',
			);
			foreach ( $map as $old_key => $new_key ) {
				$old_val = get_option( $old_key, null );
				if ( null !== $old_val && '' !== $old_val && false === get_option( $new_key, false ) ) {
					update_option( $new_key, $old_val );
				}
			}
		}

		if ( false === get_option( 'woocommerce_pvcodi_settings', false ) ) {
			$old_wc = get_option( 'woocommerce_pvc_codi_settings', null );
			if ( is_array( $old_wc ) && ! empty( $old_wc ) ) {
				update_option( 'woocommerce_pvcodi_settings', $old_wc );
			}
		}
	}

	/**
	 * Registra la página de ajustes en el menú de WordPress.
	 */
	public static function menu(): void {
		add_options_page(
			'PressVitals CoDi',
			'PressVitals CoDi',
			'manage_options',
			'pvcodi-settings',
			array( __CLASS__, 'page' )
		);
	}

	/**
	 * Registra los ajustes del plugin.
	 */
	public static function register(): void {
		register_setting( 'pvcodi_settings', 'pvcodi_api_url', array( 'sanitize_callback' => 'esc_url_raw' ) );
		register_setting( 'pvcodi_settings', 'pvcodi_shared_secret', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting(
			'pvcodi_settings',
			'pvcodi_mode',
			array(
				'sanitize_callback' => static function ( $v ) {
					return in_array( $v, array( 'qr', 'push' ), true ) ? $v : 'qr';
				},
			)
		);
	}

	/**
	 * Prueba la conectividad firmada contra AWS API Gateway.
	 */
	public static function test_connection(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No autorizado.', 'pressvitals-pay-with-codi' ), 403 );
		}
		check_admin_referer( 'pvcodi_test' );
		$res = PVCODI_AWS_Client::get_status( 'connection-test' );
		// 404 firmado = AWS alcanzado y secreto válido; 401 = secreto incorrecto.
		$ok = ! is_wp_error( $res ) && 404 === $res['code'];
		wp_safe_redirect( add_query_arg( 'pvcodi_test', $ok ? 'ok' : 'fail', admin_url( 'options-general.php?page=pvcodi-settings' ) ) );
		exit;
	}

	/**
	 * Renderiza la pantalla de ajustes.
	 */
	public static function page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$test = isset( $_GET['pvcodi_test'] ) ? sanitize_key( wp_unslash( $_GET['pvcodi_test'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="wrap">
			<h1>PressVitals Pay with CoDi</h1>
			<?php if ( 'ok' === $test ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'Conexión con AWS correcta.', 'pressvitals-pay-with-codi' ); ?></p></div>
			<?php elseif ( 'fail' === $test ) : ?>
				<div class="notice notice-error"><p><?php esc_html_e( 'Falló la conexión: revisa URL y secreto.', 'pressvitals-pay-with-codi' ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'pvcodi_settings' ); ?>
				<table class="form-table" role="presentation">
					<tr><th><label for="pvcodi_api_url"><?php esc_html_e( 'URL de API Gateway', 'pressvitals-pay-with-codi' ); ?></label></th>
						<td><input class="regular-text" id="pvcodi_api_url" name="pvcodi_api_url" type="url" value="<?php echo esc_attr( get_option( 'pvcodi_api_url', '' ) ); ?>"></td></tr>
					<tr><th><label for="pvcodi_shared_secret"><?php esc_html_e( 'Secret Key compartida', 'pressvitals-pay-with-codi' ); ?></label></th>
						<td><input class="regular-text" id="pvcodi_shared_secret" name="pvcodi_shared_secret" type="password" autocomplete="new-password" value="<?php echo esc_attr( get_option( 'pvcodi_shared_secret', '' ) ); ?>">
						<p class="description">
							<?php
							echo wp_kses_post(
								__( 'Alternativa: <code>define( \'PVCODI_SHARED_SECRET\', getenv( \'WP_SHARED_SECRET\' ) );</code> en wp-config.php.', 'pressvitals-pay-with-codi' )
							);
							?>
						</p></td></tr>
					<tr><th><?php esc_html_e( 'Modo', 'pressvitals-pay-with-codi' ); ?></th>
						<td><select name="pvcodi_mode">
							<option value="qr" <?php selected( get_option( 'pvcodi_mode', 'qr' ), 'qr' ); ?>><?php esc_html_e( 'QR CoDi®', 'pressvitals-pay-with-codi' ); ?></option>
							<option value="push" <?php selected( get_option( 'pvcodi_mode', 'qr' ), 'push' ); ?>><?php esc_html_e( 'Push al celular', 'pressvitals-pay-with-codi' ); ?></option>
						</select></td></tr>
				</table>
				<?php submit_button(); ?>
			</form>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="pvcodi_test_connection">
				<?php wp_nonce_field( 'pvcodi_test' ); ?>
				<?php submit_button( __( 'Probar conexión con AWS', 'pressvitals-pay-with-codi' ), 'secondary' ); ?>
			</form>
		</div>
		<?php
	}
}
