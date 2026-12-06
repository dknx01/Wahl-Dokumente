<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Document;

use App\Entity\Document;
use App\Repository\DocumentRepository;
use Random\RandomException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

readonly class Handler
{
    private const int OVERWRITE_NUMBERS = 3;
    private Filesystem $filesystem;

    public function __construct(
        private DocumentRepository $documentRepository,
        #[Autowire('%kernel.project_dir%/var/files/')] private string $savePath,
    ) {
        $this->filesystem = new Filesystem();
    }

    /**
     * @param UploadedFile $pdfFile
     *
     * @throws FileException
     */
    public function addDocument(Document $document, mixed $pdfFile): void
    {
        $originalFilename = pathinfo($pdfFile->getClientOriginalName(), \PATHINFO_FILENAME);
        $document->setFileName($originalFilename);
        $this->documentRepository->save($document);
        $newFileName = $document->getId().'.'.$pdfFile->guessExtension();
        $pdfFile->move($this->savePath, $newFileName);
    }

    /**
     * @throws RandomException
     */
    public function delete(Document $document): void
    {
        $this->deleteFileSecure($document);
        $this->documentRepository->delete($document);
    }

    /**
     * @throws RandomException
     */
    private function deleteFileSecure(Document $document): void
    {
        $filepath = \sprintf('%s/%s.pdf', $this->savePath, $document->getId());
        if ($this->filesystem->exists($filepath)) {
            $size = filesize($filepath);
            for ($i = 0; $i < self::OVERWRITE_NUMBERS; ++$i) {
                for ($j = 0; $j < $size; $j += 4096) {
                    $buffer = random_bytes(min(4096, $size - $j));
                    $this->filesystem->dumpFile($filepath, $buffer);
                }
                $this->filesystem->dumpFile($filepath, '');
            }
            $this->filesystem->remove($filepath);
        }
    }
}
