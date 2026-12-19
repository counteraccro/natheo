<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Déclare un fournisseur d'options auprès de OptionRegistry
 */

namespace App\Service\Admin\Option;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[\Attribute(\Attribute::TARGET_CLASS)]
final class AsOptionProvider extends AutoconfigureTag
{
    /**
     * Tag des fournisseurs d'options
     * @var string
     */
    public const string TAG = 'natheo.option_provider';

    public function __construct()
    {
        parent::__construct(self::TAG);
    }
}
