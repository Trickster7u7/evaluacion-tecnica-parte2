# Evaluación Técnica – Etapa 2
## Migración y evolución de solución en VPS

**Participante:** Diego  
**Fecha:** 24 de junio de 2026  
**Tiempo disponible:** 2 horas


Este repositorio contiene la solución migrada y evolucionada a partir del trabajo original de Alejandro Lara Gutiérrez.

URL de la aplicación: http://64.23.134.224
Repositorio: https://github.com/Trickster7u7/evaluacion-tecnica-parte2
---

## Infraestructura

| Rol | Proveedor | IP Pública | Sistema Operativo |
|-----|-----------|------------|-------------------|
| VPS Origen | DigitalOcean | 143.198.75.69 | Ubuntu 24.04.4 LTS |
| VPS Destino | DigitalOcean | 64.23.134.224 | Ubuntu 24.04.3 LTS |

---

## Stack tecnológico identificado

Al conectarse al VPS origen y explorar el servidor, se identificó el siguiente stack:

| Componente | Detalle |
|------------|---------|
| Lenguaje | PHP 8.3 (php8.3-fpm) |
| Framework | Laravel (Blade + Vite) |
| Servidor web | Apache2 |
| Base de datos | PostgreSQL 16 |
| Exportación Excel | maatwebsite/excel + phpoffice/phpspreadsheet |
| Process manager | No aplica |

**Ruta del proyecto en origen:** `/var/www/evaluacion-tecnica`

---

## Estructura del proyecto

```
evaluacion-tecnica/
├── app/
│   ├── Exports/
│   │   └── ProductosExport.php
│   ├── Http/Controllers/
│   │   └── ProductoController.php
│   └── Models/
│       └── Producto.php
├── database/
│   ├── migrations/
│   │   ├── 2026_06_23_041013_create_productos_table.php
│   │   └── 2026_06_24_020704_add_marca_codigobarras_to_productos_table.php
│   └── seeders/
│       └── ProductoSeeder.php
├── resources/views/productos/
│   ├── index.blade.php
│   ├── create.blade.php
│   ├── edit.blade.php
│   └── show.blade.php
├── routes/
│   └── web.php
├── public/
├── .env
├── artisan
└── composer.json
```

---

## Estructura de la tabla `productos`

| Campo | Tipo | Notas |
|-------|------|-------|
| id | bigint | PK, autoincremental |
| nombre | varchar(150) | NOT NULL |
| sku | varchar(50) | NOT NULL, UNIQUE |
| categoria | varchar(100) | NOT NULL |
| marca | varchar(100) | Agregado en esta etapa |
| codigo_barras | varchar(50) | Agregado en esta etapa |
| precio | numeric(10,2) | NOT NULL |
| stock | integer | NOT NULL |
| activo | boolean | DEFAULT true |
| fecha_registro | timestamp | DEFAULT NOW() |
| created_at | timestamp | nullable |
| updated_at | timestamp | nullable |

---

## Proceso realizado paso a paso

### 1. Acceso al VPS origen

El primer intento de conexión desde PowerShell fue bloqueado porque el servidor exigía un cambio de contraseña inmediato al primer login, lo cual es una política de seguridad de Ubuntu. Esto también impidió conectarse directamente desde VS Code Remote SSH, ya que esa herramienta no puede manejar flujos interactivos de cambio de contraseña.

Se resolvió completando el cambio de contraseña directamente en PowerShell, tras lo cual el acceso funcionó normalmente en ambas herramientas.

```bash
ssh root@143.198.75.69
# El sistema forzó cambio de contraseña antes de permitir acceso
```

---

### 2. Exploración y análisis del servidor origen

Una vez dentro del VPS origen se exploró la estructura del servidor para identificar el stack tecnológico y la ubicación del proyecto.

