<?php
/**
 * Entorno local: dentro de Docker la tienda no responde en localhost,
 * así que las tareas programadas se piden al servicio «wordpress».
 */
add_filter(
	'cron_request',
	static function ( $peticion ) {
		$peticion['url'] = preg_replace( '#//localhost(:\d+)?#', '//wordpress', $peticion['url'] );
		return $peticion;
	}
);
