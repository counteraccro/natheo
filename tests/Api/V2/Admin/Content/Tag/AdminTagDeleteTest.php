<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de DELETE /admin/tags/{id}
 */

namespace App\Tests\Api\V2\Admin\Content\Tag;

use App\Api\V2\Resource\Admin\Content\Tag\AdminTag;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Tag\Tag;

class AdminTagDeleteTest extends AdminTagTestCase
{
    /**
     * Suppression tracée, tag utilisé refusé en 409
     * @return void
     */
    public function testDelete(): void
    {
        $this->setAllowDelete(true);
        $headers = $this->contributorHeaders($user);
        $tag = $this->createLabelledTag($user, 'Symfony');
        $used = $this->createLabelledTag($user, 'Vue');
        $this->createPageTag(tag: $used);
        $this->createPageTag(tag: $used);
        $id = $tag->getId();

        $this->assertEquals(204, $this->requestV2('DELETE', '/admin/tags/' . $id, headers: $headers)->getStatusCode());
        $this->assertNull($this->em->getRepository(Tag::class)->find($id));
        $this->assertSame([['delete', (string) $id, 'Symfony']], $this->logs());

        $content = $this->assertProblem(
            $this->requestV2('DELETE', '/admin/tags/' . $used->getId(), headers: $headers),
            409,
        );
        $this->assertSame($this->translator->trans('tag.error.delete_used', ['count' => 2], 'tag'), $content['detail']);
        $this->assertCount(1, $this->logs());
    }

    /**
     * Brouillon seul, page et son brouillon comptés une fois : même nombre dans la liste, la fiche et le refus
     * @return void
     */
    public function testDraftUsage(): void
    {
        $this->setAllowDelete(true);
        $headers = $this->contributorHeaders($user);
        $tag = $this->createLabelledTag($user, 'Symfony');
        $id = (int) $tag->getId();

        $this->addDraft($this->createPage(), ['tags' => [$id * 10, $id]]);
        $this->assertUsed($id, 1, $headers);

        $page = $this->createPageTag(tag: $this->em->find(Tag::class, $id));
        $this->assertUsed($id, 2, $headers);

        $this->addDraft($page, ['tags' => [$id]]);
        $this->assertUsed($id, 2, $headers);
    }

    /**
     * Tag au numéro voisin, menu au même identifiant et brouillon sans liste de tags non comptés
     * @return void
     */
    public function testOtherContentInDraft(): void
    {
        $this->setAllowDelete(true);
        $headers = $this->contributorHeaders($user);
        $id = (int) $this->createLabelledTag($user, 'Symfony')->getId();
        $this->addDraft($this->createPage(), ['tags' => [$id * 10, $id * 10 + 1], 'menus' => [$id]]);
        $this->addDraft($this->createPage(), ['menus' => [$id]]);

        $response = $this->requestV2('DELETE', '/admin/tags/' . $id, headers: $headers);
        $this->assertEquals(204, $response->getStatusCode());
    }

    /**
     * Tag d'un autre, suppression désactivée par l'option système, If-Match périmé
     * @return void
     */
    public function testRefused(): void
    {
        $this->setAllowDelete(true);
        $headers = $this->contributorHeaders($user);
        $other = $this->createLabelledTag(null, 'Symfony');
        $mine = $this->createLabelledTag($user, 'Vue');

        $this->assertProblem($this->requestV2('DELETE', '/admin/tags/' . $other->getId(), headers: $headers), 403);
        $this->assertProblem(
            $this->requestV2(
                'DELETE',
                '/admin/tags/' . $mine->getId(),
                headers: ['HTTP_IF_MATCH' => '"perime"', ...$headers],
            ),
            412,
        );
        $this->setAllowDelete(false);
        $this->assertProblem(
            $this->requestV2('DELETE', '/admin/tags/' . $mine->getId(), headers: $this->adminHeaders()),
            403,
        );
        $this->assertSame([], $this->logs());
    }

    /**
     * Nombre de pages de la liste, de la fiche et du message de refus
     * @param int $id
     * @param int $count
     * @param array<string, string> $headers
     * @return void
     */
    private function assertUsed(int $id, int $count, array $headers): void
    {
        $list = $this->decode($this->requestV2('GET', '/admin/tags', headers: $headers));
        $this->assertMatchesResourceCollectionJsonSchema(AdminTag::class);
        $this->assertSame([$count], array_column($list['member'], 'pageCount'));

        $item = $this->decode($this->requestV2('GET', '/admin/tags/' . $id, headers: $headers));
        $this->assertMatchesResourceItemJsonSchema(AdminTag::class);
        $this->assertSame($count, $item['pageCount']);

        $content = $this->assertProblem($this->requestV2('DELETE', '/admin/tags/' . $id, headers: $headers), 409);
        $this->assertSame(
            $this->translator->trans('tag.error.delete_used', ['count' => $count], 'tag'),
            $content['detail'],
        );
    }

    /**
     * Brouillon d'une page réduit aux listes données
     * @param Page $page
     * @param array{tags?: int[], menus?: int[]} $data
     * @return void
     */
    private function addDraft(Page $page, array $data): void
    {
        $draft = $this->createPageBlockDraft($page, []);
        $draft->setData($data);
        $this->em->flush();
    }
}
