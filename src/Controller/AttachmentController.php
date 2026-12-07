<?php

namespace App\Controller;

use App\Board\AttachmentStore;
use App\Entity\Attachment;
use App\Security\TaskVoter;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class AttachmentController
{
    public function __construct(
        private readonly AttachmentStore $store,
    ) {
    }

    #[Route('/attachments/{id}', name: 'attachment', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted(TaskVoter::VIEW, subject: new Expression('args["attachment"].getTask()'))]
    public function __invoke(Attachment $attachment): BinaryFileResponse
    {
        $path = $this->store->path($attachment);

        if (!is_file($path)) {
            throw new NotFoundHttpException('The file is gone.');
        }

        $response = new BinaryFileResponse($path);
        $response->headers->set('Content-Type', $attachment->getMimeType());
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Content-Security-Policy', "default-src 'none'; sandbox");
        $response->setPrivate();
        $response->setContentDisposition(
            $attachment->isImage() ? ResponseHeaderBag::DISPOSITION_INLINE : ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            $attachment->getFilename(),
            // The name for the browsers that read only an ASCII name, with no slash or percent.
            preg_replace('/[^\x20-\x7e]|[\/\\\\%"]/', '_', $attachment->getFilename()),
        );

        return $response;
    }
}
