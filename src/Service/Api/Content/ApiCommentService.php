<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Service pour les commentaires via API
 */

namespace App\Service\Api\Content;

use App\Entity\Admin\Content\Comment\Comment;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Comment\CommentStatus;
use App\Enum\Admin\Global\Notification\Notification;
use App\Enum\Admin\System\Option\SystemOption;
use App\Repository\Admin\Content\Comment\CommentRepository;
use App\Service\Api\AppApiService;
use App\Factory\Admin\Global\Notification\NotificationFactory;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ApiCommentService extends AppApiService
{
    /**
     * Indique si la page accepte de nouveaux commentaires (option système et réglage de la page)
     * @param Page $page
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function isOpenForComments(Page $page): bool
    {
        return $page->isOpenComment() && $this->getSystemOptions()->bool(SystemOption::COMMENTS_OPEN);
    }

    /**
     * Crée un commentaire sur la page, en attente si la page ou l'option système l'exige, et notifie l'auteur de la page
     * @param Page $page
     * @param string $locale langue du titre de la page dans la notification
     * @param string $author
     * @param string|null $email
     * @param string $text Markdown brut
     * @param string $ip
     * @param string $userAgent
     * @return Comment
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function createComment(
        Page $page,
        string $locale,
        string $author,
        ?string $email,
        string $text,
        string $ip,
        string $userAgent,
    ): Comment {
        $translator = $this->getTranslator();

        $isMustValidate = $this->getSystemOptions()->bool(SystemOption::COMMENT_MODERATION);
        if (
            $page->getRuleComment() === CommentStatus::WAIT_VALIDATION->value ||
            $page->getRuleComment() === CommentStatus::MODERATE->value
        ) {
            $isMustValidate = true;
        }

        $status = $isMustValidate ? CommentStatus::WAIT_VALIDATION : CommentStatus::VALIDATE;

        $comment = new Comment();
        $comment->setPage($page);
        // Markdown stocké brut : assaini à l'affichage (strip_tags tronquait les textes contenant « < »)
        $comment->setComment($text);
        $comment->setAuthor(strip_tags($author));
        $comment->setEmail($email);
        $comment->setIp($ip);
        $comment->setUserAgent($userAgent);
        $comment->setStatus($status->value);
        $comment->setDisabled(false);
        $this->save($comment);

        // Une page dont l'auteur a été supprimé n'a personne à prévenir
        if ($page->getUser() === null) {
            return $comment;
        }

        $notificationFactory = new NotificationFactory($page->getUser());
        $notificationFactory->addNotification(Notification::NEW_COMMENT->value, [
            'author' => $comment->getAuthor(),
            'status' => $status->getLabel()->trans($translator),
            'page' => (string) $page->getPageTranslationByLocale($locale)?->getTitre(),
            'id' => $comment->getId(),
        ]);
        $this->save($notificationFactory->getUser());

        return $comment;
    }

    /**
     * Détermine si l'utilisateur peut modérer un commentaire (mêmes droits que l'administration)
     * @param User|null $user
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function canModerate(?User $user): bool
    {
        return $user !== null && $this->isGranted(['ROLE_CONTRIBUTEUR'], $user);
    }

    /**
     * Retourne les commentaires actifs d'une page, paginés et triés par date de création
     * @param Page $page
     * @param int $pageNumber
     * @param int $limit
     * @param \SortDirection $direction
     * @return Paginator<Comment>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function findPageComments(Page $page, int $pageNumber, int $limit, \SortDirection $direction): Paginator
    {
        /** @var CommentRepository $repository */
        $repository = $this->getRepository(Comment::class);
        return $repository->getActiveCommentsByPage($page, $pageNumber, $limit, $direction);
    }

    /**
     * Retourne un commentaire actif d'une page publiée, null sinon
     * @param int $id
     * @return Comment|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function findVisibleComment(int $id): ?Comment
    {
        /** @var Comment|null $comment */
        $comment = $this->findOneById(Comment::class, $id);
        if ($comment === null || $comment->isDisabled() || !$this->isPageVisible($comment->getPage())) {
            return null;
        }
        return $comment;
    }

    /**
     * Change le statut du commentaire puis l'enregistre
     * @param Comment $comment
     * @param CommentStatus $status
     * @param string $moderationComment
     * @param User $user modérateur
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function applyModeration(
        Comment $comment,
        CommentStatus $status,
        string $moderationComment,
        User $user,
    ): void {
        $comment->moderate($status, $moderationComment, $user);
        $this->save($comment);
    }
}