```bash
ls /root
# → evaluacion_tecnica.backup  respaldo_origen.sql

ls /var/www
# → evaluacion-tecnica  html

systemctl list-units --type=service --state=running | grep -E "nginx|apache|php|postgres"
# → apache2.service
# → php8.3-fpm.service
# → postgresql@16-main.service

cat /var/www/evaluacion-tecnica/.env
# → Se identificaron credenciales y configuración de BD

psql -U evaluacion_user -h 127.0.0.1 -d evaluacion_tecnica -c "\dt"
# → 10 tablas, incluyendo 'productos'

psql -U evaluacion_user -h 127.0.0.1 -d evaluacion_tecnica -c "\d productos"
# → Estructura completa de la tabla verificada
```

Se observó además que el VPS origen ya contenía dos archivos de respaldo previos (`evaluacion_tecnica.backup` y `respaldo_origen.sql`) sin documentación sobre su origen ni fecha de generación, lo que generó incertidumbre sobre su integridad. Se decidió generar un respaldo fresco.

---

### 3. Generación del respaldo y transferencia al VPS destino

Se generó un respaldo nuevo directamente desde el VPS origen para garantizar integridad, y se transfirió tanto el proyecto como el respaldo al VPS destino.

```bash
# Generar respaldo fresco
PGPASSWORD='*****' pg_dump -U evaluacion_user -h 127.0.0.1 -F c evaluacion_tecnica -f /root/backup_origen_final.sql

# Transferir proyecto completo
scp -r /var/www/evaluacion-tecnica root@64.23.134.224:/var/www/

# Transferir respaldo
scp /root/backup_origen_final.sql root@64.23.134.224:/root/
```

**Incidencia:** El primer intento de transferencia del respaldo resultó en un archivo de 0 bytes porque el comando `pg_dump` se ejecutó sin la variable `PGPASSWORD`, lo que causó que fallara silenciosamente. Se corrigió agregando la variable de entorno al comando.

**Incidencia adicional:** El proyecto se copió directamente en `/var/www/` en lugar de `/var/www/evaluacion-tecnica/`. Se corrigió moviendo todos los archivos al directorio correcto con `mv`.

---

### 4. Instalación de dependencias en VPS destino

El VPS destino era un servidor limpio sin ningún software instalado. Se instalaron todas las dependencias necesarias:

```bash
apt update && apt install -y apache2 php8.3 php8.3-fpm php8.3-pgsql \
  php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-bcmath \
  php8.3-cli php8.3-gd postgresql-16 composer nodejs npm
```

**Incidencia:** El paquete `phpoffice/phpspreadsheet` (usado para la exportación Excel) requiere la extensión `php8.3-gd` que no fue incluida en la instalación inicial. Composer falló al intentar instalar las dependencias. Se resolvió instalando la extensión faltante por separado.

```bash
apt install -y php8.3-gd
composer install --no-dev --optimize-autoloader
```

---

### 5. Configuración de PostgreSQL en VPS destino

```bash
systemctl start postgresql@16-main
systemctl enable postgresql@16-main

sudo -u postgres psql
# Dentro de psql:
CREATE USER evaluacion_user WITH PASSWORD '*****';
CREATE DATABASE evaluacion_tecnica OWNER evaluacion_user;
```

**Incidencia:** Al intentar ejecutar los comandos SQL desde bash con comillas dobles, el carácter `!` en la contraseña fue interpretado por bash como un comando de historial, causando error. Se resolvió entrando directamente al prompt de `psql` donde las comillas simples no tienen ese problema.

---

### 6. Restauración de la base de datos

```bash
pg_restore -U evaluacion_user -h 127.0.0.1 -d evaluacion_tecnica /root/backup_origen_final.sql

# Verificación
PGPASSWORD='*****' psql -U evaluacion_user -h 127.0.0.1 -d evaluacion_tecnica -c "SELECT COUNT(*) FROM productos;"
# → 16 productos restaurados correctamente
```

---

### 7. Configuración de Apache y Laravel

