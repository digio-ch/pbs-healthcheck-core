<?php

namespace App\Service;

use DateTimeImmutable;
use App\DTO\Model\Apps\Widgets\LeaderDTO;
use App\DTO\Model\Apps\Widgets\QualificationDTO;
use App\Entity\Aggregated\AggregatedLeaderOverviewQualification;
use App\Entity\Midata\GroupType;
use App\Entity\Midata\QualificationType;
use App\Repository\Midata\QualificationTypeRepository;
use Symfony\Component\HttpFoundation\RequestStack;

class QualificationProcessor
{
    private const RELEVANT_QUALIFICATION_IDS = [
        // Entry courses
        QualificationType::JS_LEITER,
        QualificationType::JS_LEITER_JUGENDSPORT,
        QualificationType::JS_LEITER_KINDERSPORT,
        QualificationType::ABSOLVENT_UEBERPRUEFUNG_MINDESTKENNTNISSE,
        QualificationType::ABSOLVENT_FUTURAKURS,
        QualificationType::ABSOLVENT_PIOKURS,
        QualificationType::ABSOLVENT_LEITPFADIKURS,

        // Advanced courses
        QualificationType::ABSOLVENT_GILWELLKURS,
        QualificationType::ABSOLVENT_PANORAMAKURS,

        // Other qualifications
        QualificationType::JS_LAGERLEITER,
        QualificationType::JS_LEITER_BERG,
        QualificationType::JS_LEITER_WASSER,
        QualificationType::JS_LEITER_WINTER,

        // Group specific qualifications
        QualificationType::ABSOLVENT_AL,
        QualificationType::ABSOLVENT_EINFUEHRUNGSKURS_BIBER,
        QualificationType::ABSOLVENT_VERTIEFUNG_BIBER,
        QualificationType::ABSOLVENT_VERTIEFUNG_WOLF,
        QualificationType::ABSOLVENT_VERTIEFUNG_PFADI,
        QualificationType::ABSOLVENT_EINFUEHRUNGSKURS_PIO,
        QualificationType::ABSOLVENT_VERTIEFUNG_PIO,
        QualificationType::ABSOLVENT_EINFUEHRUNGSKURS_PTA,
        QualificationType::ABSOLVENT_VERTIEFUNG_PTA,
        QualificationType::ABSOLVENT_EINFUEHRUNGSKURS_ROVER,
        QualificationType::ABSOLVENT_VERTIEFUNG_ROVER,
    ];

    /**
     * Qualifications shown per group type, ordered by priority. Only the first one the leader has is shown,
     * e.g. the Vertiefung instead of the Einführungskurs if the leader has both.
     */
    private const GROUP_SPECIFIC_QUALIFICATION_TYPE_IDS = [
        GroupType::DEPARTMENT => [
            QualificationType::ABSOLVENT_AL,
        ],
        GroupType::BIBER => [
            QualificationType::ABSOLVENT_VERTIEFUNG_BIBER,
            QualificationType::ABSOLVENT_EINFUEHRUNGSKURS_BIBER,
        ],
        GroupType::WOELFE => [
            QualificationType::ABSOLVENT_VERTIEFUNG_WOLF,
        ],
        GroupType::PFADI => [
            QualificationType::ABSOLVENT_VERTIEFUNG_PFADI,
        ],
        GroupType::PIO => [
            QualificationType::ABSOLVENT_VERTIEFUNG_PIO,
            QualificationType::ABSOLVENT_EINFUEHRUNGSKURS_PIO,
        ],
        GroupType::PTA => [
            QualificationType::ABSOLVENT_VERTIEFUNG_PTA,
            QualificationType::ABSOLVENT_EINFUEHRUNGSKURS_PTA,
        ],
        GroupType::ABTEILUNGS_ROVER => [
            QualificationType::ABSOLVENT_VERTIEFUNG_ROVER,
            QualificationType::ABSOLVENT_EINFUEHRUNGSKURS_ROVER,
        ],
    ];

