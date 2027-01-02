<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Test de la lecture et de l'écriture des options système
 */

namespace App\Tests\Service\Admin\Option;

use App\Entity\Admin\System\OptionSystem;
use App\Enum\Admin\System\Option\SystemOption;
use App\Repository\Admin\System\OptionSystemRepository;
use App\Service\Admin\Option\OptionChangedEvent;
use App\Service\Admin\Option\OptionDefinition;
use App\Service\Admin\Option\OptionRegistry;
use App\Service\Admin\Option\SystemOptions;
use App\Service\Global\SupportedLocales;
use App\Tests\AppWebTestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;

class SystemOptionsTest extends AppWebTestCase
{
    private SystemOptions $options;

    public function setUp(): void
    {
        parent::setUp();
        $this->options = $this->container->get(SystemOptions::class);
    }

    /**
     * Sans ligne en base, la valeur est celle de la définition, typée
     * @return void
     */
    public function testDefaults(): void
    {
        $this->assertSame('Nathéo CMS', $this->options->get(SystemOption::SITE_NAME));
        $this->assertFalse($this->options->get(SystemOption::PAGE_VALIDATION));
        $this->assertTrue($this->options->bool(SystemOption::CONFIRM_LEAVE_FORM));
        $this->assertSame(200, $this->options->int(SystemOption::MEDIA_VIDEO_MAX_SIZE));
        $this->assertSame('fr', $this->options->defaultLanguage());
        $this->assertSame('', $this->options->translated(SystemOption::FOOTER_TEXT, 'en'));
        $this->assertTrue($this->options->isDefault(SystemOption::SITE_NAME));
    }

    /**
     * Une valeur enregistrée est relue typée ; une valeur devenue invalide vaut la valeur par défaut
     * @return void
     */
    public function testSetAndGet(): void
    {
        $this->options->set(SystemOption::PAGE_VALIDATION, true);
        $this->options->set(SystemOption::SITE_NAME, 'Mon site');
        $this->assertTrue($this->options->get(SystemOption::PAGE_VALIDATION));
        $this->assertSame('Mon site', $this->options->get(SystemOption::SITE_NAME));
        $this->assertFalse($this->options->isDefault(SystemOption::SITE_NAME));

        $stored = $this->em->getRepository(OptionSystem::class)->findOneBy(['key' => 'page_validation']);
        $this->assertSame('1', $stored->getValue());

        $this->createOptionSystem(['key' => SystemOption::SITE_THEME->value, 'value' => 'theme_retire']);
        $this->options->reset();
        $this->assertSame('natheo_horizon', $this->options->get(SystemOption::SITE_THEME));
    }

    /**
     * Un texte vide reprend celui de la langue par défaut, puis le premier renseigné
     * @return void
     */
    public function testTranslated(): void
    {
        $this->options->set(SystemOption::FOOTER_TEXT, ['fr' => 'Bonjour', 'en' => '', 'es' => 'Hola']);
        $this->assertSame(['fr' => 'Bonjour', 'es' => 'Hola'], $this->options->translations(SystemOption::FOOTER_TEXT));
        $this->assertSame('Bonjour', $this->options->translated(SystemOption::FOOTER_TEXT, 'en'));
        $this->assertSame('Hola', $this->options->translated(SystemOption::FOOTER_TEXT, 'es'));
        $this->assertSame('Bonjour', $this->options->get(SystemOption::FOOTER_TEXT));

        $this->options->set(SystemOption::FOOTER_TEXT, ['en' => 'Hello']);
        $this->assertSame('Hello', $this->options->translated(SystemOption::FOOTER_TEXT, 'fr'));
    }

    /**
     * Une valeur invalide est refusée avant l'enregistrement
     * @return void
     */
    public function testValidate(): void
    {
        $this->assertSame(OptionDefinition::ERROR_REQUIRED, $this->options->validate(SystemOption::SITE_NAME, ' '));
        $this->assertSame(
            OptionDefinition::ERROR_URL,
            $this->options->validate(SystemOption::SITE_ADDRESS, 'ftp://a.fr'),
        );
        $this->assertSame(OptionDefinition::ERROR_EMAIL, $this->options->validate(SystemOption::MAIL_FROM, 'a@'));
        $this->assertSame(OptionDefinition::ERROR_CHOICE, $this->options->validate(SystemOption::ITEMS_PER_PAGE, '7'));
        $this->assertSame(OptionDefinition::ERROR_TYPE, $this->options->validate(SystemOption::SITE_OPEN, '1'));
        $this->assertSame(
            OptionDefinition::ERROR_LOCALE,
            $this->options->validate(SystemOption::FOOTER_TEXT, ['de' => 'Hallo']),
        );
        $this->assertSame(OptionDefinition::ERROR_TYPE, $this->options->validate(SystemOption::FOOTER_TEXT, 'texte'));
        $this->assertNull($this->options->validate(SystemOption::SOCIAL_X_URL, ''));
        $this->assertNull($this->options->validate(SystemOption::ITEMS_PER_PAGE, '50'));

        $this->expectException(\InvalidArgumentException::class);
        $this->options->set(SystemOption::ITEMS_PER_PAGE, '7');
    }

    /**
     * L'enregistrement envoie l'ancienne et la nouvelle valeur
     * @return void
     */
    public function testEvent(): void
    {
        $events = [];
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(OptionChangedEvent::class, function (OptionChangedEvent $event) use (&$events) {
            $events[] = $event;
        });
        $options = new SystemOptions(
            $this->container->get(OptionRegistry::class),
            $this->container->get(OptionSystemRepository::class),
            $dispatcher,
            $this->container->get(SupportedLocales::class),
            true,
        );

        $options->set(SystemOption::COMMENTS_OPEN, false);
        $this->assertCount(1, $events);
        $this->assertSame(SystemOption::COMMENTS_OPEN, $events[0]->definition->key);
        $this->assertTrue($events[0]->previous);
        $this->assertFalse($events[0]->value);
    }
}
