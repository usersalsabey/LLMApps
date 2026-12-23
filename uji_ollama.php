<?php

// Jalankan: php artisan tinker uji_ollama.php
use App\Http\Controllers\Asn5\ChatController;
use App\Models\User;
use App\Services\OllamaService;
use Illuminate\Http\Request;

$user = User::firstOrFail();

foreach (['Berapa limit transfer harian nasabah?', 'Berapa suku bunga KPR saat ini?'] as $i => $pertanyaan) {
    $request = Request::create('/asn5/chat', 'POST', ['message' => $pertanyaan]);
    $request->headers->set('Accept', 'application/json');
    $request->setUserResolver(fn () => $user);

    $hasil = app(ChatController::class)->store($request, app(OllamaService::class))->getContent();
    file_put_contents(base_path('bukti_respons_'.($i + 1).'.json'), $hasil);
    echo $pertanyaan.PHP_EOL.$hasil.PHP_EOL.PHP_EOL;
}