    /**
     * J+S leader recognitions (S, JS, KS)
     */
    private const COLOR_JS_LEADER = '#9fea95';
    /**
     * J+S camp leader recognition (A)
     */
    private const COLOR_JS_CAMP_LEADER = '#88f3b2';
    /**
     * J+S additions for the safety areas mountain, water and winter (Be, Wa, Wi)
     */
    private const COLOR_JS_SAFETY_ADDITION = '#52a8a1';
    /**
     * Courses and checks before the J+S leader recognition (MiK, F, P, L)
     */
    private const COLOR_ENTRY_COURSE = '#C9F381';
    /**
     * PBS courses for leaders (AL, Ek*, V*, Gi, Pa)
     */
    private const COLOR_PBS_COURSE = '#65D1B5';
    private const COLOR_EXPIRED = '#d3d3d3';

    private const QUALIFICATION_TYPE_COLORS = [
        // Entry courses
        QualificationType::JS_LEITER => self::COLOR_JS_LEADER,
        QualificationType::JS_LEITER_JUGENDSPORT => self::COLOR_JS_LEADER,
        QualificationType::JS_LEITER_KINDERSPORT => self::COLOR_JS_LEADER,
        QualificationType::ABSOLVENT_UEBERPRUEFUNG_MINDESTKENNTNISSE => self::COLOR_ENTRY_COURSE,
        QualificationType::ABSOLVENT_FUTURAKURS => self::COLOR_ENTRY_COURSE,
        QualificationType::ABSOLVENT_PIOKURS => self::COLOR_ENTRY_COURSE,
        QualificationType::ABSOLVENT_LEITPFADIKURS => self::COLOR_ENTRY_COURSE,

        // Advanced courses
        QualificationType::ABSOLVENT_GILWELLKURS => self::COLOR_PBS_COURSE,
        QualificationType::ABSOLVENT_PANORAMAKURS => self::COLOR_PBS_COURSE,

        // Other qualifications
        QualificationType::JS_LAGERLEITER => self::COLOR_JS_CAMP_LEADER,
        QualificationType::JS_LEITER_BERG => self::COLOR_JS_SAFETY_ADDITION,
        QualificationType::JS_LEITER_WASSER => self::COLOR_JS_SAFETY_ADDITION,
        QualificationType::JS_LEITER_WINTER => self::COLOR_JS_SAFETY_ADDITION,

        // Group specific qualifications
        QualificationType::ABSOLVENT_AL => self::COLOR_PBS_COURSE,
        QualificationType::ABSOLVENT_EINFUEHRUNGSKURS_BIBER => self::COLOR_PBS_COURSE,
        QualificationType::ABSOLVENT_EINFUEHRUNGSKURS_PIO => self::COLOR_PBS_COURSE,
        QualificationType::ABSOLVENT_EINFUEHRUNGSKURS_PTA => self::COLOR_PBS_COURSE,
        QualificationType::ABSOLVENT_EINFUEHRUNGSKURS_ROVER => self::COLOR_PBS_COURSE,
        QualificationType::ABSOLVENT_VERTIEFUNG_BIBER => self::COLOR_PBS_COURSE,
        QualificationType::ABSOLVENT_VERTIEFUNG_WOLF => self::COLOR_PBS_COURSE,
        QualificationType::ABSOLVENT_VERTIEFUNG_PFADI => self::COLOR_PBS_COURSE,
        QualificationType::ABSOLVENT_VERTIEFUNG_PIO => self::COLOR_PBS_COURSE,
        QualificationType::ABSOLVENT_VERTIEFUNG_PTA => self::COLOR_PBS_COURSE,
        QualificationType::ABSOLVENT_VERTIEFUNG_ROVER => self::COLOR_PBS_COURSE,
    ];

    private string $currentLocale;

    private QualificationTypeRepository $qualificationTypeRepository;

