# Análisis y requerimientos: Sistema de inventario TecnoStock

## 1. Problema

TecnoStock comercializa accesorios tecnológicos y registra sus productos en una planilla. Esto ha provocado códigos duplicados, errores en las cantidades disponibles y poca claridad sobre el stock real.

## 2. Objetivo

Construir una aplicación web sencilla, ejecutable en servidor local (XAMPP), que centralice el catálogo de productos y controle sus entradas y salidas de existencias, conservando la integridad de la información.

## 3. Alcance

**Incluido**

- Inicio de sesión de un usuario previamente registrado.
- Gestión del catálogo de productos: registro, listado, búsqueda, edición y desactivación.
- Registro de movimientos de inventario (entradas y salidas) con actualización automática del stock.
- Alerta visual cuando el stock actual es menor que el stock mínimo.
- Historial de movimientos.

**Fuera de alcance**

- Registro de nuevos usuarios desde la interfaz (el usuario se carga por script SQL).
- Gestión de categorías desde la interfaz (se cargan por script SQL).
- Ventas, facturación, proveedores y reportes.
- Múltiples roles o perfiles de permisos.

## 4. Actor

| Actor | Responsabilidad |
|---|---|
| Encargado de inventario | Administra productos y movimientos de existencias, y clasifica los productos en las categorías cargadas en el sistema. Es el único usuario del sistema. |

## 5. Requerimientos funcionales

| ID | Requerimiento |
|---|---|
| RF-01 | El sistema permite iniciar sesión con correo y contraseña de un usuario registrado y activo. |
| RF-02 | El sistema registra productos con código, nombre, categoría, descripción, precio, stock actual y stock mínimo. |
| RF-03 | El sistema muestra el listado de productos. |
| RF-04 | El sistema permite buscar productos por nombre, código o categoría. |
| RF-05 | El sistema permite modificar precio, descripción, categoría y cantidades (stock actual y mínimo) de un producto. Un cambio del stock actual se registra como movimiento de ajuste (entrada o salida por la diferencia). |
| RF-06 | El sistema permite desactivar (y reactivar) productos que ya no se comercializan. |
| RF-07 | El sistema registra entradas y salidas de existencias. |
| RF-08 | El sistema muestra una alerta cuando el stock actual es menor que el stock mínimo. |
| RF-09 | El sistema muestra el historial de movimientos, general o por producto (requerimiento adicional de apoyo a la trazabilidad). |
| RF-10 | El sistema cierra la sesión y bloquea el acceso a las páginas internas sin sesión activa. |
| RF-11 | El sistema permite seleccionar varios productos activos en el listado y registrar la misma entrada o salida en todos a la vez; si alguno no puede procesarse (por ejemplo, stock insuficiente), no se registra ningún movimiento. |
| RF-12 | El sistema permite editar al mismo tiempo varios productos seleccionados en el listado (categoría, precio, stock actual, stock mínimo y descripción), con la opción de copiar un mismo valor a todas las filas; los cambios se guardan todos juntos o no se guarda ninguno. |
| RF-13 | El sistema ofrece una pantalla rápida «Editar stock» para los productos seleccionados: se escribe el stock que debe quedar en cada uno, se muestra una vista previa del cambio (entrada, salida o sin cambio y si quedará bajo el mínimo) y se guardan todos juntos o ninguno. |

## 6. Requerimientos no funcionales

Cada requerimiento indica cómo se cumple y cómo se comprueba, para que sea verificable y no una declaración general.

