<?php
/**
 * Sincroniza productos desde la línea de comandos.
 */
class Conector_Productos_Comando {

	/**
	 * Importa productos desde un CSV o una API.
	 *
	 * ## OPTIONS
	 *
	 * <origen>
	 * : Ruta del CSV o dirección http(s) de la API.
	 *
	 * [--simular]
	 * : Muestra los cambios sin guardarlos.
	 *
	 * ## EXAMPLES
	 *
	 *     wp conector-productos importar productos.csv --simular
	 */
	public function importar( $args, $opciones ) {
		$simular = isset( $opciones['simular'] );
		$resultado = ( new Conector_Productos_Ejecutor() )->ejecutar( $args[0], $simular, 'comando' );

		if ( $resultado['fallida'] ) {
			WP_CLI::error( implode( ' ', $resultado['errores'] ) );
		}

		foreach ( $resultado['detalle'] as $linea ) {
			WP_CLI::log( $linea );
		}

		foreach ( $resultado['errores'] as $error ) {
			WP_CLI::warning( $error );
		}

		WP_CLI::success(
			sprintf(
				'%sCreados: %d. Actualizados: %d. Sin cambios: %d.',
				$simular ? '[Simulación] ' : '',
				$resultado['creados'],
				$resultado['actualizados'],
				$resultado['sin_cambios']
			)
		);
	}
}
