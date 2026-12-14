/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Base de test vidée après les tests, comme l'attend PHPUnit, et fichiers de log du jeu de test retirés
 */
import { execFileSync } from 'node:child_process';
import { rmSync } from 'node:fs';

/** Fichiers écrits dans var/log par tests/e2e/seed.php */
const SEEDED_LOGS = ['e2estudio.log', 'e2eatelier.log'];

export default function globalTeardown(): void {
  execFileSync('php', ['bin/console', '--env=test', 'natheo:install-bdd-test', '--no-interaction'], {
    stdio: 'ignore',
  });
  for (const name of SEEDED_LOGS) rmSync(`var/log/${name}`, { force: true });
}
