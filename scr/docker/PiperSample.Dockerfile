# Separate listening test. The production web image and QR endpoint stay on eSpeak NG.
FROM python:3.11-slim-bookworm
RUN pip install --no-cache-dir piper-tts==1.8.0
WORKDIR /work
ENTRYPOINT ["python", "-m", "piper"]