```bash
# Habilitar módulos de Apache
a2enmod rewrite proxy_fcgi setenvif
a2enconf php8.3-fpm

# Crear VirtualHost
nano /etc/apache2/sites-available/evaluacion-tecnica.conf
```

```apache
<VirtualHost *:80>
    ServerName 64.23.134.224
    DocumentRoot /var/www/evaluacion-tecnica/public
    <Directory /var/www/evaluacion-tecnica/public>
        AllowOverride All
        Require all granted
    </Directory>
    ErrorLog ${APACHE_LOG_DIR}/evaluacion-error.log
    CustomLog ${APACHE_LOG_DIR}/evaluacion-access.log combined
</VirtualHost>
```

```bash
a2dissite 000-default
a2ensite evaluacion-tecnica
systemctl restart apache2
systemctl restart php8.3-fpm
```

**Incidencia:** El archivo `.env` no existía en el proyecto copiado. Se creó manualmente con los mismos valores del origen y se generó una nueva `APP_KEY` con `php artisan key:generate`.

```bash
php artisan key:generate
php artisan storage:link
chown -R www-data:www-data /var/www/evaluacion-tecnica
chmod -R 755 /var/www/evaluacion-tecnica/storage
chmod -R 755 /var/www/evaluacion-tecnica/bootstrap/cache
```

---

### 8. Modificaciones funcionales implementadas

#### 8.1 Nuevos campos en base de datos

Se creó una migración de Laravel para agregar los campos solicitados:

```bash
php artisan make:migration add_marca_codigobarras_to_productos_table
php artisan migrate
```

**Incidencia:** A pesar de que `php artisan migrate:status` reportó la migración como ejecutada, las columnas no aparecieron en la base de datos. Se verificó con `\d productos` en psql y se confirmó que no existían. Se optó por agregarlas manualmente vía SQL:

```sql
ALTER TABLE productos ADD COLUMN marca VARCHAR(100);
ALTER TABLE productos ADD COLUMN codigo_barras VARCHAR(50);
```

#### 8.2 Modelo actualizado

Se agregaron los nuevos campos al array `$fillable` del modelo `Producto`:

```php
protected $fillable = [
    'nombre', 'sku', 'categoria', 'marca', 'codigo_barras',
    'precio', 'stock', 'activo', 'fecha_registro',
];
```

#### 8.3 Controlador actualizado

Se modificó `ProductoController.php` para:
- Aceptar y validar `marca` y `codigo_barras` en `store` y `update`
- Extender la búsqueda para incluir el campo `marca`
- Implementar ordenamiento dinámico por `nombre`, `precio` o `stock` con dirección configurable

#### 8.4 Vistas actualizadas

Se actualizaron las cuatro vistas Blade:
- `index.blade.php`: nuevas columnas en tabla, selector de ordenamiento y dirección, búsqueda extendida
- `create.blade.php`: campos de marca y código de barras en el formulario
- `edit.blade.php`: campos de marca y código de barras con valores precargados
- `show.blade.php`: visualización de los nuevos campos en la vista de detalle

#### 8.5 Exportación Excel actualizada

Se actualizó `ProductosExport.php` para incluir `marca` y `codigo_barras` tanto en la consulta como en los encabezados del archivo Excel generado.

---

### 9. Respaldo final actualizado

```bash
PGPASSWORD='*****' pg_dump -U evaluacion_user -h 127.0.0.1 -F c evaluacion_tecnica -f /root/backup_actualizado.sql
# → 22KB generados correctamente
```

---

### 10. Publicación en GitHub

```bash
cd /var/www/evaluacion-tecnica
git config --global user.email "tu@email.com"
git config --global user.name "Trickster7u7"
git remote add origin https://github.com/Trickster7u7/evaluacion-tecnica-parte2.git
git add .
git commit -m "Migracion completa: campos marca, codigo_barras, busqueda y ordenamiento"
git push -u origin main
```

