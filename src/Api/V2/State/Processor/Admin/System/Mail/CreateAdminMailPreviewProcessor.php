<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Rend un email dans son gabarit, sans l'envoyer
 */

namespace App\Api\V2\State\Processor\Admin\System\Mail;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\System\Mail\CreateMailTestInput;
use App\Api\V2\Resource\Admin\System\Mail\AdminMailPreview;
use League\CommonMark\Exception\CommonMarkException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

final class CreateAdminMailPreviewProcessor extends AbstractAdminMailTestProcessor
{
    /**
     * @param CreateMailTestInput $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminMailPreview
     * @throws CommonMarkException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): AdminMailPreview {
        $mail = $this->findMail($data);
        $email = $this->mailService->renderPreview(
            $mail,
            $this->requireUser(),
            $data->locale,
            $data->title,
            $data->content,
        );
        $preview = new AdminMailPreview();
        $preview->id = (int) $mail->getId();
        $preview->subject = $email['subject'];
        $preview->html = $email['html'];
        return $preview;
    }
}
