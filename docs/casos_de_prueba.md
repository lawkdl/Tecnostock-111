# Casos de prueba: TecnoStock

Los casos cubren el flujo crítico de la rúbrica (iniciar sesión; crear, consultar, buscar, editar y desactivar productos; registrar entradas y salidas; actualizar el stock y mostrar la alerta de stock bajo), los errores esperados, los valores límite y las reglas de negocio protegidas por la base de datos.

## Preparación

1. Iniciar Apache y MySQL en XAMPP.
2. En phpMyAdmin, pestaña **Importar**, importar `database/tecnostock.sql`. El script borra y vuelve a crear las tablas, así que deja la base limpia con los datos de prueba y se puede ejecutar las veces que haga falta.
3. Entrar a `http://localhost/tecnostock/login.php`.
4. Ejecutar los casos **en orden**: cada uno parte del estado que deja el anterior.

## Datos de prueba (estado inicial tras importar el script)

| Dato | Valor |
|---|---|
| Usuario | `admin@tecnostock.cl` / `admin123` |
| AUD-001 · Audífonos Bluetooth X200 | stock 30, mínimo 5 |
| CMP-001 · Mouse inalámbrico M90 | stock 1, mínimo 5 (**stock bajo**) |
| CAB-001 · Cable USB-C 1m | stock 40, mínimo 10 |
| Categorías | Audio, Cómputo, Cables y cargadores |

## Ejecución

| Dato | Valor |
|---|---|
| Fecha | 05-12-2026, entre 17:16 y 17:20 (CP-16 a las 20:18, después de agregar el registro de ajustes) |
| Servidor | XAMPP local (Apache + MySQL/MariaDB), phpMyAdmin 5.2.1 |
| Navegador | Chromium |
| Base de datos | Recién importada desde `database/tecnostock.sql` antes del CP-01 (la importación terminó sin errores y dejó los stocks 30 / 1 / 40) |
| Evidencias | `docs/evidencias/`. La barra oscura al pie de cada imagen indica el caso, la URL y la hora de la captura |

Tipos de caso: **N** = flujo normal, **E** = error esperado, **L** = valor límite.

## Casos

