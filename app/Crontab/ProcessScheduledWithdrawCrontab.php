<?php

declare(strict_types=1);

namespace App\Crontab;

use App\Application\UseCase\ProcessScheduledWithdrawUseCase;
use Hyperf\Crontab\Annotation\Crontab;
use Hyperf\Di\Annotation\Inject;
use Hyperf\Logger\LoggerFactory;
use Psr\Log\LoggerInterface;
use Throwable;

#[Crontab(
    name: 'ProcessScheduledWithdraws',
    rule: '* * * * *',
    memo: 'Process pending scheduled withdrawals every minute',
    enable: true
)]
class ProcessScheduledWithdrawCrontab
{
    #[Inject]
    protected ProcessScheduledWithdrawUseCase $useCase;

    #[Inject]
    protected LoggerFactory $loggerFactory;

    private LoggerInterface $logger;

    public function __construct()
    {
    }

    /**
     * Execute cron job to process scheduled withdrawals
     */
    public function execute(): void
    {
        $this->logger = $this->loggerFactory->get('crontab');

        try {
            $count = $this->useCase->execute();

            $this->logger->info('Scheduled withdrawals processed', [
                'processed_count' => $count,
                'timestamp' => date('c'),
            ]);
        } catch (Throwable $e) {
            $this->logger->error('Scheduled withdrawals processing failed', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'timestamp' => date('c'),
            ]);
        }
    }
}

