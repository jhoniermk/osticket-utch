<?php
header("Content-Type: text/html; charset=UTF-8");
header("Content-Security-Policy: frame-ancestors ".$cfg->getAllowIframes()."; script-src 'self' 'unsafe-inline' 'unsafe-eval'; object-src 'none'");

$title = ($ost && ($title=$ost->getPageTitle()))
    ? $title : ('osTicket :: '.__('Staff Control Panel'));

if (!isset($_SERVER['HTTP_X_PJAX'])) { ?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01//EN" "http://www.w3.org/TR/html4/strict.dtd">
<html<?php
if (($lang = Internationalization::getCurrentLanguage())
        && ($info = Internationalization::getLanguageInfo($lang))
        && (@$info['direction'] == 'rtl'))
    echo ' dir="rtl" class="rtl"';
if ($lang) {
    echo ' lang="' . Internationalization::rfc1766($lang) . '"';
}

// Dropped IE Support Warning
if (osTicket::is_ie())
    $ost->setWarning(__('osTicket no longer supports Internet Explorer.'));
?>>
<head>
    <meta http-equiv="content-type" content="text/html; charset=UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1">
    <meta http-equiv="cache-control" content="no-cache" />
    <meta http-equiv="pragma" content="no-cache" />
    <meta http-equiv="x-pjax-version" content="<?php echo GIT_VERSION; ?>">
    <title><?php echo Format::htmlchars($title); ?></title>
    <!--[if IE]>
    <style type="text/css">
        .tip_shadow { display:block !important; }
    </style>
    <![endif]-->
    <script type="text/javascript" src="<?php echo ROOT_PATH; ?>js/jquery-3.7.0.min.js?0375576"></script>
    <link rel="stylesheet" href="<?php echo ROOT_PATH ?>css/thread.css?0375576" media="all"/>
    <link rel="stylesheet" href="<?php echo ROOT_PATH ?>scp/css/scp.css?0375576" media="all"/>
    <link rel="stylesheet" href="<?php echo ROOT_PATH; ?>css/redactor.css?0375576" media="screen"/>
    <link rel="stylesheet" href="<?php echo ROOT_PATH ?>css/typeahead.css?0375576" media="screen"/>
    <link type="text/css" href="<?php echo ROOT_PATH; ?>css/ui-lightness/jquery-ui-1.13.2.custom.min.css?0375576"
         rel="stylesheet" media="screen" />
    <link rel="stylesheet" href="<?php echo ROOT_PATH ?>css/jquery-ui-timepicker-addon.css?0375576" media="all"/>
    <link type="text/css" rel="stylesheet" href="<?php echo ROOT_PATH; ?>css/font-awesome.min.css?0375576"/>
    <!--[if IE 7]>
    <link rel="stylesheet" href="<?php echo ROOT_PATH; ?>css/font-awesome-ie7.min.css?0375576"/>
    <![endif]-->
    <link type="text/css" rel="stylesheet" href="<?php echo ROOT_PATH ?>scp/css/dropdown.css?0375576"/>
    <link type="text/css" rel="stylesheet" href="<?php echo ROOT_PATH; ?>css/loadingbar.css?0375576"/>
    <link type="text/css" rel="stylesheet" href="<?php echo ROOT_PATH; ?>css/flags.css?0375576"/>
    <link type="text/css" rel="stylesheet" href="<?php echo ROOT_PATH; ?>css/select2.min.css?0375576"/>
    <link type="text/css" rel="stylesheet" href="<?php echo ROOT_PATH; ?>css/rtl.css?0375576"/>
    <link type="text/css" rel="stylesheet" href="<?php echo ROOT_PATH ?>scp/css/translatable.css?0375576"/>
    <!-- Favicons -->
    <link rel="icon" type="image/png" href="<?php echo ROOT_PATH ?>images/oscar-favicon-32x32.png" sizes="32x32" />
    <link rel="icon" type="image/png" href="<?php echo ROOT_PATH ?>images/oscar-favicon-16x16.png" sizes="16x16" />

    <?php
    if($ost && ($headers=$ost->getExtraHeaders())) {
        echo "\n\t".implode("\n\t", $headers)."\n";
    }
    ?>
</head>
<body>
<div id="container">
    <?php
    if($ost->getError())
        echo sprintf('<div id="error_bar">%s</div>', $ost->getError());
    elseif($ost->getWarning())
        echo sprintf('<div id="warning_bar">%s</div>', $ost->getWarning());
    elseif($ost->getNotice())
        echo sprintf('<div id="notice_bar">%s</div>', $ost->getNotice());
    ?>
    <div id="header">
        <p id="info" class="pull-right no-pjax"><?php echo sprintf(__('Welcome, %s.'), '<strong>'.$thisstaff->getFirstName().'</strong>'); ?>
           | <a href="/masti-inventario/index.php?staff_id=<?php echo (int) $thisstaff->getId(); ?>&usuario=<?php echo urlencode(trim($thisstaff->getFirstName().' '.$thisstaff->getLastName())); ?>" class="no-pjax" target="_blank" id="masti-inventario-link"><?php echo __('MASTI Inventario'); ?></a>
           <?php
            if($thisstaff->isAdmin() && !defined('ADMINPAGE')) { ?>
            | <a href="<?php echo ROOT_PATH ?>scp/admin.php" class="no-pjax"><?php echo __('Admin Panel'); ?></a>
            <?php }else{ ?>
            | <a href="<?php echo ROOT_PATH ?>scp/index.php" class="no-pjax"><?php echo __('Agent Panel'); ?></a>
            <?php } ?>
            | <a href="<?php echo ROOT_PATH ?>scp/profile.php"><?php echo __('Profile'); ?></a>
            | <a href="<?php echo ROOT_PATH ?>scp/logout.php?auth=<?php echo $ost->getLinkToken(); ?>" class="no-pjax"><?php echo __('Log Out'); ?></a>
        </p>
        <script>
        (function() {
            // Inserta/actualiza el botón "Enviar a Inventario" cuando se está viendo
            // un ticket. Se reacciona a la navegación interna (PJAX) de osTicket, ya
            // que esta barra no se vuelve a renderizar en el servidor en esos casos.
            // El botón nunca navega: todo se resuelve por AJAX y el agente decide
            // por su cuenta cuándo ir a revisar el inventario.
            var MASTI_ESTADOS = {
                ninguna:   { texto: 'Enviar a Inventario', deshabilitado: false },
                Pendiente: { texto: 'Cancelar Inventario', deshabilitado: false },
                Rechazada: { texto: 'Enviar a Inventario', deshabilitado: false },
                Aprobada:  { texto: 'Ticket Aceptado',     deshabilitado: true  }
            };
            var BRIDGE_URL = '/masti-inventario/modulos/entradas/recibir_ticket.php';

            function getStaffParams() {
                var masti = document.getElementById('masti-inventario-link');
                if (!masti) return null;
                var url = new URL(masti.href, location.origin);
                return { staff_id: url.searchParams.get('staff_id'), usuario: url.searchParams.get('usuario') };
            }
            function extractTicketInfo() {
                var h2 = document.querySelector('#pjax-container h2');
                if (!h2 || !/Ticket #\d+/.test(h2.textContent)) return null;
                var num = (h2.textContent.match(/Ticket #(\d+)/) || [])[1] || '';
                var h3 = document.querySelector('#pjax-container h3');
                var subject = h3 ? h3.textContent.trim() : '';
                var name = '';
                var rows = document.querySelectorAll('#pjax-container tr');
                for (var i = 0; i < rows.length; i++) {
                    if (rows[i].textContent.trim().indexOf('Usuario:') === 0) {
                        var link = rows[i].querySelector('a');
                        if (link) { name = link.textContent.trim(); }
                        break;
                    }
                }
                return { num: num, subject: subject, name: name };
            }
            function bridgeUrl(accion, staff, info, extra) {
                var params = {
                    accion: accion,
                    staff_id: staff.staff_id,
                    usuario: staff.usuario,
                    ticket: info.num
                };
                for (var k in extra) { params[k] = extra[k]; }
                var qs = Object.keys(params).map(function(k) {
                    return encodeURIComponent(k) + '=' + encodeURIComponent(params[k] == null ? '' : params[k]);
                }).join('&');
                return BRIDGE_URL + '?' + qs;
            }
            function setBotonEstado(btn, estado) {
                var cfg = MASTI_ESTADOS[estado] || MASTI_ESTADOS.ninguna;
                btn.textContent = cfg.texto;
                btn.disabled = cfg.deshabilitado;
                btn.dataset.estado = estado;
            }
            function refrescarEstado(btn, staff, info) {
                fetch(bridgeUrl('estado', staff, info), { credentials: 'same-origin' })
                    .then(function(r) { return r.json(); })
                    .then(function(data) { setBotonEstado(btn, (data && data.estado) || 'ninguna'); })
                    .catch(function() {});
            }
            function onBotonClick(e) {
                var btn = e.currentTarget;
                if (btn.disabled) return;
                var staff = getStaffParams();
                var info = extractTicketInfo();
                if (!staff || !info) return;

                var estadoActual = btn.dataset.estado;
                var url = (estadoActual === 'Pendiente')
                    ? bridgeUrl('cancelar', staff, info)
                    : bridgeUrl('enviar', staff, info, { quien_entrega: info.name, motivo: info.subject });

                btn.disabled = true;
                var textoPrevio = btn.textContent;
                btn.textContent = 'Procesando…';

                fetch(url, { credentials: 'same-origin' })
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        if (data && data.ok) {
                            setBotonEstado(btn, data.estado);
                        } else {
                            setBotonEstado(btn, estadoActual);
                            btn.textContent = textoPrevio;
                            alert((data && data.error) || 'No se pudo completar la acción.');
                        }
                    })
                    .catch(function() {
                        setBotonEstado(btn, estadoActual);
                        btn.textContent = textoPrevio;
                        alert('No se pudo conectar con el inventario.');
                    });
            }
            function updateButton() {
                var staff = getStaffParams();
                if (!staff) return;
                var info = extractTicketInfo();
                var existing = document.getElementById('masti-enviar-inventario');
                if (!info) {
                    if (existing) existing.remove();
                    return;
                }
                if (existing) {
                    if (existing.dataset.ticket !== info.num) {
                        existing.dataset.ticket = info.num;
                        setBotonEstado(existing, 'ninguna');
                        refrescarEstado(existing, staff, info);
                    }
                    return;
                }
                var editLink = document.querySelector('#pjax-container a[href*="&a=edit"]');
                if (!editLink) return;
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'action-button pull-right';
                btn.id = 'masti-enviar-inventario';
                btn.dataset.ticket = info.num;
                setBotonEstado(btn, 'ninguna');
                btn.addEventListener('click', onBotonClick);
                editLink.insertAdjacentElement('afterend', btn);
                refrescarEstado(btn, staff, info);
            }
            document.addEventListener('DOMContentLoaded', function() {
                var target = document.getElementById('pjax-container');
                if (target && window.MutationObserver) {
                    new MutationObserver(updateButton).observe(target, { childList: true, subtree: true });
                }
                updateButton();
            });
        })();
        </script>
        <a href="<?php echo ROOT_PATH ?>scp/index.php" class="no-pjax" id="logo">
            <span class="valign-helper"></span>
            <img src="<?php echo ROOT_PATH ?>scp/logo.php?<?php echo strtotime($cfg->lastModified('staff_logo_id')); ?>" alt="osTicket &mdash; <?php echo __('Customer Support System'); ?>"/>
        </a>
    </div>
    <div id="pjax-container" class="<?php if ($_POST) echo 'no-pjax'; ?>">
<?php } else {
    header('X-PJAX-Version: ' . GIT_VERSION);
    if ($pjax = $ost->getExtraPjax()) { ?>
    <script type="text/javascript">
    <?php foreach (array_filter($pjax) as $s) echo $s.";"; ?>
    </script>
    <?php }
    foreach ($ost->getExtraHeaders() as $h) {
        if (strpos($h, '<script ') !== false)
            echo $h;
    } ?>
    <title><?php echo ($ost && ($title=$ost->getPageTitle()))?$title:'osTicket :: '.__('Staff Control Panel'); ?></title><?php
} # endif X_PJAX ?>
    <ul id="nav">
<?php include STAFFINC_DIR . "templates/navigation.tmpl.php"; ?>
    </ul>
    <?php include STAFFINC_DIR . "templates/sub-navigation.tmpl.php"; ?>

        <div id="content">
        <?php if(isset($errors['err'])) { ?>
            <div id="msg_error"><?php echo $errors['err']; ?></div>
        <?php }elseif($msg) { ?>
            <div id="msg_notice"><?php echo $msg; ?></div>
        <?php }elseif($warn) { ?>
            <div id="msg_warning"><?php echo $warn; ?></div>
        <?php }
        foreach (Messages::getMessages() as $M) { ?>
            <div class="<?php echo strtolower($M->getLevel()); ?>-banner"><?php
                echo (string) $M; ?></div>
<?php   } ?>
