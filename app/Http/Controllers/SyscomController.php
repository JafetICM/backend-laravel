<?php
// C:\Users\dell\nombre-proyecto\backend-laravel\app\Http\Controllers\SyscomController.php
namespace App\Http\Controllers;

use App\Services\SyscomService;
use App\Services\ReporteFacturasService;
use App\Services\CotizacionExcelService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
class SyscomController extends Controller
{
    protected $syscom;

    // Constructor donde se inyecta el servicio SyscomService
    public function __construct(SyscomService $syscom, CotizacionExcelService $cotizacionExcel, ReporteFacturasService $reporteService)
    {
        $this->syscom = $syscom;
        $this->cotizacionExcel = $cotizacionExcel;
        $this->reporteService = $reporteService;
    }

    // Obtener todas las categorías
    public function categorias()
    {
        try {
            $categorias = $this->syscom->getCategorias(); // Llamar al servicio para obtener categorías
            return response()->json($categorias)
                             ->header('Access-Control-Allow-Origin', '*');
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener las categorías', 'message' => $e->getMessage()], 500);
        }
    }

    // Obtener categoría por ID
    public function categoriaPorId($id)
    {
        try {
            $categoria = $this->syscom->getCategoriaPorId($id); // Llamar al servicio para obtener la categoría por ID
            return response()->json($categoria)
                             ->header('Access-Control-Allow-Origin', '*');
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener la categoría', 'message' => $e->getMessage()], 500);
        }
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////
    //Controles del carrito.
    // ----------------------------
    // Direcciones.
    // ----------------------------

    public function obtenerDirecciones()
    {
        return response()->json($this->syscom->obtenerDirecciones());
    }

    public function insertarDireccion(Request $request)
    {
        return response()->json($this->syscom->insertarDireccion($request->all()));
    }

    public function actualizarDireccion(Request $request, $id)
    {
        return response()->json($this->syscom->actualizarDireccion($id, $request->all()));
    }

    public function eliminarDireccion($id)
    {
        return response()->json($this->syscom->eliminarDireccion($id));
    }

    // ----------------------------
    // Extras (paises, estados, colonias, etc.)
    // ----------------------------

    public function obtenerPaises()
    {
        return response()->json($this->syscom->obtenerPaises());
    }

    public function obtenerEstados($cp)
    {
        return response()->json($this->syscom->obtenerEstados($cp));
    }

    public function obtenerColonias($cp)
    {
        return response()->json($this->syscom->obtenerColonias($cp));
    }

    public function formasPago()
    {
        return response()->json($this->syscom->obtenerFormasPago());
    }

    public function obtenerFleteras()
    {
        return response()->json($this->syscom->obtenerFleteras());
    }

    public function obtenerSucursales()
    {
        return response()->json($this->syscom->obtenerSucursales());
    }

    public function obtenerCFDI()
    {
        return response()->json($this->syscom->obtenerCFDI());
    }

    // Obtener stock por sucursal de un producto específico
    public function obtenerStockPorSucursal($productoId)
    {
        try {
            \Log::info('Obteniendo stock por sucursal para producto: ' . $productoId);

            // Obtener el producto completo
            $producto = $this->syscom->obtenerProductoPorId($productoId);

            if (isset($producto['error'])) {
                \Log::error('Error al obtener producto: ' . json_encode($producto));
                return response()->json([
                    'error' => 'Error al obtener el producto',
                    'message' => $producto['message'] ?? 'Error desconocido'
                ], 500)->header('Access-Control-Allow-Origin', '*');
            }

            // Obtener las sucursales disponibles
            $sucursales = $this->syscom->obtenerSucursales();

            if (isset($sucursales['error'])) {
                \Log::error('Error al obtener sucursales: ' . json_encode($sucursales));
                return response()->json([
                    'error' => 'Error al obtener las sucursales',
                    'message' => $sucursales['message'] ?? 'Error desconocido'
                ], 500)->header('Access-Control-Allow-Origin', '*');
            }

            // Preparar el resultado con stock por sucursal
            $stockPorSucursal = [];

            if (isset($producto['inventarios']) && is_array($producto['inventarios'])) {
                foreach ($producto['inventarios'] as $inventario) {
                    if (isset($inventario['sucursal']) && isset($inventario['stock'])) {
                        $stockPorSucursal[] = [
                            'sucursal' => $inventario['sucursal'],
                            'stock' => $inventario['stock']
                        ];
                    }
                }
            }

            // Si no hay inventarios específicos, usar el total_existencia distribuido
            if (empty($stockPorSucursal) && isset($producto['total_existencia']) && $producto['total_existencia'] > 0) {
                $totalSucursales = count($sucursales);
                $stockPorSucursal = $sucursales.map(function($sucursal) use ($producto, $totalSucursales) {
                    return [
                        'sucursal' => $sucursal['nombre'] ?? $sucursal,
                        'stock' => $producto['total_existencia']
                    ];
                });
            }

            \Log::info('Stock por sucursal obtenido: ' . json_encode($stockPorSucursal));

            return response()->json([
                'producto_id' => $productoId,
                'producto_nombre' => $producto['titulo'] ?? 'Producto',
                'stock_por_sucursal' => $stockPorSucursal,
                'total_existencia' => $producto['total_existencia'] ?? 0
            ])->header('Access-Control-Allow-Origin', '*');

        } catch (\Exception $e) {
            \Log::error('Error al obtener stock por sucursal: ' . $e->getMessage());
            return response()->json([
                'error' => 'Error al obtener el stock por sucursal',
                'message' => $e->getMessage()
            ], 500)->header('Access-Control-Allow-Origin', '*');
        }
    }

    // ----------------------------
    // Las Facturas..
    // ----------------------------
    public function obtenerFacturas(Request $request)
    {
        try {
            $filtros = $request->all();
            $facturas = $this->syscom->obtenerFacturas($filtros);

            return response()->json($facturas)
                ->header('Access-Control-Allow-Origin', '*');
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener las facturas', 'message' => $e->getMessage()], 500);
        }
    }

    public function obtenerFacturaPorId($id)
    {
        try {
            // Decodificar el ID que viene URL encoded
            $decodedId = urldecode($id);
            \Log::info('Obteniendo factura con ID: ' . $decodedId);

            $factura = $this->syscom->obtenerFacturaPorId($decodedId);

            \Log::info('Factura obtenida: ' . json_encode($factura));

            return response()->json($factura)
                ->header('Access-Control-Allow-Origin', '*');
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener la factura', 'message' => $e->getMessage()], 500);
        }
    }

            // Generar reporte de facturas en Excel
    public function generarReporteFacturas(Request $request)
    {
        try {
            // Obtener filtros de la request
            $filtros = $request->all();

            // Log para debugging
            \Log::info('Iniciando generación de reporte con filtros: ' . json_encode($filtros));

            // Obtener facturas (por ahora solo la primera página para probar)
            $todasLasFacturas = [];
            $pagina = 1;

            try {
                \Log::info("Procesando página {$pagina} de facturas");

                $filtros['pagina'] = $pagina;
                $resultado = $this->syscom->obtenerFacturas($filtros);

                if (isset($resultado['error'])) {
                    \Log::error('Error al obtener facturas de página ' . $pagina . ': ' . json_encode($resultado));
                    return response()->json([
                        'error' => 'Error al obtener las facturas',
                        'message' => $resultado['message'] ?? 'Error desconocido en página ' . $pagina
                    ], 500)->header('Access-Control-Allow-Origin', '*');
                }

                $facturasPagina = $resultado['facturas'] ?? [];
                $totalPaginas = $resultado['paginas'] ?? 1;

                \Log::info("Página {$pagina}: " . count($facturasPagina) . " facturas obtenidas (Total páginas: {$totalPaginas})");

                if (!empty($facturasPagina)) {
                    $todasLasFacturas = $facturasPagina;
                }

            } catch (\Exception $e) {
                \Log::error('Error en página ' . $pagina . ': ' . $e->getMessage());
                return response()->json([
                    'error' => 'Error al procesar página ' . $pagina,
                    'message' => $e->getMessage()
                ], 500)->header('Access-Control-Allow-Origin', '*');
            }

            \Log::info('Total de facturas obtenidas de todas las páginas: ' . count($todasLasFacturas));

            if (empty($todasLasFacturas)) {
                return response()->json([
                    'error' => 'No hay facturas para generar el reporte',
                    'message' => 'No se encontraron facturas con los filtros aplicados'
                ], 404)->header('Access-Control-Allow-Origin', '*');
            }

            // Generar el archivo CSV con todas las facturas
            \Log::info('Iniciando generación de CSV con ' . count($todasLasFacturas) . ' facturas');

            try {
                $archivoExcel = $this->reporteService->generarReporteFacturas($todasLasFacturas);

                if (!$archivoExcel || !file_exists($archivoExcel)) {
                    throw new \Exception('No se pudo generar el archivo CSV');
                }

                // Verificar que el archivo no esté vacío
                if (filesize($archivoExcel) === 0) {
                    throw new \Exception('El archivo CSV generado está vacío');
                }

            } catch (\Exception $e) {
                \Log::error('Error al generar CSV: ' . $e->getMessage());
                return response()->json([
                    'error' => 'Error al generar el archivo CSV',
                    'message' => $e->getMessage()
                ], 500)->header('Access-Control-Allow-Origin', '*');
            }

            // Obtener el nombre del archivo
            $nombreArchivo = 'reporte_facturas_' . date('Y-m-d_H-i-s') . '.csv';

            \Log::info('Reporte generado exitosamente: ' . $nombreArchivo . ' con ' . count($todasLasFacturas) . ' facturas');

            // Retornar el archivo para descarga
            return response()->download($archivoExcel, $nombreArchivo, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $nombreArchivo . '"',
            ])->deleteFileAfterSend(true);

        } catch (\Exception $e) {
            \Log::error('Error general en generarReporteFacturas: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'error' => 'Error al generar el reporte',
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ], 500)->header('Access-Control-Allow-Origin', '*');
        }
    }

    // ----------------------------
    // Las Marcas
    // ----------------------------

    public function obtenerMarcas()
    {
        return response()->json($this->syscom->obtenerMarcas());
    }

    public function obtenerMarcaPorId($id)
    {
        return response()->json($this->syscom->obtenerMarcaPorId($id));
    }

    public function obtenerProductosDeMarca($id)
    {
        return response()->json($this->syscom->obtenerProductosDeMarca($id));
    }

    // ----------------------------
    // Los Productos
    // ----------------------------
    public function obtenerProductoPorId($id)
    {
        return response()->json($this->syscom->obtenerProductoPorId($id));
    }

    public function obtenerRelacionados($id)
    {
        return response()->json($this->syscom->obtenerProductosRelacionados($id));
    }

    public function obtenerAccesorios($id)
    {
        return response()->json($this->syscom->obtenerAccesoriosDelProducto($id));
    }

    // Backend: SyscomController.php
    public function buscarProductos(Request $request)
    {
        try {
            $filtros = $request->all();

            // Si viene un categoria_id, lo convertimos al formato que espera la API de SYSCOM
            if ($request->has('categoria_id')) {
                $filtros['categoria'] = $request->categoria_id;
                unset($filtros['categoria_id']);
            }

            $resultados = $this->syscom->buscarProductos($filtros);

            return response()->json($resultados)
                            ->header('Access-Control-Allow-Origin', '*');
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al buscar productos',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // ----------------------------
    // Tipos de cambio
    // ----------------------------

    public function tipoCambio()
    {
        return response()->json($this->syscom->obtenerTipoCambio());
    }

    // ----------------------------
    // Resumen del carrito
    // ----------------------------

    public function obtenerResumenCarrito(Request $request)
    {
        try {
            $datos = $request->all();
            $resumen = $this->syscom->obtenerResumenCarrito($datos);
            return response()->json($resumen);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener el resumen del carrito', 'message' => $e->getMessage()], 500);
        }
    }



    // ----------------------------
    // Generar cotización Excel
    // ----------------------------

    public function generarCotizacionExcel(Request $request)
    {
        try {
            \Log::info('Iniciando generación de cotización Excel');

            $datos = $request->all();
            \Log::info('Datos recibidos: ' . json_encode($datos));
            \Log::info('Estructura de datos: ' . json_encode(array_keys($datos)));

            // Log específico para la fletera
            if (isset($datos['fletera'])) {
                \Log::info('Fletera recibida en controlador:', [
                    'fletera' => $datos['fletera'],
                    'tipo' => gettype($datos['fletera']),
                    'es_array' => is_array($datos['fletera']),
                    'es_object' => is_object($datos['fletera'])
                ]);
            } else {
                \Log::warning('No se recibió fletera en los datos');
            }

            if (isset($datos['productos'])) {
                \Log::info('Número de productos: ' . count($datos['productos']));
                \Log::info('Primer producto: ' . json_encode($datos['productos'][0] ?? 'no existe'));
            }

            // Validar datos requeridos
            if (empty($datos['productos']) || !is_array($datos['productos'])) {
                \Log::error('Los productos no son un array válido: ' . json_encode($datos['productos'] ?? 'no definido'));
                return response()->json([
                    'error' => 'No hay productos válidos en el carrito',
                    'message' => 'El carrito está vacío o los datos son inválidos'
                ], 400)->header('Access-Control-Allow-Origin', '*');
            }

            // Usar directamente los datos del carrito sin hacer llamadas adicionales a la API
            $productosConInfo = [];
            \Log::info('Iniciando procesamiento de ' . count($datos['productos']) . ' productos');

            foreach ($datos['productos'] as $index => $producto) {
                \Log::info("Procesando producto {$index}: " . json_encode($producto));
                // Validar que el producto sea un array
                if (!is_array($producto)) {
                    \Log::warning("Producto {$index} no es un array válido: " . json_encode($producto));
                    continue;
                }

                // Obtener ID de manera segura
                $productoId = $producto['id'] ?? $producto['codigo'] ?? $producto['producto_id'] ?? "PROD-{$index}";

                // Convertir a string si no lo es
                if (!is_string($productoId)) {
                    $productoId = (string)$productoId;
                }

                $productosConInfo[] = [
                    'id' => $productoId,
                    'descripcion' => $producto['descripcion'] ?? ('Producto ' . $productoId),
                    'marca' => $producto['marca'] ?? '',
                    'modelo' => $producto['modelo'] ?? '',
                    'imagen' => $producto['imagen'] ?? '', // Usar la imagen del carrito
                    'cantidad' => is_numeric($producto['cantidad'] ?? 0) ? (int)($producto['cantidad']) : 1,
                    'precio_unitario' => is_numeric($producto['precio_unitario'] ?? 0) ? (float)($producto['precio_unitario']) : 0
                ];
            }

            $datos['productos'] = $productosConInfo;
            \Log::info('Productos procesados: ' . json_encode($productosConInfo));

            \Log::info('Generando archivo Excel con ' . count($productosConInfo) . ' productos');

            // Generar el archivo Excel
            $resultado = $this->cotizacionExcel->generarCotizacion($datos);

            \Log::info('Archivo Excel generado exitosamente: ' . $resultado['filename']);

            return response()->json([
                'success' => true,
                'message' => 'Cotización Excel generada exitosamente',
                'filename' => $resultado['filename'],
                'url' => $resultado['url']
            ])->header('Access-Control-Allow-Origin', '*');

        } catch (\Exception $e) {
            \Log::error('Error al generar cotización Excel: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'error' => 'Error al generar la cotización Excel',
                'message' => $e->getMessage()
            ], 500)->header('Access-Control-Allow-Origin', '*');
        }
    }

    // ----------------------------
    // Generar pedido
    // ----------------------------

    public function generarPedido(Request $request)
    {
        try {
            \Log::info('Iniciando generación de pedido');
            $datos = $request->all();

            // Validar datos requeridos
            if (empty($datos['productos']) || !is_array($datos['productos'])) {
                return response()->json([
                    'error' => 'Datos de pedido inválidos',
                    'message' => 'No hay productos en el pedido'
                ], 400)->header('Access-Control-Allow-Origin', '*');
            }

            $resultado = $this->syscom->generarPedido($datos);
            \Log::info('Resultado de generación de pedido:', ['resultado' => $resultado]);

                        // Si hay un error explícito y no hay datos de resumen
            if (isset($resultado['error']) && empty($resultado['resumen'])) {
                return response()->json($resultado, 400)
                    ->header('Access-Control-Allow-Origin', '*');
            }

            // Si tenemos datos del pedido
            if (isset($resultado['resumen']) || isset($resultado['id'])) {
                $responseData = [
                    'success' => true,
                    'message' => 'Pedido generado exitosamente',
                    'id' => $resultado['id'] ?? $resultado['resumen']['folio'] ?? null,
                    'datos' => [
                        'folio' => $resultado['resumen']['folio'] ?? null,
                        'total' => $resultado['resumen']['total'] ?? null,
                        'subtotal' => $resultado['resumen']['subtotal'] ?? null,
                        'iva' => $resultado['resumen']['iva'] ?? null,
                        'estado' => $resultado['resumen']['estado'] ?? null,
                        'fecha' => $resultado['resumen']['fecha'] ?? date('Y-m-d H:i:s')
                    ]
                ];

                \Log::info('Pedido generado exitosamente:', $responseData);
                return response()->json($responseData)
                    ->header('Access-Control-Allow-Origin', '*');
            } else {
                \Log::warning('Respuesta sin datos suficientes:', $resultado);
                return response()->json([
                    'error' => 'Respuesta incompleta del servidor',
                    'message' => 'No se pudo obtener la confirmación del pedido'
                ], 400)->header('Access-Control-Allow-Origin', '*');
            }

        } catch (\Exception $e) {
            \Log::error('Error al generar pedido: ' . $e->getMessage());
            return response()->json([
                'error' => 'Error al generar el pedido',
                'message' => $e->getMessage()
            ], 500)->header('Access-Control-Allow-Origin', '*');
        }
    }

    // ----------------------------
    // Generar cotización Excel de factura
    // ----------------------------

    public function generarCotizacionFacturaExcel(Request $request)
    {
        try {
            \Log::info('Iniciando generación de cotización Excel de factura');

            $datos = $request->all();
            \Log::info('Datos de factura recibidos: ' . json_encode($datos));
            \Log::info('Productos recibidos: ' . json_encode($datos['productos'] ?? []));

            // Validar datos requeridos
            if (empty($datos['productos'])) {
                return response()->json([
                    'error' => 'No hay productos en la factura',
                    'message' => 'La factura no contiene productos'
                ], 400)->header('Access-Control-Allow-Origin', '*');
            }

            // Validar que cada producto tenga al menos un ID
            foreach ($datos['productos'] as $index => $producto) {
                if (!isset($producto['id']) && !isset($producto['codigo']) && !isset($producto['producto_id'])) {
                    \Log::warning("Producto {$index} sin ID: " . json_encode($producto));
                }
            }

            // Preparar los datos para la cotización
            $datosCotizacion = [
                'folio_factura' => $datos['folio_factura'] ?? '',
                'fecha' => $datos['fecha'] ?? '',
                'direccion' => $datos['direccion'] ?? [],
                'productos' => $datos['productos'],
                'subtotal' => $datos['subtotal'] ?? 0,
                'iva' => $datos['iva'] ?? 0,
                'total' => $datos['total'] ?? 0,
                'estatus' => $datos['estatus'] ?? '',
                'folio_pedido' => $datos['folio_pedido'] ?? ''
            ];

            \Log::info('Generando archivo Excel de factura con ' . count($datos['productos']) . ' productos');

            // Generar el archivo Excel usando el servicio existente
            $resultado = $this->cotizacionExcel->generarCotizacion($datosCotizacion);

            \Log::info('Archivo Excel de factura generado exitosamente: ' . $resultado['filename']);

            return response()->json([
                'success' => true,
                'message' => 'Cotización Excel de factura generada exitosamente',
                'filename' => $resultado['filename'],
                'url' => $resultado['url']
            ])->header('Access-Control-Allow-Origin', '*');

        } catch (\Exception $e) {
            \Log::error('Error al generar cotización Excel de factura: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'error' => 'Error al generar la cotización Excel de factura',
                'message' => $e->getMessage()
            ], 500)->header('Access-Control-Allow-Origin', '*');
        }
    }

    // ----------------------------
    // Descargar facturas por mes
    // ----------------------------

        public function descargarFacturasPorMes(Request $request)
    {
        try {
            $mes = $request->input('mes');
            $anio = $request->input('anio', date('Y'));

            \Log::info("Descargando facturas para mes: {$mes}, año: {$anio}");

            // Validar que el mes sea válido
            if (!$mes || !is_numeric($mes) || $mes < 1 || $mes > 12) {
                return response()->json([
                    'error' => 'Mes inválido',
                    'message' => 'El mes debe ser un número entre 1 y 12'
                ], 400)->header('Access-Control-Allow-Origin', '*');
            }

            // Obtener todas las facturas del año y filtrar por mes después
            $filtros = [
                'anio' => $anio,
                'busqueda' => '',
                'pagina' => 1
            ];

            \Log::info("Filtros aplicados: " . json_encode($filtros));

            $resultado = $this->syscom->obtenerFacturas($filtros);

            \Log::info("Respuesta de SyscomService: " . json_encode($resultado));

            if (isset($resultado['error'])) {
                \Log::error('Error al obtener facturas: ' . json_encode($resultado));
                return response()->json([
                    'error' => 'Error al obtener las facturas',
                    'message' => $resultado['message'] ?? 'Error desconocido'
                ], 500)->header('Access-Control-Allow-Origin', '*');
            }

            $todasLasFacturas = $resultado['facturas'] ?? [];
            \Log::info("Total de facturas obtenidas para el año {$anio}: " . count($todasLasFacturas));

            // Filtrar facturas por mes
            $facturas = [];
            foreach ($todasLasFacturas as $factura) {
                try {
                    $fechaFactura = $factura['fecha'] ?? '';
                    if (!empty($fechaFactura)) {
                        $date = new \DateTime($fechaFactura);
                        $mesFactura = $date->format('n'); // Mes sin ceros iniciales (1-12)

                        if ($mesFactura == $mes) {
                            $facturas[] = $factura;
                        }
                    }
                } catch (\Exception $e) {
                    \Log::warning("Error procesando fecha de factura: " . $fechaFactura . " - " . $e->getMessage());
                    continue;
                }
            }

            \Log::info("Facturas filtradas para mes {$mes}/{$anio}: " . count($facturas));

            if (empty($facturas)) {
                $meses = [
                    '1' => 'Enero', '2' => 'Febrero', '3' => 'Marzo', '4' => 'Abril',
                    '5' => 'Mayo', '6' => 'Junio', '7' => 'Julio', '8' => 'Agosto',
                    '9' => 'Septiembre', '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre'
                ];
                $nombreMes = $meses[$mes] ?? "Mes {$mes}";

                return response()->json([
                    'error' => 'No hay facturas para el mes seleccionado',
                    'message' => "No se encontraron facturas para {$nombreMes} del {$anio}"
                ], 404)->header('Access-Control-Allow-Origin', '*');
            }

            // Generar CSV con las facturas del mes
            $archivoCSV = $this->generarCSVFacturasPorMes($facturas, $mes, $anio);

            $nombreArchivo = "facturas_{$mes}_{$anio}_" . date('Y-m-d_H-i-s') . '.csv';

            return response()->download($archivoCSV, $nombreArchivo, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $nombreArchivo . '"',
            ])->deleteFileAfterSend(true);

        } catch (\Exception $e) {
            \Log::error('Error al descargar facturas por mes: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'error' => 'Error al generar el archivo CSV',
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ], 500)->header('Access-Control-Allow-Origin', '*');
        }
    }

        private function generarCSVFacturasPorMes($facturas, $mes, $anio)
    {
        try {
            \Log::info("Generando CSV para " . count($facturas) . " facturas");

            $tempFile = tempnam(sys_get_temp_dir(), 'facturas_mes_');
            if (!$tempFile) {
                throw new \Exception('No se pudo crear archivo temporal');
            }

            $handle = fopen($tempFile, 'w');
            if (!$handle) {
                throw new \Exception('No se pudo abrir archivo temporal para escritura');
            }

            // Escribir BOM para UTF-8
            fwrite($handle, "\xEF\xBB\xBF");

            // Headers del CSV
            $headers = [
                'Folio Factura',
                'Folio Pedido',
                'Fecha',
                'Moneda',
                'Subtotal',
                'IVA',
                'Total',
                'Estatus',
                'Forma de Pago'
            ];
            fputcsv($handle, $headers);

            // Datos de las facturas
            foreach ($facturas as $factura) {
                try {
                    $row = [
                        $factura['folio_factura'] ?? '',
                        $factura['folio_pedido'] ?? '',
                        $this->formatearFechaCSV($factura['fecha'] ?? ''),
                        $factura['moneda'] ?? 'MXN',
                        $factura['subtotal'] ?? 0,
                        $factura['iva'] ?? 0,
                        $factura['total'] ?? 0,
                        $factura['estatus'] ?? '',
                        $factura['forma_pago'] ?? 'Transferencia'
                    ];
                    fputcsv($handle, $row);
                } catch (\Exception $e) {
                    \Log::warning("Error procesando factura: " . json_encode($factura) . " - " . $e->getMessage());
                    // Continuar con la siguiente factura
                    continue;
                }
            }

            fclose($handle);

            // Verificar que el archivo se creó correctamente
            if (!file_exists($tempFile) || filesize($tempFile) === 0) {
                throw new \Exception('El archivo CSV no se creó correctamente o está vacío');
            }

            \Log::info("CSV generado exitosamente: " . $tempFile . " (tamaño: " . filesize($tempFile) . " bytes)");
            return $tempFile;

        } catch (\Exception $e) {
            \Log::error('Error en generarCSVFacturasPorMes: ' . $e->getMessage());
            throw $e;
        }
    }

        private function formatearFechaCSV($fecha)
    {
        if (empty($fecha)) {
            return date('d/m/Y H:i:s');
        }

        try {
            // Intentar diferentes formatos de fecha
            $date = null;

            // Formato ISO
            if (preg_match('/^\d{4}-\d{2}-\d{2}/', $fecha)) {
                $date = new \DateTime($fecha);
            }
            // Formato dd/mm/yyyy
            elseif (preg_match('/^\d{2}\/\d{2}\/\d{4}/', $fecha)) {
                $date = \DateTime::createFromFormat('d/m/Y H:i:s', $fecha);
            }
            // Formato dd-mm-yyyy
            elseif (preg_match('/^\d{2}-\d{2}-\d{4}/', $fecha)) {
                $date = \DateTime::createFromFormat('d-m-Y H:i:s', $fecha);
            }
            // Otros formatos
            else {
                $date = new \DateTime($fecha);
            }

            if ($date) {
                return $date->format('d/m/Y H:i:s');
            } else {
                return date('d/m/Y H:i:s');
            }
        } catch (\Exception $e) {
            \Log::warning("Error formateando fecha: {$fecha} - " . $e->getMessage());
            return date('d/m/Y H:i:s');
        }
    }
}
