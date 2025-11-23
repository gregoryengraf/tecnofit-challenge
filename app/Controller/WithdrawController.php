<?php

declare(strict_types=1);

namespace App\Controller;

use App\Application\DTO\WithdrawDTO;
use App\Application\UseCase\CreateWithdrawUseCase;
use App\Application\UseCase\ProcessWithdrawUseCase;
use App\Domain\Entity\Withdraw;
use DomainException;
use Psr\Http\Message\ResponseInterface;
use Throwable;

class WithdrawController extends AbstractController
{
    public function __construct(
        private CreateWithdrawUseCase $createUseCase,
        private ProcessWithdrawUseCase $processUseCase
    ) {}

    public function withdraw(string $accountId): ResponseInterface
    {
        $data = $this->request->all();

        if (! isset($data['amount'], $data['pix']['key'], $data['pix']['type'])) {
            return $this->response->json(['error' => 'Invalid input parameters. Required: amount, pix.key, pix.type'])->withStatus(400);
        }

        $dto = new WithdrawDTO(
            $accountId,
            (float) $data['amount'],
            (string) $data['pix']['key'],
            (string) $data['pix']['type'],
            !empty($data['schedule']) ? (string) $data['schedule'] : null
        );

        try {
            $withdraw = $this->createUseCase->execute($dto);

            if ($withdraw->isScheduled()) {
                return $this->response->json([
                    'id' => $withdraw->getId(),
                    'status' => $withdraw->getStatus(),
                    'message' => 'Withdraw scheduled successfully',
                    'scheduled_for' => $withdraw->getScheduledFor()?->format('Y-m-d H:i:s'),
                ])->withStatus(202);
            }

            $this->processUseCase->execute($withdraw->getId());

            return $this->response->json([
                'id' => $withdraw->getId(),
                'status' => Withdraw::STATUS_COMPLETED,
                'message' => 'Withdraw processed successfully',
            ])->withStatus(200);
        } catch (DomainException $e) {
            return $this->response->json(['error' => $e->getMessage()])->withStatus(422);
        } catch (Throwable $e) {
            return $this->response->json(['error' => 'Internal Server Error', 'details' => $e->getMessage()])->withStatus(500);
        }
    }
}
