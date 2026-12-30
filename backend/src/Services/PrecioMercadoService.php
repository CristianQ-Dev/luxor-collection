<?php

namespace LuxorCollection\Services;

use Exception;
use LuxorCollection\Database;

/**
 * Servicio LuxorCollection - Actualización de precios en tiempo real
 * Configurado para GoldAPI (Oro) y Datos.gov.co (TRM Colombia)
 */
class PrecioMercadoService
{
    private Database $db;
    
    // Configuración de APIs Reales
    private string $apiGold = "https://www.goldapi.io/api/XAU/USD"; 
    private string $apiTrm  = 'https://www.datos.gov.co/resource/32sa-8pi3.json?$limit=1&$order=vigenciahasta%20DESC';
    
    // Tu API KEY integrada
    private string $goldApiKey = "goldapi-70a41b041fa1776be3cf87dc42a21f87-io"; 

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Obtiene la cotización combinada Oro (USD) + TRM (COP)
     */
    public function obtenerCotizacionActual(): array
    {
        $oro = $this->obtenerPrecioOroReal();
        $trm = $this->obtenerTrmReal();

        return [
            'trm' => $trm['valor'],
            'precio_oro_gramo' => $oro['precio_gramo'],
            'fuente_oro' => $oro['fuente'],
            'fuente_trm' => $trm['fuente'],
            'actualizado_en' => date('Y-m-d H:i:s'),
        ];
    }

    public function obtenerHistorialProveedores(): array
    {
        $oro = $this->obtenerPrecioOroReal();
        $trm = $this->obtenerTrmReal();

        return [
            [
                'proveedor' => 'GoldAPI',
                'endpoint' => $this->apiGold,
                'valor' => $oro['precio_gramo'],
                'fuente' => $oro['fuente'],
                'estado' => stripos($oro['fuente'], 'fallback') !== false ? 'FALLBACK' : 'OK',
                'ultima_consulta' => date('Y-m-d H:i:s'),
            ],
            [
                'proveedor' => 'Datos Abiertos Colombia',
                'endpoint' => $this->apiTrm,
                'valor' => $trm['valor'],
                'fuente' => $trm['fuente'],
                'estado' => stripos($trm['fuente'], 'error') !== false ? 'FALLBACK' : 'OK',
                'ultima_consulta' => date('Y-m-d H:i:s'),
            ],
        ];
    }

    /**
     * Consulta GoldAPI usando cURL para máxima compatibilidad en GoDaddy
     */
    private function obtenerPrecioOroReal(): array
    {
        try {
            $ch = curl_init($this->apiGold);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                "x-access-token: " . $this->goldApiKey,
                "Content-Type: application/json"
            ]);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Útil en algunos hostings compartidos
            curl_setopt($ch, CURLOPT_FAILONERROR, true);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($response !== false && $httpCode >= 200 && $httpCode < 300) {
                $data = json_decode($response, true);

                if (is_array($data)) {
                    if (isset($data['price_gram_24k'])) {
                        return [
                            'precio_gramo' => (float)$data['price_gram_24k'],
                            'fuente' => 'GoldAPI.io (Live Data)',
                            'proveedor' => 'goldapi'
                        ];
                    }

                    if (isset($data['price_gram_22k'])) {
                        return [
                            'precio_gramo' => (float)$data['price_gram_22k'],
                            'fuente' => 'GoldAPI.io (Live Data 22k)',
                            'proveedor' => 'goldapi'
                        ];
                    }

                    if (isset($data['price_ounce_24k'])) {
                        return [
                            'precio_gramo' => round((float)$data['price_ounce_24k'] / 31.1035, 2),
                            'fuente' => 'GoldAPI.io (Live Data via onza)',
                            'proveedor' => 'goldapi'
                        ];
                    }

                    if (isset($data['price'])) {
                        return [
                            'precio_gramo' => (float)$data['price'],
                            'fuente' => 'GoldAPI.io (Live Data alternative)',
                            'proveedor' => 'goldapi'
                        ];
                    }
                }
            }
        } catch (Exception $e) {
            // Log de error omitido para brevedad
        }

        return ['precio_gramo' => 76.20, 'fuente' => 'Fallback Local (API Offline)', 'proveedor' => 'manual'];
    }

    /**
     * Consulta la TRM oficial de Colombia (SFC)
     */
    private function obtenerTrmReal(): array
    {
        try {
            $response = @file_get_contents($this->apiTrm);
            if ($response !== false) {
                $data = json_decode($response, true);
                if (is_array($data) && isset($data[0])) {
                    $row = $data[0];
                    $valor = null;

                    if (isset($row['valor'])) {
                        $valor = $row['valor'];
                    } elseif (isset($row['TRM'])) {
                        $valor = $row['TRM'];
                    } elseif (isset($row['trm'])) {
                        $valor = $row['trm'];
                    }

                    if ($valor !== null) {
                        $valor = is_string($valor) ? str_replace([',', ' '], ['', ''], $valor) : $valor;
                        return [
                            'valor' => (float)$valor,
                            'fuente' => 'Datos Abiertos Colombia (TRM Oficial)'
                        ];
                    }
                }
            }
        } catch (Exception $e) {
        }

        return ['valor' => 3950.00, 'fuente' => 'TRM Estimada (Error de conexión)'];
    }

    /**
     * Actualiza masivamente los productos de oro en la base de datos
     */
    public function actualizarPreciosOro(): array
    {
        try {
            $this->db->beginTransaction();

            $cotizacion = $this->obtenerCotizacionActual();
            
            // Obtenemos el margen de ganancia configurado (ej: 1.30 para un 30%)
            $resMargen = $this->db->select("SELECT valor FROM configuracion WHERE clave = 'margen' LIMIT 1");
            $margen = isset($resMargen[0]['valor']) ? (float)$resMargen[0]['valor'] : 1.25;

            // Buscamos solo productos que contengan "oro" en su material
            $productos = $this->db->select("SELECT id, nombre, precio, peso_neto FROM productos WHERE LOWER(material) LIKE '%oro%'");
            $actualizados = [];

            foreach ($productos as $producto) {
                // FÓRMULA: (Peso * Precio Gramo USD * TRM) * Margen de ganancia
                $nuevo_precio = round(($producto['peso_neto'] * $cotizacion['precio_oro_gramo'] * $cotizacion['trm']) * $margen, 0);

                $this->db->execute(
                    "UPDATE productos SET precio = :precio WHERE id = :id",
                    [
                        ':precio' => $nuevo_precio,
                        ':id' => $producto['id']
                    ]
                );

                $actualizados[] = [
                    'id' => $producto['id'],
                    'nombre' => $producto['nombre'],
                    'precio_anterior' => $producto['precio'],
                    'precio_nuevo' => $nuevo_precio,
                    'anterior' => $producto['precio'],
                    'nuevo' => $nuevo_precio
                ];
            }

            $this->db->commit();

            return [
                'ok' => true,
                'cotizacion_usada' => $cotizacion,
                'productos_procesados' => count($actualizados),
                'detalle' => $actualizados
            ];

        } catch (Exception $e) {
            if ($this->db) $this->db->rollback();
            throw $e;
        }
    }
}