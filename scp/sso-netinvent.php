<?php
/**
 * Puente de inicio de sesión único hacia NetInvent (inventario de Redes y
 * Telecomunicaciones). Mismo patrón que sso.php (Panel de Certificados):
 * require('staff.inc.php') ya exige que $thisstaff esté autenticado en
 * osTicket, así que un agente que llega aquí YA inició sesión con su propio
 * usuario/contraseña en osTicket.
 *
 * Firma {email, expira} con un secreto compartido (el MISMO valor que
 * NETINVENT_SSO_SECRET en C:/xampp/htdocs/netinvent/config.php) para que
 * NetInvent pueda confiar en el correo sin pedir contraseña de nuevo — ver
 * netinvent/sso.php para la verificación del otro lado.
 */
require('staff.inc.php');

// Debe ser EXACTAMENTE igual a NETINVENT_SSO_SECRET en netinvent/config.php.
$secreto = '6713370fa0d92ffa77c73bf63ef94cd85b8478a18b4ec927';

// URL de NetInvent — se arma desde la petición entrante (no un valor fijo)
// para que funcione igual en localhost y detrás de un túnel (ngrok), cuyo
// dominio público cambia en cada sesión.
$esquema = (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) ? $_SERVER['HTTP_X_FORWARDED_PROTO'] : ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http'));
$host = $_SERVER['HTTP_HOST'];
$netinventUrl = $esquema.'://'.$host.'/netinvent';

$email = $thisstaff->getEmail();
$expira = time() + 60; // 1 minuto: suficiente para el salto de redirects, corto para limitar reintentos si la URL se filtra.
$firma = hash_hmac('sha256', $email.'|'.$expira, $secreto);

$destino = $netinventUrl.'/sso.php?'.http_build_query([
    'email' => $email,
    'expires' => $expira,
    'sig' => $firma,
]);

header('Location: '.$destino);
exit;
