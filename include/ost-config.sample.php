<?php
/*********************************************************************
    ost-config.sample.php

    Plantilla de configuración SIN credenciales reales. Copiar a
    ost-config.php y completar con los datos reales del servidor;
    ost-config.php nunca debe subirse al repositorio (ver .gitignore).
**********************************************************************/

#Disable direct access.
if(!strcasecmp(basename($_SERVER['SCRIPT_NAME']),basename(__FILE__)) || !defined('INCLUDE_DIR'))
    die('kwaheri rafiki!');

#Install flag
define('OSTINSTALLED',TRUE);

# Encrypt/Decrypt secret key - generar uno propio (32 caracteres aleatorios).
define('SECRET_SALT','CAMBIAR_POR_UNA_CADENA_ALEATORIA_PROPIA');

#Default admin email. Used only on db connection issues and related alerts.
define('ADMIN_EMAIL','admin@tu-dominio.edu.co');

# Database Options
define('DBTYPE','mysql');
define('DBHOST','localhost');
define('DBNAME','osticket');
define('DBUSER','osticket_app');
define('DBPASS','CAMBIAR_POR_LA_CONTRASEÑA_REAL');

# Table prefix
define('TABLE_PREFIX','ost_');

define('TRUSTED_PROXIES', '');
define('LOCAL_NETWORKS', '127.0.0.0/24');
define('SESSION_SESSID', 'OSTSESSID');
?>
