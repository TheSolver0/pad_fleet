<?php

namespace App\Console\Commands;

use App\Models\Brand;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use DOMDocument;
use DOMXPath;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class ImportMotorcycles extends Command
{
    protected $signature = 'fleet:import-motorcycles {file : Chemin du fichier DOCX} {--commit : Enregistrer les nouvelles motos}';

    protected $description = 'Prévisualise puis importe sans écrasement les motos du tableau PAD';

    public function handle(): int
    {
        $rows = $this->readRows((string) $this->argument('file'));
        $duplicates = collect($rows)->groupBy(fn (array $row) => $this->identity($row['registration']))
            ->filter(fn ($group, $key) => $key === '' || $group->count() > 1);

        $valid = collect($rows)->reject(fn (array $row) => $duplicates->has($this->identity($row['registration'])));
        $existing = Vehicle::query()->get(['id', 'registration'])
            ->keyBy(fn (Vehicle $vehicle) => $this->identity($vehicle->registration));
        $newRows = $valid->reject(fn (array $row) => $existing->has($this->identity($row['registration'])));

        $this->table(
            ['Document', 'Importables', 'Déjà présentes', 'Doublons/identifiants ambigus'],
            [[$rows->count(), $newRows->count(), $valid->count() - $newRows->count(), $rows->count() - $valid->count()]]
        );

        foreach ($duplicates as $group) {
            $this->warn('Non importé (identifiant ambigu) : '.$group->pluck('number')->implode(', ').' — '.$group->first()['registration']);
        }

        if (! $this->option('commit')) {
            $this->info('Prévisualisation uniquement. Relancez avec --commit après validation.');
            return self::SUCCESS;
        }

        DB::transaction(function () use ($newRows): void {
            foreach ($newRows as $row) {
                $driver = $this->resolveDriver($row['holder']);
                $model = $this->resolveModel($row['brand_model']);

                Vehicle::create([
                    'registration' => trim($row['registration']),
                    'brand_id' => $model?->brand_id,
                    'vehicle_model_id' => $model?->id,
                    'category' => Vehicle::CATEGORY_MOTO,
                    'status' => $this->status($row['situation']),
                    'assigned_driver_id' => $driver?->id,
                    'mileage' => 0,
                    'notes' => trim(implode(' | ', array_filter([
                        'Source: Situation des engins au 27/07/2026, ligne '.$row['number'],
                        $row['structure'] ? 'Structure: '.$row['structure'] : null,
                        $row['year'] ? 'Année acquisition déclarée: '.$row['year'] : null,
                        $row['situation'] ? 'Situation source: '.$row['situation'] : null,
                        $row['holder'] && ! $driver ? 'Détenteur/affectation source: '.$row['holder'] : null,
                    ]))),
                ]);
            }
        });

        $this->info($newRows->count().' nouvelles motos ajoutées; aucune fiche existante modifiée.');
        return self::SUCCESS;
    }

    /** @return \Illuminate\Support\Collection<int, array<string, string>> */
    private function readRows(string $path)
    {
        if (! is_file($path)) {
            throw new RuntimeException("Fichier introuvable : {$path}");
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException("DOCX illisible : {$path}");
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if ($xml === false) {
            throw new RuntimeException('Le DOCX ne contient pas word/document.xml.');
        }

        $dom = new DOMDocument();
        $dom->loadXML($xml);
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $rows = collect();

        foreach ($xpath->query('//w:tbl//w:tr') as $tr) {
            $cells = [];
            foreach ($xpath->query('./w:tc', $tr) as $cell) {
                $parts = [];
                foreach ($xpath->query('.//w:t', $cell) as $text) {
                    $parts[] = $text->textContent;
                }
                // Les espaces utiles sont déjà portés par les runs Word. En ajouter ici
                // transforme parfois « 32 » en « 3 2 » et ferait perdre une ligne.
                $cells[] = trim(implode('', $parts));
            }
            if (count($cells) === 8 && preg_match('/^\d{1,2}$/', $cells[0])) {
                $rows->push([
                    'number' => $cells[0], 'brand_model' => $cells[2], 'registration' => $cells[3],
                    'structure' => $cells[4], 'holder' => $cells[5], 'year' => $cells[6], 'situation' => $cells[7],
                ]);
            }
        }

        return $rows;
    }

    private function identity(?string $value): string
    {
        return preg_replace('/[^A-Z0-9]/', '', Str::upper(Str::ascii((string) $value))) ?? '';
    }

    private function resolveDriver(string $holder): ?Driver
    {
        $holder = trim(preg_replace('/\s+/', ' ', preg_replace('#/\d{6,}$#', '', $holder)) ?? '');
        if ($holder === '' || $holder === '-' || preg_match('/SERVICE|COMMISSARIAT|MAGASIN|SURVEILLANCE|DEPARTEMENT/i', $holder)) {
            return null;
        }
        $identity = $this->identity($holder);
        $existing = Driver::query()->get()->first(fn (Driver $driver) => $this->identity($driver->full_name) === $identity);
        if ($existing) {
            return $existing;
        }

        return Driver::create([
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
        $brand = Brand::firstOrCreate(['name' => $brandName], ['code' => substr($this->identity($brandName), 0, 10)]);

        return VehicleModel::firstOrCreate(
            ['brand_id' => $brand->id, 'name' => $label],
            ['code' => substr($this->identity($label), 0, 20) ?: 'MOTO']
        );
    }

    private function status(string $situation): string
    {
        return preg_match('/HS|garage|panne/i', $situation)
            ? Vehicle::STATUS_REPAIR
            : (preg_match('/non visible|non restitu/i', $situation) ? Vehicle::STATUS_OUT_OF_SERVICE : Vehicle::STATUS_IN_USE);
    }
}
