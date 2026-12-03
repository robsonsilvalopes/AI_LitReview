<?php

namespace App\Services;

use App\Models\ExclusionCriteria;
use App\Models\InclusionCriteria;
use App\Models\Project;
use App\Models\ResearchQuestion;
use App\Models\SearchString;
use Illuminate\Support\Facades\DB;

/**
 * Imports the sections of a project export file (see ProjectController::export) into a project.
 * Protocol and framework replace the project's values; list sections are added to the existing
 * items, skipping those already in the project with the same text.
 */
class ProjectImporter
{
    public const FORMAT = 'ai-litreview-project';

    public function __construct(private QuestionFramework $framework)
    {
    }

    /**
     * @param  array<string, mixed>  $data  decoded export file
     * @param  string[]  $sections  sections to import
     * @return array<string, array{imported: int, skipped: int}|string>  per section: counts, or "updated"
     */
    public function import(Project $project, array $data, array $sections, int $userId): array
    {
        $summary = [];

        DB::transaction(function () use ($project, $data, $sections, $userId, &$summary) {
            foreach ($sections as $section) {
                $payload = $data[$section] ?? null;
                if (!is_array($payload)) {
                    continue;
                }
                $summary[$section] = match ($section) {
                    'protocol' => $this->protocol($project, $payload),
                    'question_framework' => $this->questionFramework($project, $payload),
                    'search_strings' => $this->searchStrings($project, $payload),
                    'research_questions' => $this->numbered($project, $payload, ResearchQuestion::class,
                        'researchQuestions', 'research_question', ['answer']),
                    'inclusion_criteria' => $this->numbered($project, $payload, InclusionCriteria::class,
                        'inclusionCriterias', 'inclusion_criteria'),
                    'exclusion_criteria' => $this->numbered($project, $payload, ExclusionCriteria::class,
                        'exclusionCriterias', 'exclusion_criteria'),
                    'prompt_templates' => $this->templates($project, $payload, $userId),
                    default => null,
                };
            }
        });

        return array_filter($summary, fn ($value) => $value !== null);
    }

    private function protocol(Project $project, array $payload): string
    {
        $fields = [
            'description' => ['description', null],
            'objective' => ['objetivo', null],
            'research_time_interval' => ['research_time_interval', 255],
            'area' => ['area', 255],
            'type_of_publication' => ['type_of_publication', 255],
        ];
        foreach ($fields as $key => [$column, $max]) {
            if (array_key_exists($key, $payload)) {
                $value = $this->text($payload[$key]);
                $project->{$column} = $value === '' ? null : ($max ? mb_substr($value, 0, $max) : $value);
            }
        }
        $project->save();

        return 'updated';
    }

    private function questionFramework(Project $project, array $payload): string
    {
        $framework = $payload['framework'] ?? null;
        if (!is_string($framework) || !array_key_exists($framework, QuestionFramework::FRAMEWORKS)) {
            $framework = null;
        }
        $project->question_framework = $framework;
        $project->question_framework_elements = $framework
            ? $this->framework->sanitize($framework, is_array($payload['elements'] ?? null) ? $payload['elements'] : [])
            : null;

        $from = $this->date($payload['search_date_from'] ?? null);
        $to = $this->date($payload['search_date_to'] ?? null);
        if ($from && $to && $to < $from) {
            $to = null;
        }
        $project->search_date_from = $from;
        $project->search_date_to = $to;
        $project->search_date_limit = !empty($payload['search_date_limit']) && $from && $to;
        $project->save();

        return 'updated';
    }

    private function searchStrings(Project $project, array $items): array
    {
        $existing = $project->searchStrings()->get(['database', 'string'])
            ->map(fn ($s) => $this->key($s->database, $s->string))->all();
        $imported = $skipped = 0;

        foreach ($items as $item) {
            $item = is_array($item) ? $item : [];
            $database = mb_substr($this->text($item['database'] ?? ''), 0, 250);
            $string = $this->text($item['string'] ?? '');
            if ($database === '' || $string === '' || in_array($this->key($database, $string), $existing, true)) {
                $skipped++;
                continue;
            }
            $api = $item['api_source'] ?? null;
            $project->searchStrings()->create([
                'database' => $database,
                'api_source' => is_string($api) && array_key_exists($api, SearchString::API_SOURCES) ? $api : null,
                'string' => $string,
            ]);
            $existing[] = $this->key($database, $string);
            $imported++;
        }

        return compact('imported', 'skipped');
    }

    /**
     * Research questions and criteria: the text column plus a custom id (RQ1, IC1, EC1...). The
     * imported id is kept when the project does not use it yet; otherwise the next one is given.
     */
    private function numbered(Project $project, array $items, string $model, string $relation, string $column, array $extra = []): array
    {
        $rows = $project->{$relation}()->get(['custom_id', $column]);
        $texts = $rows->map(fn ($r) => $this->key($r->{$column}))->all();
        $ids = $rows->pluck('custom_id')->filter()->map(fn ($id) => mb_strtolower($id))->all();
        $imported = $skipped = 0;

        foreach ($items as $item) {
            $item = is_array($item) ? $item : [];
            $text = $this->text($item[$column] ?? '');
            if ($text === '' || in_array($this->key($text), $texts, true)) {
                $skipped++;
                continue;
            }
            $customId = mb_substr($this->text($item['custom_id'] ?? ''), 0, 30);
            if ($customId === '' || in_array(mb_strtolower($customId), $ids, true)) {
                $customId = $model::generateNextCustomId($project->id);
            }
            $values = ['custom_id' => $customId, $column => $text];
            foreach ($extra as $field) {
                $value = $this->text($item[$field] ?? '');
                $values[$field] = $value === '' ? null : $value;
            }
            $project->{$relation}()->create($values);
            $texts[] = $this->key($text);
            $ids[] = mb_strtolower($customId);
            $imported++;
        }

        return compact('imported', 'skipped');
    }

    private function templates(Project $project, array $items, int $userId): array
    {
        $existing = $project->templates()->get(['name', 'type', 'template'])
            ->map(fn ($t) => $this->key($t->type, $t->name, $t->template))->all();
        $imported = $skipped = 0;

        foreach ($items as $item) {
            $item = is_array($item) ? $item : [];
            $name = mb_substr($this->text($item['name'] ?? ''), 0, 255);
            $template = $this->text($item['template'] ?? '');
            $type = $item['type'] ?? null;
            $key = $this->key($type, $name, $template);
            if ($name === '' || $template === '' || !in_array($type, ['initial', 'final', 'extraction'], true)
                || in_array($key, $existing, true)) {
                $skipped++;
                continue;
            }
            $project->templates()->create(['user_id' => $userId, 'name' => $name, 'type' => $type, 'template' => $template]);
            $existing[] = $key;
            $imported++;
        }

        return compact('imported', 'skipped');
    }

    private function text($value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function date($value): ?string
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        [$y, $m, $d] = array_map('intval', explode('-', $value));

        return checkdate($m, $d, $y) ? $value : null;
    }

    /** Comparison key: the values trimmed, whitespace collapsed and lowercased. */
    private function key(...$values): string
    {
        return implode("\u{1F}", array_map(
            fn ($v) => mb_strtolower(preg_replace('/\s+/', ' ', trim((string) $v))),
            $values
        ));
    }
}
