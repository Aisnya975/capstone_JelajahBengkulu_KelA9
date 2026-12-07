<?php

namespace App\Console\Commands;

use App\Models\EkstraksiLlm;
use App\Models\Narasi;
use App\Services\OllamaKnowledgeExtractor;
use Illuminate\Console\Command;

class ReextractNarasiBatch extends Command
{
    protected $signature = 'narasi:reextract-batch {--from=1} {--to=25} {--sleep=1}';
    protected $description = 'Ekstraksi ulang narasi secara bertahap menggunakan Ollama gemma:2b';

    public function handle(OllamaKnowledgeExtractor $extractor): int
    {
        $from  = max(1, (int) $this->option('from'));
        $to    = max($from, (int) $this->option('to'));
        $sleep = max(0, (int) $this->option('sleep'));
        $limit = ($to - $from) + 1;
        $offset = $from - 1;

        $narasis = Narasi::orderBy('id')
            ->skip($offset)
            ->take($limit)
            ->get();

        if ($narasis->isEmpty()) {
            $this->warn("Tidak ada narasi pada rentang ke-{$from} sampai ke-{$to}.");
            return self::SUCCESS;
        }

        $this->info("Memproses {$narasis->count()} narasi (urutan {$from}–{$to})...");

        $berhasil = 0;
        $gagal = 0;

        foreach ($narasis as $index => $narasi) {
            $urutan = $from + $index;
            $start = microtime(true);

            try {
                $hasil = $extractor->extract($narasi);
                $durasi = round(microtime(true) - $start, 2);

                EkstraksiLlm::updateOrCreate(
                    ['narasi_id' => $narasi->id],
                    [
                        'model_llm'       => 'gemma:2b',
                        'hasil_ekstraksi' => $hasil,
                        'status_validasi' => 'menunggu',
                    ]
                );

                $berhasil++;
                $this->line("[#{$urutan} | ID {$narasi->id}] OK ({$durasi}s) — {$narasi->judul_narasi}");
            } catch (\Throwable $e) {
                $durasi = round(microtime(true) - $start, 2);
                $gagal++;
                $this->error("[#{$urutan} | ID {$narasi->id}] GAGAL ({$durasi}s): {$e->getMessage()}");
            }

            if ($sleep > 0) {
                sleep($sleep);
            }
        }

        $this->newLine();
        $this->info("Selesai batch {$from}–{$to}. Berhasil: {$berhasil}, Gagal: {$gagal}.");

        return self::SUCCESS;
    }
}