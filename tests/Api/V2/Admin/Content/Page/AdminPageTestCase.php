<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Aides communes aux tests des opérations d'administration des pages
 */

namespace App\Tests\Api\V2\Admin\Content\Page;

use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\System\Options\OptionSystem;
use App\Service\Admin\System\OptionSystemService;
use App\Tests\Api\V2\AppApiV2TestCase;

abstract class AdminPageTestCase extends AppApiV2TestCase
{
    /**
     * Page traduite dans les trois langues : $title en français, « $title en » et « $title es » ailleurs
     * @param User|null $user
     * @param string $title
     * @param array $customData
     * @return Page
     */
    protected function createTitledPage(?User $user, string $title, array $customData = []): Page
    {
        $page = $this->createPage(
            $user,
            array_merge(['category' => PageCategory::PAGE->value, 'disabled' => false], $customData),
        );
        $slug = strtolower((string) preg_replace('/[^a-z]+/i', '-', $title));
        foreach (['fr' => '', 'en' => ' en', 'es' => ' es'] as $locale => $suffix) {
            $this->createPageTranslation($page, [
                'locale' => $locale,
                'titre' => $title . $suffix,
                'url' => $slug . ($suffix === '' ? '' : '-' . $locale),
            ]);
        }
        return $page;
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
     * @param User|null $user rempli avec l'administrateur créé
     * @return array<string, string>
     */
    protected function adminHeaders(?User &$user = null): array
    {
        $user = $this->createUserAdmin(['disabled' => false, 'anonymous' => false]);
        return $this->adminSessionHeaders($user);
    }

    /**
     * Identifiants des pages d'une collection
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

    /**
     * Active ou désactive la validation des pages
     * @param bool $active
     * @return void
     */
    protected function setPageValidation(bool $active): void
    {
        $this->container
            ->get(OptionSystemService::class)
            ->saveValueByKee(OptionSystem::OS_PAGE_VALIDATION->value, $active ? '1' : '0');
    }
}
