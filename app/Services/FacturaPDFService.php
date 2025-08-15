<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

class FacturaPDFService
{
        public function generarFacturaPDF($factura)
    {
        try {
            // Verificar que DomPDF esté disponible
            if (!class_exists('Dompdf\Dompdf')) {
                throw new \Exception('DomPDF no está instalado. Ejecuta: composer require dompdf/dompdf');
            }

            // Configurar DomPDF
            $options = new Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isPhpEnabled', true);
            $options->set('defaultFont', 'Arial');
            $options->set('debugKeepTemp', true);
            $options->set('debugCss', true);

            $dompdf = new Dompdf($options);

            // Generar HTML de la factura
            $html = $this->generarHTMLFactura($factura);

            // Log para debugging
            \Log::info('HTML generado para PDF: ' . substr($html, 0, 500) . '...');

            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            // Crear archivo temporal
            $tempFile = tempnam(sys_get_temp_dir(), 'factura_pdf_');
            $pdfContent = $dompdf->output();

            if (empty($pdfContent)) {
                throw new \Exception('El PDF generado está vacío');
            }

            file_put_contents($tempFile, $pdfContent);

            // Verificar que el archivo se creó correctamente
            if (!file_exists($tempFile) || filesize($tempFile) === 0) {
                throw new \Exception('No se pudo crear el archivo PDF temporal');
            }

            \Log::info('PDF generado exitosamente: ' . $tempFile . ' (tamaño: ' . filesize($tempFile) . ' bytes)');

            return $tempFile;

        } catch (\Exception $e) {
            \Log::error('Error en generarFacturaPDF: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            throw new \Exception('Error al generar PDF de factura: ' . $e->getMessage());
        }
    }

    private function generarHTMLFactura($factura)
    {
        $fecha = $this->formatearFecha($factura['fecha'] ?? '');
        $total = $this->formatearMoneda($factura['total'] ?? 0);
        $subtotal = $this->formatearMoneda($factura['subtotal'] ?? 0);
        $iva = $this->formatearMoneda($factura['iva'] ?? 0);

        return '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Factura ' . ($factura['folio_factura'] ?? '') . '</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    font-size: 12px;
                    line-height: 1.4;
                    margin: 0;
                    padding: 20px;
                }
                .header {
                    text-align: center;
                    margin-bottom: 20px;
                }
                .logo {
                    font-size: 24px;
                    font-weight: bold;
                    color: #333;
                    margin-bottom: 5px;
                }
                .company-info {
                    font-size: 10px;
                    color: #666;
                }
                .invoice-details {
                    display: flex;
                    justify-content: space-between;
                    margin-bottom: 20px;
                    border-bottom: 1px solid #ccc;
                    padding-bottom: 10px;
                }
                .invoice-left, .invoice-right {
                    width: 48%;
                }
                .detail-row {
                    margin-bottom: 5px;
                }
                .label {
                    font-weight: bold;
                    color: #333;
                }
                .value {
                    color: #666;
                }
                .section {
                    margin-bottom: 20px;
                }
                .section-title {
                    font-weight: bold;
                    font-size: 14px;
                    color: #333;
                    border-bottom: 2px solid #333;
                    margin-bottom: 10px;
                    padding-bottom: 5px;
                }
                .products-table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-bottom: 20px;
                }
                .products-table th {
                    background: #f5f5f5;
                    border: 1px solid #ddd;
                    padding: 8px;
                    text-align: left;
                    font-weight: bold;
                    font-size: 10px;
                }
                .products-table td {
                    border: 1px solid #ddd;
                    padding: 8px;
                    font-size: 10px;
                }
                .total-section {
                    text-align: right;
                    margin-top: 20px;
                }
                .total-row {
                    margin-bottom: 5px;
                }
                .total-label {
                    font-weight: bold;
                    display: inline-block;
                    width: 100px;
                }
                .total-value {
                    display: inline-block;
                    width: 120px;
                    text-align: right;
                }
                .payment-terms {
                    margin-top: 30px;
                    font-size: 10px;
                    line-height: 1.6;
                }
                .signature-line {
                    border-top: 1px solid #000;
                    margin-top: 50px;
                    text-align: center;
                    padding-top: 10px;
                }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="logo">SYSCOM</div>
                <div class="company-info">
                    SISTEMAS Y SERVICIOS DE COMUNICACIÓN S.A. DE C.V.<br>
                    R.F.C. SYS-850101-XXX<br>
                    AVE. 20 DE NOVIEMBRE NUM. 806, COL. CENTRO C.P. 31000<br>
                    TEL (614)415-2525, FAX (614)416-4206<br>
                    CHIHUAHUA, CHIHUAHUA<br>
                    WWW.SYSCOM.MX, WWW.WEBMASTER@SYSCOM.COM
                </div>
            </div>

