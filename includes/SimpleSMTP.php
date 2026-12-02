<?php

class SimpleSMTP
{
    private $host;
    private $port;
    private $user;
    private $pass;
    private $encryption;
    private $timeout = 30;
    private $socket;
    private $debug = [];

    public function __construct($host, $port, $user, $pass, $encryption = 'tls')
    {
        $this->host = $host;
        $this->port = $port;
        $this->user = $user;
        $this->pass = $pass;
        $this->encryption = $encryption;
    }

    public function send($to, $subject, $body, $fromEmail, $fromName)
    {
        try {
            $this->connect();
            $this->auth();
            $this->mail($fromEmail);
            $this->rcpt($to);
            $this->data($subject, $body, $fromEmail, $fromName, $to);
            $this->quit();
            return true;
        } catch (Exception $e) {
            $this->log("Error: " . $e->getMessage());
            return false;
        }
    }

    private function connect()
    {
        $protocol = '';
        // If SSL is selected or port is 465, force ssl:// prefix
        if ($this->encryption === 'ssl' || $this->port == 465) {
            $protocol = 'ssl://';
        }

        $remote = $protocol . $this->host . ':' . $this->port;

        // Context to allow self-signed certs and disable strict peer verification
        // This is often needed in local environments or with certain mail providers
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            ]
        ]);

        $errno = 0;
        $errstr = '';
        $this->socket = @stream_socket_client($remote, $errno, $errstr, $this->timeout, STREAM_CLIENT_CONNECT, $context);

        if (!$this->socket) {
            $msg = "Connection failed: $errstr ($errno)";
            if (strpos($errstr, 'wrong version number') !== false && $this->port == 587 && $this->encryption === 'ssl') {
                $msg .= " - TIP: Port 587 usually requires 'TLS' (STARTTLS), not 'SSL'. Please change encryption to TLS in settings.";
            }
            throw new Exception($msg);
        }

        $this->getResponse();
        $serverName = $_SERVER['SERVER_NAME'] ?? gethostname() ?? 'localhost';
        $this->sendCommand('EHLO ' . $serverName);

        // Only start TLS if not already using SSL prefix and encryption is set to TLS
        if ($this->encryption === 'tls' && $protocol !== 'ssl://') {
            $this->sendCommand('STARTTLS');

            // Enable crypto with modern TLS support
            $crypto_method = STREAM_CRYPTO_METHOD_TLS_CLIENT;
            
            if (!stream_socket_enable_crypto($this->socket, true, $crypto_method)) {
                throw new Exception("TLS negotiation failed. The server may not support STARTTLS on this port, or SSL/TLS version is incompatible.");
            }
            $this->sendCommand('EHLO ' . $serverName);
        }
    }

    private function auth()
    {
        $this->sendCommand('AUTH LOGIN');
        $this->sendCommand(base64_encode($this->user));
        $this->sendCommand(base64_encode($this->pass));
    }

    private function mail($from)
    {
        $this->sendCommand("MAIL FROM: <$from>");
    }

    private function rcpt($to)
    {
        $this->sendCommand("RCPT TO: <$to>");
    }

    private function data($subject, $body, $fromEmail, $fromName, $to)
    {
        $this->sendCommand('DATA');

        $headers = [
            "Date: " . date("r"),
            "To: <$to>",
            "From: $fromName <$fromEmail>",
            "Subject: $subject",
            "MIME-Version: 1.0",
            "Content-Type: text/html; charset=UTF-8",
            "Content-Transfer-Encoding: base64"
        ];

        $message = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($body)) . "\r\n.";

        $this->sendCommand($message);
    }

    private function quit()
    {
        $this->sendCommand('QUIT');
        fclose($this->socket);
    }

    private function sendCommand($cmd)
    {
        fwrite($this->socket, $cmd . "\r\n");
        $this->getResponse();
    }

    private function getResponse()
    {
        $response = '';
        while (($line = fgets($this->socket, 515)) !== false) {
            $response .= $line;
            if (substr($line, 3, 1) === ' ') {
                break;
            }
        }
        $code = substr($response, 0, 3);
        if ($code >= 400) {
            throw new Exception("SMTP Error: $response");
        }
        return $response;
    }

    private function log($msg)
    {
        $this->debug[] = $msg;
    }

    public function getDebugLog()
    {
        return implode("\n", $this->debug);
    }
}
?>