<?php
/**
 * Ejecuta una sincronización completa y la deja registrada.
 *
 * Lo usan el comando, la pantalla del panel y la tarea automática.
 */
class Conector_Productos_Ejecutor {

	const REGISTRO = 'conector_productos_registro';
	const BLOQUEO  = 'conector_productos_bloqueo';

	/**
	 * @param string $origen   Ruta de un CSV o dirección http(s) de una API.
	 * @param bool   $simular  Si es true, no se guarda ningún producto.
	 * @param string $disparo  Quién la lanza: manual, automática o comando.
	 * @param string $etiqueta Nombre del origen que se muestra en el registro.
	 * @return array La entrada añadida al registro.
	 */
	public function ejecutar( $origen, $simular, $disparo, $etiqueta = '' ) {
		$entrada = array(
			'fecha'        => time(),
			'origen'       => '' !== $etiqueta ? $etiqueta : $origen,
			'disparo'      => $disparo,
			'simulacion'   => (bool) $simular,
			'fallida'      => false,
			'creados'      => 0,
			'actualizados' => 0,
			'sin_cambios'  => 0,
			'detalle'      => array(),
			'errores'      => array(),
		);

		// Dos ejecuciones a la vez podrían crear el mismo SKU dos veces.
		if ( ! $this->bloquear() ) {
			$entrada['fallida'] = true;
			$entrada['errores'] = array( 'Ya hay una sincronización en marcha.' );
			return $this->registrar( $entrada );
		}

		try {
			$es_api  = (bool) preg_match( '#^https?://#i', $origen );
			$lector  = $es_api ? new Conector_Productos_Api() : new Conector_Productos_Csv();
			$lectura = $lector->leer( $origen );

			$resultado = ( new Conector_Productos_Sincronizador() )->sincronizar( $lectura['productos'], $simular );

			$resultado['errores'] = array_merge( $lectura['errores'], $resultado['errores'] );
			$entrada              = array_merge( $entrada, $resultado );
			$entrada['fallida']   = ! $lectura['productos'] && $lectura['errores'];
		} catch ( Throwable $e ) {
			$entrada['fallida']   = true;
			$entrada['errores'][] = $e->getMessage();
		} finally {
			delete_option( self::BLOQUEO );
		}

		return $this->registrar( $entrada );
	}

	private function bloquear() {
		// Un bloqueo de más de 15 minutos es de una ejecución que murió.
		$desde = (int) get_option( self::BLOQUEO );
		if ( $desde && time() - $desde > 15 * MINUTE_IN_SECONDS ) {
			delete_option( self::BLOQUEO );
		}

		return add_option( self::BLOQUEO, time(), '', false );
	}

	/** Guarda las últimas 20 ejecuciones. */
	private function registrar( array $entrada ) {
		$guardada            = $entrada;
		$guardada['detalle'] = array_slice( $entrada['detalle'], 0, 50 );
		$guardada['errores'] = array_slice( $entrada['errores'], 0, 20 );

		$registro = get_option( self::REGISTRO, array() );
		array_unshift( $registro, $guardada );
		update_option( self::REGISTRO, array_slice( $registro, 0, 20 ), false );

		return $entrada;
	}
}