**Incidencia:** El primer token de GitHub generado no tenía permisos de escritura sobre el repositorio. Se generó un nuevo Personal Access Token (classic) con scope `repo` completo y la operación se completó exitosamente.

---

## Problemas encontrados y resoluciones

| # | Problema | Impacto | Resolución |
|---|----------|---------|------------|
| 1 | VPS origen forzó cambio de contraseña al primer login | Bloqueo total del acceso inicial; ~15 min de retraso | Se completó el cambio desde PowerShell antes de usar VS Code |
| 2 | VS Code Remote SSH no maneja flujos interactivos de contraseña | No se pudo conectar desde el editor directamente | Resuelto tras cambiar contraseña en terminal primero |
| 3 | No se proporcionó URL de repositorio GitHub | Sin repo remoto para clonar en destino | Se copió el proyecto completo desde VPS origen con `scp -r` |
| 4 | Respaldos previos en VPS origen sin documentar | Incertidumbre sobre integridad de los backups | Se generó un respaldo fresco con `pg_dump` |
| 5 | Primer `pg_dump` generó archivo de 0 bytes | Restauración fallida en VPS destino | Se corrigió agregando `PGPASSWORD` como variable de entorno |
| 6 | Proyecto copiado en `/var/www/` en lugar de `/var/www/evaluacion-tecnica/` | Rutas incorrectas en Apache y Laravel | Se movieron todos los archivos al directorio correcto con `mv` |
| 7 | Extensión `php8.3-gd` faltante | `composer install` falló por dependencia de phpspreadsheet | Se instaló la extensión y se reejecutó composer |
| 8 | El `!` en la contraseña de BD era interpretado por bash | Error al crear usuario/BD desde línea de comandos | Se ejecutaron los comandos SQL directamente desde el prompt de `psql` |
| 9 | Archivo `.env` no copiado con el proyecto | Laravel no podía conectarse a la BD ni funcionar | Se creó manualmente y se generó nueva `APP_KEY` |
| 10 | Migración reportada como ejecutada pero columnas sin crearse | Error 500 al editar productos | Se agregaron las columnas manualmente con `ALTER TABLE` |
| 11 | Token de GitHub sin permisos de escritura | Push rechazado con error 403 | Se generó nuevo token con scope `repo` completo |

---

## Oportunidades de mejora identificadas

1 Documentación del servidor web requerido: Se detectó una inconsistencia entre la configuración esperada y la utilizada durante el despliegue. Mantener documentación técnica actualizada sobre la infraestructura requerida permitiría evitar configuraciones incorrectas y reducir tiempos de implementación.
2 Archivo .env.example actualizado: El proyecto no contaba con un archivo .env.example funcional, lo que obligó a recrear manualmente la configuración del entorno. Se recomienda mantener este archivo actualizado con todas las variables necesarias, excluyendo información sensible.
3 Implementación de HTTPS: La aplicación se encuentra configurada únicamente sobre HTTP. Para mejorar la seguridad de las comunicaciones y proteger la información transmitida, se recomienda implementar certificados SSL mediante herramientas como Let's Encrypt.
4 Mejora de las prácticas de control de versiones: Se identificó la inclusión de archivos y dependencias que no deberían almacenarse en el repositorio. Mantener un archivo .gitignore correctamente configurado ayudaría a reducir el tamaño del repositorio y evitar la exposición accidental de archivos innecesarios o sensibles.s para evitar exponer credenciales sensibles en transferencias de archivos.

---

## Evidencias del funcionamiento 
<img width="1609" height="1014" alt="Captura de pantalla 2026-06-23 213742" src="https://github.com/user-attachments/assets/d0359b70-5a03-4bf9-9a97-005e3878c0da" />
<img width="1516" height="977" alt="Captura de pantalla 2026-06-23 213805" src="https://github.com/user-attachments/assets/7fd48f66-839b-42e1-ab4b-360ef2674c55" />

