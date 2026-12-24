<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Déclare au traducteur la ressource des traductions modifiées pour chaque langue, après les fichiers livrés
 */

namespace App\DependencyInjection\Compiler;

use App\Translation\Loader\TranslationOverrideLoader;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class TranslationOverridePass implements CompilerPassInterface
{
    /**
     * @param ContainerBuilder $container
     * @return void
     */
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition('translator.default')) {
            return;
        }

        $translator = $container->getDefinition('translator.default');
        $locales = explode('|', (string) $container->getParameter('app.supported_locales'));
        foreach ($locales as $locale) {
            $translator->addMethodCall('addResource', [
                TranslationOverrideLoader::FORMAT,
                TranslationOverrideLoader::RESOURCE,
                $locale,
            ]);
        }
    }
}
