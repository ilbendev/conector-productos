<?php
/**
 * Lectura de productos desde un fichero CSV en UTF-8.
 *
 * Admite coma o punto y coma como separador. No depende de WordPress.
 */
class Conector_Productos_Csv {

	/**
	 * @param string $ruta Ruta del fichero.
	 * @return array{productos: array, errores: string[]}
	 */
	public function leer( $ruta ) {
		if ( ! is_file( $ruta ) || ! is_readable( $ruta ) ) {
			return $this->fallo( 'No se puede leer el fichero CSV.' );
		}

		$contenido = file_get_contents( $ruta );
		if ( ! preg_match( '//u', $contenido ) ) {
			return $this->fallo( 'El fichero no está en UTF-8.' );
		}

		// Excel añade una marca BOM al guardar en UTF-8.
		$contenido = preg_replace( '/^\xEF\xBB\xBF/', '', $contenido );

		$flujo = fopen( 'php://temp', 'r+' );
		fwrite( $flujo, $contenido );
		rewind( $flujo );

		$primera   = (string) fgets( $flujo );
		$separador = substr_count( $primera, ';' ) > substr_count( $primera, ',' ) ? ';' : ',';
		rewind( $flujo );

		$cabecera = fgetcsv( $flujo, 0, $separador, '"', '' );
		$cabecera = array_map(
			static function ( $columna ) {
				return strtolower( trim( (string) $columna ) );
			},
			$cabecera ? $cabecera : array()
		);

		$faltan = array_diff( Conector_Productos_Validador::COLUMNAS, $cabecera );
		if ( $faltan ) {
			fclose( $flujo );
			return $this->fallo( 'Faltan columnas en la cabecera: ' . implode( ', ', $faltan ) . '.' );
		}

		$filas   = array();
		$errores = array();
		$numero  = 1;

		while ( false !== ( $valores = fgetcsv( $flujo, 0, $separador, '"', '' ) ) ) {
			++$numero;

			// Líneas vacías, o solo con separadores.
			if ( '' === trim( implode( '', $valores ) ) ) {
				continue;
			}

			if ( count( $valores ) !== count( $cabecera ) ) {
				$errores[] = "Fila $numero: número de columnas incorrecto.";
				continue;
			}

			$filas[ $numero ] = array_combine( $cabecera, $valores );
		}

		fclose( $flujo );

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
