<?php

namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

class EmailService
{
    private PHPMailer $mailer;

    public function __construct()
    {
        $this->mailer = new PHPMailer(true);
        $this->configurarSMTP();
    }

    private function configurarSMTP(): void
    {
        try {
            $this->mailer->isSMTP();

            $this->mailer->Host = $_ENV['SMTP_HOST'] ?? 'mail.appenxu.com';
            $this->mailer->SMTPAuth = true;

            $this->mailer->Username = $_ENV['SMTP_USERNAME'] ?? '';
            $this->mailer->Password = $_ENV['SMTP_PASSWORD'] ?? '';

            // IMPORTANTE:
            // Puerto 465 = SSL/TLS directo
            $this->mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;

            $this->mailer->Port = (int)($_ENV['SMTP_PORT'] ?? 465);

            $this->mailer->CharSet = 'UTF-8';

            // Remitente
            $this->mailer->setFrom(
                $_ENV['SMTP_FROM_EMAIL']
                    ?? $_ENV['SMTP_USERNAME']
                    ?? 'notificaciones@appenxu.com',

                $_ENV['SMTP_FROM_NAME'] ?? 'ENXU'
            );

        } catch (Exception $e) {
            throw new \Exception(
                "Error configurando SMTP: " . $e->getMessage()
            );
        }
    }

    public function enviarCodigoVerificacion(string $email, string $codigo): bool
    {
        try {
            $this->mailer->clearAddresses();
            $this->mailer->clearAttachments();
            $this->mailer->addAddress($email);

            $logoCid = $this->adjuntarLogo();

            $this->mailer->isHTML(true);
            $this->mailer->Subject = 'Código de Verificación - ENXU';
            
            $htmlBody = $this->generarTemplateVerificacion($codigo, $logoCid);
            $this->mailer->Body = $htmlBody;
            $this->mailer->AltBody = $this->generarTextoPlanoVerificacion($codigo);

            return $this->mailer->send();
        } catch (Exception $e) {
            error_log("Error enviando email: " . $e->getMessage());
            return false;
        }
    }

