<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Registre des options système et utilisateur, alimenté par les services marqués AsOptionProvider
 */

namespace App\Service\Admin\Option;

use App\Enum\Admin\System\Option\OptionScope;
use App\Enum\Admin\System\Option\OptionType;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

final class OptionRegistry
{
    /**
     * Catégories par portée, triées par position
     * @var array<string, array<string, OptionCategory>>|null
     */
    private ?array $categories = null;

    /**
     * Options par portée, triées par catégorie puis position
     * @var array<string, array<string, OptionDefinition>>
     */
    private array $options = [];

    /**
     * @param iterable<OptionProviderInterface> $providers
     */
    public function __construct(#[AutowireIterator(AsOptionProvider::TAG)] private readonly iterable $providers) {}

    /**
     * Catégories d'une portée, dans l'ordre de leur position
     * @param OptionScope $scope
     * @return array<string, OptionCategory>
     */
    public function getCategories(OptionScope $scope): array
    {
        $this->build();
        return $this->categories[$scope->value] ?? [];
    }

    /**
     * Options d'une portée, dans l'ordre des catégories puis de leur position
     * @param OptionScope $scope
     * @return array<string, OptionDefinition>
     */
    public function getOptions(OptionScope $scope): array
    {
        $this->build();
        return $this->options[$scope->value] ?? [];
    }

    /**
     * Définition d'une option, null si elle n'est pas déclarée
     * @param OptionScope $scope
     * @param string $id
     * @return OptionDefinition|null
     */
    public function find(OptionScope $scope, string $id): ?OptionDefinition
    {
        return $this->getOptions($scope)[$id] ?? null;
    }

    /**
     * Définition d'une option déclarée
     * @param OptionScope $scope
     * @param \BackedEnum $key
     * @return OptionDefinition
     * @throws \LogicException si l'option n'est pas déclarée
     */
    public function get(OptionScope $scope, \BackedEnum $key): OptionDefinition
    {
        return $this->find($scope, (string) $key->value) ??
            throw new \LogicException(sprintf('Option « %s » non déclarée', $key->value));
    }

    /**
     * Construit le registre au premier appel et vérifie les définitions
     * @return void
     * @throws \LogicException pour une définition incohérente
     */
    private function build(): void
    {
        if ($this->categories !== null) {
            return;
        }

        $categories = [];
        $options = [];
        foreach ($this->providers as $provider) {
            foreach ($provider->getCategories() as $category) {
                if (isset($categories[$category->scope->value][$category->id])) {
                    throw new \LogicException(sprintf('Catégorie d\'options « %s » déclarée deux fois', $category->id));
                }
                $categories[$category->scope->value][$category->id] = $category;
            }
            array_push($options, ...$provider->getOptions());
        }

        $byScope = [];
        foreach ($options as $option) {
            $scope = $this->findScope($categories, $option);
            if (isset($byScope[$scope][$option->getId()])) {
                throw new \LogicException(sprintf('Option « %s » déclarée deux fois', $option->getId()));
            }
            $this->check($option, $scope);
            $byScope[$scope][$option->getId()] = $option;
        }

        foreach ($categories as $scope => $list) {
            uasort($list, fn(OptionCategory $a, OptionCategory $b) => $a->position <=> $b->position);
            $categories[$scope] = $list;
            $order = array_flip(array_keys($list));
            $scoped = $byScope[$scope] ?? [];
            uasort(
                $scoped,
                fn(OptionDefinition $a, OptionDefinition $b) => [$order[$a->category], $a->position] <=> [
                    $order[$b->category],
                    $b->position,
                ],
            );
            $this->options[$scope] = $scoped;
        }
        $this->categories = $categories;
    }

    /**
     * Portée de la catégorie de l'option
     * @param array<string, array<string, OptionCategory>> $categories
     * @param OptionDefinition $option
     * @return string
     * @throws \LogicException si la catégorie est inconnue
     */
    private function findScope(array $categories, OptionDefinition $option): string
    {
        foreach ($categories as $scope => $list) {
            if (isset($list[$option->category])) {
                return $scope;
            }
        }
        throw new \LogicException(
            sprintf('Catégorie « %s » de l\'option « %s » inconnue', $option->category, $option->getId()),
        );
    }

    /**
     * Vérifie la cohérence d'une définition
     * @param OptionDefinition $option
     * @param string $scope portée de sa catégorie
     * @return void
     * @throws \LogicException
     */
    private function check(OptionDefinition $option, string $scope): void
    {
        $error = match (true) {
            $option->type === OptionType::CHOICE && $option->choices === [] => 'sans choix',
            $option->type !== OptionType::CHOICE && $option->choices !== [] => 'avec des choix sans être une liste',
            // Mes options enregistre chaque choix aussitôt, sans bouton pour un texte
            $scope === OptionScope::USER->value &&
                !in_array($option->type, [OptionType::CHOICE, OptionType::BOOLEAN], true)
                => 'utilisateur sans être une liste ni un interrupteur',
            $option->translatable && !in_array($option->type, [OptionType::TEXT, OptionType::TEXTAREA], true)
                => 'traduisible sans être un texte',
            $option->translatable && $option->default !== '' => 'traduisible avec une valeur par défaut',
            $option->defaultFrom === null && $option->validate($option->default, false) !== null
                => 'avec une valeur par défaut invalide',
            default => null,
        };
        if ($error !== null) {
            throw new \LogicException(sprintf('Option « %s » %s', $option->getId(), $error));
        }
    }
}
