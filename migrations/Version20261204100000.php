<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Demande client du 04/12 : l'organisateur d'un événement, inscrit d'office,
 * n'est plus compté parmi les participants. Recalcule le compteur stocké.
 */
final class Version20261204100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Recalcule event.participants_count sans l’organisateur.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            UPDATE event e SET participants_count = (
                SELECT COUNT(*) FROM event_registration r
                WHERE r.event_id = e.id AND r.status = 'going'
                  AND (e.organizer_id IS NULL OR r.user_id <> e.organizer_id)
            )
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            UPDATE event e SET participants_count = (
                SELECT COUNT(*) FROM event_registration r
                WHERE r.event_id = e.id AND r.status = 'going'
            )
            SQL);
    }
}
