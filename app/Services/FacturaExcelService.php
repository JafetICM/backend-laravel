<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class FacturaExcelService
{
    public function generarFactura($datos)
    {
        try {
            Log::info('FacturaExcelService: Iniciando generación de factura Excel');

            $filename = 'factura_' . $datos['folio'] . '_' . date('Y-m-d') . '.xls';
            $filepath = storage_path('app/public/facturas/' . $filename);

            Log::info('Ruta del archivo: ' . $filepath);

            // Crear directorio si no existe
            $directory = dirname($filepath);
            if (!file_exists($directory)) {
                Log::info('Creando directorio: ' . $directory);
                if (!mkdir($directory, 0755, true)) {
                    throw new \Exception('No se pudo crear el directorio: ' . $directory);
                }
            }

            $htmlContent = $this->generarContenidoHTML($datos);

            // Verificar que el contenido no esté vacío
            if (empty($htmlContent)) {
                throw new \Exception('El contenido HTML está vacío');
            }

            // Escribir el archivo
            if (file_put_contents($filepath, $htmlContent) === false) {
                throw new \Exception('No se pudo escribir el archivo Excel');
            }

            // Verificar que el archivo se creó correctamente
            if (!file_exists($filepath)) {
                throw new \Exception('El archivo Excel no se creó correctamente');
            }

            Log::info('Archivo Excel de factura creado exitosamente: ' . $filepath . ' (tamaño: ' . filesize($filepath) . ' bytes)');

            return [
                'filename' => $filename,
                'filepath' => $filepath,
                'url' => url('storage/facturas/' . $filename)
            ];

        } catch (\Exception $e) {
            Log::error('Error en FacturaExcelService: ' . $e->getMessage());
            throw $e;
        }
    }

    private function generarContenidoHTML($datos)
    {
        $logoUrl = 'https://www.syscom.mx/imagenes/logo_syscom_2015.png'; // URL del logo de Syscom

        $html = '<!DOCTYPE html>
        <html>
        <head>
            <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
            <style>
                body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; font-size: 12px; color: #333; }
                table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
                th, td { border: 1px solid #e0e0e0; padding: 8px 10px; text-align: left; vertical-align: top; }
                th { background-color: #0d47a1; color: #ffffff; font-weight: bold; text-transform: uppercase; font-size: 11px; }
                .text-right { text-align: right; }
                .text-center { text-align: center; }
                .total-row td { font-weight: bold; font-size: 13px; background-color: #f5f5f5; border-top: 2px solid #0d47a1; }
                .header-container { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 30px; border-bottom: 2px solid #0d47a1; padding-bottom: 15px; }
                .logo { max-width: 200px; }
                .invoice-title { text-align: right; }
                .invoice-title h1 { margin: 0; color: #0d47a1; font-size: 28px; }
                .invoice-title p { margin: 2px 0; font-size: 13px; color: #555; }
                .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
                .info-box { background-color: #f9f9f9; border: 1px solid #e0e0e0; border-left: 4px solid #1e88e5; padding: 15px; }
                .info-box h3 { margin-top: 0; margin-bottom: 12px; color: #1e88e5; font-size: 14px; border-bottom: 1px solid #e0e0e0; padding-bottom: 8px; }
                .info-row { display: flex; justify-content: space-between; margin-bottom: 6px; font-size: 12px; }
                .info-label { font-weight: bold; color: #444; }
                .info-value { color: #666; }
                .footer { margin-top: 40px; font-size: 10px; color: #888; text-align: center; border-top: 1px solid #e0e0e0; padding-top: 15px; }
                .product-table th { background-color: #1e88e5; }
                .summary-table td { border: none; padding: 4px 10px; }
                .summary-table .info-label { font-weight: bold; }
            </style>
        </head>
        <body>';

        // Encabezado con Logo y Título
        $html .= '<div class="header-container">';
        $html .= '<div><img src="' . $logoUrl . '" alt="Logo" class="logo"></div>';
        $html .= '<div class="invoice-title">';
        $html .= '<h1>Factura</h1>';
        $html .= '<p><strong>Folio:</strong> ' . htmlspecialchars($datos['folio'] ?? 'N/A') . '</p>';
        $html .= '<p><strong>Fecha:</strong> ' . htmlspecialchars($datos['fecha'] ?? 'N/A') . '</p>';
        $html .= '<p><strong>UUID:</strong> ' . htmlspecialchars($datos['uuid'] ?? 'N/A') . '</p>';
        $html .= '</div>';
        $html .= '</div>';

        // Rejilla de Información
        $html .= '<div class="info-grid">';

        // Columna 1: Información del Cliente
        $html .= '<div class="info-box">';
        $html .= '<h3>Facturar a</h3>';
        $html .= '<div class="info-row"><span class="info-label">Atención a:</span> <span class="info-value">' . htmlspecialchars($datos['cliente'] ?? 'N/A') . '</span></div>';
        $html .= '<div class="info-row"><span class="info-label">Dirección:</span> <span class="info-value">' . nl2br(htmlspecialchars($datos['direccion'] ?? 'N/A')) . '</span></div>';
        $html .= '<div class="info-row"><span class="info-label">Método de pago:</span> <span class="info-value">' . htmlspecialchars($datos['metodo_pago'] ?? 'N/A') . '</span></div>';
        $html .= '</div>';

        // Columna 2: Información de Envío
        $html .= '<div class="info-box">';
        $html .= '<h3>Enviar a</h3>';
        $html .= '<div class="info-row"><span class="info-label">Método:</span> <span class="info-value">' . htmlspecialchars($datos['envio_info']['metodo'] ?? 'N/A') . '</span></div>';
        $html .= '<div class="info-row"><span class="info-label">Guía:</span> <span class="info-value">' . htmlspecialchars($datos['envio_info']['guia'] ?? 'N/A') . '</span></div>';
        $html .= '<div class="info-row"><span class="info-label">Fletera:</span> <span class="info-value">' . htmlspecialchars($datos['envio_info']['fletera'] ?? 'N/A') . '</span></div>';
        $html .= '<div class="info-row"><span class="info-label">Estatus:</span> <span class="info-value">' . htmlspecialchars($datos['envio_info']['estatus'] ?? 'N/A') . '</span></div>';
        $html .= '</div>';

        // Columna 3: Ejecutivo de Ventas
        if (isset($datos['ejecutivo'])) {
            $html .= '<div class="info-box">';
            $html .= '<h3>Ejecutivo de Ventas</h3>';
            $html .= '<div class="info-row"><span class="info-label">Nombre:</span> <span class="info-value">' . htmlspecialchars($datos['ejecutivo']['nombre'] ?? 'N/A') . '</span></div>';
            $html .= '<div class="info-row"><span class="info-label">Email:</span> <span class="info-value">' . htmlspecialchars($datos['ejecutivo']['email'] ?? 'N/A') . '</span></div>';
            $html .= '<div class="info-row"><span class="info-label">Contacto:</span> <span class="info-value">' . htmlspecialchars($datos['ejecutivo']['telefono'] ?? 'N/A') . '</span></div>';
            $html .= '</div>';
        }

        $html .= '</div>'; // Cierre del info-grid

        // Tabla de Productos
        $html .= '<h3>Detalle de Productos</h3>';
        $html .= '<table class="product-table">';
        $html .= '<thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 12%;">Código</th>
                <th style="width: 25%;">Descripción</th>
                <th style="width: 10%;">Marca</th>
                <th style="width: 6%; text-align: center;">Cant.</th>
                <th style="width: 12%; text-align: right;">P. Lista</th>
                <th style="width: 10%; text-align: right;">P. Unitario</th>
                <th style="width: 10%; text-align: right;">Descuentos</th>
                <th style="width: 10%; text-align: right;">Importe</th>
            </tr>
        </thead>
        <tbody>';

        $total = 0;
        $contador = 1;

        if (!empty($datos['productos']) && is_array($datos['productos'])) {
            foreach ($datos['productos'] as $producto) {
                $importe = ($producto['precio'] ?? 0) * ($producto['cantidad'] ?? 0);
                $total += $importe;

                // Mostrar descuentos como texto
                $descuentosTexto = '';
                if (!empty($producto['descuentos']) && is_array($producto['descuentos'])) {
                    $descuentosTexto = implode(', ', array_map(function($d) {
                        return is_numeric($d) ? number_format($d, 2) . '%' : $d;
                    }, $producto['descuentos']));
                } elseif (!empty($producto['total_descuento'])) {
                    $descuentosTexto = '$' . number_format($producto['total_descuento'], 2);
                }

                $html .= '<tr>
                    <td>' . $contador . '</td>
                    <td>' . htmlspecialchars($producto['codigo'] ?? '') . '</td>
                    <td>' . htmlspecialchars($producto['nombre'] ?? ($producto['descripcion'] ?? 'Producto sin nombre')) . '</td>
                    <td>' . htmlspecialchars($producto['marca'] ?? '') . '</td>
                    <td class="text-center">' . ($producto['cantidad'] ?? 0) . '</td>
                    <td class="text-right">' . number_format($producto['precio_lista'] ?? 0, 2) . '</td>
                    <td class="text-right">' . number_format($producto['precio'] ?? 0, 2) . '</td>
                    <td class="text-right">' . ($descuentosTexto ?: '-') . '</td>
                    <td class="text-right">' . number_format($importe, 2) . '</td>
                </tr>';
                $contador++;
            }
        }

        $html .= '</tbody></table>';

        // Tabla de Resumen de Totales
        $html .= '<div style="display: flex; justify-content: flex-end; margin-top: 20px;">';
        $html .= '<table style="width: 40%;" class="summary-table">';
        $html .= '<tr><td class="info-label">Subtotal:</td><td class="text-right">' . number_format($datos['subtotal'] ?? 0, 2) . '</td></tr>';
        if ($datos['impuestos'] > 0) {
            $html .= '<tr><td class="info-label">IVA (' . ($datos['iva_porcent'] ?? '16') . '%):</td><td class="text-right">' . number_format($datos['impuestos'], 2) . '</td></tr>';
        }
        $totalDescuentos = array_reduce($datos['productos'], function($carry, $item) {
            return $carry + ($item['total_descuento'] ?? 0);
        }, 0);
        if ($totalDescuentos > 0) {
            $html .= '<tr><td class="info-label">Total Descuentos:</td><td class="text-right">-' . number_format($totalDescuentos, 2) . '</td></tr>';
        }
        if (isset($datos['envio']) && $datos['envio'] > 0) {
            $html .= '<tr><td class="info-label">Envío:</td><td class="text-right">' . number_format($datos['envio'], 2) . '</td></tr>';
        }
        $html .= '<tr class="total-row"><td class="info-label">TOTAL (' . ($datos['moneda'] ?? 'MXN') . '):</td><td class="text-right">' . number_format($datos['total'] ?? 0, 2) . '</td></tr>';
        $html .= '</table>';
        $html .= '</div>';

        // Notas adicionales
        if (!empty($datos['notas'])) {
            $html .= '<tr>
                <td colspan="6" style="border: none; padding-top: 20px;">
                    <div class="info-box" style="margin: 0; background-color: #fffde7;">
                        <h4>Notas:</h4>
                        <p>' . nl2br(htmlspecialchars($datos['notas'])) . '</p>
                    </div>
                </td>
            </tr>';
        }

        $html .= '<div class="footer">
            <p>Gracias por su compra.</p>
            <p>Documento generado el ' . date('d/m/Y H:i:s') . '</p>
        </div>';

        $html .= '</body></html>';

        return $html;
    }
}
