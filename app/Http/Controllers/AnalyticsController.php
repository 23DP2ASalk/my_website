<?php

namespace App\Http\Controllers;

use App\Models\Statistic;
use App\Models\Team;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    /**
     * Display analytics dashboard
     */
    public function index()
    {
        $statistics = Statistic::visibleTo(auth()->user());

        // Overall statistics
        $totalGames = (clone $statistics)->count();
        
        // Games per sport
        $gamesBySport = (clone $statistics)
            ->select('sport_type', DB::raw('count(*) as count'))
            ->groupBy('sport_type')
            ->get();

        // Average stats by sport
        $averageStats = $this->getAverageStatsBySport($statistics);

        // Performance trends (last 10 games)
        $recentTrends = $this->getRecentTrends($statistics);

        // Best performances
        $bestPerformances = $this->getBestPerformances($statistics);

        return view('analytics.index', [
            'totalGames' => $totalGames,
            'gamesBySport' => $gamesBySport,
            'averageStats' => $averageStats,
            'recentTrends' => $recentTrends,
            'bestPerformances' => $bestPerformances
        ]);
    }

    /**
     * Get average statistics by sport
     */
    private function getAverageStatsBySport(Builder $statistics)
    {
        $sports = Team::SPORT_TYPES;
        $averages = [];

        foreach ($sports as $sport) {
            $stats = (clone $statistics)
                ->where('sport_type', $sport)
                ->get();

            if ($stats->count() > 0) {
                $averages[$sport] = $this->calculateAverages($stats, $sport);
            }
        }

        return $averages;
    }

    /**
     * Calculate averages for a sport
     */
    private function calculateAverages($stats, $sport)
    {
        $count = $stats->count();
        
        if ($sport === 'Basketball') {
            return [
                'points' => round($stats->avg('points'), 1),
                'assists' => round($stats->avg('assists'), 1),
                'rebounds' => round($stats->avg('rebounds'), 1),
                'steals' => round($stats->avg('steals'), 1),
                'blocks' => round($stats->avg('blocks'), 1),
                'games' => $count
            ];
        } elseif ($sport === 'Football') {
            return [
                'goals' => round($stats->avg('goals'), 1),
                'assists' => round($stats->avg('assists_football'), 1),
                'shots' => round($stats->avg('shots'), 1),
                'passes' => round($stats->avg('passes'), 1),
                'tackles' => round($stats->avg('tackles'), 1),
                'games' => $count
            ];
        } elseif ($sport === 'Volleyball') {
            return [
                'spikes' => round($stats->avg('spikes'), 1),
                'blocks' => round($stats->avg('blocks_volleyball'), 1),
                'serves' => round($stats->avg('serves'), 1),
                'digs' => round($stats->avg('digs'), 1),
                'aces' => round($stats->avg('aces'), 1),
                'games' => $count
            ];
        } else {
            return [
                'minutes_played' => round($stats->avg('minutes_played'), 1),
                'games' => $count,
            ];
        }
    }

    /**
     * Get recent performance trends
     */
    private function getRecentTrends(Builder $statistics)
    {
        return (clone $statistics)
            ->orderBy('game_date', 'desc')
            ->take(10)
            ->get()
            ->reverse()
            ->values();
    }

    /**
     * Get best performances
     */
    private function getBestPerformances(Builder $statistics)
    {
        return [
            'basketball' => (clone $statistics)
                ->where('sport_type', 'Basketball')
                ->orderBy('points', 'desc')
                ->first(),
            'football' => (clone $statistics)
                ->where('sport_type', 'Football')
                ->orderBy('goals', 'desc')
                ->first(),
            'volleyball' => (clone $statistics)
                ->where('sport_type', 'Volleyball')
                ->orderBy('spikes', 'desc')
                ->first(),
        ];
    }
}
