<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fixtures des carrousels
 */

namespace App\DataFixtures\Admin\Content\Carousel;

use App\DataFixtures\AppFixtures;
use App\Entity\Admin\Content\Carousel\Carousel;
use App\Entity\Admin\Content\Carousel\CarouselImage;
use App\Entity\Admin\Content\Carousel\CarouselImageTranslation;
use App\Entity\Admin\Content\Carousel\CarouselTranslation;
use App\Entity\Admin\Content\Media\Media;
use App\Enum\Admin\Content\Carousel\CarouselFormat;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\OrderedFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class CarouselFixtures extends AppFixtures implements FixtureGroupInterface, OrderedFixtureInterface
{
    /**
     * Dossier des carrousels : un fichier YAML par carrousel
     * @var string
     */
    private const string FOLDER = 'content' . DIRECTORY_SEPARATOR . 'carousel' . DIRECTORY_SEPARATOR;

    /**
     * @param ObjectManager $manager
     * @return void
     */
    public function load(ObjectManager $manager): void
    {
        foreach ($this->loadYamlFolder($this->pathDataFixtures . self::FOLDER) as $ref => $file) {
            $data = $file['data'];
            $carousel = (new Carousel())
                ->setUser($this->getUserReference($data['user'] ?? 'User'))
                ->setFormat(CarouselFormat::from($data['format']))
                ->setDisabled($data['disabled'] ?? false);
            foreach ($data['title'] as $locale => $title) {
                $carousel->addCarouselTranslation((new CarouselTranslation())->setLocale($locale)->setTitle($title));
            }
            foreach (array_values($data['images']) as $index => $image) {
                $carousel->addCarouselImage($this->createImage($image, $index + 1));
            }
            $manager->persist($carousel);
            $this->addReference($ref, $carousel);
        }
        $manager->flush();
    }

    /**
     * @param array{media: string, caption?: array<string, string>} $data
     * @param int $renderOrder
     * @return CarouselImage
     */
    private function createImage(array $data, int $renderOrder): CarouselImage
    {
        $image = (new CarouselImage())
            ->setMedia($this->getReference($data['media'], Media::class))
            ->setRenderOrder($renderOrder);
        foreach ($data['caption'] ?? [] as $locale => $caption) {
            $image->addCarouselImageTranslation(
                (new CarouselImageTranslation())->setLocale($locale)->setCaption($caption),
            );
        }
        return $image;
    }

    public static function getGroups(): array
    {
        return [self::GROUP_CAROUSEL, self::GROUP_CONTENT];
    }

    public function getOrder(): int
    {
        return 204;
    }
}
