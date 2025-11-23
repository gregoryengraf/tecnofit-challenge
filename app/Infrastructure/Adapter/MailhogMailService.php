<?php

declare(strict_types=1);

namespace App\Infrastructure\Adapter;

use App\Domain\Service\NotificationServiceInterface;
use Swoole\Coroutine\Client;

use function Hyperf\Support\env;

class MailhogMailService implements NotificationServiceInterface
{
    private string $host;
    private int $port;

    public function __construct()
    {
        $this->host = env('MAIL_HOST', '127.0.0.1');
        $this->port = (int) env('MAIL_PORT', 1025);
    }

    public function notify(string $recipient, string $subject, string $message): void
    {
        $client = new Client(SWOOLE_SOCK_TCP);
        if (! $client->connect($this->host, $this->port, 0.5)) {
            // Log error or throw, but notification failure shouldn't block transaction ideally.
            fwrite(STDERR, "Failed to connect to Mailhog at {$this->host}:{$this->port}\n");
            return;
        }

        $this->read($client);

        $this->send($client, "HELO localhost");
        $this->read($client);

        $this->send($client, "MAIL FROM:<system@tecnofit.com.br>");
        $this->read($client);

        $this->send($client, "RCPT TO:<{$recipient}>");
        $this->read($client);

        $this->send($client, "DATA");
        $this->read($client);

        $body = "Subject: {$subject}\r\n";
        $body .= "From: System <system@tecnofit.com.br>\r\n";
        $body .= "To: <{$recipient}>\r\n";
        $body .= "\r\n";
        $body .= $message;
        $body .= "\r\n.";

        $this->send($client, $body);
        $this->read($client);

        $this->send($client, "QUIT");
        $client->close();
    }

    private function send(Client $client, string $data): void
    {
        $client->send($data . "\r\n");
    }

    private function read(Client $client): string
    {
        return $client->recv() ?: '';
    }
}