| ID | Categoría | Requerimiento | Cómo se cumple | Cómo se comprueba |
|---|---|---|---|---|
| RNF-01 | Tecnología | Se desarrolla sin frameworks complejos: PHP 8, PDO, MySQL, HTML5, Bootstrap 5 y JavaScript. | Código en PHP plano, Bootstrap por CDN y JavaScript propio sin librerías. | Revisión del código. |
| RNF-02 | Seguridad | Todas las consultas usan sentencias preparadas (PDO) para evitar inyección SQL. | `config/conexion.php` y `prepare()` + `execute()` en cada consulta con datos del usuario. | Revisión del código; búsqueda con comillas (`'`) no rompe el listado. |
| RNF-03 | Seguridad | Las validaciones se hacen en el cliente (HTML5/JavaScript) y se repiten en el servidor (PHP). | `assets/js/validaciones.js` + validaciones en cada `guardar.php` / `actualizar.php`. | CP-06 y CP-07. |
| RNF-04 | Seguridad | Las contraseñas se almacenan con hash y se verifican sin exponerlas. | `password_hash` (bcrypt) y `password_verify`. | Columna `clave` en phpMyAdmin. |
| RNF-05 | Seguridad | Todo formulario POST está protegido contra CSRF (peticiones falsificadas desde otro sitio). | Token secreto por sesión (`includes/seguridad.php`) que el servidor exige en login, productos y movimientos. | Revisión de código (`includes/seguridad.php`). |
| RNF-06 | Seguridad | La sesión es segura: cookie `HttpOnly` y `SameSite`, identificador renovado al ingresar y cierre automático tras 30 minutos sin actividad. | `includes/seguridad.php`, `procesar_login.php`, `includes/verificar_sesion.php` (`TIEMPO_INACTIVIDAD` en `config/constantes.php`). | Revisión de código; cookie visible en F12 > Application. |
| RNF-07 | Seguridad | Las páginas privadas no quedan guardadas en el navegador y todas las respuestas llevan cabeceras de protección básicas. | `Cache-Control: no-store`, `X-Content-Type-Options`, `X-Frame-Options` y `Referrer-Policy`. | CP-03; F12 > Network > Headers. |
| RNF-08 | Seguridad | Todo texto que viene de la base de datos se escapa al mostrarlo (evita XSS) y los errores técnicos no se muestran al usuario. | Función `e()` en las vistas; `error_log` y mensaje genérico en `config/conexion.php`. | Revisión de código (`config/conexion.php`). |
| RNF-09 | Usabilidad | La interfaz es clara para un usuario no técnico: cada pantalla se divide en secciones con título, el menú marca dónde está el usuario, hay ruta de navegación (migas de pan), campos obligatorios señalados, textos de ayuda, mensajes en español y confirmación antes de desactivar un producto. | Diseño común (`includes/cabecera.php`, `navbar.php`, `pie.php`) y `assets/css/estilos.css`. | Recorrido manual (video). |
| RNF-10 | Usabilidad | El usuario ve de inmediato el estado del inventario y los productos que requieren reposición. | Panel de inicio con indicadores y lista de stock bajo; filtro «Solo stock bajo» en el listado. | CP-11 y CP-12. |
| RNF-11 | Usabilidad | Existe modo claro y modo oscuro; la elección se recuerda y, si nunca se eligió, se usa la preferencia del sistema operativo. | `assets/js/tema.js` con `data-bs-theme` de Bootstrap y `localStorage`. | Revisión visual (botón «Modo oscuro»). |
| RNF-12 | Accesibilidad | La interfaz se puede usar con teclado y lectores de pantalla: etiquetas asociadas a cada campo, enlace «Saltar al contenido», foco visible, avisos con `role`, `aria-current` en el menú y animaciones desactivadas si el sistema lo pide. Los colores propios tienen contraste mínimo 4,5:1 en ambos temas (valores medidos entre 5,2:1 y 17,9:1). | Marcado HTML y `assets/css/estilos.css`. | Navegar con la tecla Tab; revisión del código. |
| RNF-13 | Compatibilidad | La interfaz es responsiva: se adapta a pantallas de móvil (menú colapsable, tarjetas apiladas, tablas con desplazamiento interno) sin desplazamiento horizontal de la página. Funciona en navegadores actuales (Chrome, Edge, Firefox). | Rejilla de Bootstrap y `table-responsive`. | Revisión visual (F12 > modo dispositivo). |
| RNF-14 | Fiabilidad | Los datos críticos se protegen aunque falle la interfaz: reglas de negocio en la base de datos y bloqueo del doble envío de formularios (el botón se desactiva al enviar). | Restricciones y triggers del script SQL; `assets/js/validaciones.js`. | CP-13 y CP-15. |
| RNF-15 | Mantenibilidad | El código está organizado y es fácil de modificar: carpetas por módulo, diseño común en un solo lugar, estilos con variables y configuración centralizada. | `config/`, `includes/`, `assets/`, comentarios en cada archivo. | Revisión del código. |
| RNF-16 | Portabilidad | El sistema funciona en un servidor local (XAMPP) y la base se reconstruye con un único script SQL. | `database/tecnostock.sql`. | Preparación de las pruebas (importar el script). |

Limitaciones conocidas (fuera del alcance de un proyecto básico): no hay límite de intentos de login, el sistema corre sobre HTTP en el entorno local (en producción debería usar HTTPS), Bootstrap se carga desde una CDN sin verificación de integridad y no se mide el rendimiento con grandes volúmenes de datos.

## 7. Reglas de negocio

| ID | Regla | Dónde se aplica |
|---|---|---|
| RN-01 | El código de producto no puede repetirse. | BD: `UNIQUE` en `producto.codigo`. PHP: verificación previa en `Productos/guardar.php`. |
| RN-02 | Precio, stock actual, stock mínimo y cantidad de un movimiento no pueden ser negativos. | BD: `CHECK`. PHP y HTML5: validación en formularios. |
| RN-03 | Todo movimiento registra fecha, tipo, cantidad, producto y usuario responsable. | BD: columnas `NOT NULL` y claves foráneas. PHP: el usuario sale de la sesión. |
| RN-04 | Una salida no puede dejar el stock bajo cero. | BD: trigger `trg_movimiento_validar_stock`. PHP: captura el error y muestra mensaje. |
| RN-05 | Un producto con movimientos se desactiva, no se elimina físicamente. | BD: `ON DELETE RESTRICT`. PHP: no existe operación de borrado; solo `cambiar_estado.php`. |
| RN-06 | El stock se actualiza automáticamente después de cada entrada o salida válida. | BD: trigger `trg_movimiento_actualizar_stock`. |

