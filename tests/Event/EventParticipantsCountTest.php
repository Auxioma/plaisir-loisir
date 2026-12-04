<?php

declare(strict_types=1);

namespace App\Tests\Event;

use App\Event\Entity\Event;
use App\Event\Entity\EventRegistration;
use App\Event\Repository\EventRegistrationRepository;
use App\User\Entity\User;
use App\User\Enum\UserStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Demande client du 04/12 : l'organisateur, inscrit d'office, n'est pas
 * compté parmi les participants (compteur, places, liste).
 */
final class EventParticipantsCountTest extends WebTestCase
{
    public function testOrganizerIsShownApartAndNotCounted(): void
    {
        $client = static::createClient();
        $organizer = $this->user('Omont', 'Lefebvre');
        $event = (new Event())->setTitle('Repas '.uniqid())->setSlug('repas-'.uniqid())->setOrganizer($organizer)
            ->setStartsAt(new \DateTimeImmutable('+1 month'))->setLocation('Paris')->setStatus('published');
        $this->em()->persist($event);
        $this->em()->persist(new EventRegistration($event, $organizer));
        $this->em()->persist(new EventRegistration($event, $this->user('Loic', 'Ortega')));
        $this->em()->persist(new EventRegistration($event, $this->user('Hubert', 'Petit')));
        $this->em()->flush();

        $registrations = static::getContainer()->get(EventRegistrationRepository::class);
        self::assertSame(2, $registrations->countGoing($event));
        self::assertCount(2, $registrations->findGoing($event));

        $crawler = $client->request('GET', '/evenements/detail/'.$event->getSlug().'/participants');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.evn-chip-count', '2 participants');
        self::assertSelectorTextContains('.evn-prow--organizer', 'Omont Lefebvre');
        self::assertCount(2, $crawler->filter('[data-evn-plist] .evn-prow'));
        self::assertStringNotContainsString('Omont', $crawler->filter('[data-evn-plist]')->text());
        self::assertSelectorTextContains('[data-evn-plist]', 'Loic Ortega');
    }

    private function user(string $firstName, string $lastName): User
    {
        $user = (new User())->setEmail(uniqid('event-count-').'@example.test')->setFirstName($firstName)->setLastName($lastName)
            ->setPassword('fixture-unused')->setStatus(UserStatus::Active);
        $this->em()->persist($user);
        $this->em()->flush();

        return $user;
    }

    private function em(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }
}
