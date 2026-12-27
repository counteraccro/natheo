<?php

declare(strict_types=1);
/**
 * Voter des droits de modification, désactivation et suppression des contenus
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Security\Voter;

use App\Enum\Admin\System\Option\SystemOption;
use App\Entity\Admin\Content\Carousel\Carousel;
use App\Entity\Admin\Content\Faq\Faq;
use App\Entity\Admin\Content\Media\Media;
use App\Entity\Admin\Content\Media\MediaFolder;
use App\Entity\Admin\Content\Menu\Menu;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Tag\Tag;
use App\Entity\Admin\Tools\SqlManager;
use App\Security\ApiUser;
use App\Service\Admin\Option\SystemOptions;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Droits de modification, désactivation et suppression des contenus (Page, Faq, Carousel, Menu, Tag, Media,
 * MediaFolder) et des requêtes du gestionnaire SQL
 * Un contributeur gère ses propres contenus, un admin gère tous les contenus
 */
class ContentVoter extends Voter
{
    public const string EDIT = 'CONTENT_EDIT';

    public const string DISABLE = 'CONTENT_DISABLE';

    public const string DELETE = 'CONTENT_DELETE';

    private const array ATTRIBUTES = [self::EDIT, self::DISABLE, self::DELETE];

    private const array SUBJECTS = [
        Page::class,
        Faq::class,
        Carousel::class,
        Menu::class,
        Tag::class,
        Media::class,
        MediaFolder::class,
        SqlManager::class,
    ];

    /**
     * @param AccessDecisionManagerInterface $accessDecisionManager
     * @param SystemOptions $systemOptions
     */
    public function __construct(
        private readonly AccessDecisionManagerInterface $accessDecisionManager,
        private readonly SystemOptions $systemOptions,
    ) {}

    /**
     * @param string $attribute
     * @param mixed $subject
     * @return bool
     */
    protected function supports(string $attribute, mixed $subject): bool
    {
        if (!in_array($attribute, self::ATTRIBUTES, true)) {
            return false;
        }

        // instanceof plutôt que ::class pour accepter les proxies Doctrine
        foreach (self::SUBJECTS as $class) {
            if ($subject instanceof $class) {
                return true;
            }
        }
        return false;
    }

    /**
     * Vérifie l'option de suppression (DELETE), puis le rôle admin, puis le propriétaire.
     * Dans l'API, le vote porte sur l'utilisateur réel de la session
     * @param string $attribute
     * @param Page|Faq|Carousel|Menu|Tag|Media|MediaFolder|SqlManager $subject
     * @param TokenInterface $token
     * @param Vote|null $vote
     * @return bool
     */
    protected function voteOnAttribute(
        string $attribute,
        mixed $subject,
        TokenInterface $token,
        ?Vote $vote = null,
    ): bool {
        $user = ApiUser::realUser($token->getUser());
        if ($user === null) {
            return false;
        }

        if ($attribute === self::DELETE && !$this->systemOptions->bool(SystemOption::DATA_DELETION)) {
            $vote?->addReason('La suppression des données est désactivée.');
            return false;
        }

        if ($this->accessDecisionManager->decide($token, ['ROLE_ADMIN'])) {
            return true;
        }

        // Un contenu sans propriétaire n'est géré que par un admin
        $owner = $subject->getUser();
        return $owner !== null && $owner->getId() === $user->getId();
    }
}
