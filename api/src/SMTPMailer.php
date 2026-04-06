<?php

// Enhanced SMTP Email Service for Gmail with STARTTLS support
// Supports both port 587 (STARTTLS) and port 465 (Implicit TLS)

class SMTPMailer {
    private $host = 'smtp.gmail.com';
    private $port = 587; // Try 587 first (STARTTLS)
    private $username = '';
    private $password = '';
    private $from = '';
    private $socket = null;
    private $useTLS = true;

    public function __construct($username, $password, $from) {
        $this->username = $username;
        $this->password = $password;
        $this->from = $from;
    }

    public function send($to, $subject, $message, $isHtml = true) {
        // Try port 587 with STARTTLS first
        if ($this->sendViaStartTLS($to, $subject, $message, $isHtml)) {
            return true;
        }
        
        // Fallback to port 465 with implicit SSL
        error_log("[SMTP] STARTTLS failed, trying port 465 implicit SSL...");
        return $this->sendViaImplicitSSL($to, $subject, $message, $isHtml);
    }

    private function sendViaStartTLS($to, $subject, $message, $isHtml) {
        try {
            error_log("[SMTP-STARTTLS] Connecting to {$this->host}:587...");
            
            // Connect without SSL first
            $this->socket = @stream_socket_client(
                'tcp://' . $this->host . ':587',
                $errno,
                $errstr,
                30,
                STREAM_CLIENT_CONNECT
            );

            if (!$this->socket) {
                error_log("[SMTP-STARTTLS] Connection failed: $errstr ($errno)");
                return false;
            }

            error_log("[SMTP-STARTTLS] Connected!");

            // Read greeting
            $response = $this->readResponse();
            if (strpos($response, '220') === false) {
                error_log("[SMTP-STARTTLS] No greeting from server");
                fclose($this->socket);
                return false;
            }
            error_log("[SMTP-STARTTLS] Server greeting OK");

            // Send EHLO
            $this->sendCommand("EHLO [" . gethostname() . "]");
            $response = $this->readAllResponses();
            error_log("[SMTP-STARTTLS] EHLO sent");

            // Send STARTTLS
            error_log("[SMTP-STARTTLS] Sending STARTTLS command...");
            $this->sendCommand("STARTTLS");
            $response = $this->readResponse();
            
            if (strpos($response, '220') === false) {
                error_log("[SMTP-STARTTLS] STARTTLS not supported: " . trim($response));
                $this->sendCommand("QUIT");
                fclose($this->socket);
                return false;
            }
            
            error_log("[SMTP-STARTTLS] STARTTLS negotiated");

            // Enable encryption on the socket
            if (!stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                error_log("[SMTP-STARTTLS] Failed to enable TLS encryption");
                fclose($this->socket);
                return false;
            }

            error_log("[SMTP-STARTTLS] TLS encryption enabled");

            // Send EHLO again after STARTTLS
            $this->sendCommand("EHLO [" . gethostname() . "]");
            $response = $this->readAllResponses();

            // Authenticate
            return $this->authenticate($to, $subject, $message, $isHtml);

        } catch (Exception $e) {
            error_log("[SMTP-STARTTLS] Exception: " . $e->getMessage());
            if ($this->socket) {
                fclose($this->socket);
            }
            return false;
        }
    }

