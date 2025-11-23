<?php

declare(strict_types=1);

namespace App\Controller;

use App\Application\DTO\RegisterPixKeyDTO;
use App\Application\UseCase\RegisterPixKeyUseCase;
use Hyperf\HttpServer\Contract\RequestInterface;
use Hyperf\HttpServer\Contract\ResponseInterface;

class AccountController extends AbstractController
{
    public function __construct(
        private RegisterPixKeyUseCase $registerPixKeyUseCase
    ) {}

    public function registerPixKey(string $accountId, RequestInterface $request, ResponseInterface $response)
    {
        $type = $request->input('type');
        $key = $request->input('key');

        try {
            $dto = new RegisterPixKeyDTO($accountId, $type, $key);
            $pixKey = $this->registerPixKeyUseCase->execute($dto);

            return $response->json([
                'id' => $pixKey->getId(),
                'account_id' => $pixKey->getAccountId(),
                'type' => $pixKey->getType(),
                'key' => $pixKey->getKey(),
            ])->withStatus(201);
        } catch (\InvalidArgumentException $e) {
            return $response->json(['error' => $e->getMessage()])->withStatus(400);
        } catch (\DomainException $e) {
            return $response->json(['error' => $e->getMessage()])->withStatus(422);
        } catch (\Throwable $e) {
            return $response->json(['error' => 'Internal Server Error'])->withStatus(500);
        }
    }
}
