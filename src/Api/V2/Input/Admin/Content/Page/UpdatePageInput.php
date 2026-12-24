<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Entrée de la modification d'une page : contenu d'une page jamais publiée, état, landing page, archivage
 */

namespace App\Api\V2\Input\Admin\Content\Page;

use App\Api\V2\Input\Admin\StatusInputInterface;
use App\Api\V2\Validator\Admin\Content\Page\ValidPageContent;
use Symfony\Component\Validator\Constraints as Assert;

#[ValidPageContent]
final class UpdatePageInput extends AbstractPageContentInput implements StatusInputInterface
{
    /**
     * Seul statut accepté
     * @var string
     */
    public const string STATUS_ARCHIVED = 'archived';

    public ?bool $disabled = null;

    /**
     * true seulement : la page devient la landing page à la place de l'actuelle
     */
    public ?bool $landingPage = null;

    /**
     * archived seulement : la page quitte le site et n'est plus modifiable
     */
    #[Assert\Choice(choices: [self::STATUS_ARCHIVED])]
    public ?string $status = null;

    /**
     * @return bool|null
     */
    public function getDisabled(): ?bool
    {
        return $this->disabled;
    }

    /**
     * Vrai quand seul le statut est modifié
     * @return bool
     */
    public function isStatusOnly(): bool
    {
        return $this->disabled !== null &&
            $this->landingPage === null &&
            $this->status === null &&
            !$this->isContentSent();
    }
}
