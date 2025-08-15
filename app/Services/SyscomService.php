<?php
//backend-laravel/app/Services/SyscomService.php
namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SyscomService
{
    protected $baseUrl;
    protected $token;

    public function __construct()
    {
        // Definir la URL base del servicio y el token de autenticación
        $this->baseUrl = config('services.syscom.url');
        $this->token = $this->obtenerToken();
    }

    // Obtiene el token de acceso y lo cachea por 30 días (ajusta según la expiración real)
    private function obtenerToken()
    {
        return Cache::remember('syscom_token', 60 * 60 * 24 * 30, function () {
            $response = Http::asForm()->post('https://developers.syscom.mx/oauth/token', [
                'client_id' => config('services.syscom.client_id'),
                'client_secret' => config('services.syscom.client_secret'),
                'grant_type' => 'client_credentials',
            ]);

            if ($response->successful()) {
                return $response->json()['access_token'];
            }

            throw new \Exception('No se pudo obtener el token de SYSCOM');
        });
    }

    // Obtener todas las categorías con cache
    public function getCategorias()
    {
        return Cache::remember('syscom_categorias', 60 * 60 * 24, function () {
        return Http::withToken($this->token)
                ->timeout(30)
                ->retry(3, 1000)
            ->get("{$this->baseUrl}/categorias")
            ->json();
        });
    }

    // Obtener una categoría por su ID con cache
    public function getCategoriaPorId($id)
    {
        return Cache::remember("syscom_categoria_{$id}", 60 * 60 * 24, function () use ($id) {
        $response = Http::withToken($this->token)
            ->get("{$this->baseUrl}/categorias/{$id}");

        if ($response->successful()) {
            return $response->json();
        }

        return ['error' => 'Error al obtener la categoría', 'status' => $response->status()];
        });
    }


    // POST para generar un pedido
        public function generarPedido($datos)
    {
        try {
            \Log::info('Token de autenticación:', ['token' => $this->token]);
            \Log::info('URL de la petición:', ['url' => "{$this->baseUrl}/carrito/generar"]);
            \Log::info('Generando pedido con datos:', ['datos' => $datos]);

            // Validar datos críticos
            if (empty($datos['productos'])) {
                \Log::error('Error: No hay productos en el pedido');
                return ['error' => 'Error al generar el pedido', 'message' => 'No hay productos en el pedido'];
            }

            if (empty($datos['direccion'])) {
                \Log::error('Error: No hay dirección de envío');
                return ['error' => 'Error al generar el pedido', 'message' => 'Falta la dirección de envío'];
            }

            if (empty($datos['metodo_pago'])) {
                \Log::error('Error: No hay método de pago seleccionado');
                return ['error' => 'Error al generar el pedido', 'message' => 'Falta el método de pago'];
            }

            // Hacer la petición a SYSCOM
            $response = Http::withToken($this->token)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json'
                ])
                ->post("{$this->baseUrl}/carrito/generar", $datos);

            // Registrar la respuesta completa
            \Log::info('Respuesta HTTP completa:', [
                'status' => $response->status(),
                'headers' => $response->headers(),
                'body' => $response->body()
            ]);

            $resultado = $response->json();
            \Log::info('Respuesta de SYSCOM al generar pedido:', ['respuesta' => $resultado]);

                        // Log de la respuesta completa para debugging
            \Log::info('Respuesta completa de SYSCOM:', [
                'status' => $response->status(),
                'headers' => $response->headers(),
                'body' => $resultado
            ]);

            // Si hay datos en la respuesta, considerarla exitosa incluso con status 400
            if ($response->successful() || (!empty($resultado['cliente']) && !empty($resultado['resumen']))) {
                // Extraer información relevante
                $pedidoInfo = [
                    'id' => $resultado['id'] ?? $resultado['folio'] ?? $resultado['pedido_id'] ?? $resultado['orden_id'] ?? null,
                    'cliente' => $resultado['cliente'] ?? [],
                    'resumen' => $resultado['resumen'] ?? [],
                    'datos_entrega' => $resultado['datos_entrega'] ?? [],
                    'productos' => $resultado['productos'] ?? []
                ];

                if (!$pedidoInfo['id'] && isset($resultado['resumen']['folio'])) {
                    $pedidoInfo['id'] = $resultado['resumen']['folio'];
                }

                \Log::info('Pedido procesado exitosamente:', $pedidoInfo);
                return $pedidoInfo;
            } else {
                \Log::error('Error al generar pedido:', ['status' => $response->status(), 'body' => $resultado]);
                return [
                    'error' => 'Error al generar el pedido',
                    'message' => $resultado['message'] ?? 'Error en la respuesta del servidor'
                ];
            }
        } catch (\Exception $e) {
            \Log::error('Excepción al generar pedido:', ['error' => $e->getMessage()]);
            return ['error' => 'Error al generar el pedido', 'message' => $e->getMessage()];
        }
    }

    // Obtener direcciones
    public function obtenerDirecciones()
    {
        return Http::withToken($this->token)
            ->get("{$this->baseUrl}/carrito/direcciones")
            ->json();
    }

    // Insertar una nueva dirección
    public function insertarDireccion($data)
    {
        return Http::withToken($this->token)
            ->post("{$this->baseUrl}/carrito/direcciones", $data)
            ->json();
    }

    // Actualizar una dirección
    public function actualizarDireccion($id, $data)
    {
        return Http::withToken($this->token)
            ->post("{$this->baseUrl}/carrito/direcciones/{$id}", $data)
            ->json();
    }

    // Eliminar una dirección
    public function eliminarDireccion($id)
    {
        return Http::withToken($this->token)
            ->delete("{$this->baseUrl}/carrito/direcciones/{$id}")
            ->json();
    }

    // Obtener países registrados
    public function obtenerPaises()
    {
        return Http::withToken($this->token)
            ->get("{$this->baseUrl}/carrito/paises")
            ->json();
    }

    // Obtener todos los estados de un país por código postal
    public function obtenerEstados($codigoPostal)
    {
        return Http::withToken($this->token)
            ->get("{$this->baseUrl}/carrito/estados/{$codigoPostal}")
            ->json();
    }

    // Obtener colonias por código postal
    public function obtenerColonias($codigoPostal)
    {
        return Http::withToken($this->token)
            ->get("{$this->baseUrl}/carrito/colonias/{$codigoPostal}")
            ->json();
    }

    // Obtener formas de pago
    public function obtenerFormasPago()
    {
        return Http::withToken($this->token)
            ->get("{$this->baseUrl}/carrito/pago")
            ->json();
    }

    // Obtener fleteras
    public function obtenerFleteras()
    {
        return Http::withToken($this->token)
            ->get("{$this->baseUrl}/carrito/fleteras")
            ->json();
    }

    // Obtener sucursales
    public function obtenerSucursales()
    {
        return Http::withToken($this->token)
            ->get("{$this->baseUrl}/carrito/sucursales")
            ->json();
    }

    // Obtener CFDI
    public function obtenerCFDI()
    {
        return Http::withToken($this->token)
            ->get("{$this->baseUrl}/carrito/cfdi")
            ->json();
    }

    // Obtener facturas con filtros
    public function obtenerFacturas($filtros = [])
    {
        try {
            // Parámetros por defecto
            $params = [
                'anio' => $filtros['anio'] ?? date('Y'),
                'busqueda' => $filtros['busqueda'] ?? '',
                'pagina' => $filtros['pagina'] ?? 1
            ];

            return Http::withToken($this->token)
                ->timeout(30)
                ->retry(2, 1000)
                ->get("{$this->baseUrl}/facturas", $params)
                ->json();
        } catch (\Exception $e) {
            return ['error' => 'Error al obtener facturas', 'message' => $e->getMessage()];
        }
    }

    // Obtener factura por ID
    public function obtenerFacturaPorId($id)
    {
        try {
            return Http::withToken($this->token)
                ->timeout(30)
                ->retry(2, 1000)
                ->get("{$this->baseUrl}/facturas/{$id}")
                ->json();
        } catch (\Exception $e) {
            return ['error' => 'Error al obtener la factura', 'message' => $e->getMessage()];
        }
    }

    // Obtener todas las marcas con cache
    public function obtenerMarcas()
    {
        return Cache::remember('syscom_marcas', 60 * 60 * 24, function () {
        return Http::withToken($this->token)
                ->timeout(30)
                ->retry(3, 1000)
            ->get("{$this->baseUrl}/marcas")
            ->json();
        });
    }

    // Obtener una marca por ID con cache
    public function obtenerMarcaPorId($id)
    {
        return Cache::remember("syscom_marca_{$id}", 60 * 60 * 24, function () use ($id) {
        return Http::withToken($this->token)
            ->get("{$this->baseUrl}/marcas/{$id}")
            ->json();
        });
    }

    // Obtener productos por marca con cache inteligente
    public function obtenerProductosDeMarca($id)
    {
        return Cache::remember("syscom_productos_marca_{$id}", 60 * 30, function () use ($id) {
        return Http::withToken($this->token)
                ->timeout(30)
                ->retry(2, 1000)
            ->get("{$this->baseUrl}/marcas/{$id}/productos")
            ->json();
        });
    }

    // Obtener producto por ID con cache
    public function obtenerProductoPorId($id)
    {
        return Cache::remember("syscom_producto_{$id}", 60 * 60 * 2, function () use ($id) {
        return Http::withToken($this->token)
                ->timeout(30)
                ->retry(2, 1000)
            ->get("{$this->baseUrl}/productos/{$id}")
            ->json();
        });
    }

    // Obtener productos relacionados a un producto
    public function obtenerProductosRelacionados($id)
    {
        return Http::withToken($this->token)
            ->get("{$this->baseUrl}/productos/{$id}/relacionados")
            ->json();
    }

    // Obtener accesorios de un producto
    public function obtenerAccesoriosDelProducto($id)
    {
        return Http::withToken($this->token)
            ->get("{$this->baseUrl}/productos/{$id}/accesorios")
            ->json();
    }

    // Buscar productos con filtros y cache inteligente
    public function buscarProductos($filtros)
    {
        try {
            // Asegurarnos de que tengamos un número de página
            $pagina = isset($filtros['page']) ? $filtros['page'] : 1;

            // Convertir 'page' a 'pagina' que es lo que espera la API de SYSCOM
            if (isset($filtros['page'])) {
                $filtros['pagina'] = $filtros['page'];
                unset($filtros['page']);
            }

            // Crear clave de cache única basada en los filtros
            $cacheKey = 'syscom_productos_' . md5(serialize($filtros));

            // Cache más corto para búsquedas (15 minutos)
            $cacheTime = 60 * 15;

            return Cache::remember($cacheKey, $cacheTime, function () use ($filtros) {
            $response = Http::withToken($this->token)
                    ->timeout(30)
                    ->retry(2, 1000)
                ->get("{$this->baseUrl}/productos", $filtros);

            if (!$response->successful()) {
                throw new \Exception('Error en la respuesta de la API de SYSCOM');
            }

            $data = $response->json();

            return [
                'cantidad' => $data['cantidad'] ?? 0,
                'pagina' => $data['pagina'] ?? 1,
                'paginas' => $data['paginas'] ?? 1,
                'productos' => $data['productos'] ?? []
            ];
            });

        } catch (\Exception $e) {
            \Log::error('Error al buscar productos en SYSCOM: ' . $e->getMessage());
            throw $e;
        }
    }

    // Obtener tipo de cambio
    public function obtenerTipoCambio()
    {
        return Http::withToken($this->token)
            ->get("{$this->baseUrl}/tipocambio")
            ->json();
    }
}