            <div class="invoice-details">
                <div class="invoice-left">
                    <div class="detail-row">
                        <span class="label">FACTURA:</span>
                        <span class="value">' . ($factura['folio_factura'] ?? '') . '</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">PEDIDO:</span>
                        <span class="value">' . ($factura['folio_pedido'] ?? '') . '</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">FECHA:</span>
                        <span class="value">' . $fecha . '</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">ORDEN COMPRA:</span>
                        <span class="value">' . ($factura['orden_compra'] ?? '') . '</span>
                    </div>
                </div>
                <div class="invoice-right">
                    <div class="detail-row">
                        <span class="label">EXPEDIDO EN:</span>
                        <span class="value">SUCURSAL MÉRIDA</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">ALMACÉN:</span>
                        <span class="value">' . ($factura['almacen'] ?? '34') . '</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">EJECUTIVO:</span>
                        <span class="value">' . ($factura['ejecutivo'] ?? 'IDF CLAUDIA DOMÍNGUEZ') . '</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">EMAIL:</span>
                        <span class="value">' . ($factura['email_ejecutivo'] ?? 'IDOMINGUEZ@SYSCOM.MX') . '</span>
                    </div>
                </div>
            </div>

            <div class="section">
                <div class="section-title">DATOS FISCALES</div>
                <div class="detail-row">
                    <span class="label">RAZÓN SOCIAL:</span>
                    <span class="value">' . ($factura['razon_social'] ?? '104521370 AHRO TELECOMS S.A. DE C.V.') . '</span>
                </div>
                <div class="detail-row">
                    <span class="label">R.F.C.:</span>
                    <span class="value">' . ($factura['rfc'] ?? 'ATE1409275D9') . '</span>
                </div>
                <div class="detail-row">
                    <span class="label">REGIMEN:</span>
                    <span class="value">REGIMEN GENERAL DE LEY PERSONAS MORALES</span>
                </div>
                <div class="detail-row">
                    <span class="label">DIRECCIÓN:</span>
                    <span class="value">' . ($factura['direccion_fiscal'] ?? '39 455B COL. JESUS CARRANZA C.P. 97109') . '</span>
                </div>
                <div class="detail-row">
                    <span class="label">CIUDAD:</span>
                    <span class="value">' . ($factura['ciudad_fiscal'] ?? 'MERIDA, YUC. MEX') . '</span>
                </div>
            </div>

