<?php

declare(strict_types=1);
/**
 * Service pour gérer l'installation du site
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Service\Installation;

use App\Enum\Installation\KeyEnv;
use App\Enum\Installation\OptionInstallation;
use App\Service\Admin\AppAdminService;
use App\Service\Global\EnvFile;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class InstallationService extends AppAdminService
{
    /**
     * Retourne une valeur en fonction d'un clé dans le fichier .env
     * @param string $key
     * @return string
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getValueByKeyInEnvFile(string $key): string
    {
        $envFile = $this->getEnvFile();
        return $envFile->getValueByKey($key);
    }

    /**
     * Met à jour la valeur de $key avec $value
     * @param string $key
     * @param string $value
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function updateValueByKeyInEnvFile(string $key, string $value): void
    {
        $envFile = $this->getEnvFile();
        $envFile->updateValueByKey($key, $value);
    }

    /**
     * Retourne un nouveau secret généré aléatoirement
     * @return string
     */
    public function generateSecret(): string
    {
        $a = '0123456789abcdef';
        $secret = '';
        for ($i = 0; $i < 32; $i++) {
            $secret .= $a[rand(0, strlen($a) - 1)];
        }
        return KeyEnv::APP_SECRET->value . '=' . $secret;
    }

    /**
     * Formate les données database_url pour l'enregistrement dans le fichier .env
     * @param array $data
     * @param string $option
     * @return string
     */
    public function formatDatabaseUrlForEnvFile(array $data, string $option): string
    {
        $return = KeyEnv::DATABASE_URL->value . '="';
        $return .=
            $data['type'] . '://' . $data['login'] . ':' . $data['password'] . '@' . $data['ip'] . ':' . $data['port'];

        if ($option === OptionInstallation::DATABASE_EXIST->value) {
            $return .= '/' . $data['bdd_name'] . '?serverVersion=' . $data['version'] . '&charset=' . $data['charset'];
        }
        $return .= '"';
        return $return;
    }

    /**
     * Retourne la valeur de DATABASE_URL formaté
     * @return array
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getDatabaseUrl(): array
    {
        $databaseUrl = $this->getValueByKeyInEnvFile(KeyEnv::DATABASE_URL->value);
        $pattern = '/DATABASE_URL="(.*):\/\/(.*):(.*)@(.*):(.*)\/(.*)\?serverVersion=(.*)\&charset=(.*)"/';
        preg_match_all($pattern, $databaseUrl, $matches, PREG_SET_ORDER, 0);

        $return = [
            'type' => '',
            'login' => '',
            'password' => '',
            'ip' => '',
            'port' => '',
            'bdd_name' => '',
            'version' => '',
            'charset' => 'utf8',
        ];

        if (empty($matches)) {
            $pattern = '/DATABASE_URL="(.*):\/\/(.*):(.*)@(.*):([[:digit:]]+)/';
            preg_match_all($pattern, $databaseUrl, $matches, PREG_SET_ORDER, 0);
        }

        if (!empty($matches)) {
            $tmp = [
                'type' => $matches[0][1],
                'login' => $matches[0][2],
                'password' => $matches[0][3],
                'ip' => $matches[0][4],
                'port' => $matches[0][5],
            ];
            $return = array_replace($return, $tmp);

            if (isset($matches[0][6])) {
                $return['bdd_name'] = $matches[0][6];
                $return['version'] = $matches[0][7];
                $return['charset'] = $matches[0][8];
            }

            $parameterBag = $this->getParameterBag();

            if (empty($return['bdd_name'])) {
                $return['bdd_name'] = $parameterBag->get('app.default_database_name');
            }
        }
        return $return;
    }

    /**
     * Si le schema et la table existe, retourne true sinon false
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function checkSchema(): bool
    {
        $dataBase = $this->getDatabase();
        if ($dataBase->isSchemaExist() && $dataBase->isTableExiste()) {
            return true;
        }
        return false;
    }

    /**
     * Si des données existent dans la entity renvoi true sinon renvoi false
     * @param string $entity
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function checkDataExiste(string $entity): bool
    {
        $dataBase = $this->getDatabase();
        if ($dataBase->isDataInTable($entity)) {
            return true;
        }
        return false;
    }

    /**
     * Retourne la liste des étapes
     * @return array[]
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getAllSteps(): array
    {
        $translator = $this->getTranslator();

        return [
            ['id' => 'step-0', 'label' => $translator->trans('installation.step_0.step_label', domain: 'installation')],
            ['id' => 'step-1', 'label' => $translator->trans('installation.step_1.step_label', domain: 'installation')],
            ['id' => 'step-2', 'label' => $translator->trans('installation.step_2.step_label', domain: 'installation')],
            ['id' => 'step-3', 'label' => $translator->trans('installation.step_3.step_label', domain: 'installation')],
            ['id' => 'step-4', 'label' => $translator->trans('installation.step_4.step_label', domain: 'installation')],
        ];
    }
}
