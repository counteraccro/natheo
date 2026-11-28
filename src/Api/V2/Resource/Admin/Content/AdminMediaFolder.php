<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : dossier de la médiathèque
 */

namespace App\Api\V2\Resource\Admin\Content;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Api\V2\Concurrency\VersionedResourceInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\Content\AdminMediaFolderPathItem;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\State\Provider\Admin\Content\AdminMediaFolderProvider;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminMediaFolder',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::MEDIA->value],
        normalizationContext: [
            'groups' => [
                'admin_media_folder:read',
                Permissions::GROUP,
                AdminAuthor::GROUP,
                AdminMediaFolderPathItem::GROUP,
            ],
        ],
        operations: [
            new Get(
                name: 'admin_media_folder_get',
                uriTemplate: '/admin/media_folders/{id}',
                requirements: ['id' => '\d+'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(summary: 'Un dossier de la médiathèque'),
                provider: AdminMediaFolderProvider::class,
            ),
        ],
    ),
]
final class AdminMediaFolder implements VersionedResourceInterface
{
    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_media_folder:read'])]
    public int $id = 0;

    #[ApiProperty(required: true)]
    #[Groups(['admin_media_folder:read'])]
    public string $name = '';

    /**
     * Dossiers parents, de la racine au parent, vide pour un dossier de la racine
     * @var AdminMediaFolderPathItem[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_media_folder:read'])]
    public array $folderPath = [];

    #[ApiProperty(required: true)]
    #[Groups(['admin_media_folder:read'])]
    public bool $trashed = false;

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_media_folder:read'])]
    public ?AdminAuthor $author = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_media_folder:read'])]
    public ?string $createdAt = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_media_folder:read'])]
    public ?string $updatedAt = null;

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_media_folder:read'])]
    public ?Permissions $permissions = null;

    /**
     * Empreinte de la date, du nom, du parent et de la corbeille
     * @return string|null
     */
    public function getVersion(): ?string
    {
        return json_encode(
            [
                $this->updatedAt,
                $this->name,
                array_map(fn(AdminMediaFolderPathItem $item) => $item->id, $this->folderPath),
                $this->trashed,
            ],
            JSON_THROW_ON_ERROR,
        );
    }
}
