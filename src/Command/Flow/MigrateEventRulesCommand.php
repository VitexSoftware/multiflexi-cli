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

namespace MultiFlexi\Cli\Command\Flow;

use MultiFlexi\Cli\Command\MultiFlexiCommand;
use MultiFlexi\Flow\FlowMigration;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Convert job-chaining event rules to flows.
 */
class MigrateEventRulesCommand extends MultiFlexiCommand
{
    protected static $defaultName = 'flow:migrate-event-rules';

    protected function configure(): void
    {
        $this
            ->setName('flow:migrate-event-rules')
            ->setDescription('Convert job-chaining event rules (RunTemplate A finished -> RunTemplate B) to flows')
            ->addOption('format', 'f', InputOption::VALUE_OPTIONAL, 'Output format: text or json', 'text')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Only report what would be created (default)')
            ->addOption('apply', null, InputOption::VALUE_NONE, 'Create the flows and disable the migrated rules')
            ->setHelp('Without --apply nothing is changed. Migrated rules are disabled, never deleted. Rules whose selectors resolve to a list (fan-out) must stay on the legacy job-chain processor; flows do not fan out.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $apply = (bool) $input->getOption('apply') && !(bool) $input->getOption('dry-run');
        $report = (new FlowMigration())->migrate(!$apply);

        if (strtolower((string) $input->getOption('format')) === 'json') {
            $output->writeln(json_encode(['dry_run' => !$apply, 'rules' => $report], \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE));
        } else {
            $output->writeln($apply ? 'Applying migration' : 'Dry run (use --apply to migrate)');

            foreach ($report as $row) {
                $output->writeln(sprintf('rule #%d: %s%s - %s', $row['rule_id'], $row['status'], $row['flow_id'] ? ' (flow #'.$row['flow_id'].')' : '', $row['message']));
            }

            $output->writeln(sprintf('%d rule(s)', \count($report)));
        }

        return \in_array('error', array_column($report, 'status'), true) ? MultiFlexiCommand::FAILURE : MultiFlexiCommand::SUCCESS;
    }
}