            <div class="section">
                <div class="section-title">EMBARCAR A</div>
                <div class="detail-row">
                    <span class="label">VIA:</span>
                    <span class="value">' . ($factura['via_envio'] ?? 'TERRESTRE SUC. MER') . '</span>
                </div>
                <div class="detail-row">
                    <span class="label">ATENCIÓN:</span>
                    <span class="value">' . ($factura['atencion'] ?? 'AT\'N SOPORTE') . '</span>
                </div>
                <div class="detail-row">
                    <span class="label">DIRECCIÓN:</span>
                    <span class="value">' . ($factura['direccion_envio'] ?? '20J 139 JARDINES DEL NORTE C.P.97139') . '</span>
                </div>
                <div class="detail-row">
                    <span class="label">CIUDAD:</span>
                    <span class="value">' . ($factura['ciudad_envio'] ?? 'MERIDA, YUCATÁN. MEXICO') . '</span>
                </div>
                <div class="detail-row">
                    <span class="label">TEL:</span>
                    <span class="value">' . ($factura['telefono_envio'] ?? '(999) 188-1291') . '</span>
                </div>
            </div>

            <div class="section">
                <div class="section-title">PRODUCTOS</div>
                <table class="products-table">
                    <thead>
                        <tr>
                            <th>CANTIDAD</th>
                            <th>UNIDAD</th>
                            <th>CLAVE</th>
                            <th>CÓDIGO</th>
                            <th>DESCRIPCIÓN</th>
                            <th>PRECIO UNITARIO</th>
                            <th>IVA</th>
                            <th>IMPORTE</th>
                        </tr>
                    </thead>
                    <tbody>';

        // Agregar productos
        if (isset($factura['productos']) && is_array($factura['productos'])) {
            foreach ($factura['productos'] as $producto) {
                $html .= '
                        <tr>
                            <td>' . ($producto['cantidad'] ?? '1') . '</td>
                            <td>PIEZA</td>
                            <td>' . ($producto['clave'] ?? '') . '</td>
                            <td>' . ($producto['codigo'] ?? '') . '</td>
                            <td>' . ($producto['nombre'] ?? '') . '</td>
                            <td>' . $this->formatearMoneda($producto['precio_unitario'] ?? 0) . '</td>
                            <td>' . $this->formatearMoneda($producto['iva'] ?? 0) . '</td>
                            <td>' . $this->formatearMoneda($producto['importe'] ?? 0) . '</td>
                        </tr>';
            }
        }

        $html .= '
                    </tbody>
                </table>
            </div>

            <div class="total-section">
                <div class="total-row">
                    <span class="total-label">SUB-TOTAL:</span>
                    <span class="total-value">' . $subtotal . '</span>
                </div>
                <div class="total-row">
                    <span class="total-label">16% I.V.A.:</span>
                    <span class="total-value">' . $iva . '</span>
                </div>
                <div class="total-row">
                    <span class="total-label">TOTAL:</span>
                    <span class="total-value">' . $total . '</span>
                </div>
            </div>

            <div class="payment-terms">
                <strong>IMPORTE DE ESTA FACTURA</strong><br>
                <strong>' . $this->numeroALetras($factura['total'] ?? 0) . '</strong><br><br>

                Pagaré incondicionalmente a la orden de Sistemas y Servicios de Comunicación S.A. de C.V. y/o a quien ésta designe en la ciudad de Chihuahua, Estado de Chihuahua, México; la cantidad de ' . $total . ' (' . $this->numeroALetras($factura['total'] ?? 0) . ').<br><br>

                Fecha de vencimiento: (' . $fecha . '). Si no se paga la cantidad en la fecha de vencimiento, se cobrará un interés moratorio del 2.5% mensual hasta su total liquidación. El deudor está obligado a pagar los gastos y costos que se originen por el cobro de mora.<br><br>

                Este documento es mercantil y se rige por el capítulo III de la Ley General de Títulos y Operaciones de Crédito de conformidad con los artículos 170 al 174.
            </div>

            <div class="signature-line">
                NOMBRE, FECHA Y FIRMA
            </div>
        </body>
        </html>';

        return $html;
    }

    private function formatearFecha($fecha)
    {
        if (empty($fecha)) {
            return date('d/m/Y H:i:s');
        }

        try {
            $date = new \DateTime($fecha);
            return $date->format('d/m/Y H:i:s');
        } catch (\Exception $e) {
            return $fecha;
        }
    }

    private function formatearMoneda($monto)
    {
        if (!is_numeric($monto)) {
            return '$0.00';
        }

        return '$' . number_format($monto, 2, '.', ',');
    }

    private function numeroALetras($numero)
    {
        // Función simple para convertir números a letras
        $unidades = ['', 'UNO', 'DOS', 'TRES', 'CUATRO', 'CINCO', 'SEIS', 'SIETE', 'OCHO', 'NUEVE'];
        $decenas = ['', 'DIEZ', 'VEINTE', 'TREINTA', 'CUARENTA', 'CINCUENTA', 'SESENTA', 'SETENTA', 'OCHENTA', 'NOVENTA'];
        $especiales = ['DIEZ', 'ONCE', 'DOCE', 'TRECE', 'CATORCE', 'QUINCE', 'DIECISEIS', 'DIECISIETE', 'DIECIOCHO', 'DIECINUEVE'];

        $numero = (float)$numero;
        $parteEntera = (int)$numero;
        $parteDecimal = round(($numero - $parteEntera) * 100);

        if ($parteEntera == 0) {
            $texto = 'CERO';
        } else {
            $texto = $this->convertirNumero($parteEntera);
        }

        $texto .= ' PESOS';

        if ($parteDecimal > 0) {
            $texto .= ' ' . $this->convertirNumero($parteDecimal) . '/100 M.N.';
        } else {
            $texto .= ' 00/100 M.N.';
        }

        return $texto;
    }

    private function convertirNumero($numero)
    {
        if ($numero < 10) {
            return $this->unidades[$numero];
        } elseif ($numero < 20) {
            return $this->especiales[$numero - 10];
        } elseif ($numero < 100) {
            $decena = (int)($numero / 10);
            $unidad = $numero % 10;

            if ($unidad == 0) {
                return $this->decenas[$decena];
            } else {
                return $this->decenas[$decena] . ' Y ' . $this->unidades[$unidad];
            }
        } else {
            // Para números mayores, simplificamos
            return 'NÚMERO EN LETRAS';
        }
    }
}
