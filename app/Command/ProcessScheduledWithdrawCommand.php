<?php

declare(strict_types=1);

namespace App\Command;

use App\Application\UseCase\ProcessScheduledWithdrawUseCase;
use Hyperf\Command\Annotation\Command;
use Hyperf\Command\Command as HyperfCommand;
use Psr\Container\ContainerInterface;

#[Command]
class ProcessScheduledWithdrawCommand extends HyperfCommand
{
    public function __construct(protected ContainerInterface $container)
    {
        parent::__construct('withdraw:process-scheduled');
    }

    public function configure()
    {
        parent::configure();
        $this->setDescription('Process pending scheduled withdrawals');
    }

    public function handle()
    {
        /** @var ProcessScheduledWithdrawUseCase $useCase */
        $useCase = $this->container->get(ProcessScheduledWithdrawUseCase::class);

        try {
            $count = $useCase->execute();

            $log = [
                'level' => 'INFO',
                'message' => 'Scheduled withdrawals processed',
                'context' => [
                    'processed_count' => $count,
                    'timestamp' => date('c'),
                ],
            ];

            $this->line(json_encode($log));
        } catch (\Throwable $e) {
            $log = [
                'level' => 'ERROR',
                'message' => 'Scheduled withdrawals processing failed',
                'context' => [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                    'timestamp' => date('c'),
                ],
            ];

            $this->line(json_encode($log));

            return 1;
        }

        return 0;
    }
}
