<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Contenu d'une page en écriture, commun à la création, à la modification et au brouillon
 */

namespace App\Api\V2\Input\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Resource\Admin\Content\Menu\AdminMenu;
use App\Api\V2\Resource\Admin\Content\Tag\AdminTag;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\Content\Page\PageRender;
use Symfony\Component\Validator\Constraints as Assert;

abstract class AbstractPageContentInput
{
    #[ApiProperty(extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => PageCategory::class])]
    #[Assert\Choice(callback: [PageCategory::class, 'getSlugs'])]
    public ?string $category = null;

    #[ApiProperty(extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => PageRender::class])]
    #[Assert\Choice(callback: [PageRender::class, 'getSlugs'])]
    public ?string $render = null;

    #[Assert\Valid]
    public ?PageCommentsInput $comments = null;

    /**
     * Titre, slug et métas par langue, une langue absente restant inchangée
     * @var PageTranslationInput[]|null
     */
    public ?array $translations = null;

    /**
     * Liste complète des blocs, un bloc existant absent étant supprimé
     * @var PageBlockInput[]|null
     */
    public ?array $blocks = null;

    /**
     * Liste complète des tags, par leur IRI
     * @var AdminTag[]|null
     */
    public ?array $tags = null;

    /**
     * Liste complète des menus affichés par la page, un par position, par leur IRI
     * @var AdminMenu[]|null
     */
    public ?array $menus = null;

    private ?string $headerImage = null;

    private bool $headerImageSent = false;

    /**
     * Adresse de l'image d'en-tête, null pour la retirer
     * @return string|null
     */
    public function getHeaderImage(): ?string
    {
        return $this->headerImage;
    }

    /**
     * @param string|null $headerImage
     * @return void
     */
    public function setHeaderImage(?string $headerImage): void
    {
        $this->headerImage = $headerImage;
        $this->headerImageSent = true;
    }

    /**
     * Vrai quand headerImage est envoyée, même à null
     * @return bool
     */
    public function isHeaderImageSent(): bool
    {
        return $this->headerImageSent;
    }

    /**
     * Vrai quand un champ du contenu est envoyé
     * @return bool
     */
    public function isContentSent(): bool
    {
        return $this->toContent() !== [];
    }

    /**
     * Contenu envoyé au format de PageContentWriter, un champ absent n'y figurant pas
     * @return array<string, mixed>
     */
    public function toContent(): array
    {
        $content = [];
        if ($this->category !== null) {
            $content['category'] = $this->category;
        }
        if ($this->render !== null) {
            $content['render'] = $this->render;
        }
        if ($this->headerImageSent) {
            $content['headerImage'] = $this->headerImage;
        }
        if ($this->comments !== null) {
            $content['comments'] = ['open' => $this->comments->open, 'rule' => $this->comments->rule];
        }
        if ($this->translations !== null) {
            $content['translations'] = array_map(
                fn(PageTranslationInput $translation) => [
                    'locale' => $translation->locale,
                    'title' => trim($translation->title),
                    'slug' => trim($translation->slug),
                    'metas' =>
                        $translation->metas === null
                            ? null
                            : [
                                'description' => trim($translation->metas->description),
                                'keywords' => trim($translation->metas->keywords),
                                'author' => trim($translation->metas->author),
                                'copyright' => trim($translation->metas->copyright),
                            ],
                ],
                array_values($this->translations),
            );
        }
        if ($this->blocks !== null) {
            $content['blocks'] = array_map(
                fn(PageBlockInput $block) => [
                    'id' => $block->id,
                    'slot' => $block->slot,
                    'type' => $block->type,
                    'content' => [
                        'translations' => array_map(
                            fn(PageBlockTextInput $text) => ['locale' => $text->locale, 'text' => $text->text],
                            array_values($block->content?->translations ?? []),
                        ),
                        'faq' => $block->content?->faq?->id,
                        'category' => $block->content?->category,
                    ],
                ],
                array_values($this->blocks),
            );
        }
        if ($this->tags !== null) {
            $content['tags'] = array_values(array_map(fn(AdminTag $tag) => $tag->id, $this->tags));
        }
        if ($this->menus !== null) {
            $content['menus'] = array_values(array_map(fn(AdminMenu $menu) => $menu->id, $this->menus));
        }
        return $content;
    }
}
