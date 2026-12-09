---
title: Pipeline de Voz Google Cloud TTS, Masterización y QA de Audio
tags: [audio, tts, gcp, ffmpeg, loudnorm, qa, voiceover]
updated: 2026-12-09
sources: [wiki/concepts/video-demo-bounty.md]
confidence: high
---
# Pipeline de Voz Google Cloud TTS y QA de Audio

## 1. Síntesis de Alta Fidelidad (Google Cloud TTS)
- **Motor primario:** `es-US-Chirp3-HD-Orus` en `LINEAR16` (`48000 Hz`, sin compresión previa) con `speaking_rate=1.10`.
- **Fallback con SSML:** `es-US-Neural2-B` con `effects_profile_id=["headphone-class-device"]`, `<sub alias="...">` y `<break time="250ms"/>`.
- **Credenciales:** Vía variable de entorno `GOOGLE_APPLICATION_CREDENTIALS` apuntando a un archivo JSON local fuera del repositorio (nunca commitear credenciales).

## 2. Reglas de Guión y Puntuación para Español Natural
- **Oraciones cortas (12–18 palabras):** usar puntos frecuentes (`.`) para pausas de `400–500 ms` y comas respiratorias (`,`) antes/después de aclaraciones.
- **Evitar siglas en inglés o guiones bajos en la locución:** Chirp 3 HD deletrea o deforma siglas técnicas (`us-east-2`, `wp_salt`, `PHPCS`, `HMAC-SHA256`, `AWS CDK`). Sustituirlas por español natural en el guión mientras el identificador exacto aparece en pantalla:
  - `AWS CDK` → `"Amazon Web Services"`
  - `us-east-2` → `"la región de Ohio de Amazon Web Services"`
  - `HMAC-SHA256` → `"firma criptográfica segura"`
  - `wp_salt` → `"las llaves de seguridad de WordPress"`
  - `WordPress.org` / `PHPCS` → `"el directorio oficial de WordPress"` / `"estándares de código"`

## 3. Masterización 2-Pass en `ffmpeg` (`-14 LUFS`)
1. **Cadena previa:** `highpass=f=80,acompressor=threshold=-18dB:ratio=2.5:attack=10:release=120`.
2. **Pasada 1 (medición):** `loudnorm=I=-14:TP=-1.5:LRA=11:print_format=json`.
3. **Pasada 2 (normalización lineal + limitador):** aplicar `loudnorm=...:linear=true` con los valores medidos y cerrar con **`alimiter=limit=0.841:level=disabled`**.
   - **Trampa evitada:** `alimiter` en `ffmpeg` requiere amplitud lineal (`0.841` = `-1.5 dB`), **no** cadenas como `"-1.5dB"` (que provocan picos en `0.0 dBFS`).
4. **Relleno de video (`tpad`):** si `duracion_video < delay + duracion_voz + 0.6s`, extender con `tpad=stop_mode=clone` para no cortar sílabas al cambiar de escena.

## 4. Pruebas Automatizadas de Audio (Criterios `PASS`)
- **`volumedetect`:** `max_volume <= -1.0 dB` (cero clipping digital).
- **`ebur128=peak=true`:** sonoridad integrada `I` entre `-15.5` y `-12.5 LUFS` (objetivo `-14 LUFS`) y True Peak `<= -1.5 dBFS`.
- **Velocidad (WPM):** `120 – 165 WPM` para locución técnica clara en español.
