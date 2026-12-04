<?php

declare(strict_types=1);

namespace App\Event\Repository;

use App\Event\Entity\Event;
use App\Event\Entity\EventRegistration;
use App\User\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EventRegistration>
 */
class EventRegistrationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EventRegistration::class);
    }

    public function findOneFor(Event $event, User $user): ?EventRegistration
    {
        return $this->findOneBy(['event' => $event, 'user' => $user]);
    }

    /**
     * Participants confirmés, organisateur exclu (demande client du 04/12) :
     * il est inscrit d'office mais ne compte ni dans les participants ni dans
     * les places.
     *
     * @return list<EventRegistration>
     */
    public function findGoing(Event $event, ?int $limit = null): array
    {
        /** @var list<EventRegistration> $results */
        $results = $this->goingQuery($event)
            ->orderBy('r.createdAt', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $results;
    }

    /**
     * Inscriptions d'un membre (participant ou liste d'attente) aux événements
     * des autres, prochains d'abord — « Mes événements » de l'espace compte.
     *
     * @return list<EventRegistration>
     */
    public function findForUser(User $user): array
    {
        /** @var list<EventRegistration> $results */
        $results = $this->createQueryBuilder('r')
            ->innerJoin('r.event', 'e')->addSelect('e')
            ->andWhere('r.user = :user')
            ->andWhere('e.deletedAt IS NULL')
            ->andWhere('e.organizer != :user')
            ->orderBy('e.startsAt', 'DESC')
            ->setParameter('user', $user->getId(), 'ulid')
            ->getQuery()
            ->getResult();

        return $results;
    }

    /** Nombre de participants confirmés, organisateur exclu. */
    public function countGoing(Event $event): int
    {
        return (int) $this->goingQuery($event)
            ->select('COUNT(r.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    private function goingQuery(Event $event): QueryBuilder
    {
        $qb = $this->createQueryBuilder('r')
            ->andWhere('r.event = :event')
            ->andWhere('r.status = :going')
            ->setParameter('event', $event->getId(), 'ulid')
            ->setParameter('going', EventRegistration::GOING);
        if (null !== ($organizer = $event->getOrganizer())) {
            $qb->andWhere('r.user != :organizer')->setParameter('organizer', $organizer->getId(), 'ulid');
        }

        return $qb;
    }
}
