<?php

namespace App\Services;

class ReporteFacturasService
{
    public function generarReporteFacturas($facturas)
    {
        try {
            \Log::info('ReporteFacturasService: Iniciando generación de CSV con ' . count($facturas) . ' facturas');

            // Validar que facturas sea un array
            if (!is_array($facturas)) {
                throw new \Exception('Las facturas deben ser un array');
            }

            // Crear archivo CSV temporal
            $tempFile = tempnam(sys_get_temp_dir(), 'reporte_facturas_');
            if (!$tempFile) {
                throw new \Exception('No se pudo crear archivo temporal');
            }

            $handle = fopen($tempFile, 'w');
            if (!$handle) {
                throw new \Exception('No se pudo abrir archivo temporal para escritura');
            }

            // Escribir BOM para UTF-8
            fwrite($handle, "\xEF\xBB\xBF");

            // Escribir headers
            $headers = ['Fecha', 'Folio Factura', 'Orden', 'Moneda', 'Total', 'Estatus'];
            fputcsv($handle, $headers);

            // Escribir datos de facturas
            $facturasProcesadas = 0;
            foreach ($facturas as $factura) {
                try {
                    $row = [
                        $this->formatearFecha($factura['fecha'] ?? ''),
                        $factura['folio_factura'] ?? '',
                        $factura['folio_pedido'] ?? '',
                        $factura['moneda'] ?? 'MXN',
                        $factura['total'] ?? 0,
                        $factura['estatus'] ?? ''
                    ];
                    fputcsv($handle, $row);
                    $facturasProcesadas++;
                } catch (\Exception $e) {
                    \Log::warning('Error procesando factura: ' . json_encode($factura) . ' - ' . $e->getMessage());
                    // Continuar con la siguiente factura
                    continue;
                }
            }

            fclose($handle);

            // Verificar que el archivo se creó correctamente
            if (!file_exists($tempFile) || filesize($tempFile) === 0) {
                throw new \Exception('El archivo CSV no se creó correctamente o está vacío');
            }

            \Log::info('ReporteFacturasService: CSV generado exitosamente con ' . $facturasProcesadas . ' facturas procesadas');
            return $tempFile;

        } catch (\Exception $e) {
            \Log::error('ReporteFacturasService: Error al generar reporte - ' . $e->getMessage());
            throw new \Exception('Error al generar el reporte de facturas: ' . $e->getMessage());
        }
    }

    private function formatearFecha($fecha)
    {
        if (empty($fecha)) {
            return '';
        }

        try {
            $date = new \DateTime($fecha);
            return $date->format('Y-m-d');
        } catch (\Exception $e) {
            return $fecha;
        }
    }
}
