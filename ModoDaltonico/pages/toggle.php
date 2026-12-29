<?php
/**
 * Handler CSRF del botón flotante.
 *
 * Recibe "activo" ('on'|'off') y opcionalmente "modo". No persiste nada en
 * el servidor: el estado vive en localStorage (RF8). Responde JSON con
 * {ok: bool} y un token CSRF nuevo para la siguiente llamada.
 *
 * @package ModoDaltonico
 */

require_api( 'authentication_api.php' );
require_api( 'form_api.php' );
require_api( 'gpc_api.php' );

$t_form_name = 'plugin_ModoDaltonico_toggle';

header( 'Content-Type: application/json; charset=utf-8' );
header( 'Cache-Control: no-store' );

$t_response = array( 'ok' => false );

if( 'POST' !== $_SERVER['REQUEST_METHOD'] || !auth_is_user_authenticated() ) {
	http_response_code( 400 );
	echo json_encode( $t_response );
	exit;
}

form_security_validate( $t_form_name );

$t_activo = gpc_get_string( 'activo', '' );
$t_modo = gpc_get_string( 'modo', '' );

$t_valid_activo = in_array( $t_activo, array( 'on', 'off' ), true );
$t_valid_modo = '' === $t_modo || in_array( $t_modo, ModoDaltonicoPlugin::$contrast_types, true );

form_security_purge( $t_form_name );

if( $t_valid_activo && $t_valid_modo ) {
	$t_response['ok'] = true;
	$t_response['activo'] = $t_activo;
} else {
	http_response_code( 400 );
}
$t_response['token'] = form_security_token( $t_form_name );

echo json_encode( $t_response );
exit;
