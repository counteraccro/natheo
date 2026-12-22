<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 *
 */

namespace Service\Api\Content;

use App\Entity\Admin\Content\Comment\Comment;
use App\Enum\Admin\Comment\CommentStatus;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\System\Option\SystemOption;
use App\Service\Api\Content\ApiCommentService;
use App\Tests\AppWebTestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ApiCommentServiceTest extends AppWebTestCase
{
    private ApiCommentService $apiCommentService;

    public function setUp(): void
    {
        parent::setUp();
        $this->apiCommentService = $this->container->get(ApiCommentService::class);
    }

    /**
     * Test méthode isOpenForComments() : réglage de la page et option système
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testIsOpenForComments(): void
    {
        $page = $this->createPageAllDataDefault();
        $closed = $this->createPageAllDataDefault();
        $closed->setIsOpenComment(false);
        $this->persistAndFlush($closed);

        $this->assertTrue($this->apiCommentService->isOpenForComments($page));
        $this->assertFalse($this->apiCommentService->isOpenForComments($closed));

        $this->setSystemOption(SystemOption::COMMENTS_OPEN, false);
        $this->assertFalse($this->apiCommentService->isOpenForComments($page));
    }

    /**
     * Test méthode createComment() : statut selon la règle de la page et l'option système, auteur notifié
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testCreateComment(): void
    {
        $this->setSystemOption(SystemOption::COMMENT_MODERATION, false);

        $page = $this->createPageAllDataDefault();
        $page->setRuleComment(CommentStatus::VALIDATE->value);
        $this->persistAndFlush($page);
        $notifications = $page->getUser()->getNotifications()->count();

        $comment = $this->apiCommentService->createComment(
            $page,
            'fr',
            '<b>Jean</b>',
            'jean@natheo.fr',
            'Texte **brut** avec 1 < 2',
            '10.0.0.1',
            'phpunit-agent',
        );
        $this->assertIsInt($comment->getId());
        $this->assertEquals(CommentStatus::VALIDATE->value, $comment->getStatus());
        $this->assertEquals('Jean', $comment->getAuthor());
        $this->assertEquals('Texte **brut** avec 1 < 2', $comment->getComment());
        $this->assertEquals('10.0.0.1', $comment->getIp());
        $this->assertEquals('phpunit-agent', $comment->getUserAgent());
        $this->assertFalse($comment->isDisabled());
        $this->assertCount($notifications + 1, $page->getUser()->getNotifications());

        $page->setRuleComment(CommentStatus::MODERATE->value);
        $this->persistAndFlush($page);
        $comment = $this->apiCommentService->createComment($page, 'fr', 'Jean', null, 'Texte', '', '');
        $this->assertEquals(CommentStatus::WAIT_VALIDATION->value, $comment->getStatus());

        $page->setRuleComment(CommentStatus::VALIDATE->value);
        $this->persistAndFlush($page);
        $this->setSystemOption(SystemOption::COMMENT_MODERATION, true);
        $comment = $this->apiCommentService->createComment($page, 'fr', 'Jean', null, 'Texte', '', '');
        $this->assertEquals(CommentStatus::WAIT_VALIDATION->value, $comment->getStatus());
    }

    /**
     * Test méthode canModerate()
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testCanModerate(): void
    {
        $this->assertFalse($this->apiCommentService->canModerate(null));
        $this->assertFalse($this->apiCommentService->canModerate($this->createUser()));
        $this->assertTrue($this->apiCommentService->canModerate($this->createUserContributeur()));
    }

    /**
     * Test méthode findPageComments() : commentaires actifs de la page, paginés et triés
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testFindPageComments(): void
    {
        $page = $this->createPageAllDataDefault();
        $first = $this->createComment($page);
        $second = $this->createComment($page);
        $third = $this->createComment($page);
        $first->setCreatedAt(new \DateTimeImmutable('-3 days'));
        $second->setCreatedAt(new \DateTimeImmutable('-2 days'));
        $third->setCreatedAt(new \DateTimeImmutable('-1 day'));
        $this->persistAndFlush($first);
        $this->persistAndFlush($second);
        $this->persistAndFlush($third);
        $this->createComment($page, customData: ['disabled' => true]);
        $this->createComment();

        $ids = fn(iterable $comments) => array_map(fn(Comment $c) => $c->getId(), iterator_to_array($comments));

        $result = $this->apiCommentService->findPageComments($page, 1, 10, \SortDirection::Ascending);
        $this->assertCount(3, $result);
        $this->assertEquals([$first->getId(), $second->getId(), $third->getId()], $ids($result));

        $result = $this->apiCommentService->findPageComments($page, 1, 2, \SortDirection::Descending);
        $this->assertCount(3, $result);
        $this->assertEquals([$third->getId(), $second->getId()], $ids($result));

        $result = $this->apiCommentService->findPageComments($page, 2, 2, \SortDirection::Descending);
        $this->assertEquals([$first->getId()], $ids($result));
    }

    /**
     * Test méthode findVisibleComment() : commentaire actif d'une page publiée uniquement
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testFindVisibleComment(): void
    {
        $page = $this->createPageAllDataDefault();
        $comment = $this->createComment($page);
        $disabled = $this->createComment($page, customData: ['disabled' => true]);

        $draft = $this->createPageAllDataDefault();
        $draft->setStatus(PageStatus::DRAFT->value);
        $this->persistAndFlush($draft);
        $onDraft = $this->createComment($draft);

        $disabledPage = $this->createPageAllDataDefault();
        $disabledPage->setDisabled(true);
        $this->persistAndFlush($disabledPage);
        $onDisabledPage = $this->createComment($disabledPage);

        $this->assertEquals(
            $comment->getId(),
            $this->apiCommentService->findVisibleComment($comment->getId())?->getId(),
        );
        $this->assertNull($this->apiCommentService->findVisibleComment($disabled->getId()));
        $this->assertNull($this->apiCommentService->findVisibleComment($onDraft->getId()));
        $this->assertNull($this->apiCommentService->findVisibleComment($onDisabledPage->getId()));
        $this->assertNull($this->apiCommentService->findVisibleComment(999999999));
    }

    /**
     * Test méthode applyModeration() : statut, message sans balise et modérateur enregistrés
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testApplyModeration(): void
    {
        $user = $this->createUserContributeur();
        $comment = $this->createComment(customData: ['status' => CommentStatus::WAIT_VALIDATION->value]);

        $this->apiCommentService->applyModeration($comment, CommentStatus::MODERATE, '<i>Spam</i>', $user);

        /** @var Comment $saved */
        $saved = $this->apiCommentService->findOneById(Comment::class, $comment->getId());
        $this->assertEquals(CommentStatus::MODERATE->value, $saved->getStatus());
        $this->assertEquals('Spam', $saved->getModerationComment());
        $this->assertEquals($user->getId(), $saved->getUserModeration()->getId());
    }
}
