<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\VisiMisi;

echo "=== CEK rootVisi() ===\n\n";

$sasarans = VisiMisi::where('level', 'SASARAN')->limit(5)->get();

if ($sasarans->isEmpty()) {
    echo "Tidak ada Sasaran di DB.\n";
    exit;
}

foreach ($sasarans as $s) {
    $r = $s->rootVisi();
    echo "Sasaran #{$s->id}: {$s->nama}\n";
    if ($r) {
        echo "  -> Root: {$r->nama}\n";
        echo "  -> Periode: {$r->tahun_mulai}-{$r->tahun_akhir}\n";
    } else {
        echo "  -> rootVisi() = NULL (parent_id korup)\n";
    }
    echo "\n";
}

echo "=== SELESAI ===\n";
