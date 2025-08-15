<?php
// c:\Users\dell\nombre-proyecto/backend-laravel\routes\web.php
use App\Http\Controllers\SyscomController;

//Rutas de las categorías.
Route::get('/categorias-syscom', [SyscomController::class, 'categorias']);
Route::get('/categorias-syscom/{id}', [SyscomController::class, 'categoriaPorId']);

//Rutas del carritzo.
Route::prefix('carrito')->group(function () {
    Route::get('/', [SyscomController::class, 'verCarrito']); //Ver el carrito
    Route::post('/agregar', [SyscomController::class, 'agregarProducto']); //Agregar un producto al carrito
    Route::delete('/eliminar', [SyscomController::class, 'eliminarProducto']); //Eliminar un producto del carrito
//Direcciones
    Route::post('/generar', [SyscomController::class, 'generarPedido']); //Generar el pedido
    Route::post('/resumen', [SyscomController::class, 'obtenerResumenCarrito']); //Obtener resumen del carrito
    Route::post('/cotizacion-excel', [SyscomController::class, 'generarCotizacionExcel']); //Generar cotización en Excel
    Route::get('/direcciones', [SyscomController::class, 'obtenerDirecciones']); //Obtener las direcciones
    Route::post('/direcciones', [SyscomController::class, 'insertarDireccion']); //Insertar una direccion
    Route::post('/direcciones/{id}', [SyscomController::class, 'actualizarDireccion']); //Actualizar una direccion
    Route::delete('/direcciones/{id}', [SyscomController::class, 'eliminarDireccion']); //Eliminar una direccion
//Paises
    Route::get('/paises', [SyscomController::class, 'obtenerPaises']); //Obtener los paises
    Route::get('/estados/{cp}', [SyscomController::class, 'obtenerEstados']); //Obtener los estados
    Route::get('/colonias/{cp}', [SyscomController::class, 'obtenerColonias']); //Obtener las colonias
    Route::get('/pago', [SyscomController::class, 'formasPago']); //Obtener las formas de pago
    Route::get('/fleteras', [SyscomController::class, 'obtenerFleteras']); //Obtener las fleteras
    Route::get('/sucursales', [SyscomController::class, 'obtenerSucursales']); //Obtener las sucursales
    Route::get('/cfdi', [SyscomController::class, 'obtenerCFDI']); //Obtener los CFDI
});

//Rutas de las facuras.
Route::get('/facturas', [SyscomController::class, 'obtenerFacturas']);
Route::get('/facturas/{id}', [SyscomController::class, 'obtenerFacturaPorId'])->where('id', '.*');
Route::post('/facturas/reporte', [SyscomController::class, 'generarReporteFacturas']);
Route::post('/facturas/descargar-mes', [SyscomController::class, 'descargarFacturasPorMes']);
Route::get('/facturas/{id}/pdf', [SyscomController::class, 'generarFacturaPDF'])->where('id', '.*');
Route::post('/facturas/{id}/cotizacion-excel', [SyscomController::class, 'generarCotizacionFacturaExcel'])->where('id', '.*');

    // Ruta de prueba para verificar que el servidor funciona
    Route::get('/test-server', function() {
        return response()->json(['status' => 'ok', 'message' => 'Servidor funcionando correctamente'])
            ->header('Access-Control-Allow-Origin', '*');
    });

    // Ruta de prueba para la cotización
    Route::get('/test-cotizacion', function() {
        return response()->json([
            'status' => 'ok',
            'message' => 'Endpoint de cotización funcionando correctamente',
            'timestamp' => now()->toISOString()
        ])->header('Access-Control-Allow-Origin', '*');
    });

//Rutas de las marcas.
    Route::get('/marcas', [SyscomController::class, 'obtenerMarcas']);
    Route::get('/marcas/{id}', [SyscomController::class, 'obtenerMarcaPorId']);
    Route::get('/marcas/{id}/productos', [SyscomController::class, 'obtenerProductosDeMarca']);

//Rutas de los productos.
    Route::get('/productos', [SyscomController::class, 'buscarProductos'])->name('buscarProductos');
    Route::get('/productos/{id}', [SyscomController::class, 'obtenerProductoPorId']);
    Route::get('/productos/{id}/relacionados', [SyscomController::class, 'obtenerRelacionados']);
    Route::get('/productos/{id}/accesorios', [SyscomController::class, 'obtenerAccesorios']);
    Route::get('/productos/{id}/stock-sucursales', [SyscomController::class, 'obtenerStockPorSucursal']);

//Rutas de los Tipos de cambio.
    Route::get('/tipocambio', [SyscomController::class, 'tipoCambio']);
