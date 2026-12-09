<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Unit\Document;

use App\Document\Handler;
use App\Entity\Document;
use App\Repository\DocumentRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Uid\Uuid;

class HandlerTest extends TestCase
{
    use ProphecyTrait;

    private string $savePath;

    #[\Override]
    protected function setUp(): void
    {
        $fs = new Filesystem();
        $fs->mkdir(__DIR__.'/_tmp');
        $fs->copy(
            realpath(__DIR__.'/../../Data/01_unterstuetzungsunterschriften_formular.pdf'),
            __DIR__.'/_tmp/01_unterstuetzungsunterschriften_formular.pdf'
        );

        $this->savePath = sys_get_temp_dir().'/handler_test_'.bin2hex(random_bytes(6));
        $fs->mkdir($this->savePath);
    }

    protected function tearDown(): void
    {
        $fs = new Filesystem();
        if ($fs->exists(__DIR__.'/_tmp')) {
            foreach (new \DirectoryIterator(__DIR__.'/_tmp') as $file) {
                if (!$file->isDot()) {
                    unlink($file->getPathname());
                }
            }
            rmdir(__DIR__.'/_tmp/');
        }
        $fs->remove($this->savePath);
    }

    public function testAddDocument(): void
    {
        $repository = $this->prophesize(DocumentRepository::class);
        $repository->save(Argument::type(Document::class))
            ->shouldBeCalled();

        $document = new Document();
        $reflClass = new \ReflectionClass(Document::class);
        $property = $reflClass->getProperty('id');
        $property->setValue($document, Uuid::v4());
        $file = new class extends UploadedFile {
            public function __construct()
            {
                parent::__construct(
                    path: realpath(__DIR__.'/_tmp/01_unterstuetzungsunterschriften_formular.pdf'),
                    originalName: '01_unterstuetzungsunterschriften_formular',
                    error: 5,
                    test: true
                );
            }

            public function move(string $directory, ?string $name = null): File
            {
                return new File('', false);
            }
        };

        $handler = new Handler($repository->reveal(), '/tmp/test');
        $handler->addDocument($document, $file);

        $this->assertEquals('01_unterstuetzungsunterschriften_formular', $document->getFileName());

        $fs = new Filesystem();
        $fs->remove(__DIR__.'/_tmp/01_unterstuetzungsunterschriften_formular.pdf');
        rmdir(__DIR__.'/_tmp');
    }

    #[DataProvider('fileSizeProvider')]
    public function testDeleteRemovesTheFileAndDeletesTheDocument(int $size): void
    {
        $document = $this->createDocument();
        $path = $this->createStoredFile($document, $size);

        $repository = $this->prophesize(DocumentRepository::class);
        $repository->delete(Argument::is($document))->shouldBeCalledOnce();

        new Handler($repository->reveal(), $this->savePath)->delete($document);

        $this->assertFileDoesNotExist($path);
        $this->assertSame([], $this->filesInSavePath(), 'no temporary files may be left behind');
    }

    /**
     * @return iterable<int>
     */
    public static function fileSizeProvider(): iterable
    {
        yield 'empty file' => [0];
        yield 'one byte' => [1];
        yield 'just below one chunk' => [4095];
        yield 'exactly one chunk' => [4096];
        yield 'one byte over one chunk' => [4097];
        yield 'several chunks' => [10000];
    }

    public function testDeleteStillDeletesTheDocumentWhenThereIsNoFile(): void
    {
        $document = $this->createDocument();

        $repository = $this->prophesize(DocumentRepository::class);
        $repository->delete(Argument::is($document))->shouldBeCalledOnce();

        new Handler($repository->reveal(), $this->savePath)->delete($document);

        $this->assertSame([], $this->filesInSavePath());
    }

    public function testDeleteLeavesFilesOfOtherDocumentsAlone(): void
    {
        $document = $this->createDocument();
        $other = $this->createDocument();
        $this->createStoredFile($document, 100);
        $otherPath = $this->createStoredFile($other, 100);

        $repository = $this->prophesize(DocumentRepository::class);
        $repository->delete(Argument::is($document))->shouldBeCalledOnce();

        new Handler($repository->reveal(), $this->savePath)->delete($document);

        $this->assertFileExists($otherPath);
        $this->assertSame(str_repeat('A', 100), file_get_contents($otherPath));
    }

    public function testFileIsRemovedBeforeTheDocumentIsDeletedFromTheRepository(): void
    {
        $document = $this->createDocument();
        $path = $this->createStoredFile($document, 5000);

        $fileExistedWhenRepositoryWasCalled = null;
        $repository = $this->prophesize(DocumentRepository::class);
        $repository->delete(Argument::is($document))
            ->will(static function () use ($path, &$fileExistedWhenRepositoryWasCalled): void {
                $fileExistedWhenRepositoryWasCalled = file_exists($path);
            })
            ->shouldBeCalledOnce();

        new Handler($repository->reveal(), $this->savePath)->delete($document);

        $this->assertFalse($fileExistedWhenRepositoryWasCalled, 'the file must already be gone when the database row is deleted');
    }

    public function testRepositoryErrorPropagatesAfterTheFileWasRemoved(): void
    {
        $document = $this->createDocument();
        $path = $this->createStoredFile($document, 100);

        $repository = $this->prophesize(DocumentRepository::class);
        $repository->delete(Argument::is($document))->willThrow(new \RuntimeException('database down'));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageIs('database down');

        try {
            new Handler($repository->reveal(), $this->savePath)->delete($document);
        } finally {
            $this->assertFileDoesNotExist($path);
        }
    }

    public function testDeleteWorksWithATrailingSlashInTheSavePath(): void
    {
        $document = $this->createDocument();
        $path = $this->createStoredFile($document, 200);

        $repository = $this->prophesize(DocumentRepository::class);
        $repository->delete(Argument::is($document))->shouldBeCalledOnce();

        new Handler($repository->reveal(), $this->savePath.'/')->delete($document);

        $this->assertFileDoesNotExist($path);
    }

    private function createDocument(): Document
    {
        $document = new Document();
        new \ReflectionProperty(Document::class, 'id')->setValue($document, Uuid::v4());

        return $document;
    }

    private function createStoredFile(Document $document, int $size): string
    {
        $path = \sprintf('%s/%s.pdf', $this->savePath, $document->getId());
        new Filesystem()->dumpFile($path, str_repeat('A', $size));

        return $path;
    }

    /**
     * @return list<string>
     */
    private function filesInSavePath(): array
    {
        return array_values(array_diff(scandir($this->savePath) ?: [], ['.', '..']));
    }
}
