<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Reconnaît une vidéo à son adresse : fichier MP4 / WebM, YouTube ou Dailymotion
 */

namespace App\Service\Global\Markdown\Video;

use App\Dto\Markdown\VideoSource;
use App\Enum\Global\Markdown\VideoProvider;

class VideoSourceParser
{
    /**
     * Fichier du site ou en https, mêmes règles que videoSource.ts
     */
    private const string FILE = '#^(?:/(?!/)|https://)[^\s?\#]+\.(?:mp4|webm)(?:[?\#]\S*)?$#i';

    private const string YOUTUBE = '#^https?://(?:(?:www|m)\.)?(?:youtube\.com/(?:watch\?(?:[^\#]*&)?v=|shorts/|embed/)|youtu\.be/)([A-Za-z0-9_-]{11})(?:[?&\#/]\S*)?$#';

    private const string DAILYMOTION = '#^https?://(?:(?:www|m)\.)?(?:dailymotion\.com/video/|dai\.ly/)(x[A-Za-z0-9]+)(?:[_?\#/]\S*)?$#';

    /**
     * Vidéo désignée par l'adresse, null quand aucune règle ne la reconnaît
     * @param string $url
     * @return VideoSource|null
     */
    public function parse(string $url): ?VideoSource
    {
        $url = trim($url);
        if (preg_match(self::FILE, $url) === 1) {
            return new VideoSource(VideoProvider::FILE, null, $url);
        }
        if (preg_match(self::YOUTUBE, $url, $match) === 1) {
            return new VideoSource(VideoProvider::YOUTUBE, $match[1], $url);
        }
        if (preg_match(self::DAILYMOTION, $url, $match) === 1) {
            return new VideoSource(VideoProvider::DAILYMOTION, $match[1], $url);
        }
        return null;
    }
}