    private function generarTemplateVerificacion(string $codigo, ?string $logoCid = null): string
    {
        $logoHtml = $logoCid
            ? "<img src='cid:{$logoCid}' alt='ENXU' style='max-width: 180px; height: auto;'>"
            : '<h1>ENXU</h1>';

        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Código de Verificación</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #9c27b0; color: white; padding: 20px; text-align: center; }
                .content { padding: 30px 20px; background: #f9f9f9; }
                .code-box { 
                    background: white; 
                    border: 2px solid #9c27b0; 
                    border-radius: 8px; 
                    padding: 20px; 
                    text-align: center; 
                    margin: 20px 0; 
                }
                .code { 
                    font-size: 32px; 
                    font-weight: bold; 
                    color: #9c27b0; 
                    letter-spacing: 8px; 
                }
                .footer { padding: 20px; text-align: center; color: #666; font-size: 12px; }
                .warning { color: #e74c3c; font-weight: bold; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    {$logoHtml}
                    <p>Verificación de Cuenta</p>
                </div>
                <div class='content'>
                    <h2>¡Bienvenido!</h2>
                    <p>Gracias por registrarte en ENXU. Para completar tu registro, por favor ingresa el siguiente código de verificación:</p>
                    
                    <div class='code-box'>
                        <div class='code'>{$codigo}</div>
                    </div>
                    
                    <p><strong>Instrucciones:</strong></p>
                    <ul>
                        <li>Este código es válido por <strong>10 minutos</strong></li>
                        <li>Ingresa el código en la aplicación para verificar tu cuenta</li>
                        <li>Si no solicitaste este código, ignora este mensaje</li>
                    </ul>
                    
                    <p class='warning'>No compartas este código con nadie</p>
                </div>
                <div class='footer'>
                    <p>Este es un mensaje automático, por favor no respondas a este email.</p>
                    <p>&copy; " . date('Y') . " API ENXU. Todos los derechos reservados.</p>
                </div>
            </div>
        </body>
        </html>";
    }

    private function generarTextoPlanoVerificacion(string $codigo): string
    {
        return "
ENXU - Código de Verificación

¡Bienvenido!

Gracias por registrarte en ENXU. Para completar tu registro, por favor ingresa el siguiente código de verificación:

CÓDIGO: {$codigo}

Instrucciones:
- Este código es válido por 10 minutos
- Ingresa el código en la aplicación para verificar tu cuenta
- Si no solicitaste este código, ignora este mensaje

⚠️ No compartas este código con nadie

Este es un mensaje automático, por favor no respondas a este email.
© " . date('Y') . " ENXU. Todos los derechos reservados.
        ";
    }

    private function adjuntarLogo(): ?string
    {
        $rutaLogo = $this->resolverRutaLogo();

        if (!is_file($rutaLogo)) {
            return null;
        }

        $cid = 'logo_enxu_' . uniqid();

        try {
            $this->mailer->addEmbeddedImage(
                $rutaLogo,
                $cid,
                'logo-enxu.png'
            );
            return $cid;
        } catch (Exception $e) {
            error_log('No se pudo adjuntar el logo: ' . $e->getMessage());
            return null;
        }
    }

    private function resolverRutaLogo(): string
    {
        $rutaEnv = $_ENV['EMAIL_LOGO_PATH'] ?? null;
        if ($rutaEnv && is_string($rutaEnv)) {
            return $rutaEnv;
        }

        return realpath(__DIR__ . '/../../public/assets/img/logo-enxu.png') ?: __DIR__ . '/../../public/assets/img/logo-enxu.png';
    }

 public function enviarRecuperacionPassword(string $email, string $enlace, int $minutos): bool
    {
        try {
            $this->mailer->clearAddresses();
            $this->mailer->clearAttachments();
            $this->mailer->addAddress($email);

            $logoCid = $this->adjuntarLogo();

            $this->mailer->isHTML(true);
            $this->mailer->Subject = 'Recupera tu contraseña en ENXU';
            $htmlBody = $this->generarTemplateRecuperacion($enlace, $minutos, $logoCid);
            $this->mailer->Body = $htmlBody;
            $this->mailer->AltBody = $this->generarTextoPlanoRecuperacion($enlace, $minutos);

            return $this->mailer->send();
        } catch (Exception $e) {
            error_log("Error enviando email de recuperación: " . $e->getMessage());
            return false;
        }
    }

    private function generarTemplateRecuperacion(string $enlace, int $minutos, ?string $logoCid = null): string
    {
        $logoHtml = $logoCid
            ? "
                <img 
                    src='cid:{$logoCid}' 
                    alt='ENXU' 
                    width='90'
                    style='display:block; width:90px; max-width:90px; height:auto; margin:0 auto 12px auto; border:0;'
                >
            "
            : "
                <div style='font-size:34px; font-weight:700; color:#ffffff; letter-spacing:1px;'>
                    ENXU
                </div>
            ";

        return "
        <!DOCTYPE html>
        <html lang='es'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Recuperación de Contraseña - ENXU</title>
        </head>

        <body style='
            margin:0;
            padding:0;
            background-color:#f4f5f7;
            font-family:Arial, Helvetica, sans-serif;
            color:#252525;
        '>

            <table 
                role='presentation'
                width='100%'
                cellspacing='0'
                cellpadding='0'
                border='0'
                style='width:100%; background-color:#f4f5f7;'
            >
                <tr>
                    <td align='center' style='padding:40px 15px;'>

                        <!-- CONTENEDOR PRINCIPAL -->
                        <table
                            role='presentation'
                            width='100%'
                            cellspacing='0'
                            cellpadding='0'
                            border='0'
                            style='
                                width:100%;
                                max-width:600px;
                                background-color:#ffffff;
                                border-radius:16px;
                                overflow:hidden;
                                box-shadow:0 8px 30px rgba(0,0,0,0.08);
                            '
                        >

                            <!-- HEADER -->
                            <tr>
                                <td
                                    align='center'
                                    style='
                                        padding:38px 30px 32px 30px;
                                        background-color:#9c27b0;
                                        background:linear-gradient(135deg,#7b1fa2 0%,#9c27b0 55%,#b52ac7 100%);
                                    '
                                >

                                    {$logoHtml}

                                    <div style='
                                        font-size:28px;
                                        font-weight:700;
                                        color:#ffffff;
                                        letter-spacing:0.5px;
                                        margin-top:6px;
                                    '>
                                        ENXU
                                    </div>

                                    <div style='
                                        font-size:14px;
                                        color:#f4dafa;
                                        margin-top:10px;
                                    '>
                                        Recuperación de contraseña
                                    </div>

                                </td>
                            </tr>


                            <!-- CONTENIDO -->
                            <tr>
                                <td style='padding:40px 38px 20px 38px;'>

                                    <div style='
                                        font-size:24px;
                                        line-height:32px;
                                        font-weight:700;
                                        color:#202124;
                                        margin-bottom:16px;
                                    '>
                                        ¿Olvidaste tu contraseña?
                                    </div>

                                    <div style='
                                        font-size:15px;
                                        line-height:24px;
                                        color:#5f6368;
                                        margin-bottom:26px;
                                    '>
                                        Hemos recibido una solicitud para restablecer la contraseña de tu cuenta en 
                                        <strong style='color:#333333;'>ENXU</strong>.
                                    </div>

                                    <div style='
                                        font-size:15px;
                                        line-height:24px;
                                        color:#5f6368;
                                        margin-bottom:30px;
                                    '>
                                        Para continuar, presiona el siguiente botón:
                                    </div>


                                    <!-- BOTÓN -->
                                    <table
                                        role='presentation'
                                        width='100%'
                                        cellspacing='0'
                                        cellpadding='0'
                                        border='0'
                                        style='margin-bottom:30px;'
                                    >
                                        <tr>
                                            <td align='center'>

                                                <table
                                                    role='presentation'
                                                    cellspacing='0'
                                                    cellpadding='0'
                                                    border='0'
                                                >
                                                    <tr>
                                                        <td
                                                            align='center'
                                                            bgcolor='#9c27b0'
                                                            style='
                                                                border-radius:9px;
                                                                background-color:#9c27b0;
                                                            '
                                                        >

                                                            <a
                                                                href='{$enlace}'
                                                                target='_blank'
                                                                style='
                                                                    display:inline-block;
                                                                    padding:15px 32px;
                                                                    font-size:16px;
                                                                    line-height:20px;
                                                                    font-weight:700;
                                                                    font-family:Arial, Helvetica, sans-serif;
                                                                    color:#ffffff !important;
                                                                    text-decoration:none !important;
                                                                    background-color:#9c27b0;
                                                                    border-radius:9px;
                                                                '
                                                            >
                                                                Restablecer mi contraseña
                                                            </a>

                                                        </td>
                                                    </tr>
                                                </table>

                                            </td>
                                        </tr>
                                    </table>


                                    <!-- AVISO EXPIRACIÓN -->
                                    <table
                                        role='presentation'
                                        width='100%'
                                        cellspacing='0'
                                        cellpadding='0'
                                        border='0'
                                        style='
                                            margin-bottom:28px;
                                            background-color:#faf5fb;
                                            border:1px solid #ecd8f0;
                                            border-radius:10px;
                                        '
                                    >
                                        <tr>
                                            <td style='padding:16px 18px;'>

                                                <div style='
                                                    font-size:14px;
                                                    line-height:22px;
                                                    color:#64306c;
                                                '>
                                                    ⏱️ Este enlace estará disponible durante 
                                                    <strong>{$minutos} minutos</strong>.
                                                </div>

                                            </td>
                                        </tr>
                                    </table>


                                    <!-- LINK ALTERNATIVO -->
                                    <div style='
                                        font-size:13px;
                                        line-height:20px;
                                        color:#777777;
                                        margin-bottom:8px;
                                    '>
                                        Si el botón no funciona, copia y pega este enlace en tu navegador:
                                    </div>

                                    <div style='
                                        padding:13px 15px;
                                        background-color:#f7f7f8;
                                        border-radius:8px;
                                        word-break:break-all;
                                        font-size:12px;
                                        line-height:19px;
                                        margin-bottom:28px;
                                    '>
                                        <a
                                            href='{$enlace}'
                                            target='_blank'
                                            style='
                                                color:#8e24aa;
                                                text-decoration:none;
                                                word-break:break-all;
                                            '
                                        >
                                            {$enlace}
                                        </a>
                                    </div>


                                    <!-- SEGURIDAD -->
                                    <table
                                        role='presentation'
                                        width='100%'
                                        cellspacing='0'
                                        cellpadding='0'
                                        border='0'
                                        style='
                                            border-top:1px solid #eeeeee;
                                            margin-top:10px;
                                        '
                                    >
                                        <tr>
                                            <td style='padding-top:24px;'>

                                                <div style='
                                                    font-size:14px;
                                                    line-height:22px;
                                                    color:#666666;
                                                '>
                                                    🔒 <strong>¿No solicitaste este cambio?</strong>
                                                    <br>
                                                    Puedes ignorar este correo. Tu contraseña permanecerá sin cambios.
                                                </div>

                                            </td>
                                        </tr>
                                    </table>

                                </td>
                            </tr>


                            <!-- FOOTER -->
                            <tr>
                                <td
                                    align='center'
                                    style='
                                        padding:25px 30px 30px 30px;
                                        background-color:#fafafa;
                                        border-top:1px solid #eeeeee;
                                    '
                                >

                                    <div style='
                                        font-size:12px;
                                        line-height:19px;
                                        color:#999999;
                                    '>
                                        Este es un mensaje automático. Por favor, no respondas a este correo.
                                    </div>

                                    <div style='
                                        font-size:12px;
                                        line-height:19px;
                                        color:#999999;
                                        margin-top:7px;
                                    '>
                                        &copy; " . date('Y') . " ENXU. Todos los derechos reservados.
                                    </div>

                                </td>
                            </tr>

                        </table>

                    </td>
                </tr>
            </table>

        </body>
        </html>
        ";
    }

    private function generarTextoPlanoRecuperacion(string $enlace, int $minutos): string
    {
        return "ENXU - Recuperación de Contraseña\n\nHemos recibido una solicitud para restablecer tu contraseña. Si no la solicitaste, ignora este mensaje.\n\nPara continuar, visita el siguiente enlace:\n{$enlace}\n\nEste enlace expirará en {$minutos} minutos.\n\nNo compartas este enlace con nadie.\n\nEste es un mensaje automático, por favor no respondas a este email.\n© " . date('Y') . " ENXU. Todos los derechos reservados.";
    }

    /**
     * Aviso a quien modera de que llegó un reporte. Va en texto simple para que
     * nada de lo que escribió un usuario pueda alterar el formato del correo.
     *
     * @param array $datos rep_id, fecha, motivo, detalle, origen, bloqueo,
     *                     reportante y reportado (cada uno: nombre, email, id),
     *                     reportes_recibidos
     */
    public function enviarAvisoReporte(string $destino, array $datos): bool
    {
        $persona = static fn(array $p): string => sprintf(
            '%s · %s · usuario #%d',
            $p['nombre'] ?: 'Sin nombre',
            $p['email'] ?: 'sin correo',
            $p['id']
        );

        $detalle = $datos['detalle'] !== null && $datos['detalle'] !== ''
            ? '"' . $datos['detalle'] . '"'
            : '(no escribió detalle)';

        $mensaje = "Nuevo reporte en ENXU\n\n"
            . "Reporte:   #{$datos['rep_id']}  ({$datos['fecha']})\n"
            . "Motivo:    {$datos['motivo']}\n"
            . "Detalle:   {$detalle}\n"
            . "Desde:     {$datos['origen']}\n"
            . 'Bloqueó:   ' . ($datos['bloqueo'] ? 'Sí' : 'No') . "\n\n"
            . "Quién reporta:\n  " . $persona($datos['reportante']) . "\n\n"
            . "Reportado:\n  " . $persona($datos['reportado']) . "\n"
            . "  Reportes recibidos en total: {$datos['reportes_recibidos']}\n\n"
            . "Para revisarlo: tabla usuario_reporte, rep_id = {$datos['rep_id']}.\n"
            . "Pasos y comandos: PLAN_TAREA_10_AVISO_REPORTES.md (Rutina de moderación).\n";

        return $this->enviarEmailGenerico(
            $destino,
            "[ENXU] Reporte #{$datos['rep_id']}: {$datos['motivo']}",
            $mensaje
        );
    }

    public function enviarEmailGenerico(string $email, string $asunto, string $mensaje): bool
    {
        try {
            $this->mailer->clearAddresses();
            $this->mailer->addAddress($email);

            $this->mailer->isHTML(false);
            $this->mailer->Subject = $asunto;
            $this->mailer->Body = $mensaje;

            return $this->mailer->send();
        } catch (Exception $e) {
            error_log("Error enviando email genérico: " . $e->getMessage());
            return false;
        }
    }

    public function verificarConfiguracion(): array
    {
        $errores = [];
        
        if (empty($_ENV['SMTP_HOST'])) {
            $errores[] = 'SMTP_HOST no configurado';
        }
        
        if (empty($_ENV['SMTP_USERNAME'])) {
            $errores[] = 'SMTP_USERNAME no configurado';
        }
        
        if (empty($_ENV['SMTP_PASSWORD'])) {
            $errores[] = 'SMTP_PASSWORD no configurado';
        }
        
        return [
            'configurado' => empty($errores),
            'errores' => $errores
        ];
    }
}
