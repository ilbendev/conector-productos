<?php
/**
 * Lectura de productos desde una API que devuelve una lista JSON.
 *
 * Cada elemento usa los mismos campos que el CSV: sku, name, price y stock.
 */
class Conector_Productos_Api {

	/**
	 * @param string $url Dirección http o https.
	 * @return array{productos: array, errores: string[]}
	 */
	public function leer( $url ) {
		$respuesta = wp_remote_get(
			$url,
			array(
				'timeout' => 15,
				'headers' => array( 'Accept' => 'application/json' ),
			)
		);

		if ( is_wp_error( $respuesta ) ) {
			return $this->fallo( 'No se puede conectar con la API: ' . $respuesta->get_error_message() );
		}

		$codigo = (int) wp_remote_retrieve_response_code( $respuesta );
		if ( 200 !== $codigo ) {
			return $this->fallo( "La API respondió con el código $codigo." );
		}

		return $this->interpretar( wp_remote_retrieve_body( $respuesta ) );
	}

	/**
	 * Convierte el cuerpo de la respuesta. No depende de WordPress.
	 *
	 * @param string $json Cuerpo recibido.
	 * @return array{productos: array, errores: string[]}
	 */
	public function interpretar( $json ) {
		$lista = json_decode( $json, true );

		// Una lista tiene claves 0, 1, 2…; cualquier otra cosa no sirve.
		if ( ! is_array( $lista ) || array_values( $lista ) !== $lista ) {
			return $this->fallo( 'La API no ha devuelto una lista JSON.' );
		}

		$filas   = array();
		$errores = array();

		foreach ( $lista as $posicion => $elemento ) {
			$numero = $posicion + 1;

			if ( ! is_array( $elemento ) ) {
				$errores[] = "Fila $numero: no es un producto.";
				continue;
			}

			// Solo valen textos y números; lo demás lo rechaza el validador.
			$filas[ $numero ] = array_filter(
				$elemento,
				static function ( $valor ) {
					return is_string( $valor ) || is_int( $valor ) || is_float( $valor );
				}
			);
		}

		$resultado            = ( new Conector_Productos_Validador() )->validar( $filas );
		$resultado['errores'] = array_merge( $errores, $resultado['errores'] );

		return $resultado;
	}

	private function fallo( $mensaje ) {
		return array(
			'productos' => array(),
			'errores'   => array( $mensaje ),
		);
	}
}
