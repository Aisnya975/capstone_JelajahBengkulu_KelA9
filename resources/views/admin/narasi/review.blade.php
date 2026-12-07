<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tinjau & Revisi Ekstraksi AI — Jelajah Bengkulu</title>
    <style>
        :root {
            --bg-deep: #090e10;
            --surface: #121e22;
            --border: #1e3338;
            --text-main: #f7f5ed;
            --text-muted: #8ca1a3;
            --teal: #187b78;
            --teal-hover: #1f9e9a;
            --accent-gold: #ffb703;
            --warning-bg: rgba(255, 183, 3, 0.14);
            --warning-text: #fbbf24;
            --warning-border: rgba(255, 183, 3, 0.35);
            --danger: #ef4444;
        }
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            background: var(--bg-deep);
            color: var(--text-main);
            font-family: "Segoe UI", Arial, sans-serif;
        }
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 6%;
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            color: var(--text-main);
        }
        header a { color: var(--text-main); text-decoration: none; transition: color 0.2s; }
        header a:hover { color: var(--teal-hover); }
        main { max-width: 880px; margin: 36px auto; padding: 0 22px; }
        .panel {
            background: var(--surface);
            padding: 26px;
            border-radius: 16px;
            border: 1px solid var(--border);
            margin-bottom: 22px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.4);
        }
        h1, h3 { margin-top: 0; color: var(--text-main); letter-spacing: -0.5px; }
        .muted { color: var(--text-muted); font-size: 14px; line-height: 1.6; }
        .alert {
            padding: 13px 16px;
            border-radius: 10px;
            margin-bottom: 18px;
            font-size: 14px;
        }
        .alert-success {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.35);
            color: #6ee7b7;
        }
        .alert-error {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #fca5a5;
        }
        .form-group { margin-bottom: 18px; }
        label {
            display: block;
            font-weight: 600;
            margin-bottom: 7px;
            font-size: 12px;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.9px;
        }
        input[type="text"], select, textarea {
            width: 100%;
            padding: 11px 15px;
            background: var(--bg-deep);
            border: 1px solid var(--border);
            border-radius: 10px;
            color: var(--text-main);
            font-size: 14px;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: var(--teal);
            box-shadow: 0 0 0 3px rgba(24, 123, 120, 0.2);
        }
        select option { background: var(--surface); color: var(--text-main); }
        textarea { resize: vertical; height: 112px; }
        .btn-group { margin-top: 24px; }
        .secondary-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 12px;
        }
        .button {
            padding: 13px 18px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 700;
            border: none;
            cursor: pointer;
            font-size: 14px;
            text-align: center;
            transition: background 0.2s, transform 0.1s;
            display: inline-block;
        }
        .button:active { transform: scale(0.99); }
        .btn-primary { background: #059669; color: white; width: 100%; }
        .btn-primary:hover { background: #10b981; }
        .btn-warning {
            background: var(--warning-bg);
            color: var(--warning-text);
            border: 1px solid var(--warning-border);
            flex: 1;
            min-width: 190px;
            padding: 11px 15px;
            font-size: 13px;
        }
        .btn-warning:hover { background: var(--accent-gold); color: #090e10; }
        .btn-secondary {
            background: transparent;
            color: var(--text-main);
            border: 1px solid var(--border);
            flex: 1;
            min-width: 170px;
            padding: 11px 15px;
            font-size: 13px;
        }
        .btn-secondary:hover { border-color: var(--teal); color: var(--teal-hover); }
        .danger-footer {
            margin-top: 18px;
            padding-top: 14px;
            border-top: 1px solid var(--border);
            text-align: right;
        }
        .link-danger {
            background: none;
            border: none;
            color: #f87171;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            padding: 4px 0;
        }
        .link-danger:hover { text-decoration: underline; }

        /* Overlay Loading Ekstraksi AI */
        .loading-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(9, 14, 16, 0.85);
            backdrop-filter: blur(4px);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .loading-overlay.is-active {
            display: flex;
        }
        .loading-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 28px 32px;
            max-width: 400px;
            width: 100%;
            text-align: center;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.5);
        }
        .spinner {
            width: 42px;
            height: 42px;
            margin: 0 auto 16px;
            border: 4px solid rgba(255, 255, 255, 0.14);
            border-top-color: var(--accent-gold);
            border-radius: 50%;
            animation: spin 0.9s linear infinite;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        .loading-title {
            margin: 0 0 8px;
            font-size: 18px;
            font-weight: 700;
            color: var(--text-main);
        }
        .loading-sub {
            margin: 0 0 12px;
            font-size: 13.5px;
            color: var(--text-muted);
            line-height: 1.6;
        }
        .loading-timer {
            font-size: 13px;
            color: var(--accent-gold);
            font-weight: 600;
        }
    </style>
</head>
<body>
    <header>
        <div>
            <a href="{{ route('admin.narasi.index') }}">
                <strong style="letter-spacing: 1px;">JELAJAH <span style="color: var(--teal);">BENGKULU</span></strong>
                <div style="font-size:11px; margin-top:2px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1.5px;">Admin Panel</div>
            </a>
        </div>
        <div>
            <a href="{{ route('admin.narasi.index') }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; font-size: 13px; font-weight: 600;">
                ← Kembali
            </a>
        </div>
    </header>

    <main>
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif

        <div style="margin-bottom: 26px;">
            <h1 style="font-size: 30px; margin-bottom: 6px;">Tinjau & Revisi Hasil Ekstraksi AI</h1>
            <p class="muted" style="margin: 0;">Narasi sumber: <strong style="color: var(--text-main);">{{ $narasi->judul_narasi }}</strong></p>
        </div>

        <div class="panel">
            <h3 style="font-size: 17px; margin-bottom: 14px; border-bottom: 1px solid var(--border); padding-bottom: 10px;">Informasi Narasi Asli</h3>
            <p style="margin-bottom: 10px; font-size: 13.5px;"><strong style="color: var(--text-muted);">Lokasi:</strong> {{ $narasi->lokasi_penelitian ?? '-' }}</p>
            <p style="margin-bottom: 8px; font-size: 13.5px;"><strong style="color: var(--text-muted);">Isi Narasi:</strong></p>
            <div style="background: var(--bg-deep); padding: 15px; border-radius: 10px; border: 1px solid var(--border); color: var(--text-main); font-size: 14px; line-height: 1.7;">
                {{ $narasi->isi_narasi }}
            </div>
        </div>

        <div class="panel">
            <h3 style="font-size: 17px; margin-bottom: 18px; border-bottom: 1px solid var(--border); padding-bottom: 10px;">
                Formulir Revisi Hasil Ekstraksi <span style="font-size: 12.5px; color: var(--accent-gold); font-weight: 600;">(Model: {{ $ekstraksi->model_llm ?? 'gemma:2b' }})</span>
            </h3>

            @php
                $data = is_array($ekstraksi->hasil_ekstraksi ?? null)
                    ? $ekstraksi->hasil_ekstraksi
                    : json_decode($ekstraksi->hasil_ekstraksi ?? '{}', true);

                $formatField = function ($val, $fallback) {
                    if (is_array($val)) {
                        return implode(', ', $val);
                    }
                    return $val ?? $fallback;
                };
            @endphp

            <form action="{{ route('admin.narasi.update', $narasi->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label>Judul Pengetahuan</label>
                    <input type="text" name="name" value="{{ old('name', $formatField($data['name'] ?? null, $narasi->judul_narasi)) }}" required>
                </div>

                <div class="form-group">
                    <label>Kategori</label>
                    <select name="category" required>
                        @foreach(['Ritual', 'Kuliner', 'Gotong Royong', 'Kesenian', 'Tradisi Lisan', 'Kerajinan'] as $cat)
                            <option value="{{ $cat }}" {{ (isset($data['category']) && strcasecmp((string) $data['category'], $cat) === 0) ? 'selected' : '' }}>
                                {{ $cat }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="description">{{ old('description', $formatField($data['description'] ?? null, $narasi->isi_narasi)) }}</textarea>
                </div>

                <div class="form-group">
                    <label>Praktik & Tradisi Budaya</label>
                    <textarea name="practice">{{ old('practice', $formatField($data['practice'] ?? null, 'Tidak ada praktik khusus')) }}</textarea>
                </div>

                <div class="form-group">
                    <label>Istilah Khas Budaya</label>
                    <input type="text" name="cultural_term" value="{{ old('cultural_term', $formatField($data['cultural_term'] ?? null, '-')) }}">
                </div>

                <div class="form-group">
                    <label>Komunitas Terkait</label>
                    <input type="text" name="community" value="{{ old('community', $formatField($data['community'] ?? null, 'Masyarakat Lokal Bengkulu')) }}">
                </div>

                <div class="form-group">
                    <label>Tokoh / Pihak Terkait</label>
                    <input type="text" name="people" value="{{ old('people', $formatField($data['people'] ?? null, $narasi->nama_sumber ?? 'Narasumber lokal')) }}">
                </div>

                <div class="form-group">
                    <label>Lokasi</label>
                    <input type="text" name="location" value="{{ old('location', $formatField($data['location'] ?? null, $narasi->lokasi_penelitian ?? 'Bengkulu')) }}">
                </div>

                <div class="form-group">
                    <label>Waktu / Periode</label>
                    <input type="text" name="time" value="{{ old('time', $formatField($data['time'] ?? null, 'Turun-temurun')) }}">
                </div>

                <div class="form-group">
                    <label>Makna / Filosofi</label>
                    <textarea name="meaning">{{ old('meaning', $formatField($data['meaning'] ?? null, 'Pelestarian nilai budaya lokal.')) }}</textarea>
                </div>

                <div class="form-group" style="margin-top: 22px; padding: 18px; background: var(--bg-deep); border: 1px dashed var(--border); border-radius: 12px;">
                    <label style="margin-bottom: 8px;">Upload Foto Dokumentasi Budaya</label>
                    <input type="file" name="image" accept="image/*" style="padding: 6px 0; border: none; background: transparent; width: 100%; color: var(--text-main);">
                    <small class="muted" style="display: block; margin-top: 6px; font-size: 12px;">Format yang didukung: JPG, PNG, JPEG (Maks. 2MB).</small>
                </div>

                <div class="btn-group">
                    <button type="submit" class="button btn-primary">
                        ✓ Simpan Revisi, Setujui & Publikasikan
                    </button>
                </div>
            </form>

            <div class="secondary-actions">
                <form class="js-ai-extract-form" action="{{ route('admin.narasi.extract', $narasi->id) }}" method="POST" style="flex: 1; min-width: 190px; margin: 0;">
                    @csrf
                    <button type="submit" class="button btn-warning" style="width: 100%;">
                        ↻ Ekstrak Ulang (gemma:2b)
                    </button>
                </form>

                <a href="{{ route('admin.narasi.edit', $narasi->id) }}" class="button btn-secondary">
                    ✎ Edit Narasi Asli
                </a>
            </div>

            <div class="danger-footer">
                <form action="{{ route('admin.narasi.destroy', $narasi->id) }}" method="POST" style="display: inline;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus narasi ini secara permanen?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="link-danger">✕ Hapus Narasi</button>
                </form>
            </div>
        </div>
    </main>

    <div id="aiLoadingOverlay" class="loading-overlay" aria-live="polite" aria-busy="true">
        <div class="loading-card">
            <div class="spinner"></div>
            <h3 class="loading-title">Sedang Mengekstraksi dengan AI...</h3>
            <p class="loading-sub">
                Model lokal <strong>{{ $ekstraksi->model_llm ?? 'gemma:2b' }}</strong> sedang memproses ulang narasi budaya. Mohon tunggu hingga proses selesai.
            </p>
            <div id="aiLoadingTimer" class="loading-timer">Waktu berjalan: 0 detik</div>
        </div>
    </div>

    <script>
        (function () {
            const overlay = document.getElementById('aiLoadingOverlay');
            const timerEl = document.getElementById('aiLoadingTimer');
            const extractForms = document.querySelectorAll('form.js-ai-extract-form');

            if (!overlay || !extractForms.length) return;

            extractForms.forEach((form) => {
                form.addEventListener('submit', function () {
                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.textContent = 'Memproses AI...';
                    }

                    overlay.classList.add('is-active');

                    let seconds = 0;
                    timerEl.textContent = 'Waktu berjalan: 0 detik';
                    setInterval(() => {
                        seconds += 1;
                        timerEl.textContent = 'Waktu berjalan: ' + seconds + ' detik';
                    }, 1000);
                });
            });
        })();
    </script>
</body>
</html>