<?php

namespace App\Services\Schooling;

use App\Models\AcademicYear;
use App\Models\Level;
use App\Support\Money;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Throwable;
use ZipArchive;

/** Reads and writes the student sheet. Every cell comes out as text; StudentImport decides what it means. */
class StudentImportFile
{
    public const MAX_ROWS = 500;

    /** A small file may hide a huge content: refused before it is opened. */
    private const MAX_UNPACKED = 60 * 1024 * 1024;

    /** key => [title, required, explanation, example] */
    public const COLUMNS = [
        'matricule' => ['Matricule', false, 'Celui de l’école, s’il existe. Vide : SmartCampus en donne un.', '25-0142'],
        'last_name' => ['Nom', true, 'Nom de famille.', 'KOUASSI'],
        'first_names' => ['Prénoms', true, 'Tous les prénoms.', 'Aya Grâce'],
        'gender' => ['Sexe', false, 'F ou M.', 'F'],
        'birth_date' => ['Date de naissance', false, 'JJ/MM/AAAA, ou « vers 2004 » si la date exacte est inconnue.', '12/03/2005'],
        'birth_place' => ['Lieu de naissance', false, 'Ville ou village.', 'Bouaké'],
        'nationality' => ['Nationalité', false, 'En toutes lettres.', 'Ivoirienne'],
        'phone' => ['Téléphone', false, '10 chiffres, ou + et l’indicatif pour l’étranger.', '0700000000'],
        'email' => ['E-mail', false, 'Adresse personnelle.', 'aya@example.test'],
        'emergency_name' => ['Personne à prévenir', false, 'Nom d’un proche.', 'Kouassi Paul'],
        'emergency_phone' => ['Téléphone à prévenir', false, '10 chiffres, ou + et l’indicatif.', '0500000000'],
        'level' => ['Niveau', true, 'Tel qu’il est écrit dans la feuille « Niveaux et groupes ».', null],
        'group' => ['Groupe', false, 'Tel qu’il est écrit dans la feuille « Niveaux et groupes ».', null],
        'kind' => ['Situation', true, 'Affecté ou Non affecté.', 'Non affecté'],
        'has_scholarship' => ['Boursier', false, 'Oui ou Non. Vide : Non.', 'Non'],
        'discount' => ['Remise', false, 'Montant en F CFA retiré des frais de l’année.', '50000'],
        'discount_reason' => ['Motif de la remise', false, 'Obligatoire avec une remise.', 'Fratrie'],
        'paid' => ['Déjà versé', false, 'Total payé pour cette année avant SmartCampus, en F CFA.', '150000'],
    ];

    /** @return list<array{line:int, cells:array<string, string>}> empty rows left out */
    public function read(UploadedFile $file): array
    {
        try {
            $rows = strtolower($file->getClientOriginalExtension()) === 'csv' ? $this->csv($file->getRealPath()) : $this->excel($file->getRealPath());

            return $this->named($rows);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable) {
            $this->refuse('Ce fichier est illisible. Repartez du modèle, puis enregistrez-le au format Excel (.xlsx).');
        }
    }

    /** Three sheets: the one to fill, the levels and groups of this year, and how to fill it. */
    public function writeTemplate(AcademicYear $year, string $path): void
    {
        $levels = Level::with(['program', 'groups' => fn ($query) => $query->where('academic_year_id', $year->id)->orderBy('name')])
            ->get()->sortBy(['program.code', 'position']);
        $writer = new Writer;
        $writer->openToFile($path);

        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Étudiants');
        $sheet->setColumnWidthForRange(20, 1, count(self::COLUMNS));
        $writer->addRow($this->bold(array_column(self::COLUMNS, 0)));

        $sheet = $writer->addNewSheetAndMakeItCurrent();
        $sheet->setName('Niveaux et groupes');
        $sheet->setColumnWidthForRange(28, 1, 4);
        $writer->addRow($this->bold(['Niveau', 'Groupe', 'Frais affecté', 'Frais non affecté']));

        foreach ($levels as $level) {
            foreach ($level->groups->pluck('name')->whenEmpty(fn ($names) => $names->push('')) as $group) {
                $writer->addRow($this->text([self::levelLabel($level), $group, Money::format((int) $level->assigned_fee), Money::format((int) $level->annual_fee)]));
            }
        }

        $sheet = $writer->addNewSheetAndMakeItCurrent();
        $sheet->setName('Mode d’emploi');
        $sheet->setColumnWidth(24, 1);
        $sheet->setColumnWidth(16, 2);
        $sheet->setColumnWidth(66, 3);
        $sheet->setColumnWidth(24, 4);
        $writer->addRow($this->bold(['Colonne', 'Obligatoire', 'Quoi écrire', 'Exemple']));
        $examples = ['level' => $levels->isEmpty() ? '' : self::levelLabel($levels->first()), 'group' => (string) $levels->first()?->groups->first()?->name];

        foreach (self::COLUMNS as $key => [$title, $required, $help, $example]) {
            $writer->addRow($this->text([$title, $required ? 'Oui' : 'Non', $help, $example ?? $examples[$key]]));
        }

        $writer->close();
    }

