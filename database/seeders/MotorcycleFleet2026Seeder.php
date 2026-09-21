<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MotorcycleFleet2026Seeder extends Seeder
{
    public function run(): void
    {
        $created = 0;
        $existing = 0;
        $duplicates = [];
        $seenIdentities = [];

        DB::transaction(function () use (&$created, &$existing, &$duplicates, &$seenIdentities): void {
            foreach ($this->motorcycles() as [$line, $modelLabel, $registration, $structure, $holder, $year, $situation]) {
                [$registration, $chassis] = $this->splitRegistrationAndChassis($registration);
                $identity = $this->identity($registration);

                if (isset($seenIdentities[$identity])) {
                    $duplicates[] = $line.' ('.$registration.')';
                    continue;
                }
                $seenIdentities[$identity] = true;

                $vehicle = Vehicle::query()->get(['id', 'registration'])
                    ->first(fn (Vehicle $item) => $this->identity($item->registration) === $identity);

                if ($vehicle) {
                    $existing++;
                    continue;
                }

                $driver = $this->resolveDriver($holder);
                $model = $this->resolveModel($modelLabel);

                Vehicle::create([
                    'registration' => $registration,
                    'brand_id' => $model?->brand_id,
                    'vehicle_model_id' => $model?->id,
                    'category' => Vehicle::CATEGORY_MOTO,
                    'status' => Vehicle::STATUS_AVAILABLE,
                    'assigned_direction_id' => $driver?->direction_id,
                    'assigned_driver_id' => $driver?->id,
                    'mileage' => 0,
                    'notes' => trim(implode(' | ', array_filter([
                        'Source: situation des engins à deux et trois roues au 27/07/2026',
                        'N° ligne du document: '.$line,
                        $structure ? 'Structure: '.$structure : null,
                        $year ? 'Année acquisition déclarée: '.$year : null,
                        $chassis ? 'Châssis: '.$chassis : null,
                        $situation ? 'Situation source: '.$situation : null,
                        $holder && ! $driver ? 'Détenteur/affectation source: '.$holder : null,
                    ]))),
                ]);
                $created++;
            }
        });

        $this->command?->info("Motos créées : {$created}; déjà présentes : {$existing}.");
        if ($duplicates !== []) {
            $this->command?->warn('Identifiants répétés ignorés : '.implode(', ', $duplicates));
        }
    }

    private function resolveDriver(string $holder): ?Driver
    {
        $holder = trim(preg_replace('/\s+/', ' ', preg_replace('#/\d{6,}$#', '', $holder)) ?? '');
        if ($holder === '' || $holder === '-' || preg_match('/SERVICE|COMMISSARIAT|MAGASIN|SURVEILLANCE|DEPARTEMENT/i', $holder)) {
            return null;
        }

        $identity = $this->identity($holder);
        $driver = Driver::query()->get()->first(fn (Driver $item) => $this->identity($item->full_name) === $identity);

        return $driver ?: Driver::create([
            'matricule' => 'MOTO-'.substr(sha1($identity), 0, 12),
            'last_name' => $holder,
            'is_available' => true,
            'notes' => 'Créé depuis la situation des engins à deux et trois roues du 27/07/2026.',
        ]);
    }

    private function resolveModel(string $label): ?VehicleModel
    {
        $label = trim(preg_replace('/\s+/', ' ', $label) ?? '');
        if ($label === '') {
            return null;
        }

        $brandName = Str::upper(Str::before($label, ' '));
        $brand = Brand::firstOrCreate(
            ['name' => $brandName],
            ['code' => substr($this->identity($brandName), 0, 10)]
        );

        return VehicleModel::firstOrCreate(
            ['brand_id' => $brand->id, 'name' => $label],
            ['code' => substr($this->identity($label), 0, 20) ?: 'MOTO']
        );
    }

    private function identity(string $value): string
    {
        return preg_replace('/[^A-Z0-9]/', '', Str::upper(Str::ascii($value))) ?? '';
    }

    /** @return array{0: string, 1: ?string} */
    private function splitRegistrationAndChassis(string $source): array
    {
        $parts = array_map('trim', explode('/', $source, 2));
        if (count($parts) === 2 && $parts[1] !== '') {
            return [$parts[1], $parts[0] !== '' ? $parts[0] : null];
        }

        return [trim($source), null];
    }

    /**
     * Lignes rouges volontairement absentes : 02, 10, 11, 16, 21, 33, 36 et 41.
     * Format : [n°, marque/modèle, immatriculation/châssis, structure, chauffeur/détenteur, année, situation].
     */
    private function motorcycles(): array
    {
        return [
            ['01', 'COCIMENCAM 150', 'LTMT 405 FD', 'CAB DG', 'BARDE DJIDJI B', '2021', 'En service'],
            ['03', 'COCIMENCAM 150', 'LTMT407 FD', '', 'MVONDO JOSEPH', '2021', 'En service'],
            ['04', 'COCIMENCAM 150', 'LTMT408 FD', '', 'TCHATO PATRIC. H', '2021', 'En service'],
            ['05', 'LIFAN150', 'DH5NB000087', '', 'ETOMO Serge', '2022', 'En service'],
            ['06', 'OMEGA 150', 'Y2M1163481', '', 'ZOLO Gilles', '2022', 'En service'],
            ['07', 'COCIMENCAM', 'CH LD3PCK6JOR2003978', 'REPR /YAOU', 'KENING TCHIE ACHILLE BORIS LANDY', '2025', 'En service'],
            ['08', 'COCIMENCAM 150', '21BM0900090', '', 'YAOUBA OUSMA', '2021', 'En service'],
            ['09', 'SENKE', 'P103MZ728421', '', 'POYOM', '2022', 'En service'],
            ['12', 'COCIMECAM', 'LD3PCK6J1R2003973', '', 'NGAH BIENVENUE', '2025', 'En service'],
            ['13', 'LIFAN 150 GY', 'CH000200', '', 'NCHANJI NFOR', '2021', 'En service'],
            ['14', 'LIFAN', 'DH4N000131', '', 'DIBATCHOU Romaric', '2022', 'En service'],
            ['15', 'OMEGA150', 'Y2M1163455', 'DRH', 'YITEMBE Mathias', '2022', 'En service'],
            ['17', 'LIFAN TURBO', 'LT MT 860 EP', '', 'EKO EKO CHRISTOL', '2019', 'En service'],
            ['18', 'LIFAN CDI', '507HB000145', '', 'BALLA BINDZI Fabien', '2019', 'En service'],
            ['19', 'LIFAN CDI', 'LT MT 847 EP', '', 'MBASSI FRANCOIS', '2019', 'En service'],
            ['20', 'LIFAN CDI', 'LT MT 961 EP', '', 'OUSMANOU', '2019', 'En service'],
            ['22', 'YAMAHA 4T BLUE', 'H0003151', '', 'FONGUE IDEVERD', '2017', 'En service'],
            ['23', 'YAMAHA 4T BLUE', 'H0003136', '', 'MBARGA Jule Janet', '2017', 'En service'],
            ['24', 'SENKE', 'P107MZ709791', '', 'SERVICE ORDRE Nouvelles/affectation', '2022', 'En service'],
            ['25', '', 'P109MZ709727', '', '', '', ''],
            ['26', '', 'P106LZE03229', '', '', '', ''],
            ['27', '', 'P108LZE03247', '', '', '', ''],
            ['28', '', 'P106LZE03389', '', '', '', ''],
            ['29', 'NANFAN', 'A4EN046352', '', '', '', ''],
            ['30', 'LIFANTU150-10', 'MB013823', '', '', '', ''],
            ['31', 'SENKE', 'LT MT 554 ES', '', 'COMMISARIAT', '2019', 'En service'],
            ['32', 'SANILI', 'JD8FT069546', 'MARINS POMPIERS', '', '2019', 'En service'],
            ['34', 'SANILI', 'JD5ET070958', 'DCAP', 'SURVEILLANCE PORTUAIRE', '2019', 'En service'],
            ['35', 'SANILI', 'JD9ET070928', '', '', '2019', 'En service'],
            ['37', 'LIFAN', 'DH5N000106', '', 'MAMA KOUOTOU', '2022', 'En service'],
            ['38', 'YAMAHA', 'H0005747', '', 'MAGASIN GENERAL', '2019', 'En service'],
            ['39', 'SANILI', 'D1HT074459', '', 'SIEWE Jean B', '2018', 'En service'],
            ['40', 'LIFAN TURBO', 'JB000024', '', 'MBIDA NKOA', '2019', 'En service'],
            ['42', 'COCIMECAM', 'COMCRMR22BM1200079', '', 'DEPARTEMENT DE LA GESTION DU PATRIMOINE/GUY BAYOKOLAK', '2024', 'En service'],
            ['43', 'COCIMECAM', 'COMCMR22BM1200105/ LTMT 365 FX', 'COMPAGNIE GEN', 'IDRISSOU / Chef matériel à la compagnie gendarmerie', '2024', 'En service'],
            ['44', 'COCIMECAM', 'LTMT 370 FX', '', '', '2024', 'En Service'],
            ['45', 'COCIMECAM', 'LTMT 366 FX', '', '', '2024', 'En service'],
            ['46', 'COCIMECAM', 'COMCMR22BM1200177/ LTMT 367 FX', 'ESCADRON MOBILE N°24 (FMO)', 'MBOMA BELLA', '2024', 'En service'],
            ['47', '', 'COMCMR22BM1200080', '', '', '', 'En service'],
            ['48', '', 'COMCMR22BM1200081', 'DEX (SAP 04)', 'ABOUBAKAR BALLA HAMZA/696860971', '2024', 'En service'],
            ['49', '', 'COMCMR22BM1200091', '', '-', '2024', 'En service'],
            ['50', '', 'COMCMR22BM1200202', 'DEX (SAP 03)', 'ABDOUL AZIZ BALLA/677948866', '2024', 'En service'],
            ['51', '', 'COMCMR22BM1200141', 'DEX (SAP 02)', 'THAGUE THÉODORE AUGUSTIN', '2024', 'En service'],
            ['52', '', 'COMCMR22BM1200195', 'DEX (SAP 01)', 'MEBIAME ZO’OMBAME MARIO', '2024', 'En service'],
            ['53', '', 'COMCMR22BM1200195', 'DSI', 'NGAH Bienvenu', '2024', 'En service'],
            ['54', '', 'COMCMR22BM1200195', 'Rep Yaoundé', 'KENNING TCHIE Achile Boris Ladry', '2024', 'En service'],
        ];
    }
}
