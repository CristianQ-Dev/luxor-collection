<?php
namespace LuxorCollection\Utils;

use LuxorCollection\Database;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;
use Exception;

class Notificador {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function encolar(string $destinatario, string $asunto, string $cuerpo_html): int {
        $sql = "INSERT INTO cola_notificaciones (destinatario, asunto, cuerpo_html, estado) 
                VALUES (:dest, :asunto, :cuerpo, 'pendiente')";
        $this->db->execute($sql, [':dest' => $destinatario, ':asunto' => $asunto, ':cuerpo' => $cuerpo_html]);
        return (int)$this->db->lastInsertId();
    }

    public function procesarCola(): void {
        $sql = "SELECT * FROM cola_notificaciones WHERE estado = 'pendiente' LIMIT 10";
        $pendientes = $this->db->select($sql);

        foreach ($pendientes as $notificacion) {
            try {
                $this->enviarEmail($notificacion['destinatario'], $notificacion['asunto'], $notificacion['cuerpo_html']);
                
                $this->db->execute(
                    "UPDATE cola_notificaciones SET estado = 'enviado', enviado_en = NOW() WHERE id = :id",
                    [':id' => $notificacion['id']]
                );
            } catch (Exception $e) {
                $this->db->execute(
                    "UPDATE cola_notificaciones SET estado = 'fallido', error_log = :error, intentos = intentos + 1 WHERE id = :id",
                    [':error' => $e->getMessage(), ':id' => $notificacion['id']]
                );
            }
        }
    }

    public function notificarKYC(string $email, string $nombre, int $orden_id, string $estado, string $mensaje = ''): int {
        $html = file_get_contents(__DIR__ . '/../Templates/kyc.html');
        $color = ($estado === 'aprobado') ? '#28a745' : (($estado === 'rechazado') ? '#dc3545' : '#ffc107');
        
        // Aquí hacemos el truco para que el HTML sea válido en el editor
        $html = str_replace(
            ['{{nombre_cliente}}', '{{orden_id}}', 'class="estado-color-dinamico"', '{{estado_kyc}}', '{{mensaje_adicional}}'],
            [$nombre, $orden_id, 'style="color: ' . $color . ';"', strtoupper($estado), $mensaje], 
            $html
        );
        return $this->encolar($email, "Actualización de Identidad - Orden #$orden_id", $html);
    }

    public function notificarRecaudo(string $email, string $nombre, int $orden_id, float $monto): int {
        $html = file_get_contents(__DIR__ . '/../Templates/recaudo.html');
        $html = str_replace(
            ['{{nombre_cliente}}', '{{orden_id}}', '{{monto_recaudo}}'],
            [$nombre, $orden_id, number_format($monto, 2)], 
            $html
        );
        return $this->encolar($email, "Pago Confirmado - Orden #$orden_id", $html);
    }

    public function notificarStock(string $email_admin, string $sku, string $nombre_producto, int $stock_actual): int {
        $html = file_get_contents(__DIR__ . '/../Templates/stock.html');
        $html = str_replace(
            ['{{sku_producto}}', '{{nombre_producto}}', '{{stock_actual}}'],
            [$sku, $nombre_producto, $stock_actual], 
            $html
        );
        return $this->encolar($email_admin, "ALERTA INVENTARIO: $sku", $html);
    }

    public function enviarEmail(string $destinatario, string $asunto, string $cuerpo_html): bool {
        $smtpHost = $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com';
        $smtpUser = $_ENV['SMTP_USER'] ?? '';
        $smtpPass = $_ENV['SMTP_PASS'] ?? '';

        if (empty($smtpUser) || empty($smtpPass)) {
            error_log("[Notificador] SMTP no configurado. Simulando envío de correo a {$destinatario} con asunto '{$asunto}'.");
            return true;
        }

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $smtpHost;
            $mail->SMTPAuth   = true;
            $mail->Username   = $smtpUser;
            $mail->Password   = $smtpPass;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = $_ENV['SMTP_PORT'] ?? 587;
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom($_ENV['SMTP_FROM_EMAIL'] ?? 'noreply@luxor.com', $_ENV['SMTP_FROM_NAME'] ?? 'LuxorCollection');
            $mail->addAddress($destinatario);
            $mail->isHTML(true);
            $mail->Subject = $asunto;
            $mail->Body    = $cuerpo_html;
            $mail->send();
            return true;
        } catch (Exception $e) {
            throw new Exception($mail->ErrorInfo ?: $e->getMessage());
        }
    }
}