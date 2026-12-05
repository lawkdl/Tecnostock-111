# TecnoStock: Sistema de inventario

Aplicación web para gestionar el catálogo de productos de TecnoStock y controlar sus entradas y salidas de existencias.

**Tecnologías:** PHP 8 + PDO, MySQL/MariaDB, HTML5, Bootstrap 5 y JavaScript. Sin frameworks complejos.

## Funcionalidades

- Inicio y cierre de sesión (contraseñas con hash, cierre automático tras 30 minutos sin actividad).
- Panel de inicio con indicadores, productos con stock bajo y últimos movimientos.
- Registro, edición, búsqueda y desactivación de productos. Si al editar se cambia el stock, la diferencia queda registrada como movimiento: el stock nunca se escribe sin dejar rastro en el historial.
- Registro de entradas y salidas con actualización automática del stock.
- Selección múltiple con casillas: edición simultánea de varios productos y movimiento masivo (la misma entrada o salida en todos). Incluye «Editar stock», una pantalla rápida para dejar cada producto en el stock deseado (la diferencia queda como movimiento en el historial). Todas son operaciones de todo o nada.
- Alerta visual de stock bajo (stock actual menor que el mínimo).
- Historial de movimientos, general o por producto.
- Validaciones en el cliente (HTML5/JavaScript) y en el servidor (PHP).
- Interfaz responsiva con modo claro y modo oscuro (se recuerda la elección).
- Protección CSRF en todos los formularios y cabeceras de seguridad básicas.

## Requisitos

- XAMPP con PHP 8.x, Apache y MySQL/MariaDB.
- Navegador web con acceso a internet (Bootstrap se carga desde CDN).

## Instalación

1. Copiar la carpeta del proyecto en `C:\xampp\htdocs\tecnostock`. Si usas otro nombre de carpeta, cambia `BASE_URL` en `config/constantes.php`.
2. Abrir XAMPP e iniciar **Apache** y **MySQL**.
3. Entrar a `http://localhost/phpmyadmin`, abrir la pestaña **Importar** y subir `database/tecnostock.sql`. El script crea la base `tecnostock`, las tablas, los triggers y los datos de prueba.
4. Revisar `config/conexion.php`: por defecto usa usuario `root` sin contraseña, que es la configuración estándar de XAMPP.
5. Abrir `http://localhost/tecnostock/login.php`.

## Usuario de prueba

| Correo | Clave |
|---|---|
| `admin@tecnostock.cl` | `admin123` |

## Estructura del proyecto

```
tecnostock/
├── config/            conexion.php (PDO), constantes.php
├── includes/          seguridad.php, verificar_sesion.php, ajuste_stock.php, cabecera.php, navbar.php, pie.php
├── Productos/         listar, nuevo, guardar, editar, actualizar, editar_multiple, actualizar_multiple, editar_stock, cambiar_estado
├── movimientos/       registrar, guardar, guardar_masivo, guardar_ajuste, historial
├── assets/css/        estilos.css (estilos propios y variables de color)
├── assets/js/         validaciones.js, tema.js (modo oscuro), interfaz.js
├── database/          tecnostock.sql
├── docs/              análisis de requerimientos, casos de prueba y evidencias
├── index.php, login.php, procesar_login.php, logout.php, dashboard.php
```

## Base de datos

Cuatro tablas relacionadas: `usuario`, `categoria`, `producto` y `movimiento`.

- Claves primarias y foráneas, con `ON DELETE RESTRICT` para no perder historial.
- `UNIQUE` en el código de producto, `CHECK` contra valores negativos.
- Dos triggers en `movimiento`:
  - `trg_movimiento_validar_stock` impide que una salida deje el stock bajo cero.
  - `trg_movimiento_actualizar_stock` actualiza el stock después de cada entrada o salida válida.

## Reglas de negocio

1. El código de producto no puede repetirse.
2. Precio, stocks y cantidad de movimiento no pueden ser negativos.
3. Todo movimiento registra fecha, tipo, cantidad, producto y usuario.
4. Una salida no puede dejar el stock bajo cero.
5. Un producto con movimientos se desactiva; no se elimina.
6. El stock se actualiza automáticamente tras cada movimiento válido.

## Documentación

- [Análisis y requerimientos](docs/analisis_requerimientos.md)
- [Casos de prueba](docs/casos_de_prueba.md)
