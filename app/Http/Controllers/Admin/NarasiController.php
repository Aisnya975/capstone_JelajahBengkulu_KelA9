<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Narasi;
use App\Models\Pengetahuan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class NarasiController extends Controller
{
    public function index(Request $request)
    {
        $search =$request->input('search');

        $totalNarasi = Narasi::count();
        $menunggu = Narasi::where('status_verifikasi', 'menunggu')->count();$terverifikasi = Narasi::where('status_verifikasi', 'terverifikasi')->count();

        // Tampilkan semua narasi (termasuk yang baru diinput & belum diekstraksi)
        $narasis = Narasi::when($search, function ($query,$search) {
            return $query->where(function ($sub) use ($search) {
                $sub->where('judul_narasi', 'like', "\%{$search}%")
                    ->orWhere('lokasi_penelitian', 'like', "%{$search}%");
            });
        })
            ->latest()
            ->paginate(10)
            ->appends(['search' => $search]);

        return view('admin.narasi.index', compact(
            'totalNarasi',
            'menunggu',
            'terverifikasi',
            'narasis',
            'search'
        ));
    }

    public function create()
    {
        return view('admin.narasi.create');
    }

    public function store(Request $request)
    {
        $validated =$request->validate([
            'judul_narasi' => ['required', 'string', 'max:255'],
            'isi_narasi' => ['required', 'string', 'min:20'],
            'jenis_sumber' => ['required', 'string', 'max:255'],
            'nama_sumber' => ['nullable', 'string', 'max:255'],
            'jenis_informan' => ['nullable', 'string', 'max:255'],
            'lokasi_penelitian' => ['nullable', 'string', 'max:255'],
            'tanggal_pengumpulan' => ['nullable', 'date'],
            'metode_pengumpulan' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['status_verifikasi'] = 'menunggu';

        Narasi::create($validated);

        return redirect()
            ->route('admin.narasi.index')
            ->with('success', 'Narasi budaya berhasil disimpan. Anda dapat melihat, mengedit, atau mengekstraksinya.');
    }

    public function edit(Narasi $narasi)
    {
        $pengetahuan = Pengetahuan::where('narasi_id',$narasi->id)->first();

        return view('admin.narasi.edit', compact('narasi', 'pengetahuan'));
    }

    public function update(Request $request, Narasi$narasi)
    {
        // Jika form berasal dari edit narasi mentah (mengirimkan judul_narasi / isi_narasi)
        if ($request->filled('judul_narasi') && $request->filled('isi_narasi') && !$request->filled('name')) {
            $validatedNarasi =$request->validate([
                'judul_narasi' => ['required', 'string', 'max:255'],
                'isi_narasi' => ['required', 'string', 'min:20'],
                'jenis_sumber' => ['nullable', 'string', 'max:255'],
                'nama_sumber' => ['nullable', 'string', 'max:255'],
                'jenis_informan' => ['nullable', 'string', 'max:255'],
                'lokasi_penelitian' => ['nullable', 'string', 'max:255'],
                'tanggal_pengumpulan' => ['nullable', 'date'],
                'metode_pengumpulan' => ['nullable', 'string', 'max:255'],
            ]);

            $narasi->update(array_merge($validatedNarasi, [
                'status_verifikasi' => 'menunggu',
            ]));

            return redirect()
                ->route('admin.narasi.index')
                ->with('success', 'Data narasi berhasil diperbarui dan siap diekstraksi.');
        }

        // Jika form berasal dari revisi hasil ekstraksi / publikasi pengetahuan
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'practice' => ['nullable', 'string'],
            'cultural_term' => ['nullable', 'string'],
            'community' => ['nullable', 'string'],
            'people' => ['nullable', 'string'],
            'location' => ['nullable', 'string'],
            'time' => ['nullable', 'string'],
            'meaning' => ['nullable', 'string'],
            'judul_narasi' => ['nullable', 'string', 'max:255'],
            'isi_narasi' => ['nullable', 'string'],
        ]);

        $narasi->update([
            'judul_narasi' => $request->input('judul_narasi',$request->name),
            'isi_narasi' => $request->input('isi_narasi',$narasi->isi_narasi),
            'lokasi_penelitian' => $request->location ?? $narasi->lokasi_penelitian,
            'status_verifikasi' => 'terverifikasi',
        ]);

        Pengetahuan::updateOrCreate(
            ['narasi_id' => $narasi->id],
            [
                'name' => $request->name,
                'category' => $request->category,
                'description' => $request->description,
                'practice' => $request->practice ?: 'Tidak ada praktik khusus',
                'cultural_term' => $request->cultural_term ?: '-',
                'community' => $request->community ?: 'Masyarakat Lokal Bengkulu',
                'people' => $request->people ?: ($narasi->nama_sumber ?: 'Narasumber lokal'),
                'location' => $request->location ?: ($narasi->lokasi_penelitian ?: 'Bengkulu'),
                'time' => $request->time ?: 'Turun-temurun',
                'meaning' => $request->meaning ?: 'Pelestarian nilai budaya lokal.',
            ]
        );

        return redirect()
            ->route('admin.narasi.index')
            ->with('success', 'Narasi dan hasil ekstraksi berhasil direvisi serta dipublikasikan.');
    }

    public function destroy(Narasi $narasi)
    {
        Pengetahuan::where('narasi_id', $narasi->id)->delete();$narasi->delete();

        return redirect()
            ->route('admin.narasi.index')
            ->with('success', 'Narasi berhasil dihapus.');
    }

    public function ekstrakMassal()
    {
        $narasis = Narasi::all();$berhasil = 0;
        $gagal = 0;

        foreach ($narasis as $narasi) {$dataJson = $this->ekstrakViaOllama($narasi);

            if (is_array($dataJson) && !empty($dataJson)) {
                $this->simpanKePengetahuan($narasi, $dataJson);$berhasil++;
            } else {
                $gagal++;
            }
        }

        return redirect()
            ->route('admin.narasi.index')
            ->with('success', "Ekstraksi massal selesai: {$berhasil} berhasil, {$gagal} gagal.");
    }

    public function terimaSemua()
    {
        $narasis = Narasi::all();$berhasil = 0;

        foreach ($narasis as $narasi) {$dataJson = $this->ekstrakViaOllama($narasi);

            if (is_array($dataJson) && !empty($dataJson)) {$this->simpanKePengetahuan($narasi,$dataJson);
            } else {
                // Fallback jika Ollama tidak merespons agar data dasar tetap masuk ke pengetahuans
                Pengetahuan::updateOrCreate(
                    ['narasi_id' => $narasi->id],
                    [
                        'name' => $narasi->judul_narasi,
                        'category' => 'Tradisi Lisan',
                        'description' => $narasi->isi_narasi,
                        'practice' => 'Tidak ada praktik khusus',
                        'cultural_term' => '-',
                        'community' => 'Masyarakat Lokal Bengkulu',
                        'people' => $narasi->nama_sumber ?: 'Narasumber lokal',
                        'location' => $narasi->lokasi_penelitian ?: 'Bengkulu',
                        'time' => 'Turun-temurun',
                        'meaning' => 'Pelestarian nilai budaya lokal.',
                    ]
                );
            }

            $narasi->update(['status_verifikasi' => 'terverifikasi']);$berhasil++;
        }

        return redirect()
            ->route('admin.narasi.index')
            ->with('success', "Berhasil menerima dan memproses {$berhasil} data narasi secara massal!");
    }

    private function ekstrakViaOllama(Narasi $narasi): ?array
    {
        $kategoriList = 'Ritual, Kuliner, Gotong Royong, Kesenian, Tradisi Lisan, Kerajinan';

        $prompt = "Bertindaklah sebagai sejarawan dan ahli budaya Bengkulu yang sangat teliti. "
            . "Analisis narasi budaya berikut dan ekstrak informasinya ke dalam format JSON yang valid (tanpa teks markdown tambahan seperti ```json) dengan atribut berikut:\n"
            . "- name: Judul atau nama budaya yang sesuai.\n"
            . "- category: Pilih HANYA salah satu dari kategori berikut yang paling tepat: [{$kategoriList}].\n"
            . "- description: Deskripsi naratif yang utuh, mendalam, dan kaya makna.\n"
            . "- practice: Praktik atau tata cara pelaksanaan budaya tersebut secara rinci (jika tidak ada, tuliskan \"Tidak ada praktik khusus\").\n"
            . "- cultural_term: Istilah khas bahasa lokal yang digunakan (jika tidak ada, tuliskan \"-\").\n"
            . "- community: Komunitas atau kelompok masyarakat yang menjalankan.\n"
            . "- people: Tokoh atau perannya (misal: pemangku adat, tokoh masyarakat, dll).\n"
            . "- location: Lokasi spesifik kejadian atau tradisi.\n"
            . "- time: Waktu pelaksanaan.\n"
            . "- meaning: Makna filosofis atau nilai budaya yang terkandung.\n\n"
            . "Judul Narasi Sumber: {$narasi->judul_narasi}\n"
            . "Isi Narasi Mentah:\n\"{$narasi->isi_narasi}\"\n\n"
            . "Pastikan semua atribut terisi lengkap dan akurat dalam format JSON.";

        try {
            $response = Http::timeout(120)->post('http://localhost:11434/api/generate', [
                'model' => 'gemma:2b',
                'prompt' => $prompt,
                'stream' => false,
            ]);

            if (!$response->successful()) {
                return null;
            }

            $rawContent = (string) ($response->json('response') ?? '');
            $cleanedJson = trim(str_replace(['```json', '```'], '', $rawContent));

            if (preg_match('/\{[\s\S]*\}/', $cleanedJson, $matches)) {
                $cleanedJson = $matches[0];
            }

            $dataJson = json_decode($cleanedJson, true);

            return (json_last_error() === JSON_ERROR_NONE && is_array($dataJson))
                ? $dataJson
                : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function simpanKePengetahuan(Narasi $narasi, array $dataJson): void
    {
        Pengetahuan::updateOrCreate(
            ['narasi_id' => $narasi->id],
            [
                'name' => $dataJson['name'] ?? $narasi->judul_narasi,
                'category' => $dataJson['category'] ?? 'Tradisi Lisan',
                'description' => $dataJson['description'] ?? $narasi->isi_narasi,
                'practice' => $dataJson['practice'] ?? 'Tidak ada praktik khusus',
                'cultural_term' => $dataJson['cultural_term'] ?? '-',
                'community' => $dataJson['community'] ?? 'Masyarakat Lokal Bengkulu',
                'people' => $dataJson['people'] ?? ($narasi->nama_sumber ?: 'Narasumber lokal'),
                'location' => $dataJson['location'] ?? ($narasi->lokasi_penelitian ?: 'Bengkulu'),
                'time' => $dataJson['time'] ?? 'Turun-temurun',
                'meaning' => $dataJson['meaning'] ?? 'Pelestarian nilai budaya lokal.',
            ]
        );
    }
}