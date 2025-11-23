<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Domain\Repository\IdempotencyRepositoryInterface;
use Hyperf\HttpServer\Contract\ResponseInterface as HttpResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Throwable;

class IdempotencyMiddleware implements MiddlewareInterface
{
    public function __construct(
        protected HttpResponse $response,
        protected IdempotencyRepositoryInterface $repository
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $key = $request->getHeaderLine('Idempotency-Key');

        if (empty($key)) {
            return $handler->handle($request);
        }

        $existing = $this->repository->get($key);

        if ($existing) {
            if ($existing['status'] === 'processing') {
                return $this->response->json([
                    'error' => 'Request is currently being processed',
                    'code' => 'processing_request'
                ])->withStatus(409);
            }

            if ($existing['status'] === 'done') {
                return $this->response->json($existing['response_payload'])
                    ->withStatus((int) $existing['http_code']);
            }

            if ($existing['status'] === 'failed') {
                $this->repository->update($key, null, [], 'processing');
            }
        } else {
            $this->repository->create($key);
        }

        try {
            $response = $handler->handle($request);

            $body = $response->getBody();
            $content = $body->getContents();

            $payload = json_decode($content, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $payload = ['raw_body' => $content];
            }

            $this->repository->update(
                $key,
                $response->getStatusCode(),
                is_array($payload) ? $payload : [],
                'done'
            );

            return $this->response->raw($content)->withStatus($response->getStatusCode());
        } catch (Throwable $e) {
            $this->repository->update(
                $key,
                500,
                ['error' => $e->getMessage()],
                'failed'
            );
            throw $e;
        }
    }
}
