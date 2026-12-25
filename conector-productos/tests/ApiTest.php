<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../includes/class-conector-productos-validador.php';
require_once __DIR__ . '/../includes/class-conector-productos-api.php';

class ApiTest extends TestCase {

	private function interpretar( string $json ): array {
		return ( new Conector_Productos_Api() )->interpretar( $json );
	}

	public function test_admite_numeros_y_textos(): void {
		$resultado = $this->interpretar( '[{"sku":"A","name":"Taza","price":6.95,"stock":3}]' );

		$this->assertSame( array(), $resultado['errores'] );
		$this->assertSame(
			array(
				'sku'   => 'A',
				'name'  => 'Taza',
				'price' => '6.95',
				'stock' => 3,
			),
			$resultado['productos'][0]
		);
	}

	public function test_rechaza_valores_que_no_son_texto_ni_numero(): void {
		$resultado = $this->interpretar( '[{"sku":"A","name":["x"],"price":1,"stock":true}, 5]' );

		$this->assertSame( array(), $resultado['productos'] );
		$this->assertCount( 2, $resultado['errores'] );
		$this->assertStringContainsString( 'falta el nombre', $resultado['errores'][1] );
		$this->assertStringContainsString( 'stock no válido', $resultado['errores'][1] );
	}

	/**
	 * @dataProvider respuestas_malas
	 */
	public function test_rechaza_respuestas_que_no_son_una_lista( string $json ): void {
		$resultado = $this->interpretar( $json );

		$this->assertSame( array(), $resultado['productos'] );
		$this->assertStringContainsString( 'lista JSON', $resultado['errores'][0] );
	}

	public static function respuestas_malas(): array {
		return array(
			'html'   => array( '<html></html>' ),
			'objeto' => array( '{"error":"x"}' ),
			'vacía'  => array( '' ),
		);
	}
}
