<?php

declare(strict_types=1);
/**
 * Service pour le dashboard
 * @author Gourdon Aymeric
 * @version 1.0
 */
namespace App\Service\Admin;

use App\Entity\Admin\Content\Comment\Comment;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\System\ApiToken;
use App\Enum\Admin\Comment\CommentStatus;
use App\Enum\Admin\Content\Page\PageStatistics;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\System\Options\OptionSystem;
use App\Repository\Admin\Content\Comment\CommentRepository;
use App\Repository\Admin\Content\Page\PageRepository;
use App\Repository\Admin\Content\Page\PageStatistiqueRepository;
use App\Repository\Admin\System\ApiTokenRepository;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use App\Service\Global\Token\TokenHasher;
use App\Enum\Admin\System\ApiToken\ApiTokenDefault;
use App\Enum\Admin\System\ApiToken\ApiTokenScope;

class DashboardService extends AppAdminService
{
    public function __construct(
        #[AutowireLocator(self::HANDLERS)] ContainerInterface $handlers,
        private readonly ApiTokenRepository $apiTokenRepo,
        private readonly CommentRepository $commentRepo,
        private readonly PageRepository $pageRepo,
        private readonly PageStatistiqueRepository $pageStatistiqueRepo,
    ) {
        parent::__construct($handlers);
    }

