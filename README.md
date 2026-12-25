# Conector de productos para WooCommerce

Plugin que sincroniza productos, precios y stock desde un CSV o una API. Es una demo con datos inventados.

## Qué hace

- Crea los productos nuevos y actualiza nombre, precio y stock de los existentes, identificados por SKU.
- Modo simulación: muestra los cambios sin guardarlos.
- Pantalla en el panel, registro de las últimas 20 ejecuciones y sincronización automática desde la API.
- No borra productos, no toca los que no vienen en el origen y no gestiona fotos ni variaciones.

## Instalación

Requisitos: Docker Desktop abierto y Node.js.

```bash
npm install
npm start
```

La primera vez tarda varios minutos. La tienda queda en http://localhost:8888 y el panel en http://localhost:8888/wp-admin, con el usuario y la contraseña por defecto de `wp-env`.

Para pararla: `npm stop`.

## Demo

1. Entra en el panel y abre **WooCommerce → Conector de productos**.
2. En **Sincronizar ahora**, elige `conector-productos/samples/productos.csv` y pulsa **Simular**. El registro anuncia 6 productos nuevos, sin crearlos.
3. Vuelve a elegir el fichero y pulsa **Sincronizar**. Los 6 aparecen en http://localhost:8888/shop/.
4. Guarda como dirección de la API `http://wordpress/wp-content/api-demo/productos.json`.
5. Cambia un precio en `dev/api/productos.json` y pulsa **Sincronizar** sin elegir fichero. Solo se actualiza ese producto.
6. Elige una frecuencia en **Automática** y guarda. WordPress lanza la tarea cuando alguien visita la web, así que el horario es aproximado.

La tienda nueva está en modo «coming soon»: para ver los productos hay que haber entrado en el panel.

La dirección de la API usa `wordpress` y no `localhost` porque la petición sale desde dentro de Docker.

## Línea de comandos

```bash
npm run wp -- conector-productos importar wp-content/plugins/conector-productos/samples/productos.csv --simular
npm run wp -- conector-productos importar http://wordpress/wp-content/api-demo/productos.json
```

## Formato de los datos

El CSV va en UTF-8, separado por coma o punto y coma:

```csv
sku,name,price,stock
DEMO-001,Taza de cerámica 350 ml,8.50,40
```

La API devuelve una lista JSON con los mismos campos:

```json
[{ "sku": "DEMO-001", "name": "Taza de cerámica 350 ml", "price": 8.50, "stock": 40 }]
```

El SKU no puede repetirse, el precio admite hasta 2 decimales y el stock es un entero. Las filas con errores se descartan con su motivo y las demás se importan.

## Pruebas

Con la tienda arrancada:

```bash
npm test
npm run test:tienda
```

## Estructura

- `conector-productos/`: el plugin, con sus pruebas y el CSV de ejemplo.
- `dev/`: API de ejemplo y ajustes solo para la tienda local.
