<?php

namespace App\Board;

use App\Entity\{Attachment, Task, User};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class AttachmentStore
{
    public const MAX_SIZE = '5M';

    public const TYPES = ['image/png', 'image/jpeg', 'image/gif', 'image/webp', 'application/pdf', 'text/plain'];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ValidatorInterface $validator,
        #[Autowire('%kernel.project_dir%/var/attachments')]
        private readonly string $directory,
        private readonly Filesystem $filesystem = new Filesystem(),
    ) {
    }

    /**
     * The uploaded files of a form, at any depth of the names.
     *
     * @return list<UploadedFile>
     */
    public function uploaded(array $files): array
    {
        $list = [];

        array_walk_recursive($files, static function (mixed $file) use (&$list): void {
            if ($file instanceof UploadedFile) {
                $list[] = $file;
            }
        });

        return $list;
    }

    /**
     * Stores the files of a task.
     *
     * @param list<UploadedFile> $files
     *
     * @return list<string> the errors of the files that are not stored
     */
    public function addAll(Task $task, array $files, ?User $user): array
    {
        $errors = [];

        foreach ($files as $file) {
            if (null !== $error = $this->add($task, $file, $user)) {
                $errors[] = $error;
            }
        }

        return $errors;
    }

    /**
     * Stores a file of a task.
     *
     * @return string|null the error of the file, or null when it is stored
     */
    public function add(Task $task, UploadedFile $file, ?User $user): ?string
    {
        $violations = $this->validator->validate($file, new Assert\File(
            maxSize: self::MAX_SIZE,
            mimeTypes: self::TYPES,
            maxSizeMessage: 'is over 5 MB.',
            mimeTypesMessage: 'is not an image, a PDF or a text file.',
        ));

        if (\count($violations) > 0) {
            return $file->getClientOriginalName().' '.$violations->get(0)->getMessage();
        }

        $mimeType = $file->getMimeType() ?? 'application/octet-stream';
        $size = (int) $file->getSize();
        $extension = $file->guessExtension() ?? 'bin';
        $filename = $this->filename($file, $extension);
        $storedName = bin2hex(random_bytes(16)).'.'.$extension;
        $file->move($this->directory, $storedName);

        $this->em->persist(new Attachment($task, $storedName, $filename, $mimeType, $size, $user));
        $this->em->flush();

        return null;
    }

    /**
     * Removes a file of a task.
     *
     * @throws AccessDeniedException when the file is not in the task
     */
    public function removeFrom(Task $task, Attachment $attachment): void
    {
        if ($attachment->getTask() !== $task) {
            throw new AccessDeniedException('The file is not in this task.');
        }

        $this->remove($attachment);
    }

    public function remove(Attachment $attachment): void
    {
        $this->em->remove($attachment);
        $this->em->flush();

        $this->filesystem->remove($this->path($attachment));
    }

    public function path(Attachment $attachment): string
    {
        return $this->directory.'/'.$attachment->getStoredName();
    }

    /**
     * The name of the file without a path, and with no more than 255 characters. The server checks
     * the content of the file, not its name: a name that does not end with the extension of the
     * content gets it, so a download of "page.html" with text in it does not open as a page.
     */
    private function filename(UploadedFile $file, string $extension): string
    {
        $name = trim(basename(str_replace('\\', '/', $file->getClientOriginalName())));
        $name = '' === $name ? 'file' : $name;
        $own = mb_strtolower(pathinfo($name, \PATHINFO_EXTENSION));
        $same = $own === $extension || \in_array([$own, $extension], [['jpg', 'jpeg'], ['jpeg', 'jpg']], true);

        if (!$same) {
            $name .= '.'.$extension;
        }

        return mb_substr($name, -255);
    }
}
