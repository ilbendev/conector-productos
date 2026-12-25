<?php
/**
 * Crea y actualiza productos de WooCommerce a partir de filas ya validadas.
 *
 * Los productos que no vienen en el origen no se tocan.
 */
class Conector_Productos_Sincronizador {

	/**
	 * @param array $productos Filas devueltas por el validador.
	 * @param bool  $simular   Si es true, no se guarda nada.
	 * @return array{creados: int, actualizados: int, sin_cambios: int, detalle: string[], errores: string[]}
	 */
	public function sincronizar( array $productos, $simular = false ) {
		$resultado = array(
			'creados'      => 0,
			'actualizados' => 0,
			'sin_cambios'  => 0,
			'detalle'      => array(),
			'errores'      => array(),
		);

		foreach ( $productos as $datos ) {
			$sku = $datos['sku'];

			try {
				$id       = wc_get_product_id_by_sku( $sku );
				$producto = $id ? wc_get_product( $id ) : new WC_Product_Simple();

				if ( ! $producto || ! $producto->is_type( 'simple' ) ) {
					$resultado['errores'][] = "$sku: el producto existente no es simple y no se toca.";
					continue;
				}

				$cambios = $this->aplicar( $producto, $datos );

				if ( $id && ! $cambios ) {
					++$resultado['sin_cambios'];
					continue;
				}

				if ( ! $simular ) {
					if ( ! $id ) {
						$producto->set_sku( $sku );
						$producto->set_status( 'publish' );
					}
					$producto->save();
				}

				++$resultado[ $id ? 'actualizados' : 'creados' ];
				$resultado['detalle'][] = "$sku: " . ( $id ? implode( ', ', $cambios ) : 'nuevo' );
			} catch ( Exception $e ) {
				$resultado['errores'][] = "$sku: " . $e->getMessage();
			}
		}

		return $resultado;
	}

	/**
	 * Pone en el producto los valores que difieren y los describe.
	 *
	 * @return string[]
	 */
	private function aplicar( WC_Product $producto, array $datos ) {
		$cambios = array();

		// WordPress guarda «&» como «&amp;», así que se compara ya decodificado.
		$nombre = sanitize_text_field( $datos['name'] );
		$actual = html_entity_decode( $producto->get_name( 'edit' ), ENT_QUOTES, 'UTF-8' );
		if ( $actual !== $nombre ) {
			$cambios[] = "nombre '$actual' → '$nombre'";
			$producto->set_name( $nombre );
		}

		$precio = $producto->get_regular_price( 'edit' );
		if ( '' === $precio || number_format( (float) $precio, 2, '.', '' ) !== $datos['price'] ) {
			$cambios[] = "precio '$precio' → '{$datos['price']}'";
			$producto->set_regular_price( $datos['price'] );
		}

		$stock = $producto->get_stock_quantity( 'edit' );
		if ( ! $producto->get_manage_stock( 'edit' ) || null === $stock || (int) $stock !== $datos['stock'] ) {
			$cambios[] = 'stock ' . ( null === $stock ? 'sin control' : $stock ) . " → {$datos['stock']}";
			$producto->set_manage_stock( true );
			$producto->set_stock_quantity( $datos['stock'] );
		}

		return $cambios;
	}
}
