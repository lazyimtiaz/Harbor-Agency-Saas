<?php

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('concurrent client creates cannot exceed the plan limit', function () {
    $owner = User::factory()->create();
    $team = $owner->currentTeam;
    $team->update(['plan' => 'starter']);

    foreach (range(1, 4) as $index) {
        Client::query()->withoutGlobalScopes()->create([
            'team_id' => $team->id,
            'name' => 'Existing '.$index,
            'status' => 'active',
        ]);
    }

    while (DB::transactionLevel() > 0) {
        DB::commit();
    }

    $script = sys_get_temp_dir().DIRECTORY_SEPARATOR.'harbor-client-'.$team->id.'.php';
    file_put_contents($script, <<<'PHP'
<?php
require $argv[1].'/vendor/autoload.php';
$app = require $argv[1].'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$team = App\Models\Team::query()->find($argv[2]);
try {
    Illuminate\Support\Facades\DB::transaction(function () use ($team, $argv) {
        app(App\Services\PlanLimiter::class)->assertCanAddClient($team);
        usleep(200000);
        App\Models\Client::query()->withoutGlobalScopes()->create([
            'team_id' => $team->id,
            'name' => $argv[3],
            'status' => 'active',
        ]);
    });
    fwrite(STDOUT, "ok\n");
} catch (Throwable $e) {
    fwrite(STDOUT, "rejected\n");
}
PHP);

    $base = base_path();
    $descriptors = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $first = proc_open([PHP_BINARY, $script, $base, (string) $team->id, 'Race A'], $descriptors, $pipesA);
    $second = proc_open([PHP_BINARY, $script, $base, (string) $team->id, 'Race B'], $descriptors, $pipesB);

    $outA = stream_get_contents($pipesA[1]);
    $outB = stream_get_contents($pipesB[1]);
    proc_close($first);
    proc_close($second);
    @unlink($script);

    $results = [trim($outA), trim($outB)];
    sort($results);

    expect($results)->toBe(['ok', 'rejected']);
    expect(Client::query()->withoutGlobalScopes()->where('team_id', $team->id)->count())->toBe(5);
});
