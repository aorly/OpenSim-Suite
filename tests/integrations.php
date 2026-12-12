<?php
// Each case gets a fresh Laravel container and an empty SQLite database.
$stock = $argv[1] ?? throw new RuntimeException('Pass stock phpVMS root');
$modules = array_column(json_decode(file_get_contents(__DIR__.'/../suite.json'), true)['modules'], 'module');
$cases = array_map(fn($name)=>[$name], $modules);
foreach ([
    ['Loadsheet','Hangar'], ['Loadsheet','Standplan'], ['Charter','Hangar'],
    ['Deadhead','Operations'], ['Reposition','Operations'], ['Roster','Operations'],
    ['Challenges','Operations'], ['Logbook','Operations'],
] as [$feature,$partner]) {
    $cases[] = ['OpenSim'.$feature, 'OpenSim'.$partner];
}
foreach ($cases as $case) {
    $command = [PHP_BINARY];
    if (php_ini_loaded_file()) array_push($command, '-c', php_ini_loaded_file());
    $process = proc_open(array_merge($command, [__DIR__.'/features.php',$stock], $case),
        [0=>STDIN,1=>STDOUT,2=>STDERR],$pipes);
    if (!$process || proc_close($process)!==0) throw new RuntimeException('Failed '.implode(' + ', $case));
}
echo 'PASS '.count($cases)." isolated configurations.\n";
