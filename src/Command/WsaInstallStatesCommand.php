<?php

namespace App\Command;

use App\Entity\State;
use App\Repository\StateRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'wsa:install:states',
    description: 'Alle deutschen Bundesländer in die DB importieren',
)]
class WsaInstallStatesCommand extends Command
{
    private const array STATES = [
        'Bundesrepublik',
        'Baden-Württemberg',
        'Bayern',
        'Berlin',
        'Brandenburg',
        'Bremen',
        'Hamburg',
        'Hessen',
        'Mecklenburg-Vorpommern',
        'Niedersachsen',
        'Nordrhein-Westfalen',
        'Rheinland-Pfalz',
        'Saarland',
        'Sachsen',
        'Sachsen-Anhalt',
        'Schleswig-Holstein',
        'Thüringen',
    ];
    public function __construct(private readonly StateRepository $stateRepository)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Alle deutschen Bundesländer in die Datenbank importieren');
        $progressBar = $io->createProgressBar(count(self::STATES));
        $progressBar->start();
        foreach (self::STATES as $state) {
            $this->stateRepository->save(new State()->setName($state));
            $progressBar->advance();
            $progressBar->display();
        }
        $progressBar->finish();
        $io->newLine();
        $this->stateRepository->flush();

        $io->success('Import erfolgreich');

        return Command::SUCCESS;
    }
}