    public static function levelLabel(Level $level): string
    {
        return "{$level->program->code} {$level->name}";
    }

    /** Same text whatever the accents, capitals, spaces and punctuation. */
    public static function plain(string $text): string
    {
        return preg_replace('/[^a-z0-9]+/', '', Str::lower(Str::ascii($text)));
    }

    /** @return iterable<int, list<string>> by line number */
    private function excel(string $path): iterable
    {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            $this->refuse('Ce fichier n’est pas un classeur Excel (.xlsx).');
        }

        $size = 0;

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $size += $zip->statIndex($index)['size'];
        }

        $zip->close();

        if ($size > self::MAX_UNPACKED) {
            $this->refuse('Ce classeur contient trop de données. Copiez les étudiants dans le modèle.');
        }

        // Empty rows are kept, so that a line number is the one shown by Excel.
        $reader = new Reader(new Options(SHOULD_PRESERVE_EMPTY_ROWS: true));
        $reader->open($path);

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $line = 0;

                foreach ($sheet->getRowIterator() as $row) {
                    yield ++$line => array_map($this->cell(...), $row->cells);
                }

                break;
            }
        } finally {
            $reader->close();
        }
    }

    private function cell(Cell $cell): string
    {
        $value = $cell instanceof Cell\FormulaCell ? $cell->getComputedValue() : $cell->getValue();

        return match (true) {
            $value instanceof DateTimeInterface => $value->format('d/m/Y'),
            is_bool($value) => $value ? 'Oui' : 'Non',
            is_float($value) && floor($value) === $value && abs($value) < 1e15 => number_format($value, 0, '', ''),
            is_scalar($value) => (string) $value,
            default => '',
        };
    }

    /** Excel writes a French CSV with semicolons and its own encoding. @return iterable<int, list<string>> */
    private function csv(string $path): iterable
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($path));

        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        $header = strtok($content, "\r\n") ?: '';
        $separator = collect([';', ',', "\t"])->sortByDesc(fn ($mark) => substr_count($header, $mark))->first();
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);
        $line = 0;

        while (($row = fgetcsv($stream, null, $separator, '"', '')) !== false) {
            yield ++$line => array_map(strval(...), $row);
        }

        fclose($stream);
    }

    /** @param  iterable<int, list<string>>  $rows */
    private function named(iterable $rows): array
    {
        $keys = null;
        $found = [];

        foreach ($rows as $line => $row) {
            $row = array_map(fn (string $text) => trim(preg_replace('/[\s\x{00A0}\x{202F}]+/u', ' ', mb_scrub($text))), $row);

            if (implode('', $row) === '') {
                continue;
            }

            if ($keys === null) {
                $keys = $this->header($row);

                continue;
            }

            if (count($found) === self::MAX_ROWS) {
                $this->refuse('Ce fichier dépasse '.self::MAX_ROWS.' étudiants. Partagez-le en plusieurs fichiers.');
            }

            $cells = array_map(fn (int $position) => $row[$position] ?? '', $keys);

            if (implode('', $cells) !== '') {
                $found[] = ['line' => $line, 'cells' => $cells];
            }
        }

        if ($found === []) {
            $this->refuse('Aucun étudiant dans la première feuille du fichier.');
        }

        return $found;
    }

    /** @return array<string, int> position of each known column */
    private function header(array $row): array
    {
        $titles = array_map(fn ($column) => self::plain($column[0]), self::COLUMNS);
        $keys = [];

        foreach ($row as $position => $title) {
            if ($title === '') {
                continue;
            }

            $key = array_search(self::plain($title), $titles, true);

            // An ignored column would be lost without anybody knowing.
            if ($key === false) {
                $this->refuse('La colonne « '.Str::limit($title, 40).' » n’est pas dans le modèle. Renommez-la ou supprimez-la.');
            }

            if (isset($keys[$key])) {
                $this->refuse('La colonne « '.self::COLUMNS[$key][0].' » est présente deux fois.');
            }

            $keys[$key] = $position;
        }

        $missing = array_filter(self::COLUMNS, fn ($column, $key) => $column[1] && ! isset($keys[$key]), ARRAY_FILTER_USE_BOTH);

        if ($missing !== []) {
            $this->refuse('Il manque : '.implode(', ', array_column($missing, 0)).'. La première ligne doit porter les titres du modèle.');
        }

        return $keys;
    }

    private function bold(array $values): Row
    {
        $style = (new Style)->withFontBold(true);

        return new Row(array_map(fn ($value) => Cell::fromValue($value, $style), $values));
    }

    /** Always text: a name starting with "=" must not become a formula. */
    private function text(array $values): Row
    {
        return new Row(array_map(fn (string $value) => $value === '' ? Cell::fromValue('') : new Cell\StringCell($value), $values));
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
