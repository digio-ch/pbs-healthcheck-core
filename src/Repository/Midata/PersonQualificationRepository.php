<?php

declare(strict_types=1);

namespace App\Repository\Midata;

use App\Entity\Midata\PersonQualification;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PersonQualification>
 */
class PersonQualificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PersonQualification::class);
    }

    /**
     * Returns the current leaders of the groups with the IDs of their qualification types.
     * Leaders without qualifications are included with an empty list.
     *
     * @param int[] $groupIds
     * @param string[] $leaderRoles
     * @return array<int, int[]> qualification type IDs by person ID
     */
    public function findQualificationTypeIdsOfLeaders(array $groupIds, array $leaderRoles): array
    {
        $conn = $this->getEntityManager()->getConnection();
        $rows = $conn->executeQuery(
            "SELECT DISTINCT midata_person_role.person_id, midata_person_qualification.qualification_type_id
                FROM midata_person_role
                JOIN midata_role ON midata_person_role.role_id = midata_role.id
                LEFT JOIN midata_person_qualification
                    ON midata_person_role.person_id = midata_person_qualification.person_id
                WHERE midata_person_role.group_id IN (?)
                    AND midata_role.role_type IN (?)
                    AND midata_person_role.deleted_at IS NULL;",
            [
                $groupIds,
                $leaderRoles,
            ],
            [
                ArrayParameterType::INTEGER,
                ArrayParameterType::STRING,
            ]
        )->fetchAllAssociative();

        $qualificationTypeIds = [];

        foreach ($rows as $row) {
            $personId = (int) $row['person_id'];
            $qualificationTypeIds[$personId] ??= [];
            if ($row['qualification_type_id'] !== null) {
                $qualificationTypeIds[$personId][] = (int) $row['qualification_type_id'];
            }
        }

        return $qualificationTypeIds;
    }
}