| ID | Tipo | Caso | Datos / procedimiento | Resultado esperado | Resultado | Evidencia |
|---|---|---|---|---|---|---|
| CP-01 | N | Login válido | `admin@tecnostock.cl` / `admin123` | Entra al panel (`dashboard.php`) y muestra "Hola, Administrador TecnoStock" | OK – entra a `dashboard.php` con "Hola, Administrador TecnoStock" | CP-01.png |
| CP-02 | E | Login con clave incorrecta | `admin@tecnostock.cl` / `clave999` (con "Mostrar" para ver la clave escrita) | Permanece en el login con "Correo o contraseña incorrectos." sin indicar cuál de los dos falló | OK – "Correo o contraseña incorrectos." y sigue en el login | CP-02.png |
| CP-03 | E | Acceso sin sesión | Después de "Cerrar sesión", abrir `http://localhost/tecnostock/Productos/listar.php` | Redirige al login; las páginas internas no se muestran | OK – al pedir `Productos/listar.php` sin sesión redirige a `login.php` | CP-03.png |
| CP-04 | N | Crear producto | Código `TEC-001`, nombre `Teclado USB`, categoría Cómputo, precio 12990, stock 10, mínimo 3 | Mensaje "Producto registrado correctamente" y TEC-001 aparece en el listado | OK – "Producto registrado correctamente."; TEC-001 en el listado | CP-04.png |
| CP-05 | E | Código duplicado | Crear otro producto con código `TEC-001` | Mensaje "Ya existe un producto registrado con ese código"; no se guarda y se conservan los datos escritos | OK – "Ya existe un producto registrado con ese código."; datos conservados; no se creó un segundo TEC-001 | CP-05.png |
| CP-06 | E | Validación en el navegador | En Nuevo producto pulsar "Guardar" sin llenar nada | Los campos obligatorios se marcan en rojo y el formulario no se envía | OK – 6 campos obligatorios marcados en rojo; no se envió | CP-06.png |
| CP-07 | E | Validación en el servidor | En Nuevo producto, con F12 quitar el atributo `min` del precio, escribir `-500` y guardar | PHP muestra un mensaje de error y el producto no se guarda | OK – PHP: "El precio debe ser un número mayor o igual a 0."; no se guardó (NEG-001 no aparece en el listado) | CP-07.png |
| CP-08 | N | Búsqueda | Buscar `mouse` (nombre), `CAB-001` (código) y `audio` (categoría) | Cada búsqueda muestra solo el producto correspondiente | OK – `mouse` → CMP-001; `CAB-001` → CAB-001; `audio` → AUD-001 | CP-08a.png, CP-08b.png, CP-08c.png |
| CP-09 | N | Editar producto | Editar TEC-001: precio 14990 y nueva descripción | Mensaje "Producto actualizado correctamente"; el listado muestra $14.990. Código y nombre no se pueden modificar | OK – "Producto actualizado correctamente."; precio $14.990; código y nombre deshabilitados | CP-09.png |
| CP-10 | N | Desactivar producto | Pulsar "Desactivar" en TEC-001 y aceptar la confirmación | Queda "Inactivo", sigue en el listado y ya no tiene botón "Movimiento" | OK – "Producto desactivado."; TEC-001 Inactivo, sin botón Movimiento | CP-10.png |
| CP-11 | N | Entrada de stock | Mouse M90 (stock 1): entrada de 10 | El stock pasa de 1 a 11 y desaparece la alerta "Stock bajo" | OK – stock 1 → 11; desaparece "Stock bajo" | CP-11.png |
| CP-12 | L | Salida que deja el stock en 0 | Mouse M90 (stock 11): salida de 11 | Se acepta; el stock queda en 0 y aparece la alerta "Stock bajo" | OK – stock 11 → 0; aparece "Stock bajo" | CP-12.png |
| CP-13 | E | Salida mayor al stock | Mouse M90 (stock 0): salida de 1 | Mensaje "Stock insuficiente..."; el stock sigue en 0 y no se crea el movimiento | OK – "Stock insuficiente: esa salida dejaría el stock por debajo de cero."; stock sigue en 0 y el historial no registra la salida | CP-13.png |
| CP-14 | N | Historial de movimientos | Menú Movimientos | Cada movimiento muestra fecha y hora, producto, tipo, cantidad, observación y el usuario "Administrador TecnoStock" | OK – fecha y hora, producto, tipo, cantidad, usuario "Administrador TecnoStock" y observación, del más reciente al más antiguo | CP-14.png |
| CP-15 | E | Integridad en la base de datos | En phpMyAdmin, pestaña SQL: `DELETE FROM producto WHERE codigo='AUD-001';` y luego `UPDATE producto SET stock_actual=-1 WHERE codigo='CAB-001';` | La primera falla por la clave foránea (un producto con movimientos no se elimina) y la segunda por la restricción `CHECK` (stock no negativo) | OK – DELETE: error #1451 (clave foránea); UPDATE: error #4025 (`chk_producto_stock_actual`) | CP-15a.png, CP-15b.png |
| CP-16 | N | Cambio de stock desde Editar | Editar AUD-001 (stock 30) y cambiar el stock actual a 25 | Mensaje "Producto actualizado correctamente..."; el stock queda en 25 y en Movimientos aparece una salida de 5 con la observación "Ajuste desde la edición del producto" | OK – stock 30 → 25; en el historial aparece "Salida −5 · Ajuste desde la edición del producto" con el usuario Administrador TecnoStock | CP-16.png |

## Relación con las reglas de negocio

| Regla del caso | Casos |
|---|---|
| 1. El código de producto no se repite | CP-05 |
| 2. Precio, stock y cantidad no pueden ser negativos | CP-07, CP-15 |
| 3. Todo movimiento registra fecha, tipo, cantidad, producto y usuario | CP-14, CP-16 |
| 4. Una salida no puede dejar el stock bajo cero | CP-12, CP-13 |
| 5. Un producto con movimientos se desactiva, no se elimina | CP-10, CP-15 |
| 6. El stock se actualiza automáticamente | CP-11, CP-12, CP-16 |

## Resumen

| Total de casos | OK | FALLA | Pendientes |
|---|---|---|---|
| 16 | 16 | 0 | 0 |
