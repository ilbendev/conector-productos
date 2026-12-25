<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../includes/class-conector-productos-validador.php';
require_once __DIR__ . '/../includes/class-conector-productos-csv.php';

class CsvTest extends TestCase {

	private $temporales = array();

	protected function tearDown(): void {
		array_map( 'unlink', $this->temporales );
		$this->temporales = array();
	}

	private function leer( string $contenido ): array {
		$ruta               = tempnam( sys_get_temp_dir(), 'csv' );
		$this->temporales[] = $ruta;
		file_put_contents( $ruta, $contenido );

		return ( new Conector_Productos_Csv() )->leer( $ruta );
	}

	public function test_lee_el_csv_de_ejemplo(): void {
		$resultado = ( new Conector_Productos_Csv() )->leer( __DIR__ . '/../samples/productos.csv' );

		$this->assertSame( array(), $resultado['errores'] );
		$this->assertCount( 6, $resultado['productos'] );
		$this->assertSame( 'Set de bolígrafos, 4 colores', $resultado['productos'][5]['name'] );
		$this->assertSame( '8.50', $resultado['productos'][0]['price'] );
		$this->assertSame( 0, $resultado['productos'][4]['stock'] );
	}

	public function test_admite_excel_en_espanol(): void {
		$resultado = $this->leer( "\xEF\xBB\xBFStock;SKU;Name;Price\r\n3;A-1;Taza;8,5\r\n;;;\r\n" );

		$this->assertSame( array(), $resultado['errores'] );
		$this->assertSame(
			array(
				array(
					'sku'   => 'A-1',
					'name'  => 'Taza',
					'price' => '8.50',
					'stock' => 3,
				),
			),
			$resultado['productos']
		);
	}

	/**
	 * @dataProvider filas_malas
	 */
	public function test_rechaza_filas_malas( string $fila, string $mensaje ): void {
		$resultado = $this->leer( "sku,name,price,stock\n$fila\nOK-1,Bueno,1,1\n" );

		$this->assertCount( 1, $resultado['productos'], 'La fila buena debe conservarse.' );
		$this->assertCount( 1, $resultado['errores'] );
		$this->assertStringContainsString( 'Fila 2', $resultado['errores'][0] );
		$this->assertStringContainsString( $mensaje, $resultado['errores'][0] );
	}

	public static function filas_malas(): array {
		return array(
			'sin sku'          => array( ',Taza,1,1', 'falta el SKU' ),
			'sin nombre'       => array( 'A,,1,1', 'falta el nombre' ),
			'precio de texto'  => array( 'A,Taza,gratis,1', 'precio no válido' ),
			'precio negativo'  => array( 'A,Taza,-1,1', 'precio no válido' ),
			'stock decimal'    => array( 'A,Taza,1,2.5', 'stock no válido' ),
			'stock vacío'      => array( 'A,Taza,1,', 'stock no válido' ),
			'faltan columnas'  => array( 'A,Taza,1', 'número de columnas' ),
		);
	}

	public function test_rechaza_el_sku_repetido(): void {
		$resultado = $this->leer( "sku,name,price,stock\nA,Uno,1,1\na,Dos,2,2\n" );

		$this->assertCount( 1, $resultado['productos'] );
		$this->assertStringContainsString( 'SKU repetido', $resultado['errores'][0] );
	}

	public function test_avisa_si_faltan_columnas_en_la_cabecera(): void {
		$resultado = $this->leer( "sku,name\nA,Taza\n" );

		$this->assertSame( array(), $resultado['productos'] );
		$this->assertStringContainsString( 'price, stock', $resultado['errores'][0] );
	}

	public function test_avisa_si_no_es_utf8(): void {
		$resultado = $this->leer( "sku,name,price,stock\nA,L\xE1mpara,1,1\n" );

		$this->assertStringContainsString( 'UTF-8', $resultado['errores'][0] );
	}

	public function test_avisa_si_el_fichero_no_existe(): void {
		$resultado = ( new Conector_Productos_Csv() )->leer( __DIR__ . '/no-existe.csv' );

		$this->assertCount( 1, $resultado['errores'] );
	}
}
