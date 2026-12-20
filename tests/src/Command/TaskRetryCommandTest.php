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

namespace Test\MultiFlexi\Cli\Command;

use MultiFlexi\Cli\Command\Task\RetryCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class TaskRetryCommandTest extends \PHPUnit\Framework\TestCase
{
    public function testCommandIsConfigured(): void
    {
        $command = new RetryCommand();

        $this->assertSame('task:retry', $command->getName());
        $this->assertTrue($command->getDefinition()->hasOption('id'));
        $this->assertTrue($command->getDefinition()->hasOption('format'));
    }

    public function testMissingIdFails(): void
    {
        $tester = new CommandTester(new RetryCommand());

        $this->assertSame(Command::FAILURE, $tester->execute([]));
        $this->assertStringContainsString('Missing --id', $tester->getDisplay());
    }

    public function testMissingIdFailsInJson(): void
    {
        $tester = new CommandTester(new RetryCommand());

        $this->assertSame(Command::FAILURE, $tester->execute(['--format' => 'json']));
        $this->assertStringContainsString('"status": "error"', $tester->getDisplay());
    }
}
