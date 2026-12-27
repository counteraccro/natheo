<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Base des tests de la ressource AdminCarousel
 */

namespace App\Tests\Api\V2\Admin\Content\Carousel;

use App\Entity\Admin\Content\Media\Media;
use App\Entity\Admin\System\ActionLog;
use App\Entity\Admin\System\User;
use App\Enum\Admin\System\Option\SystemOption;
use App\Tests\Api\V2\AppApiV2TestCase;

abstract class AdminCarouselTestCase extends AppApiV2TestCase
{
    /**
     * @return void
     */
    protected function tearDown(): void
    {
        $this->clearMediaStorage();
        parent::tearDown();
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
     * @return array<string, string>
     */
    protected function adminHeaders(): array
    {
        return $this->adminSessionHeaders($this->createUserAdmin(['disabled' => false, 'anonymous' => false]));
    }

    /**
     * Titre de chaque langue du site
     * @param string $title
     * @return array<int, array{locale: string, title: string}>
     */
    protected function titles(string $title): array
    {
        return [
            ['locale' => 'fr', 'title' => $title],
            ['locale' => 'en', 'title' => $title . ' en'],
            ['locale' => 'es', 'title' => $title . ' es'],
        ];
    }

    /**
     * Image d'un corps de requête
     * @param Media $media
     * @param array<string, string|null> $captions légendes par langue
     * @return array{media: string, translations: array<int, array{locale: string, caption: string|null}>}
     */
    protected function image(Media $media, array $captions = []): array
    {
        return [
            'media' => '/api/v2/admin/medias/' . $media->getId(),
            'translations' => array_map(
                fn(string $locale) => ['locale' => $locale, 'caption' => $captions[$locale]],
                array_keys($captions),
            ),
        ];
    }

    /**
     * Identifiants des médias d'un carrousel renvoyé, dans l'ordre
     * @param array $content
     * @return int[]
     */
    protected function mediaIds(array $content): array
    {
        return array_map(fn(array $image) => $image['media']['id'], $content['images']);
    }

    /**
     * Légendes d'une image renvoyée, par langue
     * @param array $image
     * @return array<string, string|null>
     */
    protected function captions(array $image): array
    {
        return array_column($image['translations'], 'caption', 'locale');
    }

    /**
     * @param bool $allow
     * @return void
     */
    protected function setAllowDelete(bool $allow): void
    {
        $this->setSystemOption(SystemOption::DATA_DELETION, $allow);
    }

    /**
     * Entrées du journal du module, de la plus ancienne à la plus récente
     * @return array<int, array{0: string|null, 1: string|null, 2: string|null, 3: string|null}>
     */
    protected function logs(): array
    {
        return array_map(
            fn(ActionLog $log) => [$log->getAction(), $log->getResource(), $log->getResourceId(), $log->getLabel()],
            $this->em->getRepository(ActionLog::class)->findBy(['module' => 'carousel'], ['id' => 'ASC']),
        );
    }
}