    /**
     * Retourne les informations du block Help config
     * @return array
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getBlockHelpConfig(): array
    {
        $translator = $this->getTranslator();
        $optionSystem = $this->getOptionSystemService();
        $siteName = $optionSystem->getValueByKey(OptionSystem::OS_SITE_NAME->value);
        $adresseSite = $optionSystem->getValueByKey(OptionSystem::OS_ADRESSE_SITE->value);
        $openSite = $optionSystem->getValueByKey(OptionSystem::OS_OPEN_SITE->value);
        $apiTokensDefault = $this->findBy(ApiToken::class, [
            'token' => array_map(
                [TokenHasher::class, 'hash'],
                [ApiTokenDefault::READ->value, ApiTokenDefault::WRITE->value, ApiTokenDefault::ADMIN->value],
            ),
        ]);
        $nbApiToken = $this->apiTokenRepo->count(['internal' => false]);

        $configComplete = true;
        $body = [
            OptionSystem::OS_SITE_NAME->value => [
                'success' => true,
                'msg' => $translator->trans(
                    'dashboard.help_first_connection.site_name_success',
                    domain: 'dashboard',
                ),
            ],
            OptionSystem::OS_ADRESSE_SITE->value => [
                'success' => true,
                'msg' => $translator->trans(
                    'dashboard.help_first_connection.site_address_success',
                    domain: 'dashboard',
                ),
            ],
            OptionSystem::OS_OPEN_SITE->value => [
                'success' => true,
                'msg' => $translator->trans(
                    'dashboard.help_first_connection.site_open_success',
                    domain: 'dashboard',
                ),
            ],
            'API_TOKEN_STATUS' => [
                'success' => true,
                'msg' => $translator->trans(
                    'dashboard.help_first_connection.api_token_success',
                    domain: 'dashboard',
                ),
            ],
        ];
        if ($siteName === OptionSystem::OS_SITE_NAME->getDefault()) {
            $body[OptionSystem::OS_SITE_NAME->value] = [
                'success' => false,
                'msg' => $translator->trans(
                    'dashboard.help_first_connection.site_name_warning',
                    domain: 'dashboard',
                ),
            ];
            $configComplete = false;
        }

        if ($adresseSite === OptionSystem::OS_ADRESSE_SITE->getDefault()) {
            $body[OptionSystem::OS_ADRESSE_SITE->value] = [
                'success' => false,
                'msg' => $translator->trans(
                    'dashboard.help_first_connection.site_address_warning',
                    domain: 'dashboard',
                ),
            ];
            $configComplete = false;
        }

        if ($openSite === OptionSystem::OS_OPEN_SITE->getDefault()) {
            $body[OptionSystem::OS_OPEN_SITE->value] = [
                'success' => false,
                'msg' => $translator->trans(
                    'dashboard.help_first_connection.site_open_warning',
                    domain: 'dashboard',
                ),
            ];
            $configComplete = false;
        }

        if (!empty($apiTokensDefault)) {
            $body['API_TOKEN_STATUS']['success'] = false;
            $body['API_TOKEN_STATUS']['msgTitle'] = $translator->trans(
                'dashboard.help_first_connection.api_token_default_warning',
                domain: 'dashboard',
            );
            $configComplete = false;
            $arrayMsg = [];
            foreach ($apiTokensDefault as $apiToken) {
                /** @var ApiToken $apiToken */
                $arrayMsg[] = $translator->trans(
                    'dashboard.help_first_connection.api_token_default_warning_detail',
                    ['name' => $apiToken->getName()],
                    domain: 'dashboard',
                );
            }
            $body['API_TOKEN_STATUS']['msg'] = $arrayMsg;
        } else {
            if ($nbApiToken === 0) {
                $body['API_TOKEN_STATUS'] = [
                    'success' => false,
                    'msg' => $translator->trans(
                        'dashboard.help_first_connection.api_token_empty_warning',
                        domain: 'dashboard',
                    ),
                ];
                $configComplete = false;
            }
        }

        $router = $this->getRouter();

        $links = [
            'link_options' => [
                'label' => $translator->trans('dashboard.help_first_connection.link_options', domain: 'dashboard'),
                'link' => $router->generate('admin_option-system_change'),
            ],
            'link_tokens' => [
                'label' => $translator->trans('dashboard.help_first_connection.link_tokens', domain: 'dashboard'),
                'link' => $router->generate('admin_api_token_index', ['scope' => ApiTokenScope::PUBLIC->value]),
            ],
        ];

        return ['success' => true, 'body' => $body, 'configComplete' => $configComplete, 'links' => $links];
    }

    /**
     * Génère le bloc pour les 10 derniers commentaires
     * @return array
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getBlockLastComment(): array
    {
        $translator = $this->getTranslator();

        $result = $this->commentRepo->findBy([], ['id' => \SortDirection::Descending], 10);

        $body = [];
        foreach ($result as $comment) {
            /** @var Comment $comment */
            $status = CommentStatus::tryFrom($comment->getStatus());
            $label = htmlspecialchars((string) $status?->getLabel()->trans($translator), ENT_QUOTES);
            $body[] = [
                'id' => $comment->getId(),
                'author' => $comment->getAuthor(),
                'status' => '<span class="badge ' . $status?->getClassCss() . '">' . $label . '</span>',
                'date' => $comment->getCreatedAt()->format('Y-m-d H:i:s'),
            ];
        }

        return ['success' => true, 'body' => $body];
    }

    /**
     * Retourne le bloc des dernières pages
     * @return array
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getBlockLastPageCreate(): array
    {
        $result = $this->pageRepo->findBy([], ['id' => \SortDirection::Descending], 10);
        $currentLocale = $this->getLocales()['current'];

        $body = [];
        foreach ($result as $page) {
            $body[] = [
                'id' => $page->getId(),
                'title' => $page->getPageTranslationByLocale($currentLocale)?->getTitre() ?? '',
                'status' => $this->getStatusFormatedByCode($page->getStatus()),
                'date' => $page->getCreatedAt()->format('Y-m-d H:i:s'),
            ];
        }

        return ['success' => true, 'body' => $body];
    }

    /**
     * Retourne le bloc des pages les plus vues, triées de la plus grande à la plus petite valeur
     * @return array
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getBlockPageMostViewed(): array
    {
        $stats = $this->pageStatistiqueRepo->getMostViewedPageIds(
            PageStatistics::NB_READ->value,
            10,
            $this->getRawQueryManager(),
        );
        $currentLocale = $this->getLocales()['current'];

        $pages = [];
        foreach ($this->pageRepo->findBy(['id' => array_column($stats, 'page_id')]) as $page) {
            $pages[$page->getId()] = $page;
        }

        $body = [];
        foreach ($stats as $stat) {
            $page = $pages[$stat['page_id']] ?? null;
            if ($page === null) {
                continue;
            }

            $body[] = [
                'id' => $page->getId(),
                'title' => $page->getPageTranslationByLocale($currentLocale)?->getTitre() ?? '',
                'view' => (string) $stat['nb'],
                'date' => $page->getCreatedAt()->format('Y-m-d H:i:s'),
            ];
        }

        return ['success' => true, 'body' => $body];
    }

    /**
     * Retourne le bloc des pages en attente de validation, les plus anciennes soumissions en premier
     * @return array
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getBlockPagesPendingValidation(): array
    {
        if (!$this->getOptionSystemService()->isPageValidationActive()) {
            return [
                'success' => false,
                'body' => null,
                'error' => $this->getTranslator()->trans(
                    'dashboard.pages_pending_validation.error_inactive',
                    domain: 'dashboard',
                ),
            ];
        }

        $currentLocale = $this->getLocales()['current'];
        $router = $this->getRouter();

        $body = [];
        foreach ($this->pageRepo->findPendingValidation(10) as $page) {
            $body[] = [
                'id' => $page->getId(),
                'title' => $page->getPageTranslationByLocale($currentLocale)?->getTitre() ?? '',
                'author' =>
                    $page->getValidationUser()?->getLogin() ??
                    $this->getTranslator()->trans(
                        'dashboard.pages_pending_validation.author_deleted',
                        domain: 'dashboard',
                    ),
                'date' => $page->getValidationAt()?->format('Y-m-d H:i:s') ?? '',
                'url' => $router->generate('admin_app', ['path' => 'pages/' . $page->getId()]),
            ];
        }

        return ['success' => true, 'body' => $body];
    }

    /**
     * Retourne un status formaté HTML en fonction de son code
     * @param int $status
     * @return string
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getStatusFormatedByCode(int $status): string
    {
        $pageService = $this->getPageService();
        $string = $pageService->getStatusStr($status);

        $classCss = PageStatus::tryFrom($status)?->getClassCss() ?? '';

        return '<span class="badge ' . $classCss . '">' . $string . '</span>';
    }
}
