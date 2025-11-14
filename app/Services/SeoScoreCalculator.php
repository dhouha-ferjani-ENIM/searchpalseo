<?php

namespace App\Services;

use App\Models\Website;
use App\Models\SeoIssue;

class SeoScoreCalculator
{
    public function calculateScore(Website $website): array
    {
        $scores = [];

        // 1. Technical SEO (40 points) - Based on issues
        $scores['technical'] = $this->calculateTechnicalScore($website);

        // 2. Content Quality (30 points) - Based on TI jobs and content
        $scores['content'] = $this->calculateContentScore($website);

        // 3. Optimization (30 points) - Based on meta tags, images, etc.
        $scores['optimization'] = $this->calculateOptimizationScore($website);

        $total = array_sum($scores);

        return [
            'total' => $total,
            'breakdown' => $scores,
            'grade' => $this->getGrade($total),
            'recommendations_count' => $website->seoRecommendations()->count(),
            'issues_count' => $website->seoIssues()->where('status', 'open')->count(),
        ];
    }

    protected function calculateTechnicalScore(Website $website): int
    {
        $issues = $website->seoIssues()->where('status', 'open')->get();

        $maxScore = 40;
        $deductions = 0;

        foreach ($issues as $issue) {
            $deductions += match($issue->severity) {
                'critical' => 8,
                'high' => 5,
                'medium' => 2,
                'low' => 1,
                default => 0,
            };
        }

        return max(0, $maxScore - $deductions);
    }

    protected function calculateContentScore(Website $website): int
    {
        $maxScore = 30;
        $score = 0;

        // Has TI job completed (+15 points)
        $hasCompletedTI = \App\Models\TIJob::where('website_id', $website->id)
            ->where('status', 'COMPLETE')
            ->exists();

        if ($hasCompletedTI) {
            $score += 15;

            // Has multiple clusters (+5 points)
            $job = \App\Models\TIJob::where('website_id', $website->id)
                ->where('status', 'COMPLETE')
                ->first();

            $clusterCount = $job ? \App\Models\TITopicCluster::where('ti_job_id', $job->id)->count() : 0;

            if ($clusterCount >= 5) {
                $score += 5;
            } elseif ($clusterCount >= 3) {
                $score += 3;
            }
        }

        // No thin content issues (+10 points)
        $thinContentIssues = $website->seoIssues()
            ->where('issue_type', 'thin_content')
            ->where('status', 'open')
            ->count();

        if ($thinContentIssues === 0) {
            $score += 10;
        } elseif ($thinContentIssues <= 3) {
            $score += 5;
        }

        return min($maxScore, $score);
    }

    protected function calculateOptimizationScore(Website $website): int
    {
        $maxScore = 30;
        $issues = $website->seoIssues()->where('status', 'open')->get();

        // Count optimization-specific issues
        $metaIssues = $issues->whereIn('issue_type', ['missing_meta_description', 'meta_description_length'])->count();
        $imageIssues = $issues->where('issue_type', 'missing_image_alt')->count();
        $titleIssues = $issues->where('issue_type', 'title_length')->count();

        $score = $maxScore;

        // Deduct for meta issues
        $score -= min(10, $metaIssues * 2);

        // Deduct for image issues
        $score -= min(10, $imageIssues * 1);

        // Deduct for title issues
        $score -= min(10, $titleIssues * 2);

        return max(0, $score);
    }

    protected function getGrade(int $score): string
    {
        return match(true) {
            $score >= 90 => 'A+',
            $score >= 85 => 'A',
            $score >= 80 => 'A-',
            $score >= 75 => 'B+',
            $score >= 70 => 'B',
            $score >= 65 => 'B-',
            $score >= 60 => 'C+',
            $score >= 55 => 'C',
            $score >= 50 => 'C-',
            $score >= 45 => 'D+',
            $score >= 40 => 'D',
            default => 'F',
        };
    }
}
