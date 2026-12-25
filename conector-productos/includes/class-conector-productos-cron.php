<?php
/**
 * Ajustes y sincronización automática desde la API.
 */
class Conector_Productos_Cron {

	const EVENTO      = 'conector_productos_sincronizar';
	const AJUSTES     = 'conector_productos_ajustes';
	const FRECUENCIAS = array(
		''           => 'Desactivada',
		'hourly'     => 'Cada hora',
		'twicedaily' => 'Dos veces al día',
		'daily'      => 'Una vez al día',
	);

	public static function registrar() {
		add_action( self::EVENTO, array( self::class, 'ejecutar' ) );
	}

	/** @return array{url: string, frecuencia: string} */
	public static function ajustes() {
		return array_merge(
			array(
				'url'        => '',
				'frecuencia' => '',
			),
			get_option( self::AJUSTES, array() )
		);
	}

	public static function guardar( $url, $frecuencia ) {
		$frecuencia = isset( self::FRECUENCIAS[ $frecuencia ] ) ? $frecuencia : '';

		update_option(
			self::AJUSTES,
			array(
				'url'        => $url,
				'frecuencia' => $frecuencia,
			),
			false
		);

		self::desprogramar();

		if ( $url && $frecuencia ) {
			wp_schedule_event( time() + wp_get_schedules()[ $frecuencia ]['interval'], $frecuencia, self::EVENTO );
		}
	}

	public static function desprogramar() {
		wp_clear_scheduled_hook( self::EVENTO );
	}

	public static function ejecutar() {
		$url = self::ajustes()['url'];
		if ( $url ) {
			( new Conector_Productos_Ejecutor() )->ejecutar( $url, false, 'automática' );
		}
	}
}