    private function sendViaImplicitSSL($to, $subject, $message, $isHtml) {
        try {
            error_log("[SMTP-SSL] Connecting to {$this->host}:465 with implicit SSL...");

            $context = stream_context_create([
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                ]
            ]);

            $this->socket = @stream_socket_client(
                'ssl://' . $this->host . ':465',
                $errno,
                $errstr,
                30,
                STREAM_CLIENT_CONNECT,
                $context
            );

            if (!$this->socket) {
                error_log("[SMTP-SSL] Connection failed: $errstr ($errno)");
                return false;
            }

            error_log("[SMTP-SSL] Connected!");

            // Read greeting
            $response = $this->readResponse();
            if (strpos($response, '220') === false) {
                error_log("[SMTP-SSL] No greeting from server");
                fclose($this->socket);
                return false;
            }

            // Send EHLO
            $this->sendCommand("EHLO [" . gethostname() . "]");
            $response = $this->readAllResponses();

            // Authenticate
            return $this->authenticate($to, $subject, $message, $isHtml);

        } catch (Exception $e) {
            error_log("[SMTP-SSL] Exception: " . $e->getMessage());
            if ($this->socket) {
                fclose($this->socket);
            }
            return false;
        }
    }

    private function authenticate($to, $subject, $message, $isHtml) {
        try {
            error_log("[SMTP] Starting authentication...");
            
            // Send AUTH LOGIN
            $this->sendCommand("AUTH LOGIN");
            $response = $this->readResponse();
            
            if (strpos($response, '334') === false) {
                error_log("[SMTP] AUTH LOGIN not supported: " . trim($response));
                return false;
            }

            // Send username
            error_log("[SMTP] Sending username...");
            $this->sendCommand(base64_encode($this->username));
            $response = $this->readResponse();

            if (strpos($response, '334') === false) {
                error_log("[SMTP] Username send failed: " . trim($response));
                return false;
            }

            // Send password
            error_log("[SMTP] Sending password...");
            $this->sendCommand(base64_encode($this->password));
            $response = $this->readResponse();

            if (strpos($response, '235') === false) {
                error_log("[SMTP] Authentication failed: " . trim($response));
                error_log("[SMTP] Check your Gmail App Password");
                $this->sendCommand("QUIT");
                fclose($this->socket);
                return false;
            }

            error_log("[SMTP] ✓ Authentication successful!");

            // Now send the email
            return $this->sendEmail($to, $subject, $message, $isHtml);

        } catch (Exception $e) {
            error_log("[SMTP] Auth exception: " . $e->getMessage());
            if ($this->socket) {
                fclose($this->socket);
            }
            return false;
        }
    }

    private function sendEmail($to, $subject, $message, $isHtml) {
        try {
            error_log("[SMTP] Sending email to: $to");

            // MAIL FROM
            $this->sendCommand("MAIL FROM: <{$this->from}>");
            $response = $this->readResponse();
            if (strpos($response, '250') === false) {
                error_log("[SMTP] MAIL FROM failed: " . trim($response));
                return false;
            }

            // RCPT TO
            $this->sendCommand("RCPT TO: <$to>");
            $response = $this->readResponse();
            if (strpos($response, '250') === false) {
                error_log("[SMTP] RCPT TO failed: " . trim($response));
                return false;
            }

            // DATA
            $this->sendCommand("DATA");
            $response = $this->readResponse();
            if (strpos($response, '354') === false) {
                error_log("[SMTP] DATA command failed: " . trim($response));
                return false;
            }

            // Build headers
            $headers = "From: {$this->from}\r\n";
            $headers .= "To: $to\r\n";
            $headers .= "Subject: " . $this->encodeSubject($subject) . "\r\n";
            $headers .= "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: " . ($isHtml ? "text/html" : "text/plain") . "; charset=UTF-8\r\n";
            $headers .= "Content-Transfer-Encoding: 8bit\r\n";
            $headers .= "Date: " . date('r') . "\r\n";
            $headers .= "\r\n";

            // Send message
            fwrite($this->socket, $headers . $message . "\r\n");
            
            // Send end-of-message marker
            fwrite($this->socket, ".\r\n");
            
            $response = $this->readResponse();
            if (strpos($response, '250') === false) {
                error_log("[SMTP] Email send failed: " . trim($response));
                return false;
            }

            error_log("[SMTP] ✓ Email sent successfully to: $to");

            // Send QUIT
            $this->sendCommand("QUIT");
            fclose($this->socket);

            return true;

        } catch (Exception $e) {
            error_log("[SMTP] Send exception: " . $e->getMessage());
            if ($this->socket) {
                fclose($this->socket);
            }
            return false;
        }
    }

    private function sendCommand($command) {
        if (is_resource($this->socket)) {
            fwrite($this->socket, $command . "\r\n");
        }
    }

    private function readResponse() {
        $response = '';
        if (is_resource($this->socket)) {
            while ($line = fgets($this->socket, 1024)) {
                $response .= $line;
                if (strlen($line) >= 4 && substr($line, 3, 1) == ' ') {
                    break;
                }
            }
        }
        return $response;
    }

    private function readAllResponses() {
        $response = '';
        if (is_resource($this->socket)) {
            while ($line = fgets($this->socket, 1024)) {
                $response .= $line;
                if (strlen($line) >= 4 && substr($line, 3, 1) == ' ') {
                    break;
                }
            }
        }
        return $response;
    }

    private function encodeSubject($subject) {
        if (preg_match('/[\x80-\xFF]/', $subject)) {
            return '=?UTF-8?B?' . base64_encode($subject) . '?=';
        }
        return $subject;
    }
}

            // Read greeting
            $response = $this->readResponse();
            error_log("[SMTP] Server greeting: " . trim($response));

            // Send EHLO
            $this->sendCommand("EHLO [" . gethostname() . "]");
            $response = $this->readResponse();
            error_log("[SMTP] EHLO response: " . trim(substr($response, 0, 40)));

            // Authenticate
            $this->sendCommand("AUTH LOGIN");
            $response = $this->readResponse();
            error_log("[SMTP] AUTH LOGIN response code: " . substr($response, 0, 3));

            $this->sendCommand(base64_encode($this->username));
            $response = $this->readResponse();
            error_log("[SMTP] Username sent response code: " . substr($response, 0, 3));

            $this->sendCommand(base64_encode($this->password));
            $response = $this->readResponse();
            error_log("[SMTP] Password response: " . trim(substr($response, 0, 50)));

            if (strpos($response, '235') === false) {
                error_log("SMTP Auth failed - Response: " . trim($response));
                error_log("  Check Gmail password and 2-Step Verification status");
                $this->sendCommand("QUIT");
                fclose($this->socket);
                return false;
            }

            error_log("[SMTP] Authentication successful");

            // Set FROM
            $this->sendCommand("MAIL FROM: <{$this->from}>");
            $response = $this->readResponse();
            error_log("[SMTP] MAIL FROM response: " . substr($response, 0, 3));

            // Set TO
            $this->sendCommand("RCPT TO: <$to>");
            $response = $this->readResponse();
            error_log("[SMTP] RCPT response: " . substr($response, 0, 3));

            // Send data
            $this->sendCommand("DATA");
            $response = $this->readResponse();
            error_log("[SMTP] DATA response: " . substr($response, 0, 3));

            // Build email headers and body
            $headers = "From: {$this->from}\r\n";
            $headers .= "To: $to\r\n";
            $headers .= "Subject: " . $this->encodeSubject($subject) . "\r\n";
            $headers .= "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: " . ($isHtml ? "text/html" : "text/plain") . "; charset=UTF-8\r\n";
            $headers .= "Content-Transfer-Encoding: 8bit\r\n";
            $headers .= "Date: " . date('r') . "\r\n";
            $headers .= "\r\n";

            $fullMessage = $headers . $message . "\r\n.\r\n";

            fwrite($this->socket, $fullMessage);
            $response = $this->readResponse();
            error_log("[SMTP] Message sent response: " . substr($response, 0, 3));

            // Send QUIT
            $this->sendCommand("QUIT");
            $response = $this->readResponse();
            error_log("[SMTP] QUIT response: " . substr($response, 0, 3));

            fclose($this->socket);

            return (strpos($response, '250') !== false || strpos($response, '221') !== false);

        } catch (Exception $e) {
            error_log("SMTP Exception: " . $e->getMessage());
            if ($this->socket) {
                fclose($this->socket);
            }
            return false;
        }
    }

    private function sendCommand($command) {
        fwrite($this->socket, $command . "\r\n");
    }

    private function readResponse() {
        $response = '';
        while ($line = fgets($this->socket, 1024)) {
            $response .= $line;
            if (substr($line, 3, 1) == ' ') {
                break;
            }
        }
        return $response;
    }

    private function encodeSubject($subject) {
        if (preg_match('/[\x80-\xFF]/', $subject)) {
            return '=?UTF-8?B?' . base64_encode($subject) . '?=';
        }
        return $subject;
    }
}
