<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Contenu d'une page, commun à la page et à son brouillon dans l'API d'administration
 */

namespace App\Api\V2\Output\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\Content\Page\PageRender;
use Symfony\Component\Serializer\Attribute\Groups;

trait AdminPageContentTrait
{
    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => PageCategory::class],
        ),
    ]
    #[Groups([AdminPageBlock::GROUP, 'admin_page:list'])]
    public string $category = '';

    /**
     * Mise en page, qui fixe le nombre d'emplacements des blocs
     */
    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => PageRender::class],
        ),
    ]
    #[Groups([AdminPageBlock::GROUP])]
    public string $render = '';

    /**
     * Adresse de l'image d'en-tête
     */
    #[ApiProperty(required: true)]
    #[Groups([AdminPageBlock::GROUP])]
    public ?string $headerImage = null;

    #[ApiProperty(required: true, genId: false)]
    #[Groups([AdminPageBlock::GROUP])]
    public ?AdminPageComments $comments = null;

    /**
     * Titre et slug de chaque langue du site, dans l'ordre des langues, avec les métas dans la lecture d'une page
     * @var AdminPageTranslation[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups([AdminPageBlock::GROUP, 'admin_page:list'])]
    public array $translations = [];

    /**
     * Blocs triés par emplacement
     * @var AdminPageBlock[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups([AdminPageBlock::GROUP])]
    public array $blocks = [];

    /**
     * @var AdminPageTag[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups([AdminPageBlock::GROUP, 'admin_page:list'])]
    public array $tags = [];

    /**
     * Menus affichés par la page
     * @var AdminPageMenu[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups([AdminPageBlock::GROUP, 'admin_page:list'])]
    public array $menus = [];

    /**
     * Reprend le contenu de $source
     * @param object $source ressource qui utilise ce trait
     * @return void
     */
    public function copyContent(object $source): void
    {
        $this->category = $source->category;
        $this->render = $source->render;
        $this->headerImage = $source->headerImage;
        $this->comments = $source->comments;
        $this->translations = $source->translations;
        $this->blocks = $source->blocks;
        $this->tags = $source->tags;
        $this->menus = $source->menus;
    }

    /**
     * Valeurs du contenu qui entrent dans la version, tags et menus par leur identifiant
     * @return array<int, mixed>
     */
    protected function contentFingerprint(): array
    {
        return [
            $this->category,
            $this->render,
            $this->headerImage,
            $this->comments,
            $this->translations,
            $this->blocks,
            array_map(fn(AdminPageTag $tag) => $tag->id, $this->tags),
            array_map(fn(AdminPageMenu $menu) => $menu->id, $this->menus),
        ];
    }
}
