<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Décode une requête multipart/form-data : champs du formulaire et fichiers envoyés
 */

namespace App\Api\V2\Serializer;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Serializer\Encoder\DecoderInterface;

final readonly class MultipartDecoder implements DecoderInterface
{
    /**
     * Format déclaré dans inputFormats des opérations qui reçoivent des fichiers
     * @var string
     */
    public const string FORMAT = 'multipart';

    public function __construct(private RequestStack $requestStack) {}

    /**
     * PHP a déjà lu le corps : les champs viennent de la requête, le contenu brut est vide
     * @param string $data
     * @param string $format
     * @param array $context
     * @return array<string, mixed>
     */
    public function decode(string $data, string $format, array $context = []): array
    {
        $request = $this->requestStack->getCurrentRequest();
        return $request === null ? [] : $request->request->all() + $request->files->all();
    }

    /**
     * @param string $format
     * @return bool
     */
    public function supportsDecoding(string $format): bool
    {
        return $format === self::FORMAT;
    }
}
