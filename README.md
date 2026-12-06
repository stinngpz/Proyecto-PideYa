# PideYa

Marketplace de delivery multicomercio (restaurantes, supermercados, farmacias y más) desarrollado para el Proyecto 5 de la clase ISC-305 Programación Web, UNAH.

Sitio en producción: https://pideya.site

## Funcionalidades

- **Cliente:** vitrina con buscador y filtros por ciudad, zona y categoría; menú del comercio con personalización de productos; carrito de comercio único; checkout con dirección en mapa, tarifa de envío por kilómetro, ofertas automáticas, cupón de descuento, propina y descuento de tercera edad; seguimiento del pedido en vivo con mapa.
- **Comercio afiliado:** tablero de pedidos entrantes con alerta sonora, menú con precios, stock, fotos y extras (término, ingredientes), sucursales con ubicación en mapa, horarios, promociones, reportes y finanzas.
- **Repartidor:** solicitud con documentos, pedidos disponibles de su zona, asignación al más cercano a la sucursal, entrega con ubicación en vivo y metas.
- **Administrador:** aprobación de comercios y repartidores, usuarios, catálogo, zonas, tarifas, sucursales, asignaciones, metas de repartidores, ofertas y cupones de la plataforma, comisiones, facturación SAR y dashboard con gráficos.
- **Facturación SAR:** CAI, correlativo de 16 caracteres, RTN, gravado e ISV 15 % separando productos y envío, para imprimir en hoja carta o tirilla térmica de 80 mm o guardar en PDF.

Estados del pedido: Recibido → En Cocina → Asignado a Repartidor → En Ruta → Entregado (o Cancelado).

## Tecnologías

| Capa | Tecnología |
|---|---|
| Backend | PHP 8.2+, Laravel 12, Eloquent, Sanctum |
| Frontend | Blade, React 19, Alpine.js, Tailwind CSS 4, Vite |
| Mapas | Leaflet 1.9 + OpenStreetMap |
| Gráficos | Chart.js 4 |
| Base de datos | MySQL 8 |

## Instalación local

Requisitos: PHP 8.2 con la extensión GD, Composer, Node.js 20 y MySQL (por ejemplo con XAMPP).

```bash
git clone https://github.com/stinngpz/Proyecto-PideYa.git
cd Proyecto-PideYa
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Crear la base de datos `PideYa` en MySQL, revisar los datos `DB_*` del `.env` y luego:

```bash
php artisan migrate:fresh --seed
php artisan storage:link
npm run build
php artisan serve
```

La aplicación queda en http://127.0.0.1:8000.

Las cuentas de prueba de cada rol están en `database/seeders/UsuarioSeeder.php` y `database/seeders/CuentasDemoSeeder.php`.

## API REST

Pública (la usa la tienda):

| Método | Ruta |
|---|---|
| GET | `/api/comercios`, `/api/comercios/{id}` |
| GET | `/api/comercios/{id}/menu`, `/api/comercios/{id}/productos/{producto}` |
| GET | `/api/ciudades`, `/api/ciudades/{id}` |
| GET | `/api/tipos-comercio`, `/api/tipos-comercio/{id}` |
| GET | `/api/especialidades` |
| GET | `/api/ofertas` |

Comandas para comercios (requiere token con `Authorization: Bearer <token>`):

| Método | Ruta |
|---|---|
| POST | `/api/login`, `/api/logout` |
| GET | `/api/comandas`, `/api/comandas/{id}` |
| PUT/PATCH | `/api/comandas/{id}` |

## Seguridad

- Contraseñas con bcrypt, protección CSRF y validación con FormRequest.
- Acceso por rol con middleware (`admin`, `comercio`, `repartidor`, `cliente`).
- Subida de imágenes con 4 candados: lista blanca de extensiones, tipo MIME real con `getMimeType()`, máximo 2 MB y nombre aleatorio (UUID); los documentos personales se guardan en un disco privado.
- Restricciones CHECK en la base de datos para montos, porcentajes, fechas y totales de pedidos y facturas.

## Pruebas

```bash
php artisan test
```
