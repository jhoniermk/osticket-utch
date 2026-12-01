# osTicket — UTCH (Oficina de Gestión Informática)

Instalación de la mesa de ayuda [osTicket](https://osticket.com/) para la Universidad Tecnológica del Chocó, personalizada para integrarse con **[MASTI Inventario](https://github.com/jhoniermk/masti-inventario)** (sistema de inventario y diagnóstico de equipos).

El código base es el de osTicket; lo propio de esta instalación es la integración agregada en `include/staff/header.inc.php` (sección 2 de este documento).

## Requisitos

- PHP 8.2 o superior (extensiones `mysqli`/`pdo_mysql`, `mbstring`, `gd`, `imap`, `intl`, `curl`).
- MySQL / MariaDB.
- Apache con `mod_rewrite` (o el servidor incluido en XAMPP).
- [MASTI Inventario](https://github.com/jhoniermk/masti-inventario) instalado en el mismo servidor, en `/masti-inventario/`.

## Instalación

1. Copiar este proyecto a `C:\xampp\htdocs\osticket` (o la carpeta equivalente de tu servidor).

2. Crear la base de datos:

   ```sql
   CREATE DATABASE osticket CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'osticket_app'@'localhost' IDENTIFIED BY 'una_contraseña_segura';
   GRANT ALL PRIVILEGES ON osticket.* TO 'osticket_app'@'localhost';
   ```

3. Copiar `include/ost-config.sample.php` a `include/ost-config.php` y completar con los datos reales:

   ```
   cp include/ost-config.sample.php include/ost-config.php
   ```

   Editar en `include/ost-config.php`:
   - `SECRET_SALT` — una cadena aleatoria propia (32 caracteres).
   - `ADMIN_EMAIL` — el correo del administrador.
   - `DBHOST`, `DBNAME`, `DBUSER`, `DBPASS` — los datos de la base de datos creada en el paso 2.

   > `include/ost-config.php` **no está en este repositorio** porque contiene credenciales reales — está en `.gitignore` a propósito.

4. Abrir `http://localhost/osticket/setup/install.php` si es una instalación nueva desde cero (ejecuta el asistente de osTicket, que crea las tablas `ost_*`); si solo se está restaurando esta copia con una base de datos ya existente, este paso no es necesario.

5. Crear al menos un agente de soporte desde `http://localhost/osticket/scp/` (panel de administración).

## Integración con MASTI Inventario

MASTI no tiene login propio: se abre siempre desde el panel de agentes de osTicket, que ya validó la identidad del agente. Esto se logra con dos bloques agregados en `include/staff/header.inc.php` (buscar el comentario `El botón nunca navega` para ubicarlos):

### 1. Enlace "MASTI Inventario"

Junto al saludo del agente (`Welcome, %s`), este enlace pasa el `staff_id` del agente a MASTI:

```php
| <a href="/masti-inventario/index.php?staff_id=<?php echo (int) $thisstaff->getId(); ?>&usuario=<?php echo urlencode(trim($thisstaff->getFirstName().' '.$thisstaff->getLastName())); ?>" class="no-pjax" target="_blank" id="masti-inventario-link"><?php echo __('MASTI Inventario'); ?></a>
```

MASTI valida ese `staff_id` contra `ost_staff` / `ost_department` (conexión de solo lectura) antes de abrir el panel, sin pedir una contraseña nueva.

### 2. Botón "Enviar a Inventario"

Un bloque `<script>` (ya incluido en `header.inc.php`, justo debajo del enlace anterior) agrega, dentro de la vista de un ticket, un botón que lo envía al módulo de Entradas de MASTI sin salir de osTicket. Usa el endpoint `/masti-inventario/modulos/entradas/recibir_ticket.php` (acciones `estado` / `enviar` / `cancelar`, por `GET`, con la misma sesión del agente).

### Verificación

- El enlace "MASTI Inventario" aparece en la barra superior del panel de agentes.
- Al hacer clic, abre MASTI ya autenticado con el mismo agente (sin pedir contraseña).
- Dentro de un ticket aparece el botón "Enviar a Inventario" / "Cancelar Inventario" según el estado.

Si el enlace no aparece o MASTI muestra "Sesión no válida": confirmar que el agente está activo en `ost_staff`, y que `config/database.php` de MASTI tiene las credenciales correctas hacia esta misma base de datos `osticket` (conexión de solo lectura).

## Notas de este repositorio

- No incluye `include/ost-config.php` (credenciales reales) ni la carpeta `/setup/` del instalador — ver `.gitignore`.
- El resto del código es el distribuido oficialmente por osTicket; la personalización de esta instalación se limita a `include/staff/header.inc.php`.
