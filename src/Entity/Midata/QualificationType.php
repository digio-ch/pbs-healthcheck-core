<?php

namespace App\Entity\Midata;

use Doctrine\DBAL\Types\Types;
use App\Repository\Midata\QualificationTypeRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'midata_qualification_type')]
#[ORM\Entity(repositoryClass: QualificationTypeRepository::class)]
#[ORM\HasLifecycleCallbacks]
class QualificationType
{
    /*
     * IDs of the MiData qualification kinds.
     * Define every qualification ID used in the code here and only reference it through these constants.
     */
    public const ABSOLVENT_AL = 1;
    public const ABSOLVENT_EINFUEHRUNGSKURS_BIBER = 2;
    public const ABSOLVENT_EINFUEHRUNGSKURS_PIO = 3;
    public const ABSOLVENT_EINFUEHRUNGSKURS_PTA = 4;
    public const ABSOLVENT_EINFUEHRUNGSKURS_ROVER = 5;
    public const ABSOLVENT_FUTURAKURS = 7;
    public const ABSOLVENT_GILWELLKURS = 8;
    public const ABSOLVENT_LEITPFADIKURS = 9;
    public const ABSOLVENT_PANORAMAKURS = 10;
    public const ABSOLVENT_PIOKURS = 11;
    public const ABSOLVENT_UEBERPRUEFUNG_MINDESTKENNTNISSE = 14;
    public const JS_COACH = 15;
    public const JS_LAGERLEITER = 22;
    /**
     * Replaced by {@see JS_LEITER} on 01.01.2027. Kept so that expired qualifications can still be shown.
     */
    public const JS_LEITER_JUGENDSPORT = 23;
    /**
     * Replaced by {@see JS_LEITER} on 01.01.2027. Kept so that expired qualifications can still be shown.
     */
    public const JS_LEITER_KINDERSPORT = 24;
    public const JS_LEITER_BERG = 25;
    public const JS_LEITER_WASSER = 26;
    public const JS_LEITER_WINTER = 27;
    public const ABSOLVENT_VERTIEFUNG_BIBER = 46;
    public const ABSOLVENT_VERTIEFUNG_WOLF = 47;
    public const ABSOLVENT_VERTIEFUNG_PFADI = 48;
    public const ABSOLVENT_VERTIEFUNG_PIO = 49;
    public const ABSOLVENT_VERTIEFUNG_PTA = 50;
    public const ABSOLVENT_VERTIEFUNG_ROVER = 51;
    public const JS_LEITER = 53;

    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $validity = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $deLabel = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $itLabel = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $frLabel = null;

    public static $qualificationTypesShortcuts = [
        self::ABSOLVENT_AL => 'AL',
        self::ABSOLVENT_EINFUEHRUNGSKURS_BIBER => 'EkB',
        self::ABSOLVENT_EINFUEHRUNGSKURS_PIO => 'EkP',
        self::ABSOLVENT_EINFUEHRUNGSKURS_PTA => 'EkPTA',
        self::ABSOLVENT_EINFUEHRUNGSKURS_ROVER => 'EkR',
        self::ABSOLVENT_FUTURAKURS => 'F',
        self::ABSOLVENT_GILWELLKURS => 'Gi',
        self::ABSOLVENT_LEITPFADIKURS => 'L',
        self::ABSOLVENT_PANORAMAKURS => 'Pa',
        self::ABSOLVENT_PIOKURS => 'P',
        self::ABSOLVENT_UEBERPRUEFUNG_MINDESTKENNTNISSE => 'MiK',
        self::JS_LAGERLEITER => 'A',
        self::JS_LEITER_JUGENDSPORT => 'JS',
        self::JS_LEITER_KINDERSPORT => 'KS',
        self::JS_LEITER_BERG => 'Be',
        self::JS_LEITER_WASSER => 'Wa',
        self::JS_LEITER_WINTER => 'Wi',
        self::ABSOLVENT_VERTIEFUNG_BIBER => 'VB',
        self::ABSOLVENT_VERTIEFUNG_WOLF => 'VW',
        self::ABSOLVENT_VERTIEFUNG_PFADI => 'VPf',
        self::ABSOLVENT_VERTIEFUNG_PIO => 'VPi',
        self::ABSOLVENT_VERTIEFUNG_PTA => 'VPT',
        self::ABSOLVENT_VERTIEFUNG_ROVER => 'VR',
        self::JS_LEITER => 'S',
    ];

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDeLabel(): ?string
    {
        return $this->deLabel;
    }

    public function setDeLabel(?string $label): void
    {
        $this->deLabel = $label;
    }

    public function getItLabel(): ?string
    {
        return $this->itLabel;
    }

    public function setItLabel(?string $label): void
    {
        $this->itLabel = $label;
    }

    public function getFrLabel(): ?string
    {
        return $this->frLabel;
    }

    public function setFrLabel(?string $label): void
    {
        $this->frLabel = $label;
    }

    public function getValidity(): ?string
    {
        return $this->validity;
    }

    public function setValidity(?string $validity): void
    {
        $this->validity = $validity;
    }
}
