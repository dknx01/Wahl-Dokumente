<?php

namespace App\Tests\Integration\Repository;

use App\Repository\StateRepository;
use App\Tests\Fixtures\StateFixture;
use Dknx01\DataFixturesPhpUnit\Attributes\DataFixture;
use Dknx01\DataFixturesPhpUnit\Faker\FakerTrait;
use Dknx01\DataFixturesPhpUnit\Fixture\DataFixtureTrait;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class StateRepositoryTest extends KernelTestCase
{
    use DataFixtureTrait;
    use FakerTrait;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        self::bootKernel(['environment' => 'test']);

        $this->em = static::getContainer()->get('doctrine')->getManager();

        $schemaTool = new SchemaTool($this->em);
        $schemaTool->dropDatabase();
        $schemaTool->createSchema($this->em->getMetadataFactory()->getAllMetadata());
        $this->loadFixtures();
    }


    protected function tearDown(): void
    {
        $this->em->close();
        parent::tearDown();
    }

    #[DataFixture(StateFixture::class)]
    public function testFindAll(): void
    {
        $this->loadFixtures();
        $container = static::getContainer();
        /** @var StateRepository $stateRepo */
        $stateRepo = $container->get(StateRepository::class);
        $this->assertCount(17, $stateRepo->findAll());
    }
}