Decisiones de interpretación:

- La cantidad de un movimiento debe ser **mayor que 0** (un movimiento de 0 unidades no tiene sentido de negocio).
- Código y nombre del producto no se modifican después del registro, porque el caso solo permite modificar precio, descripción, categoría y cantidades.
- No se registran movimientos sobre productos inactivos.
- El stock nunca se escribe directamente. Al editar un producto (uno o varios), si el stock actual cambia, la diferencia se registra como entrada o salida con la observación «Ajuste desde la edición del producto» (`includes/ajuste_stock.php`); así todo cambio de stock tiene fecha, usuario y motivo en el historial, y los triggers siguen validando que no quede bajo cero.
- En «Editar stock» el usuario escribe el stock final y el sistema registra la diferencia como una entrada (si sube) o una salida (si baja), con la observación indicada o «Ajuste de stock desde edición rápida». No se escribe el stock directamente: así el historial explica todos los cambios y los triggers siguen siendo la única forma de modificarlo. Los productos sin cambio se omiten y no se permite sobre productos inactivos.
- En la edición múltiple, código y nombre siguen sin poder modificarse (igual que en la edición individual) y el guardado es de todo o nada: un error en cualquier fila cancela el cambio de todas.
- La modificación masiva de stock se hace con movimientos (entrada o salida con la misma cantidad para cada producto) y no escribiendo un stock nuevo: así cada cambio queda en el historial con fecha y usuario, y se respeta la regla de que el stock no baje de cero. Es una operación de todo o nada.
- La alerta de stock bajo usa la regla estricta `stock actual < stock mínimo` y se evalúa sobre todos los productos, estén activos o no.

## 8. Modelo de datos

```
categoria (1) ──< (N) producto (1) ──< (N) movimiento (N) >── (1) usuario
```

| Tabla | Campos principales |
|---|---|
| `usuario` | id_usuario (PK), nombre, correo (único), clave (hash), estado |
| `categoria` | id_categoria (PK), nombre (único), descripcion, estado |
| `producto` | id_producto (PK), codigo (único), nombre, descripcion, precio, stock_actual, stock_minimo, estado, id_categoria (FK) |
| `movimiento` | id_movimiento (PK), fecha_hora, tipo (entrada/salida), cantidad, observacion, id_producto (FK), id_usuario (FK) |

El script completo está en `database/tecnostock.sql`.

## 9. Matriz de trazabilidad

| Requerimiento | Implementación | Caso de prueba |
|---|---|---|
| RF-01 | `login.php`, `procesar_login.php` | CP-01, CP-02 |
| RF-02 | `Productos/nuevo.php`, `Productos/guardar.php` | CP-04, CP-05, CP-06, CP-07 |
| RF-03, RF-04, RF-08 | `Productos/listar.php` (más el resumen de `dashboard.php`) | CP-08, CP-11, CP-12 |
| RF-05 | `Productos/editar.php`, `Productos/actualizar.php`, `includes/ajuste_stock.php` | CP-09 |
| RF-06 | `Productos/cambiar_estado.php` (botón en `listar.php`) | CP-10 |
| RF-07 | `movimientos/registrar.php`, `movimientos/guardar.php` + triggers de la BD | CP-11, CP-12, CP-13 |
| RF-09 | `movimientos/historial.php` | CP-14 |
| RF-10 | `logout.php`, `includes/verificar_sesion.php` | CP-03 |
| RF-11 | Casillas y barra de acción en `Productos/listar.php`, `movimientos/guardar_masivo.php` (transacción) + triggers de la BD, `assets/js/interfaz.js` | Funcionalidad adicional, revisión manual |
| RF-12 | `Productos/editar_multiple.php`, `Productos/actualizar_multiple.php` (transacción), `includes/ajuste_stock.php` | Funcionalidad adicional, revisión manual |
| RF-13 | `Productos/editar_stock.php`, `movimientos/guardar_ajuste.php` (transacción) + triggers de la BD, `assets/js/interfaz.js` | Funcionalidad adicional, revisión manual |
| RNF-02, RNF-04 | `config/conexion.php` (PDO), `procesar_login.php` | CP-01, CP-02 |
| RNF-03 | `assets/js/validaciones.js` + validaciones PHP en cada `guardar.php` / `actualizar.php` | CP-06, CP-07 |
| RNF-05 a RNF-08 | `includes/seguridad.php`, `includes/verificar_sesion.php`, `config/constantes.php`, `config/conexion.php` y el token CSRF en cada formulario POST | CP-03 |
| RNF-09 a RNF-13 | `includes/cabecera.php`, `navbar.php`, `pie.php`, `assets/css/estilos.css`, `assets/js/tema.js`, `assets/js/interfaz.js` | Revisión visual |
| RNF-14 a RNF-16 | `database/tecnostock.sql`, `assets/js/validaciones.js`, estructura de carpetas | CP-13, CP-15 |
| RN-01 a RN-06 | Ver sección 7 | Ver «Relación con las reglas de negocio» en `casos_de_prueba.md` |
