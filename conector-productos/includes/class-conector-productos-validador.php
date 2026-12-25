<?php
/**
 * Validación de filas de producto, común a todos los orígenes.
 *
 * No depende de WordPress.
 */
class Conector_Productos_Validador {

	const COLUMNAS = array( 'sku', 'name', 'price', 'stock' );

	/**
	 * Separa las filas válidas de las erróneas.
	 *
	 * @param array $filas Filas indexadas por su número en el origen.
	 * @return array{productos: array, errores: string[]}
	 */
	public function validar( array $filas ) {
		$productos = array();
		$errores   = array();
		$vistos    = array();

		foreach ( $filas as $numero => $fila ) {
			$sku    = trim( (string) ( $fila['sku'] ?? '' ) );
			$nombre = trim( (string) ( $fila['name'] ?? '' ) );
			$precio = trim( (string) ( $fila['price'] ?? '' ) );
			$stock  = trim( (string) ( $fila['stock'] ?? '' ) );
			$fallos = array();

			// La base de datos no distingue mayúsculas al buscar por SKU.
			$clave = strtolower( $sku );

			if ( '' === $sku ) {
				$fallos[] = 'falta el SKU';
			} elseif ( isset( $vistos[ $clave ] ) ) {
				$fallos[] = "SKU repetido ($sku), ya está en la fila {$vistos[ $clave ]}";
			} else {
				$vistos[ $clave ] = $numero;
			}

			if ( '' === $nombre ) {
				$fallos[] = 'falta el nombre';
			}

			if ( ! preg_match( '/^\d+([.,]\d{1,2})?$/D', $precio ) ) {
				$fallos[] = "precio no válido ('$precio')";
			}

			if ( ! preg_match( '/^\d+$/D', $stock ) ) {
				$fallos[] = "stock no válido ('$stock')";
			}

			if ( $fallos ) {
				$errores[] = "Fila $numero: " . implode( '; ', $fallos ) . '.';
				continue;
			}

			$productos[] = array(
				'sku'   => $sku,
				'name'  => $nombre,
				'price' => number_format( (float) str_replace( ',', '.', $precio ), 2, '.', '' ),
				'stock' => (int) $stock,
			);
		}

		return array(
			'productos' => $productos,
			'errores'   => $errores,
		);
	}
}
