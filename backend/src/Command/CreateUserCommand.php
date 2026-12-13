<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\AuditLog;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Crée un compte de rédaction. Le mot de passe est saisi en mode masqué (ou lu depuis la variable
 * d'environnement RISS_NEW_USER_PASSWORD pour l'automatisation) ; il n'est jamais passé en argument.
 */
#[AsCommand(name: 'riss:user:create', description: 'Crée un compte de l\'espace de rédaction.')]
final class CreateUserCommand extends Command
{
    private const MIN_LENGTH = 12;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED)
            ->addArgument('displayName', InputArgument::REQUIRED)
            ->addOption('role', 'r', InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'ROLE_EDITOR, ROLE_REVIEWER ou ROLE_ADMIN', ['ROLE_EDITOR']);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = (string) $input->getArgument('email');
        if (false === filter_var($email, \FILTER_VALIDATE_EMAIL)) {
            $io->error('Adresse invalide.');

            return Command::FAILURE;
        }
        if (null !== $this->em->getRepository(User::class)->findOneBy(['email' => mb_strtolower($email)])) {
            $io->error('Un compte existe déjà avec cette adresse.');

            return Command::FAILURE;
        }
        $password = getenv('RISS_NEW_USER_PASSWORD');
        if (!\is_string($password) || '' === $password) {
            $password = (string) $io->askHidden('Mot de passe (12 caractères minimum)');
        }
        if (mb_strlen($password) < self::MIN_LENGTH) {
            $io->error('Mot de passe trop court.');

            return Command::FAILURE;
        }
        /** @var list<string> $roles */
        $roles = array_values((array) $input->getOption('role'));
        try {
            $user = new User($email, (string) $input->getArgument('displayName'), $roles);
        } catch (\InvalidArgumentException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }
        $user->setPassword($this->hasher->hashPassword($user, $password));
        $this->em->persist($user);
        $this->em->persist(new AuditLog('user.create', 'User', $user->getId()->toRfc4122(), 'console', ['roles' => $roles]));
        $this->em->flush();
        $io->success(\sprintf('Compte créé : %s (%s).', $user->getEmail(), implode(', ', $roles)));

        return Command::SUCCESS;
    }
}