    /**
     * QualificationProcessor constructor.
     */
    public function __construct(RequestStack $requestStack, QualificationTypeRepository $qualificationTypeRepository)
    {
        $this->currentLocale = $requestStack->getCurrentRequest()->getLocale();
        $this->qualificationTypeRepository = $qualificationTypeRepository;
    }

    /**
     * @param array|AggregatedLeaderOverviewQualification[] $leaderOverviewQualifications
     */
    public function process(array $leaderOverviewQualifications, string $groupName): array
    {
        $uniqueQualifications = $this->removeUnneeded($leaderOverviewQualifications);
        $qualifications = array_merge(
            $this->processEntryCourses($uniqueQualifications),
            $this->processAdvancedCourses($uniqueQualifications),
            $this->processOtherQualifications($uniqueQualifications)
        );
        $this->processGroupSpecificQualifications($groupName, $uniqueQualifications, $qualifications);
        return $qualifications;
    }

    /**
     * @return array{}
     */
    public function translateAndAddToLeaderDTOs(array $leaderOverviewQualifications, LeaderDTO $leaderDTO): array
    {
        $result = [];
        /** @var AggregatedLeaderOverviewQualification $qualification */
        foreach ($leaderOverviewQualifications as $qualification) {
            $qualificationDTO = new QualificationDTO();
            $qualificationDTO->setState($qualification->getState());
            $qualificationDTO->setEventOrigin($qualification->getEventOrigin());
            $qualificationDTO->setExpiresAt(
                $qualification->getExpiresAt() instanceof DateTimeImmutable ?
                    $qualification->getExpiresAt()->format('Y-m-d')
                    : 'No expiration date'
            );
            if (!$qualification->getQualificationType()) {
                $leaderDTO->addQualification($qualificationDTO);
                continue;
            }
            $id = $qualification->getQualificationType()->getId();
            $qualificationDTO->setFullName(
                $this->qualificationTypeRepository->findTranslation($this->currentLocale, $id)[0]
            );
            $qualificationDTO->setColor(
                $qualification->getState() === 'expired' ? self::COLOR_EXPIRED : self::QUALIFICATION_TYPE_COLORS[$id]
            );
            if (isset(QualificationType::$qualificationTypesShortcuts[$id])) {
                $qualificationDTO->setShortName(QualificationType::$qualificationTypesShortcuts[$id]);
            }
            $leaderDTO->addQualification($qualificationDTO);
        }
        return $result;
    }

    private function processEntryCourses(array $leaderOverviewQualifications): array
    {
        $result = [];
        // J+S-Leiter*in LS/T replaces J+S Leiter*in LS/T Jugendliche and Kinder on 01.01.2027.
        // The old ones are only shown to leaders without the new one.
        if (
            $this->addQualificationConditionally(
                QualificationType::JS_LEITER,
                $result,
                $leaderOverviewQualifications
            )
        ) {
            return $result;
        }
        $addedJs = $this->addQualificationConditionally(
            QualificationType::JS_LEITER_JUGENDSPORT,
            $result,
            $leaderOverviewQualifications
        );
        $addedKs = $this->addQualificationConditionally(
            QualificationType::JS_LEITER_KINDERSPORT,
            $result,
            $leaderOverviewQualifications
        );
        if ($addedJs || $addedKs) {
            return $result;
        }
        $this->addQualificationConditionally(
            QualificationType::ABSOLVENT_UEBERPRUEFUNG_MINDESTKENNTNISSE,
            $result,
            $leaderOverviewQualifications
        );
        if (
            $this->addQualificationConditionally(
                QualificationType::ABSOLVENT_FUTURAKURS,
                $result,
                $leaderOverviewQualifications
            )
        ) {
            return $result;
        }
        if (
            $this->addQualificationConditionally(
                QualificationType::ABSOLVENT_PIOKURS,
                $result,
                $leaderOverviewQualifications
            )
        ) {
            return $result;
        }
        $this->addQualificationConditionally(
            QualificationType::ABSOLVENT_LEITPFADIKURS,
            $result,
            $leaderOverviewQualifications
        );
        return $result;
    }

