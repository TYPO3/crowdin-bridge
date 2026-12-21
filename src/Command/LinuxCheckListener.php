<?php

declare(strict_types=1);

namespace App\Command;

use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: ConsoleEvents::COMMAND)]
final readonly class LinuxCheckListener
{
    public function __invoke(ConsoleCommandEvent $event): void
    {
        if (PHP_OS_FAMILY !== 'Linux') {
            $io = new SymfonyStyle($event->getInput(), $event->getOutput());
            $io->error(
                sprintf(
                    'Command must run on Linux, not %s',
                    PHP_OS_FAMILY,
                )
            );

            $event->disableCommand();
        }
    }
}
