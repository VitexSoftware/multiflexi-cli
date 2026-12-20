<?php

declare(strict_types=1);

/**
 * This file is part of the MultiFlexi package
 *
 * https://multiflexi.eu/
 *
 * (c) Vítězslav Dvořák <http://vitexsoftware.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace MultiFlexi\Cli\Command\Task;

use MultiFlexi\Cli\Command\MultiFlexiCommand;
use MultiFlexi\Task;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Re-open a terminal Task so the obligation is attempted again.
 *
 * Event Tasks (a paid order, a webhook) have no successor window: when one is
 * given up because a downstream service was unavailable, it stays lost unless
 * it is re-opened. The eventor dispatches an open event Task again.
 */
class RetryCommand extends MultiFlexiCommand
{
    protected static $defaultName = 'task:retry';

    protected function configure(): void
    {
        $this
            ->setName('task:retry')
            ->setDescription('Re-open a failed or dead Task so it is attempted again')
            ->addOption('id', null, InputOption::VALUE_REQUIRED, 'Task ID')
            ->addOption('format', 'f', InputOption::VALUE_OPTIONAL, 'Output format: text or json', 'text');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $format = strtolower((string) $input->getOption('format'));
        $id = (int) $input->getOption('id');

        if ($id <= 0) {
            return self::error($output, $format, _('Missing --id'));
        }

        $task = new Task($id);

        if ((int) $task->getMyKey() === 0) {
            return self::error($output, $format, sprintf(_('Task #%d not found'), $id));
        }

        $state = (string) $task->getDataValue('state');

        if (\in_array($state, [Task::STATE_FULFILLED, Task::STATE_FULFILLED_LATE], true)) {
            return self::error($output, $format, sprintf(_('Task #%d is already fulfilled (%s)'), $id, $state));
        }

        if (\in_array($state, [Task::STATE_OPEN, Task::STATE_RUNNING], true)) {
            $result = ['id' => $id, 'state' => $state, 'retried' => false, 'message' => _('Task is already pending')];
        } else {
            $task->reopenForRetry();
            $result = ['id' => $id, 'state' => Task::STATE_OPEN, 'retried' => true, 'message' => _('Task re-opened')];
        }

        if ($format === 'json') {
            $output->writeln(json_encode($result, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }

        $output->writeln(sprintf('#%d: %s (%s)', $id, $result['message'], $result['state']));

        return self::SUCCESS;
    }

    private static function error(OutputInterface $output, string $format, string $message): int
    {
        if ($format === 'json') {
            $output->writeln(json_encode(['status' => 'error', 'message' => $message], \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE));
        } else {
            $output->writeln('<error>'.$message.'</error>');
        }

        return self::FAILURE;
    }
}
