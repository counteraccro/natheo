<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Statistiques du site et guide de configuration lus par le tableau de bord de l'API d'administration
 */

namespace App\Service\Api\Admin\Global\Dashboard;

use App\Entity\Admin\Content\Comment\Comment;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageStatistique;
use App\Entity\Admin\System\ApiToken;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Comment\CommentStatus;
use App\Enum\Admin\Content\Page\PageStatistics;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\Global\Dashboard\SetupCheck;
use App\Enum\Admin\Global\Dashboard\SiteStatistic;
use App\Enum\Admin\Module\CoreModuleId;
use App\Enum\Admin\System\ApiToken\ApiTokenDefault;
use App\Enum\Admin\System\Option\SystemOption;
use App\Enum\Admin\System\User\UserDataKey;
use App\Repository\Admin\Content\Comment\CommentRepository;
use App\Repository\Admin\Content\Page\PageStatistiqueRepository;
use App\Service\Api\AppApiService;
use App\Service\Global\Token\TokenHasher;
use Psr\Cache\InvalidArgumentException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ApiAdminDashboardService extends AppApiService
{
    /**
     * Valeur de KEY_HELP_FIRST_CONNEXION qui affiche le guide
     * @var string
     */
    private const string SETUP_GUIDE_SHOWN = '1';

    /**
     * Valeur des statistiques dont l'utilisateur voit le module, dans l'ordre de SiteStatistic
     * @return array<string, int> slug de la statistique => valeur
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws InvalidArgumentException
     */
    public function getSiteStatistics(): array
    {
        $menuBuilder = $this->getAdminMenuBuilder();
        $statistics = array_filter(
            SiteStatistic::cases(),
            fn(SiteStatistic $statistic) => $menuBuilder->isModuleVisible($statistic->getModule()->value),
        );

        $commentCounts = null;
        $values = [];
        foreach ($statistics as $statistic) {
            if (in_array($statistic, [SiteStatistic::VALIDATED_COMMENTS, SiteStatistic::PENDING_COMMENTS], true)) {
                $commentCounts ??= $this->countCommentsByStatus();
            }
            $values[$statistic->getSlug()] = match ($statistic) {
                SiteStatistic::PUBLISHED_PAGES => $this->getRepository(Page::class)->count([
                    'status' => PageStatus::PUBLISH->value,
                ]),
                SiteStatistic::PAGE_READS => $this->getPageStatistiqueRepository()->sumOfPublishedPages(
                    PageStatistics::NB_READ->value,
                ),
                SiteStatistic::VALIDATED_COMMENTS => $commentCounts[CommentStatus::VALIDATE->value] ?? 0,
                SiteStatistic::PENDING_COMMENTS => $commentCounts[CommentStatus::WAIT_VALIDATION->value] ?? 0,
                SiteStatistic::USERS => $this->getRepository(User::class)->count(),
            };
        }
        return $values;
    }

    /**
     * Indique si l'utilisateur voit les modules vers lesquels mène le guide de configuration
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws InvalidArgumentException
     */
    public function canSeeSetupGuide(): bool
    {
        $menuBuilder = $this->getAdminMenuBuilder();
        return $menuBuilder->isModuleVisible(CoreModuleId::OPTION_SYSTEM->value) &&
            $menuBuilder->isModuleVisible(CoreModuleId::API_TOKEN->value);
    }

    /**
     * Résultat de chaque vérification du guide de configuration, dans l'ordre de SetupCheck
     * @return array<string, array{ok: bool, tokens: string[], editable: bool}> slug de la vérification => résultat,
     *   noms des tokens par défaut encore présents et droit de l'utilisateur sur le réglage
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getSetupChecks(): array
    {
        $systemOptions = $this->getSystemOptions();
        $isChanged = fn(SystemOption $option) => !$systemOptions->isDefault($option);
        $isEditable = function (SystemOption $option) use ($systemOptions): bool {
            $role = $systemOptions->definition($option)->role;
            return $role === null || $this->getSecurity()->isGranted($role);
        };

        $checks = [];
        foreach (SetupCheck::cases() as $check) {
            $tokens = [];
            $ok = match ($check) {
                SetupCheck::SITE_NAME => $isChanged(SystemOption::SITE_NAME),
                SetupCheck::SITE_ADDRESS => $isChanged(SystemOption::SITE_ADDRESS),
                SetupCheck::SITE_OPEN => $isChanged(SystemOption::SITE_OPEN),
                SetupCheck::API_TOKEN => ($tokens = $this->getDefaultTokenNames()) === [] &&
                    $this->getRepository(ApiToken::class)->count(['internal' => false]) > 0,
            };
            $checks[$check->getSlug()] = [
                'ok' => $ok,
                'tokens' => $tokens,
                'editable' => match ($check) {
                    SetupCheck::SITE_NAME => $isEditable(SystemOption::SITE_NAME),
                    SetupCheck::SITE_ADDRESS => $isEditable(SystemOption::SITE_ADDRESS),
                    SetupCheck::SITE_OPEN => $isEditable(SystemOption::SITE_OPEN),
                    SetupCheck::API_TOKEN => true,
                },
            ];
        }
        return $checks;
    }

    /**
     * Indique si l'utilisateur a masqué le guide de configuration ; sans valeur enregistrée, le guide est masqué
     * @param User $user
     * @return bool
     */
    public function isSetupGuideDismissed(User $user): bool
    {
        return $user->getUserDataValue(UserDataKey::HELP_FIRST_CONNEXION->value) !== self::SETUP_GUIDE_SHOWN;
    }

    /**
     * Masque ou réaffiche le guide de configuration de l'utilisateur
     * @param User $user
     * @param bool $dismissed
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function setSetupGuideDismissed(User $user, bool $dismissed): void
    {
        $this->save(
            $user->setUserDataValue(
                UserDataKey::HELP_FIRST_CONNEXION->value,
                $dismissed ? '0' : self::SETUP_GUIDE_SHOWN,
            ),
        );
    }

    /**
     * Noms des tokens d'installation encore présents, reconnus par leur valeur publiée
     * @return string[]
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getDefaultTokenNames(): array
    {
        $tokens = $this->findBy(ApiToken::class, [
            'token' => array_map(
                fn(ApiTokenDefault $token) => TokenHasher::hash($token->value),
                ApiTokenDefault::cases(),
            ),
        ]);
        $names = array_map(fn(ApiToken $token) => (string) $token->getName(), $tokens);
        sort($names);
        return $names;
    }

    /**
     * Nombre de commentaires par valeur de statut
     * @return array<int, int>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function countCommentsByStatus(): array
    {
        /** @var CommentRepository $repository */
        $repository = $this->getRepository(Comment::class);
        return array_map('intval', array_column($repository->getNbGroupByStatus(), 'nb', 'status'));
    }

    /**
     * @return PageStatistiqueRepository
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getPageStatistiqueRepository(): PageStatistiqueRepository
    {
        /** @var PageStatistiqueRepository $repository */
        $repository = $this->getRepository(PageStatistique::class);
        return $repository;
    }
}
