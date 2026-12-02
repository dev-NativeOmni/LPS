<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\Institution;

class ClassroomResolver
{
    public int $autoCreated = 0;

    /** @var array<string, Classroom> */
    protected array $byExactLower = [];

    /** @var array<string, Classroom> */
    protected array $byNormalizedKey = [];

    public function __construct(public bool $autoCreate = false)
    {
        foreach (Classroom::all() as $classroom) {
            $this->register($classroom);
        }
    }

    /**
     * Normalize a classroom name so "Kelas 1A", "kelas 1A", and "1A" map identically.
     */
    public static function normalizeKey(string $raw): string
    {
        $collapsed = self::collapseSpaces($raw);
        if ($collapsed === '') {
            return '';
        }

        $stripped = preg_replace(self::prefixPattern(), '', $collapsed);
        $normalized = strtolower(trim((string) $stripped));

        return $normalized !== '' ? $normalized : strtolower($collapsed);
    }

    /**
     * Clean a classroom name for storage by removing redundant prefixes like
     * "Kelas " or "Halaqah " when non-empty text follows it, since Classroom::displayName()
     * already adds the institution's class term automatically.
     */
    public static function cleanStorageName(string $raw): string
    {
        $collapsed = self::collapseSpaces($raw);
        if ($collapsed === '') {
            return '';
        }

        $stripped = trim((string) preg_replace(self::prefixPattern(), '', $collapsed));

        return $stripped !== '' ? $stripped : $collapsed;
    }

    public function resolve(string $rawName): ?Classroom
    {
        $collapsed = self::collapseSpaces($rawName);
        if ($collapsed === '') {
            return null;
        }

        $existing = $this->findExisting($collapsed);
        if ($existing !== null) {
            return $existing;
        }

        if (! $this->autoCreate) {
            return null;
        }

        $classroom = Classroom::create([
            'name' => self::cleanStorageName($collapsed),
        ]);
        $this->register($classroom);
        $this->autoCreated++;

        return $classroom;
    }

    /**
     * @return array{classroom: Classroom, created: bool}
     */
    public function upsert(string $rawName, ?int $targetJuz = null, ?string $targetDescription = null): array
    {
        $collapsed = self::collapseSpaces($rawName);
        $existing = $this->findExisting($collapsed);
        $cleanDescription = filled($targetDescription) ? trim((string) $targetDescription) : null;

        if ($existing !== null) {
            $updates = [];
            if ($targetJuz !== null && $existing->target_juz !== $targetJuz) {
                $updates['target_juz'] = $targetJuz;
            }
            if ($cleanDescription !== null && $existing->target_description !== $cleanDescription) {
                $updates['target_description'] = $cleanDescription;
            }
            if ($updates !== []) {
                $existing->update($updates);
            }

            return [
                'classroom' => $existing,
                'created' => false,
            ];
        }

        $classroom = Classroom::create([
            'name' => self::cleanStorageName($collapsed),
            'target_juz' => $targetJuz,
            'target_description' => $cleanDescription,
        ]);
        $this->register($classroom);

        return [
            'classroom' => $classroom,
            'created' => true,
        ];
    }

    protected function findExisting(string $collapsed): ?Classroom
    {
        $exactKey = strtolower($collapsed);
        if (isset($this->byExactLower[$exactKey])) {
            return $this->byExactLower[$exactKey];
        }

        $normalizedKey = self::normalizeKey($collapsed);

        return $this->byNormalizedKey[$normalizedKey] ?? null;
    }

    protected function register(Classroom $classroom): void
    {
        $collapsed = self::collapseSpaces((string) $classroom->name);
        $this->byExactLower[strtolower($collapsed)] = $classroom;

        $normalized = self::normalizeKey($collapsed);
        if ($normalized !== '') {
            $this->byNormalizedKey[$normalized] ??= $classroom;
        }
    }

    protected static function collapseSpaces(string $value): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $value));
    }

    protected static function prefixPattern(): string
    {
        $term = Institution::term('class');

        return '/^(?:kelas|halaqah|rombel|'.preg_quote($term, '/').')[\s:\-]+/i';
    }
}
