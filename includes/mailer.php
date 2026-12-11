<?php
/**
 * Simple SMTP Mailer for Bloge
 * Lightweight SMTP client to send emails via TLS/SSL without external dependencies.
 */

class BlogeMailer
{
    private $host;
    private $port;
    private $user;
    private $pass;
    private $encryption;
    private $error;

    public function __construct(array $settings)
    {
        $this->host = $settings['smtp_host'] ?? '';
        $this->port = (int)($settings['smtp_port'] ?? 587);
        $this->user = $settings['smtp_user'] ?? '';
        $this->pass = $settings['smtp_pass'] ?? '';
        $this->encryption = strtolower((string)($settings['smtp_encryption'] ?? 'tls'));
    }

    public function send(string $to, string $subject, string $body, string $fromName, string $fromEmail): bool
    {
        if (empty($this->host)) {
            $this->error = "SMTP Host is not configured.";
            return false;
        }

        try {
            $socket = fsockopen(
                ($this->encryption === 'ssl' ? 'ssl://' : '') . $this->host,
                $this->port,
                $errno,
                $errstr,
                30
            );

            if (!$socket) {
                throw new Exception("Could not connect to SMTP host: $errstr ($errno)");
            }

            $this->getResponse($socket); // Connection greeting

            $this->sendCommand($socket, "EHLO " . $_SERVER['HTTP_HOST']);
            
            if ($this->encryption === 'tls') {
                $this->sendCommand($socket, "STARTTLS");
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new Exception("Could not enable TLS encryption.");
                }
                $this->sendCommand($socket, "EHLO " . $_SERVER['HTTP_HOST']);
            }

            if (!empty($this->user)) {
                $this->sendCommand($socket, "AUTH LOGIN");
                $this->sendCommand($socket, base64_encode($this->user));
                $this->sendCommand($socket, base64_encode($this->pass));
            }

            $this->sendCommand($socket, "MAIL FROM: <$fromEmail>");
            $this->sendCommand($socket, "RCPT TO: <$to>");
            $this->sendCommand($socket, "DATA");
            
            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-type: text/html; charset=UTF-8\r\n";
            $headers .= "From: $fromName <$fromEmail>\r\n";
            $headers .= "To: <$to>\r\n";
            $headers .= "Subject: $subject\r\n";
            $headers .= "Date: " . date('r') . "\r\n";
            
            $this->sendCommand($socket, $headers . "\r\n" . $body . "\r\n.");
            $this->sendCommand($socket, "QUIT");

            fclose($socket);
            return true;
        } catch (Exception $e) {
            $this->error = $e->getMessage();
            return false;
        }
    }

    private function sendCommand($socket, $cmd)
    {
        fputs($socket, $cmd . "\r\n");
        return $this->getResponse($socket);
    }

    private function getResponse($socket)
    {
        $response = "";
        while ($line = fgets($socket, 515)) {
            $response .= $line;
            if (isset($line[3]) && $line[3] == ' ') break;
        }
        return $response;
    }

    public function getLastError(): string
    {
        return (string)$this->error;
    }
}
