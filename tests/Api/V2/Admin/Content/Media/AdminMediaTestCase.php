<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Base des tests de l'API de la médiathèque : médias titrés par langue, stockage de test vidé après chaque test
 */

namespace App\Tests\Api\V2\Admin\Content\Media;

use App\Entity\Admin\Content\Media\Media;
use App\Entity\Admin\Content\Media\MediaFolder;
use App\Entity\Admin\Content\Media\MediaTranslation;
use App\Entity\Admin\System\ActionLog;
use App\Entity\Admin\System\User;
use App\Enum\Admin\System\Options\OptionSystem;
use App\Service\Admin\System\OptionSystemService;
use App\Tests\Api\V2\AppApiV2TestCase;
use App\Tests\Helper\Media\TestImage;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Response;

abstract class AdminMediaTestCase extends AppApiV2TestCase
{
    protected function tearDown(): void
    {
        $this->clearMediaStorage();
        parent::tearDown();
    }

    /**
     * Média titré « <title> » en français et « <title> en » en anglais, texte alternatif « alt <title> » en français
     * @param MediaFolder|null $folder
     * @param User|null $user auteur, aucun si null
     * @param string $title
     * @param array $customData
     * @return Media
     */
    protected function createTitledMedia(
        ?MediaFolder $folder,
        ?User $user,
        string $title,
        array $customData = [],
    ): Media {
        $media = $this->createMedia($folder, $user, $customData);
        $media->setUser($user);
        $media
            ->getMediaTranslationByLocale('fr')
            ->setTitle($title)
            ->setAlt('alt ' . $title);
        $media->addMediaTranslation((new MediaTranslation())->setLocale('en')->setTitle($title . ' en'));
        $this->em->flush();
        return $media;
    }

    /**
     * Envoi multipart/form-data d'un formulaire et de ses fichiers
     * @param string $path
     * @param array<string, string> $fields
     * @param array<string, UploadedFile> $files
     * @param array<string, string> $headers
     * @return Response
     */
    protected function upload(string $path, array $fields, array $files, array $headers): Response
    {
        $server = [...$headers, 'HTTP_ACCEPT_LANGUAGE' => '', 'HTTP_ACCEPT' => 'application/ld+json'];
        $server['CONTENT_TYPE'] = 'multipart/form-data';
        $this->client->request('POST', self::PREFIX . $path, $fields, $files, $server);
        return $this->client->getResponse();
    }

    /**
     * Fichier envoyé, écrit dans un fichier temporaire
     * @param string $bytes
     * @param string $name nom d'origine
     * @return UploadedFile
     */
    protected function uploadedFile(string $bytes, string $name): UploadedFile
    {
        return new UploadedFile(TestImage::file($bytes), $name, test: true);
    }

    /**
     * Contenu d'une vidéo MP4 minimale, reconnue comme video/mp4
     * @return string
     */
    protected function mp4(): string
    {
        return "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom" . str_repeat("\x00", 64);
    }

    /**
     * En-têtes d'une session back-office d'un nouveau contributeur
     * @param User|null $user rempli avec le contributeur créé
     * @return array<string, string>
     */
    protected function contributorHeaders(?User &$user = null): array
    {
        $user = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);
        return $this->adminSessionHeaders($user);
    }

    /**
     * En-têtes d'une session back-office d'un nouvel administrateur
     * @param User|null $user
     * @return array<string, string>
     */
    protected function adminHeaders(?User &$user = null): array
    {
        $user = $this->createUserAdmin(['disabled' => false, 'anonymous' => false]);
        return $this->adminSessionHeaders($user);
    }

    /**
     * @param bool $allow
     * @return void
     */
    protected function setAllowDelete(bool $allow): void
    {
        $this->container
            ->get(OptionSystemService::class)
            ->saveValueByKee(OptionSystem::OS_ALLOW_DELETE_DATA->value, $allow ? '1' : '0');
    }

    /**
     * Actions du journal du module, de la plus ancienne à la plus récente
     * @return array<int, array{0: string|null, 1: string|null, 2: string|null}>
     */
    protected function logs(): array
    {
        return array_map(
            fn(ActionLog $log) => [$log->getAction(), $log->getResourceId(), $log->getLabel()],
            $this->em->getRepository(ActionLog::class)->findBy(['module' => 'media'], ['id' => 'ASC']),
        );
    }

    /**
     * Identifiants des éléments d'une collection
     * @param string $path
     * @param array $headers
     * @return int[]
     */
    protected function ids(string $path, array $headers): array
    {
        $response = $this->requestV2('GET', $path, headers: $headers);
        $this->assertEquals(200, $response->getStatusCode(), $path);
        return array_column($this->decode($response)['member'], 'id');
    }
}
