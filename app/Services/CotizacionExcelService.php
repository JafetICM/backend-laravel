<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class CotizacionExcelService
{
    public function generarCotizacion($datos)
    {
        try {
            Log::info('Iniciando generación de cotización Excel');
            Log::info('Datos recibidos: ' . json_encode($datos));
            Log::info('Tipo de datos: ' . gettype($datos));
            Log::info('Es array: ' . (is_array($datos) ? 'Sí' : 'No'));

            if (is_array($datos)) {
                Log::info('Claves disponibles: ' . json_encode(array_keys($datos)));
            }

            // Generar contenido HTML
            $contenidoHTML = $this->generarContenidoHTML($datos);

            // Crear nombre de archivo
            $esFactura = isset($datos['folio_factura']);
            $tipoArchivo = $esFactura ? 'FACTURA' : 'COTIZACION';
            $colorIndicador = $esFactura ? 'VERDE' : 'AZUL';
            $filename = $tipoArchivo . '_' . $colorIndicador . '_' . date('Y-m-d_H-i-s') . '.xls';
            $filepath = storage_path('app/public/cotizaciones/' . $filename);

            // Crear directorio si no existe
            if (!file_exists(dirname($filepath))) {
                mkdir(dirname($filepath), 0755, true);
            }

            // Guardar archivo
            file_put_contents($filepath, $contenidoHTML);

            Log::info('Archivo Excel generado exitosamente: ' . $filename);

            return [
                'filename' => $filename,
                'filepath' => $filepath,
                'url' => url('storage/cotizaciones/' . $filename)
            ];

        } catch (\Exception $e) {
            Log::error('Error al generar cotización Excel: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            throw $e;
        }
    }

    private function generarContenidoHTML($datos)
    {
        Log::info('Iniciando generarContenidoHTML');
        Log::info('Datos en generarContenidoHTML: ' . json_encode(array_keys($datos)));

        // Validar y establecer tipo de cambio por defecto si no existe
        if (!isset($datos['tipo_cambio']) || !is_numeric($datos['tipo_cambio'])) {
            Log::warning('Tipo de cambio no encontrado o no válido, estableciendo valor por defecto: 18.50');
            $datos['tipo_cambio'] = 18.50;
        }

        Log::info('Tipo de cambio validado:', ['tipo_cambio' => $datos['tipo_cambio']]);

        $esFactura = isset($datos['folio_factura']);
        $tituloPrincipal = $esFactura ? 'FACTURA' : 'COTIZACIÓN';

        Log::info('Es factura: ' . ($esFactura ? 'Sí' : 'No'));
        Log::info('Título principal: ' . $tituloPrincipal);

        $html = '<!DOCTYPE html>';
        $html .= '<html>';
        $html .= '<head>';
        $html .= '<meta charset="UTF-8">';
        $html .= '<title>' . $tituloPrincipal . '</title>';
        $html .= '<style>';
        $html .= 'body { font-family: Arial, sans-serif; margin: 20px; }';
        $html .= 'table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }';

        // Definir colores según el tipo de documento
        $colorPrincipal = $esFactura ? '#16a34a' : '#2563eb'; // Verde para facturas, azul para cotizaciones
        $colorBorde = $esFactura ? '#15803d' : '#1d4ed8'; // Verde oscuro para facturas, azul oscuro para cotizaciones

        $html .= 'th, td { border: 2px solid ' . $colorBorde . '; padding: 8px; text-align: left; }';
        $html .= 'th { background-color: ' . $colorPrincipal . '; color: white; font-weight: bold; }';
        $html .= '.section-header { background-color: ' . $colorPrincipal . '; color: white; font-weight: bold; text-align: center; padding: 10px; }';
        $html .= '.total-row { background-color: #f8f9fa; font-weight: bold; }';
        $html .= '.price-cell { text-align: right; }';
        $html .= '.quantity-cell { text-align: center; }';
        $html .= 'img { width: 80px; height: 80px; object-fit: cover; border: 2px solid ' . $colorBorde . '; }';
        $html .= '</style>';
        $html .= '</head>';
        $html .= '<body>';

        $html .= '<table>';

        // Título principal con color específico
        $html .= '<tr><td colspan="8" class="section-header" style="background-color: ' . $colorPrincipal . '; color: white; font-weight: bold; text-align: center; padding: 15px; font-size: 18px;">' . $tituloPrincipal . '</td></tr>';
        $html .= '<tr><td colspan="8">&nbsp;</td></tr>';

        // Información de la empresa
        $html .= '<tr><td colspan="' . ($esFactura ? '9' : '8') . '" class="section-header">INFORMACIÓN DE LA EMPRESA</td></tr>';
        $html .= '<tr><td><strong>Nombre:</strong></td><td colspan="' . ($esFactura ? '8' : '7') . '">SYSCOM</td></tr>';
        $html .= '<tr><td><strong>Dirección:</strong></td><td colspan="' . ($esFactura ? '8' : '7') . '">Av. López Mateos Sur 2077, Col. Americana, Guadalajara, Jalisco</td></tr>';
        $html .= '<tr><td><strong>Teléfono:</strong></td><td colspan="' . ($esFactura ? '8' : '7') . '">+52 (33) 3817-0000</td></tr>';
        $html .= '<tr><td><strong>Email:</strong></td><td colspan="' . ($esFactura ? '8' : '7') . '">ventas@syscom.mx</td></tr>';
        $html .= '<tr><td><strong>Sitio Web:</strong></td><td colspan="' . ($esFactura ? '8' : '7') . '">www.syscom.mx</td></tr>';
        $html .= '<tr><td colspan="' . ($esFactura ? '9' : '8') . '">&nbsp;</td></tr>';

        // Información de envío
        $html .= '<tr><td colspan="' . ($esFactura ? '9' : '8') . '" class="section-header">INFORMACIÓN DE ENVÍO</td></tr>';

        if ($esFactura) {
            // Para facturas, usar los campos específicos de envío
            \Log::info('Datos de dirección para factura:', [
                'atencion_a' => $datos['atencion_a'] ?? 'no definido',
                'calle_emb' => $datos['calle_emb'] ?? 'no definido',
                'no_ext_emb' => $datos['no_ext_emb'] ?? 'no definido',
                'no_int_emb' => $datos['no_int_emb'] ?? 'no definido',
                'colonia_emb' => $datos['colonia_emb'] ?? 'no definido',
                'cp_emb' => $datos['cp_emb'] ?? 'no definido',
                'ciudad_emb' => $datos['ciudad_emb'] ?? 'no definido',
                'estado_emb' => $datos['estado_emb'] ?? 'no definido',
                'pais_emb' => $datos['pais_emb'] ?? 'no definido'
            ]);

            // Log adicional para verificar todos los datos recibidos
            \Log::info('Todos los datos recibidos para factura:', array_keys($datos));
            \Log::info('Datos completos de factura:', $datos);

            // Log para verificar los valores que se usarán en el HTML
            \Log::info('Valores que se usarán en el HTML de dirección:', [
                'atencion_a' => $datos['atencion_a'] ?? 'SOPORTE',
                'calle_emb' => $datos['calle_emb'] ?? '20J',
                'no_ext_emb' => $datos['no_ext_emb'] ?? '139',
                'no_int_emb' => $datos['no_int_emb'] ?? '',
                'colonia_emb' => $datos['colonia_emb'] ?? 'JARDINES DEL NORTE',
                'cp_emb' => $datos['cp_emb'] ?? '97139',
                'ciudad_emb' => $datos['ciudad_emb'] ?? 'MERIDA',
                'estado_emb' => $datos['estado_emb'] ?? 'YUCATÁN',
                'pais_emb' => $datos['pais_emb'] ?? 'Mexico'
            ]);

            $html .= '<tr><td><strong>Atención a:</strong></td><td colspan="' . ($esFactura ? '8' : '7') . '">' . htmlspecialchars($datos['atencion_a'] ?? 'SOPORTE') . '</td></tr>';
            $html .= '<tr><td><strong>Calle:</strong></td><td colspan="' . ($esFactura ? '8' : '7') . '">' . htmlspecialchars($datos['calle_emb'] ?? '20J') . '</td></tr>';
            $html .= '<tr><td><strong>Número Exterior:</strong></td><td colspan="' . ($esFactura ? '8' : '7') . '">' . htmlspecialchars($datos['no_ext_emb'] ?? '139') . '</td></tr>';
            $html .= '<tr><td><strong>Número Interior:</strong></td><td colspan="' . ($esFactura ? '8' : '7') . '">' . htmlspecialchars($datos['no_int_emb'] ?? '') . '</td></tr>';
            $html .= '<tr><td><strong>Colonia:</strong></td><td colspan="' . ($esFactura ? '8' : '7') . '">' . htmlspecialchars($datos['colonia_emb'] ?? 'JARDINES DEL NORTE') . '</td></tr>';
            $html .= '<tr><td><strong>Código Postal:</strong></td><td colspan="' . ($esFactura ? '8' : '7') . '">' . htmlspecialchars($datos['cp_emb'] ?? '97139') . '</td></tr>';
            $html .= '<tr><td><strong>Ciudad:</strong></td><td colspan="' . ($esFactura ? '8' : '7') . '">' . htmlspecialchars($datos['ciudad_emb'] ?? 'MERIDA') . '</td></tr>';
            $html .= '<tr><td><strong>Estado:</strong></td><td colspan="' . ($esFactura ? '8' : '7') . '">' . htmlspecialchars($datos['estado_emb'] ?? 'YUCATÁN') . '</td></tr>';
            $html .= '<tr><td><strong>País:</strong></td><td colspan="' . ($esFactura ? '8' : '7') . '">' . htmlspecialchars($datos['pais_emb'] ?? 'Mexico') . '</td></tr>';
        } else {
            // Para carrito, usar la dirección del objeto direccion
            $direccion = is_array($datos['direccion'] ?? null) ? $datos['direccion'] : [];

            $html .= '<tr><td><strong>Atención a:</strong></td><td colspan="7">' . htmlspecialchars($direccion['atencion_a'] ?? '') . '</td></tr>';
            $html .= '<tr><td><strong>Calle:</strong></td><td colspan="7">' . htmlspecialchars($direccion['calle'] ?? '') . '</td></tr>';
            $html .= '<tr><td><strong>Número Exterior:</strong></td><td colspan="7">' . htmlspecialchars($direccion['num_ext'] ?? '') . '</td></tr>';
            $html .= '<tr><td><strong>Número Interior:</strong></td><td colspan="7">' . htmlspecialchars($direccion['num_int'] ?? '') . '</td></tr>';
            $html .= '<tr><td><strong>Colonia:</strong></td><td colspan="7">' . htmlspecialchars($direccion['colonia'] ?? '') . '</td></tr>';
            $html .= '<tr><td><strong>Código Postal:</strong></td><td colspan="7">' . htmlspecialchars($direccion['codigo_postal'] ?? '') . '</td></tr>';
            $html .= '<tr><td><strong>Ciudad:</strong></td><td colspan="7">' . htmlspecialchars($direccion['ciudad'] ?? '') . '</td></tr>';
            $html .= '<tr><td><strong>Estado:</strong></td><td colspan="7">' . htmlspecialchars($direccion['estado'] ?? '') . '</td></tr>';
            $html .= '<tr><td><strong>País:</strong></td><td colspan="7">' . htmlspecialchars($direccion['pais'] ?? '') . '</td></tr>';
            $html .= '<tr><td><strong>Teléfono:</strong></td><td colspan="7">' . htmlspecialchars($direccion['telefono'] ?? '') . '</td></tr>';
        }
        $html .= '<tr><td colspan="' . ($esFactura ? '9' : '8') . '">&nbsp;</td></tr>';



        // Detalles de la cotización o factura
        $seccionTitulo = $esFactura ? 'DETALLES DE LA FACTURA' : 'DETALLES DE LA COTIZACIÓN';
        $html .= '<tr><td colspan="' . ($esFactura ? '9' : '8') . '" class="section-header">' . $seccionTitulo . '</td></tr>';

        if ($esFactura) {
            $html .= '<tr><td><strong>Folio de Factura:</strong></td><td colspan="' . ($esFactura ? '8' : '7') . '">' . htmlspecialchars($datos['folio_factura'] ?? '') . '</td></tr>';
            $html .= '<tr><td><strong>Número de Orden:</strong></td><td colspan="' . ($esFactura ? '8' : '7') . '">' . htmlspecialchars($datos['folio_pedido'] ?? '') . '</td></tr>';
            $html .= '<tr><td><strong>UUID:</strong></td><td colspan="' . ($esFactura ? '8' : '7') . '">' . htmlspecialchars($datos['uuid'] ?? '') . '</td></tr>';
            $html .= '<tr><td><strong>Fecha de Generación:</strong></td><td colspan="' . ($esFactura ? '8' : '7') . '">' . date('d/m/Y H:i:s') . '</td></tr>';
            $html .= '<tr><td><strong>Estatus:</strong></td><td colspan="' . ($esFactura ? '8' : '7') . '">' . htmlspecialchars($datos['estatus'] ?? '') . '</td></tr>';
            $html .= '<tr><td><strong>Estatus Fiscal:</strong></td><td colspan="' . ($esFactura ? '8' : '7') . '">' . htmlspecialchars($datos['fiscal'] ?? '') . '</td></tr>';
            $html .= '<tr><td><strong>Método de Pago:</strong></td><td colspan="' . ($esFactura ? '8' : '7') . '">' . htmlspecialchars($datos['metodo_pago'] ?? '') . '</td></tr>';
            $html .= '<tr><td><strong>Forma de Pago:</strong></td><td colspan="' . ($esFactura ? '8' : '7') . '">' . htmlspecialchars($datos['metodo_txt'] ?? $datos['forma_pago'] ?? 'Transferencia') . '</td></tr>';
            $html .= '<tr><td><strong>Moneda:</strong></td><td colspan="' . ($esFactura ? '8' : '7') . '">' . htmlspecialchars($datos['moneda'] ?? 'MXN') . '</td></tr>';
            $html .= '<tr><td><strong>IVA (%):</strong></td><td colspan="' . ($esFactura ? '8' : '7') . '">' . htmlspecialchars($datos['iva_porcent'] ?? '16') . '%</td></tr>';
        } else {
            $html .= '<tr><td><strong>Fecha:</strong></td><td colspan="7">' . date('d/m/Y') . '</td></tr>';

            // Mostrar tipo de cambio utilizado
            $tipoCambio = (float)$datos['tipo_cambio'];
            $html .= '<tr><td><strong>Tipo de Cambio:</strong></td><td colspan="7">$' . number_format($tipoCambio, 2) . ' MXN/USD</td></tr>';

            // Validar y formatear método de pago
            $metodoPago = $datos['metodo_pago'] ?? '';
            $metodoPagoFormateado = is_string($metodoPago) ? $this->formatearMetodoPago($metodoPago) : 'No especificado';
            $html .= '<tr><td><strong>Método de Pago:</strong></td><td colspan="7">' . htmlspecialchars($metodoPagoFormateado) . '</td></tr>';

                    // Validar y formatear fletera
        $fletera = $datos['fletera'] ?? '';
        \Log::info('Fletera recibida en Excel:', ['fletera' => $fletera, 'tipo' => gettype($fletera)]);
        $fleteraFormateada = $this->formatearFletera($fletera);
        \Log::info('Fletera formateada:', ['fletera_formateada' => $fleteraFormateada]);
        $html .= '<tr><td><strong>Fletera:</strong></td><td colspan="7">' . htmlspecialchars($fleteraFormateada) . '</td></tr>';

            // Validar y formatear CFDI
            $cfdi = $datos['uso_cfdi'] ?? '';
            $cfdiFormateado = is_string($cfdi) ? $this->formatearCFDI($cfdi) : 'No especificado';
            $html .= '<tr><td><strong>CFDI:</strong></td><td colspan="7">' . htmlspecialchars($cfdiFormateado) . '</td></tr>';

            $html .= '<tr><td><strong>Forma de Pago:</strong></td><td colspan="7">' . htmlspecialchars($datos['tipo_pago'] ?? '') . '</td></tr>';
            $html .= '<tr><td><strong>Orden de Compra:</strong></td><td colspan="7">' . htmlspecialchars($datos['orden_compra'] ?? '') . '</td></tr>';
        }

        $html .= '<tr><td colspan="' . ($esFactura ? '9' : '8') . '">&nbsp;</td></tr>';

        // Tabla de productos
        $html .= '<tr><td colspan="' . ($esFactura ? '9' : '8') . '" class="section-header">PRODUCTOS</td></tr>';
        $html .= '<tr>';
        $html .= '<th>Código</th>';
        $html .= '<th>Descripción</th>';
        $html .= '<th>Marca</th>';
        $html .= '<th>Modelo</th>';
        $html .= '<th>Cantidad</th>';
        if ($esFactura) {
            $html .= '<th>Precio Lista USD</th>';
        }
        $html .= '<th>Precio Unitario USD</th>';
        $html .= '<th>Precio Unitario MXN</th>';
        $html .= '<th>Subtotal MXN</th>';
        $html .= '</tr>';

        // Validar que productos sea un array
        if (!isset($datos['productos']) || !is_array($datos['productos'])) {
            Log::error('Los productos no son un array válido: ' . json_encode($datos['productos'] ?? 'no definido'));
            $datos['productos'] = [];
        }

        foreach ($datos['productos'] as $index => $producto) {
            // Validar que cada producto sea un array
            if (!is_array($producto)) {
                Log::warning("Producto {$index} no es un array válido: " . json_encode($producto));
                continue; // Saltar este producto
            }

            Log::info("Procesando producto {$index}: " . json_encode($producto));

            $precioUnitarioUSD = is_numeric($producto['precio_unitario'] ?? 0) ? (float)($producto['precio_unitario']) : 0;
            $cantidad = is_numeric($producto['cantidad'] ?? 0) ? (int)($producto['cantidad']) : 0;
            $subtotalUSD = $precioUnitarioUSD * $cantidad;

            // Obtener tipo de cambio (por defecto 18.50 si no está disponible)
            $tipoCambio = (float)$datos['tipo_cambio'];

            // Log del tipo de cambio para debugging
            if ($index === 0) {
                Log::info("Tipo de cambio utilizado: {$tipoCambio} MXN/USD");
                Log::info("Ejemplo de conversión - Producto {$index}:");
                Log::info("  Precio USD: \${$precioUnitarioUSD}");
                Log::info("  Precio MXN: \$" . ($precioUnitarioUSD * $tipoCambio));
            }

            // Calcular precios en MXN
            $precioUnitarioMXN = $precioUnitarioUSD * $tipoCambio;
            $subtotalMXN = $subtotalUSD * $tipoCambio;

            // Limpiar descripción
            $descripcion = $this->limpiarDescripcion($producto['descripcion'] ?? '');

            // Usar la imagen directa del producto
            $imagen = $producto['imagen'] ?? '';

            // Obtener el ID del producto de manera flexible y validar que sea string
            $productoId = $producto['id'] ?? $producto['codigo'] ?? $producto['producto_id'] ?? 'N/A';

            // Convertir a string si no lo es
            if (!is_string($productoId)) {
                $productoId = (string)$productoId;
            }

            Log::info("ID del producto {$index}: {$productoId}");

            // Validar que el producto tenga datos mínimos
            if (empty($productoId) || $productoId === 'N/A' || $productoId === 'null') {
                Log::warning("Producto {$index} sin ID válido, usando índice como ID");
                $productoId = "PROD-{$index}";
            }

            $html .= '<tr>';
            $html .= '<td>' . htmlspecialchars($productoId) . '</td>';
            $html .= '<td>' . htmlspecialchars($descripcion) . '</td>';
            $html .= '<td>' . htmlspecialchars($producto['marca'] ?? '') . '</td>';
            $html .= '<td>' . htmlspecialchars($producto['modelo'] ?? '') . '</td>';
            $html .= '<td class="quantity-cell">' . $cantidad . '</td>';
            if ($esFactura) {
                $precioListaUSD = is_numeric($producto['precio_lista'] ?? $producto['precio_oferta'] ?? 0) ? (float)($producto['precio_lista'] ?? $producto['precio_oferta']) : $precioUnitarioUSD;
                $html .= '<td class="price-cell">$' . number_format($precioListaUSD, 2) . ' USD</td>';
            }
            $html .= '<td class="price-cell">$' . number_format($precioUnitarioUSD, 2) . ' USD</td>';
            $html .= '<td class="price-cell">$' . number_format($precioUnitarioMXN, 2) . ' MXN</td>';
            $html .= '<td class="price-cell">$' . number_format($subtotalMXN, 2) . ' MXN</td>';
            $html .= '</tr>';
        }

        $html .= '<tr><td colspan="8">&nbsp;</td></tr>';

        // Resumen de costos
        $seccionResumen = $esFactura ? 'RESUMEN DE LA FACTURA' : 'RESUMEN DE COSTOS';
        $colspan = $esFactura ? '9' : '8'; // Facturas tienen 9 columnas, carrito 8
        $html .= '<tr><td colspan="' . $colspan . '" class="section-header">' . $seccionResumen . '</td></tr>';

        if ($esFactura) {
            // Obtener tipo de cambio para cálculos de factura
            $tipoCambio = (float)$datos['tipo_cambio'];

            // Log del tipo de cambio para debugging de facturas
            Log::info("Tipo de cambio para factura: {$tipoCambio} MXN/USD");
            Log::info("Datos de factura recibidos:", ['tipo_cambio' => $datos['tipo_cambio']]);

            // Calcular montos en MXN para facturas
            $subtotalUSD = $datos['sub_total'] ?? $datos['subtotal'] ?? 0;
            $ivaUSD = $datos['iva'] ?? 0;
            $envioUSD = $datos['envio'] ?? 0;
            $totalUSD = $datos['total'] ?? 0;

            $subtotalMXN = $subtotalUSD * $tipoCambio;
            $ivaMXN = $ivaUSD * $tipoCambio;
            $envioMXN = $envioUSD * $tipoCambio;
            $totalMXN = $totalUSD * $tipoCambio;

            Log::info("Cálculos de conversión para factura:", [
                'subtotal_usd' => $subtotalUSD,
                'subtotal_mxn' => $subtotalMXN,
                'total_usd' => $totalUSD,
                'total_mxn' => $totalMXN
            ]);

            $html .= '<tr><td colspan="7"><strong>Subtotal:</strong></td><td class="total-row price-cell">$' . number_format($subtotalUSD, 2) . ' USD</td><td class="total-row price-cell">$' . number_format($subtotalMXN, 2) . ' MXN</td></tr>';
            $html .= '<tr><td colspan="7"><strong>Envío:</strong></td><td class="total-row price-cell">$' . number_format($envioUSD, 2) . ' USD</td><td class="total-row price-cell">$' . number_format($envioMXN, 2) . ' MXN</td></tr>';
            $html .= '<tr><td colspan="7"><strong>IVA (16%):</strong></td><td class="total-row price-cell">$' . number_format($ivaUSD, 2) . ' USD</td><td class="total-row price-cell">$' . number_format($ivaMXN, 2) . ' MXN</td></tr>';
            $html .= '<tr><td colspan="7"><strong>Total:</strong></td><td class="total-row price-cell">$' . number_format($totalUSD, 2) . ' USD</td><td class="total-row price-cell">$' . number_format($totalMXN, 2) . ' MXN</td></tr>';
        } else {
            // Obtener tipo de cambio para cálculos
            $tipoCambio = (float)$datos['tipo_cambio'];

            // Calcular montos en MXN
            $subtotalUSD = $datos['subtotal'] ?? 0;
            $ivaUSD = $datos['iva'] ?? 0;
            $costoEnvioUSD = $datos['costo_envio'] ?? 0;
            $totalUSD = $datos['total'] ?? 0;

            $subtotalMXN = $subtotalUSD * $tipoCambio;
            $ivaMXN = $ivaUSD * $tipoCambio;
            $costoEnvioMXN = $costoEnvioUSD * $tipoCambio;
            $totalMXN = $totalUSD * $tipoCambio;

            $html .= '<tr><td colspan="6"><strong>Subtotal:</strong></td><td class="total-row price-cell">$' . number_format($subtotalUSD, 2) . ' USD</td><td class="total-row price-cell">$' . number_format($subtotalMXN, 2) . ' MXN</td></tr>';
            $html .= '<tr><td colspan="6"><strong>IVA:</strong></td><td class="total-row price-cell">$' . number_format($ivaUSD, 2) . ' USD</td><td class="total-row price-cell">$' . number_format($ivaMXN, 2) . ' MXN</td></tr>';
            $html .= '<tr><td colspan="6"><strong>Costo de Envío:</strong></td><td class="total-row price-cell">$' . number_format($costoEnvioUSD, 2) . ' USD</td><td class="total-row price-cell">$' . number_format($costoEnvioMXN, 2) . ' MXN</td></tr>';
            $html .= '<tr><td colspan="6"><strong>Total:</strong></td><td class="total-row price-cell">$' . number_format($totalUSD, 2) . ' USD</td><td class="total-row price-cell">$' . number_format($totalMXN, 2) . ' MXN</td></tr>';
        }
        $html .= '<tr><td colspan="' . $colspan . '">&nbsp;</td></tr>';

        // Ejecutivo de ventas (solo para facturas)
        if ($esFactura) {
            $html .= '<tr><td colspan="' . $colspan . '" class="section-header">EJECUTIVO DE VENTAS</td></tr>';
            $html .= '<tr><td><strong>Nombre:</strong></td><td colspan="6">' . htmlspecialchars($datos['nom_vendedor'] ?? $datos['ejecutivo_nombre'] ?? 'Claudia Iby Domínguez Flores') . '</td></tr>';
            $html .= '<tr><td><strong>Email:</strong></td><td colspan="6">' . htmlspecialchars($datos['mail_vendedor'] ?? $datos['ejecutivo_email'] ?? 'idominguez@syscom.mx') . '</td></tr>';
            $html .= '<tr><td><strong>Extensión:</strong></td><td colspan="6">' . htmlspecialchars($datos['ext_vendedor'] ?? $datos['ejecutivo_extension'] ?? '7056') . '</td></tr>';
            $html .= '<tr><td colspan="' . $colspan . '">&nbsp;</td></tr>';
        }

        // Condiciones y términos
        if ($esFactura) {
            $html .= '<tr><td colspan="' . $colspan . '" class="section-header">INFORMACIÓN ADICIONAL</td></tr>';
            $html .= '<tr><td colspan="' . $colspan . '">• Esta factura es un documento oficial de SYSCOM.</td></tr>';
            $html .= '<tr><td colspan="' . $colspan . '">• Para consultas sobre esta factura, contacte a su ejecutivo de ventas.</td></tr>';
            $html .= '<tr><td colspan="' . $colspan . '">• Los productos están garantizados según los términos de SYSCOM.</td></tr>';
            $html .= '<tr><td colspan="' . $colspan . '">• Gracias por su preferencia.</td></tr>';

            // Agregar nota sobre conversión de moneda para facturas
            $html .= '<tr><td colspan="' . $colspan . '">&nbsp;</td></tr>';
            $html .= '<tr><td colspan="' . $colspan . '" style="background-color: #f8f9fa; font-style: italic; color: #6c757d;">';
            $html .= '</td></tr>';

            // Agregar información de guías si está disponible
            if (isset($datos['guias']) && is_array($datos['guias']) && count($datos['guias']) > 0) {
                $html .= '<tr><td colspan="' . $colspan . '">&nbsp;</td></tr>';
                $html .= '<tr><td colspan="' . $colspan . '" class="section-header">INFORMACIÓN DE GUÍAS</td></tr>';
                foreach ($datos['guias'] as $index => $guia) {
                    $html .= '<tr><td colspan="' . $colspan . '"><strong>Guía ' . ($index + 1) . ':</strong> ' . htmlspecialchars($guia['guia'] ?? '') . '</td></tr>';
                    $html .= '<tr><td colspan="' . $colspan . '">• Estatus: ' . htmlspecialchars($guia['estatus'] ?? '') . '</td></tr>';
                    $html .= '<tr><td colspan="' . $colspan . '">• Fletera: ' . htmlspecialchars($guia['fletera'] ?? '') . '</td></tr>';
                    $html .= '<tr><td colspan="' . $colspan . '">• Estado: ' . htmlspecialchars($guia['estado'] ?? '') . '</td></tr>';
                    if ($index < count($datos['guias']) - 1) {
                        $html .= '<tr><td colspan="' . $colspan . '">&nbsp;</td></tr>';
                    }
                }
            }
        } else {
            $html .= '<tr><td colspan="7" class="section-header">CONDICIONES Y TÉRMINOS</td></tr>';
            $html .= '<tr><td colspan="7">• Los precios están sujetos a cambio sin previo aviso.</td></tr>';
            $html .= '<tr><td colspan="7">• La cotización es válida por 30 días.</td></tr>';
            $html .= '<tr><td colspan="7">• Los tiempos de entrega están sujetos a disponibilidad.</td></tr>';
            $html .= '<tr><td colspan="7">• Los pagos se realizan por transferencia bancaria o tarjeta de crédito.</td></tr>';
            $html .= '<tr><td colspan="7">• Se aplican los términos y condiciones generales de SYSCOM.</td></tr>';

            // Agregar nota sobre conversión de moneda
            $html .= '<tr><td colspan="7">&nbsp;</td></tr>';
            $html .= '<tr><td colspan="7" style="background-color: #f8f9fa; font-style: italic; color: #6c757d;">';
            $html .= '</td></tr>';
        }

        $html .= '</table>';
        $html .= '</body>';
        $html .= '</html>';

        return $html;
    }

    private function limpiarDescripcion($descripcion)
    {
        // Remover etiquetas HTML
        $descripcion = strip_tags($descripcion);

        // Limpiar caracteres especiales
        $descripcion = str_replace(['&nbsp;', '&amp;', '&lt;', '&gt;', '&quot;', '&#39;'], [' ', '&', '<', '>', '"', "'"], $descripcion);

        // Limitar longitud
        if (strlen($descripcion) > 100) {
            $descripcion = substr($descripcion, 0, 97) . '...';
        }

        return $descripcion;
    }

    private function generarImagenHTML($imagen)
    {
        if (empty($imagen)) {
            return '<div style="width: 80px; height: 80px; background-color: #f0f0f0; display: flex; align-items: center; justify-content: center; border: 1px solid #ddd;">Sin imagen</div>';
        }

        return '<img src="' . htmlspecialchars($imagen) . '" alt="Producto" style="width: 80px; height: 80px; object-fit: cover; border: 1px solid #ddd;">';
    }

        private function formatearMetodoPago($metodoPago)
    {
        // Validar que el parámetro sea string
        if (!is_string($metodoPago)) {
            return 'No especificado';
        }

        $metodos = [
            'credito-30' => 'Crédito 30 días',
            'credito-60' => 'Crédito 60 días',
            'credito-90' => 'Crédito 90 días',
            'contado' => 'Contado',
            'transferencia' => 'Transferencia'
        ];

        return $metodos[$metodoPago] ?? $metodoPago;
    }

            private function formatearFletera($fletera)
    {
        \Log::info('formatearFletera - entrada:', ['fletera' => $fletera, 'tipo' => gettype($fletera)]);

        // Si es null o vacío
        if (empty($fletera)) {
            \Log::warning('formatearFletera - fletera vacía o null');
            return 'No especificada';
        }

        // Si es un objeto/array, extraer el nombre
        if (is_array($fletera) || is_object($fletera)) {
            // Convertir a array si es objeto
            if (is_object($fletera)) {
                $fletera = (array)$fletera;
            }

            // Buscar en diferentes propiedades posibles
            $nombreFletera = $fletera['nombre'] ??
                           $fletera['name'] ??
                           $fletera['titulo'] ??
                           $fletera['descripcion'] ??
                           $fletera['texto'] ??
                           'Fletera';

            \Log::info('formatearFletera - después de extraer de objeto:', ['fletera' => $nombreFletera]);
            $fletera = $nombreFletera;
        }

        // Validar que el parámetro sea string
        if (!is_string($fletera)) {
            \Log::warning('formatearFletera - no es string después de procesar:', ['fletera' => $fletera]);
            return 'No especificada';
        }

        // Limpiar el string
        $fletera = trim($fletera);
        if (empty($fletera)) {
            return 'No especificada';
        }

        $fleteras = [
            'estafeta' => 'Estafeta',
            'fedex' => 'FedEx',
            'dhl' => 'DHL',
            'ups' => 'UPS',
            'paquetexpress' => 'PaquetExpress'
        ];

        $resultado = $fleteras[strtolower($fletera)] ?? $fletera;
        \Log::info('formatearFletera - resultado final:', ['resultado' => $resultado]);

        return $resultado;
    }

        private function formatearCFDI($cfdi)
    {
        // Validar que el parámetro sea string
        if (!is_string($cfdi)) {
            return 'No especificado';
        }

        $cfdis = [
            'G01' => 'Adquisición de mercancías',
            'G02' => 'Devoluciones, descuentos o bonificaciones',
            'G03' => 'Gastos en general',
            'I01' => 'Construcciones',
            'I02' => 'Mobiliario y equipo de oficina por inversiones',
            'I03' => 'Equipo de transporte',
            'I04' => 'Equipo de cómputo y accesorios',
            'I05' => 'Dados, troqueles, moldes, matrices y herramental',
            'I06' => 'Comunicaciones telefónicas',
            'I07' => 'Comunicaciones satelitales',
            'I08' => 'Otra maquinaria y equipo'
        ];

        return $cfdis[$cfdi] ?? $cfdi;
    }
}
