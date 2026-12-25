<?php
/**
 * Prueba contra la tienda real. Usa SKU «PRUEBA-» y los borra al terminar.
 *
 * Se ejecuta con: npm run test:tienda
 */

$comprobar = static function ( $condicion, $texto ) {
	if ( ! $condicion ) {
		throw new RuntimeException( "Falla: $texto" );
	}
	WP_CLI::log( "ok  $texto" );
};

$borrar = static function () {
	foreach ( array( 'PRUEBA-1', 'PRUEBA-2' ) as $sku ) {
		$id = wc_get_product_id_by_sku( $sku );
		if ( $id ) {
			wc_get_product( $id )->delete( true );
		}
	}
};

$datos = array(
	array(
		'sku'   => 'PRUEBA-1',
		'name'  => 'Taza & plato "XL"',
		'price' => '8.50',
		'stock' => 4,
	),
	array(
		'sku'   => 'PRUEBA-2',
		'name'  => 'Sin existencias',
		'price' => '0.00',
		'stock' => 0,
	),
);

$sincronizador = new Conector_Productos_Sincronizador();
$borrar();

try {
	$r = $sincronizador->sincronizar( $datos, true );
	$comprobar( 2 === $r['creados'] && ! wc_get_product_id_by_sku( 'PRUEBA-1' ), 'simular no crea nada' );

	$r  = $sincronizador->sincronizar( $datos );
	$id = wc_get_product_id_by_sku( 'PRUEBA-1' );
	$comprobar( 2 === $r['creados'] && $id && ! $r['errores'], 'la primera importación crea 2' );

	$r = $sincronizador->sincronizar( $datos );
	$comprobar( 2 === $r['sin_cambios'] && 0 === $r['creados'] + $r['actualizados'], 'repetir no cambia ni duplica' );

	$datos[0]['price'] = '9.00';
	$datos[0]['stock'] = 7;

	$r = $sincronizador->sincronizar( $datos, true );
	$comprobar( 1 === $r['actualizados'] && '8.50' === wc_get_product( $id )->get_regular_price(), 'simular no actualiza' );

	$r        = $sincronizador->sincronizar( $datos );
	$producto = wc_get_product( $id );
	$comprobar( 1 === $r['actualizados'] && 1 === $r['sin_cambios'], 'solo actualiza lo que cambia' );
	$comprobar( 9.0 === (float) $producto->get_price() && 7 === $producto->get_stock_quantity(), 'precio y stock nuevos' );
} finally {
	$borrar();
}

WP_CLI::success( 'Integración correcta.' );
