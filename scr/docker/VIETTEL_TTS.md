# Viettel AI voice for QR pages

The application uses Viettel AI's official `POST https://viettelai.vn/tts/speech_synthesis` endpoint with `tts_return_option=3` (MP3), speed `1.0`, and the configured voice. API documentation: https://viettelai.vn/en/tai-lieu

Set these values in the local `.env` file, which is ignored by Git and Docker build context:

```dotenv
VIETTEL_TTS_TOKEN=your-private-token
VIETTEL_TTS_VOICE=hcm-diemmy
```

Apply a configuration or code change with `docker compose up -d --build web`. Do not publish the token or run `docker compose config` without `--quiet` when sharing command output.

The QR page requests speech only after the visitor taps **Chạm để nghe**. PHP checks the QR token, publication state, and FPIC access before reading or generating audio. It sends the same ordered text that the QR page displays. Text is split into chunks of at most 280 Unicode characters, using paragraph, sentence, and word boundaries, then joined into one MP3 with FFmpeg.

The `heritage-tts-cache` Docker volume stores generated MP3 outside the web root. Its key includes the provider, voice, speed, record ID, and full text. A file lock prevents duplicate generation. Replays use cached audio and do not call Viettel again. An API error is shown on the QR page; no eSpeak fallback is used.

The protected ID 15 voice comparison is at `http://localhost:8082/du_an_van_hoa/docs/voice-samples/`. The Viettel sample is a short excerpt and does not change the QR cache.