    private function processAdvancedCourses(array $leaderOverviewQualifications): array
    {
        $result = [];
        if (
            $this->addQualificationConditionally(
                QualificationType::ABSOLVENT_GILWELLKURS,
                $result,
                $leaderOverviewQualifications
            )
        ) {
            return $result;
        }
        $this->addQualificationConditionally(
            QualificationType::ABSOLVENT_PANORAMAKURS,
            $result,
            $leaderOverviewQualifications
        );
        return $result;
    }

    private function processOtherQualifications(array $leaderOverviewQualifications): array
    {
        $result = [];
        $otherIds = [
            QualificationType::JS_LAGERLEITER,
            QualificationType::JS_LEITER_BERG,
            QualificationType::JS_LEITER_WASSER,
            QualificationType::JS_LEITER_WINTER,
        ];
        foreach ($otherIds as $id) {
            $this->addQualificationConditionally($id, $result, $leaderOverviewQualifications);
        }
        return $result;
    }

    /**
     * @param AggregatedLeaderOverviewQualification[] $leaderOverviewQualifications
     */
    private function processGroupSpecificQualifications(
        string $groupName,
        array $leaderOverviewQualifications,
        array &$qualifications
    ): void {
        foreach (self::GROUP_SPECIFIC_QUALIFICATION_TYPE_IDS[$groupName] ?? [] as $id) {
            if ($this->addQualificationConditionally($id, $qualifications, $leaderOverviewQualifications)) {
                return;
            }
        }
    }

    /**
     * Remove qualifications which do not need to be shown in front-end
     * @param AggregatedLeaderOverviewQualification[] $qualifications
     */
    private function removeUnneeded(array $qualifications): array
    {
        $temp = [];
        // Sort Qualifications by expiration date descending, and null goes first.
        // This is so the newest qualification is sent to the frontend and old ones get filtered out.
        usort($qualifications, function (AggregatedLeaderOverviewQualification $a, AggregatedLeaderOverviewQualification $b): int {
            if (is_null($a->getExpiresAt())) {
                return -1;
            }
            if (is_null($b->getExpiresAt())) {
                return 1;
            }
            if ($a->getExpiresAt()->getTimestamp() === $b->getExpiresAt()->getTimestamp()) {
                return 0;
            }
            return ($a->getExpiresAt()->getTimestamp() < $b->getExpiresAt()->getTimestamp()) ? 1 : -1;
        });
        /** @var AggregatedLeaderOverviewQualification $qualification */
        foreach ($qualifications as $qualification) {
            $exists = false;
            /** @var AggregatedLeaderOverviewQualification $q */
            foreach ($temp as $q) {
                if ($q->getQualificationType()->getId() === $qualification->getQualificationType()->getId()) {
                    $exists = true;
                }
            }
            if (!$qualification->getQualificationType() || $exists) {
                continue;
            }
            if (!in_array($qualification->getQualificationType()->getId(), self::RELEVANT_QUALIFICATION_IDS)) {
                continue;
            }
            $temp[] = $qualification;
        }
        return $temp;
    }

    /**
     * Add qualification to the specified array if it has the supplied id
     * and return a boolean indicating whether it was added to the array or not
     *
     * @param AggregatedLeaderOverviewQualification[] $qualifications
     * @param AggregatedLeaderOverviewQualification[] $relevantQualifications
     */
    private function addQualificationConditionally(
        int $qualificationTypeId,
        array &$qualifications,
        array $relevantQualifications
    ): bool {
        /** @var AggregatedLeaderOverviewQualification $qualification */
        foreach ($relevantQualifications as $qualification) {
            if (!$qualification->getQualificationType()) {
                continue;
            }
            if ($qualification->getQualificationType()->getId() === $qualificationTypeId) {
                $qualifications[] = $qualification;
                return true;
            }
        }
        return false;
    }
}
