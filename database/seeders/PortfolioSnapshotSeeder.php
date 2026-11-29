<?php

namespace Database\Seeders;

use App\Models\PortfolioSnapshot;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class PortfolioSnapshotSeeder extends Seeder
{
    /**
     * Seed portfolio snapshots untuk testing chart wallet.
     * 
     * Membuat data historis dengan variasi naik-turun yang realistis
     * sehingga candlestick chart terlihat menarik.
     */
    public function run(): void
    {
        $users = User::where('role', 'user')->get();

        if ($users->isEmpty()) {
            $this->command->warn('No users found. Skipping portfolio snapshot seeding.');
            return;
        }

        foreach ($users as $user) {
            $this->seedSnapshotsForUser($user);
        }

        $this->command->info('Portfolio snapshots seeded successfully!');
    }

    private function seedSnapshotsForUser(User $user): void
    {
        // Clear existing snapshots untuk user ini (optional)
        // PortfolioSnapshot::where('user_id', $user->id)->delete();

        $baseValue = 100.0; // Starting portfolio value: $100
        $currentValue = $baseValue;
        $now = Carbon::now();

        // Generate data untuk 7 hari terakhir dengan variasi realistis
        $totalMinutes = 7 * 24 * 60; // 7 hari
        $snapshotInterval = 10; // Snapshot setiap 10 menit

        $snapshots = [];
        
        for ($i = $totalMinutes; $i >= 0; $i -= $snapshotInterval) {
            $recordedAt = $now->copy()->subMinutes($i);
            
            // Simulasi pergerakan market dengan random walk + trend
            // - 70% kemungkinan naik/turun kecil (0.1% - 0.5%)
            // - 20% kemungkinan naik/turun sedang (0.5% - 2%)
            // - 10% kemungkinan spike besar (2% - 5%)
            
            $rand = mt_rand(0, 100);
            
            if ($rand < 70) {
                // Small movement
                $change = (mt_rand(-50, 50) / 10000); // -0.5% to +0.5%
            } elseif ($rand < 90) {
                // Medium movement
                $change = (mt_rand(-200, 200) / 10000); // -2% to +2%
            } else {
                // Large spike
                $change = (mt_rand(-500, 500) / 10000); // -5% to +5%
            }
            
            $currentValue = $currentValue * (1 + $change);
            
            // Tambahkan sedikit trend naik jangka panjang (0.01% per snapshot)
            $currentValue = $currentValue * 1.0001;
            
            // Pastikan tidak negatif
            $currentValue = max(1.0, $currentValue);
            
            $snapshots[] = [
                'user_id' => $user->id,
                'total_value' => number_format($currentValue, 8, '.', ''),
                'recorded_at' => $recordedAt,
            ];
        }

        // Batch insert untuk performa
        // Laravel memiliki limit 1000 per batch, jadi kita chunk
        foreach (array_chunk($snapshots, 500) as $chunk) {
            PortfolioSnapshot::insert($chunk);
        }

        $this->command->info("  - Seeded {$user->name}: " . count($snapshots) . " snapshots (\${$baseValue} → \$" . number_format($currentValue, 2) . ")");
    }
}
