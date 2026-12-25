<?php
/**
 * Pantalla en el menú de WooCommerce.
 */
class Conector_Productos_Pantalla {

	const PAGINA  = 'conector-productos';
	const PERMISO = 'manage_woocommerce';

	public static function registrar() {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_post_conector_productos_guardar', array( self::class, 'guardar' ) );
		add_action( 'admin_post_conector_productos_sincronizar', array( self::class, 'sincronizar' ) );
	}

	public static function menu() {
		add_submenu_page(
			'woocommerce',
			'Conector de productos',
			'Conector de productos',
			self::PERMISO,
			self::PAGINA,
			array( self::class, 'mostrar' )
		);
	}

	public static function guardar() {
		self::autorizar( 'conector_productos_guardar' );

		$escrita    = trim( (string) wp_unslash( $_POST['url'] ?? '' ) );
		$url        = esc_url_raw( $escrita, array( 'http', 'https' ) );
		$frecuencia = sanitize_key( wp_unslash( $_POST['frecuencia'] ?? '' ) );

		if ( '' !== $escrita && ! preg_match( '#^https?://#i', $url ) ) {
			self::volver( 'url_mala' );
		}

		Conector_Productos_Cron::guardar( $url, $frecuencia );
		self::volver( 'guardado' );
	}

	public static function sincronizar() {
		self::autorizar( 'conector_productos_sincronizar' );

		$origen   = Conector_Productos_Cron::ajustes()['url'];
		$etiqueta = '';
		$fichero  = $_FILES['csv'] ?? null;

		// Un fichero elegido tiene preferencia sobre la API guardada.
		if ( $fichero && UPLOAD_ERR_NO_FILE !== $fichero['error'] ) {
			if ( UPLOAD_ERR_OK !== $fichero['error'] || ! is_uploaded_file( $fichero['tmp_name'] ) ) {
				self::volver( 'subida_mala' );
			}
			$origen   = $fichero['tmp_name'];
			$etiqueta = sanitize_file_name( wp_unslash( $fichero['name'] ) );
		}

		if ( ! $origen ) {
			self::volver( 'sin_origen' );
		}

		( new Conector_Productos_Ejecutor() )->ejecutar( $origen, isset( $_POST['simular'] ), 'manual', $etiqueta );
		self::volver( 'ejecutado' );
	}

	private static function autorizar( $accion ) {
		if ( ! current_user_can( self::PERMISO ) ) {
			wp_die( 'No tienes permiso.', 403 );
		}
		check_admin_referer( $accion );
	}

	private static function volver( $aviso ) {
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGINA . '&aviso=' . $aviso ) );
		exit;
	}

	public static function mostrar() {
		$avisos  = array(
			'guardado'    => array( 'success', 'Ajustes guardados.' ),
			'ejecutado'   => array( 'info', 'Sincronización terminada. Mira el resultado en el registro.' ),
			'url_mala'    => array( 'error', 'La dirección debe empezar por http:// o https://.' ),
			'subida_mala' => array( 'error', 'No se ha podido subir el fichero.' ),
			'sin_origen'  => array( 'error', 'Elige un CSV o guarda antes la dirección de la API.' ),
		);
		$aviso   = sanitize_key( wp_unslash( $_GET['aviso'] ?? '' ) );
		$ajustes = Conector_Productos_Cron::ajustes();
		$proxima = wp_next_scheduled( Conector_Productos_Cron::EVENTO );
		$destino = admin_url( 'admin-post.php' );
		?>
		<div class="wrap">
			<h1>Conector de productos</h1>

			<?php if ( isset( $avisos[ $aviso ] ) ) : ?>
				<div class="notice notice-<?php echo esc_attr( $avisos[ $aviso ][0] ); ?>"><p><?php echo esc_html( $avisos[ $aviso ][1] ); ?></p></div>
			<?php endif; ?>

			<h2>API y sincronización automática</h2>
			<form method="post" action="<?php echo esc_url( $destino ); ?>">
				<input type="hidden" name="action" value="conector_productos_guardar">
				<?php wp_nonce_field( 'conector_productos_guardar' ); ?>
				<table class="form-table">
					<tr>
						<th><label for="url">Dirección de la API</label></th>
						<td><input type="text" id="url" name="url" class="large-text" value="<?php echo esc_attr( $ajustes['url'] ); ?>"></td>
					</tr>
					<tr>
						<th><label for="frecuencia">Automática</label></th>
						<td>
							<select id="frecuencia" name="frecuencia">
								<?php foreach ( Conector_Productos_Cron::FRECUENCIAS as $valor => $texto ) : ?>
									<option value="<?php echo esc_attr( $valor ); ?>" <?php selected( $ajustes['frecuencia'], $valor ); ?>><?php echo esc_html( $texto ); ?></option>
								<?php endforeach; ?>
							</select>
							<?php if ( $proxima ) : ?>
								<p class="description">Próxima ejecución: <?php echo esc_html( wp_date( 'd/m/Y H:i', $proxima ) ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
				</table>
				<?php submit_button( 'Guardar ajustes' ); ?>
			</form>

			<h2>Sincronizar ahora</h2>
			<form method="post" action="<?php echo esc_url( $destino ); ?>" enctype="multipart/form-data">
				<input type="hidden" name="action" value="conector_productos_sincronizar">
				<?php wp_nonce_field( 'conector_productos_sincronizar' ); ?>
				<p>
					<label for="csv">CSV (si no eliges ninguno, se usa la API):</label>
					<input type="file" id="csv" name="csv" accept=".csv">
				</p>
				<p>
					<?php submit_button( 'Sincronizar', 'primary', 'sincronizar', false ); ?>
					<?php submit_button( 'Simular', 'secondary', 'simular', false ); ?>
				</p>
			</form>

			<h2>Registro</h2>
			<?php self::mostrar_registro(); ?>
		</div>
		<?php
	}

	private static function mostrar_registro() {
		$registro = get_option( Conector_Productos_Ejecutor::REGISTRO, array() );

		if ( ! $registro ) {
			echo '<p>Todavía no hay sincronizaciones.</p>';
			return;
		}
		?>
		<table class="widefat striped">
			<thead>
				<tr><th>Fecha</th><th>Tipo</th><th>Origen</th><th>Resultado</th></tr>
			</thead>
			<tbody>
				<?php foreach ( $registro as $entrada ) : ?>
					<tr>
						<td><?php echo esc_html( wp_date( 'd/m/Y H:i:s', $entrada['fecha'] ) ); ?></td>
						<td><?php echo esc_html( $entrada['disparo'] . ( $entrada['simulacion'] ? ' (simulación)' : '' ) ); ?></td>
						<td><?php echo esc_html( $entrada['origen'] ); ?></td>
						<td>
							<?php if ( $entrada['fallida'] ) : ?>
								<strong>Fallida</strong>
							<?php else : ?>
								<?php echo esc_html( "Creados: {$entrada['creados']}. Actualizados: {$entrada['actualizados']}. Sin cambios: {$entrada['sin_cambios']}." ); ?>
							<?php endif; ?>
							<?php foreach ( $entrada['errores'] as $error ) : ?>
								<br><span style="color:#b32d2e"><?php echo esc_html( $error ); ?></span>
							<?php endforeach; ?>
							<?php if ( $entrada['detalle'] ) : ?>
								<details>
									<summary>Cambios</summary>
									<?php foreach ( $entrada['detalle'] as $linea ) : ?>
										<?php echo esc_html( $linea ); ?><br>
									<?php endforeach; ?>
								</details>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}
}
