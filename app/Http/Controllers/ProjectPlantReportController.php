<?php

namespace App\Http\Controllers;

use App\Models\Plant;
use App\Models\Project;
use App\Models\ProjectPlant;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectPlantReportController extends Controller
{
    public function a(Request $request): View
    {
        return $this->rankFrequencyReport($request, 'A', 4, 'data.a');
    }

    public function d(Request $request): View
    {
        return $this->rankFrequencyReport($request, 'D', 1, 'data.d');
    }

    public function stat(Request $request): View
    {
        $year = (string) $request->input('year', date('Y'));
        [$plants, $projects, $results] = $this->reportData($year);

        $data = [];
        $index = 1;
        $summary = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'total' => 0];
        $monthSummary = array_fill(0, 12, ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0]);
        $activeMonths = array_fill(0, 12, false);

        foreach ($results->groupBy('plant_id') as $plantId => $plantRecords) {
            $plantRows = [];
            foreach ($plantRecords->groupBy('project_id') as $projectId => $projectRecords) {
                [$ratings, $scores] = $this->monthlyScores($projectRecords);
                $validScores = array_values(array_filter($scores, fn ($score) => $score !== null));

                if ($validScores === []) {
                    continue;
                }

                $ratingStat = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0];
                foreach ($ratings as $monthIndex => $rank) {
                    if (!array_key_exists($rank, $ratingStat)) {
                        continue;
                    }

                    $ratingStat[$rank]++;
                    $monthSummary[$monthIndex][$rank]++;
                    $activeMonths[$monthIndex] = true;
                }

                $avgScore = round(array_sum($validScores) / count($validScores), 2);
                $avgRank = ProjectPlant::rankFromScore((int) round($avgScore));
                $plantRows[$projectId] = [
                    'id' => $index++,
                    'project_name' => $projects[$projectId] ?? '',
                    'ratings' => $ratings,
                    'rating_stat' => $ratingStat,
                    'scores' => $scores,
                    'avg_score' => $avgScore,
                    'avg_rank' => $avgRank,
                ];

                $summary['total']++;
                $summary[$avgRank]++;
            }

            $data[$plants[$plantId] ?? ''] = $plantRows;
        }

        $activeMonths = array_keys(array_filter($activeMonths));

        return view('data.stat', compact('data', 'year', 'summary', 'monthSummary', 'activeMonths'));
    }

    private function rankFrequencyReport(
        Request $request,
        string $targetRank,
        int $minimumCount,
        string $view
    ): View {
        $year = (string) $request->input('year', date('Y'));
        [$plants, $projects, $results] = $this->reportData($year);
        $data = [];
        $index = 1;

        foreach ($results->groupBy('plant_id') as $plantId => $plantRecords) {
            foreach ($plantRecords->groupBy('project_id') as $projectId => $projectRecords) {
                [$ratings, $scores] = $this->monthlyScores($projectRecords);
                $rankCount = array_count_values($ratings)[$targetRank] ?? 0;

                if ($rankCount < $minimumCount) {
                    continue;
                }

                $data[$index] = [
                    'id' => $index++,
                    'plant_name' => $plants[$plantId] ?? '',
                    'project_name' => $projects[$projectId] ?? '',
                    'ratings' => $ratings,
                    'rating_stats' => $rankCount,
                    'scores' => $scores,
                    'remark' => '',
                ];
            }
        }

        return view($view, compact('data', 'year'));
    }

    private function reportData(string $year): array
    {
        return [
            Plant::pluck('name', 'id')->all(),
            Project::pluck('name', 'id')->all(),
            ProjectPlant::query()
                ->where('year_month', 'like', $year . '%')
                ->orderBy('plant_id')
                ->orderBy('project_id')
                ->orderBy('year_month')
                ->get(),
        ];
    }

    private function monthlyScores($records): array
    {
        $ratings = array_fill(0, 12, '');
        $scores = array_fill(0, 12, null);

        foreach ($records as $record) {
            if ($record->score === null) {
                continue;
            }

            $monthIndex = (int) substr($record->year_month, 5, 2) - 1;
            $ratings[$monthIndex] = $record->rank;
            $scores[$monthIndex] = $record->score;
        }

        return [$ratings, $scores];
    }
}
