# ASN 5 — Integrasi LLM ke Laravel (SIF26073)

Nama: Salsa Beylla | NIM: 231210058

## Soal 1 — Tunnel VPS dan Layanan Ollama

Berkas: `config/services.php`, `.env.example`, `app/Services/OllamaService.php`, dan perintah berikut.

Instalasi pada VPS:

    curl -fsSL https://ollama.com/install.sh | sh
    ollama pull qwen2.5-coder:7b
    ollama pull llama3.2:3b

SSH tunnel dari laptop (terminal dibiarkan terbuka):

    ssh -N -L 11435:127.0.0.1:11434 -o ServerAliveInterval=60 USER@IP_VPS

Pengaturan `.env`: `OLLAMA_BASE_URL=http://127.0.0.1:11435`

Bukti koneksi:

    curl http://127.0.0.1:11435/api/tags

## Soal 2 — Persona AI

Berkas: dua migration, `AiPersona`, `User`, `PersonaController`, dan view persona.
Permintaan dengan `temperature = 2.5` dan `top_p = 1.2` menghasilkan status 422 (diuji pada `tests/Feature/Asn5Test.php`).

## Soal 3 — Sesi Chat

Berkas: `resources/prompts/system_teller.txt`, `Asn5/ChatController.php`, dan `routes/asn5.php`.
Dokumen acuan `dokumen_transfer.txt` merupakan data simulasi.

### Alasan Temperature 0.0 dan Penggunaan Few-shot

1. Temperature 0.0 memprioritaskan token berprobabilitas tertinggi sehingga variasi jawaban menjadi minimal.
2. Informasi perbankan menuntut konsistensi: pertanyaan dan konteks yang sama diharapkan menghasilkan jawaban yang sama.
3. Variasi yang rendah membantu menjaga kepatuhan pada skema JSON, tetapi tidak menjamin bebas halusinasi sehingga pembatasan dokumen dan validasi tetap diperlukan.
4. Zero-shot memadai apabila instruksi dan skema keluaran sudah jelas serta tugasnya sederhana, seperti mengambil satu nilai limit.
5. Few-shot lebih tepat apabila model berulang kali melanggar format, klasifikasi bersifat ambigu, atau kasus batas (misalnya jawaban parsial) memerlukan contoh.

## Bukti Eksekusi

Lampirkan keluaran `curl`, pengujian 422, `bukti_respons_1.json`, `bukti_respons_2.json`, dan `php artisan test`.

Tautan repositori: (isi tautan)
