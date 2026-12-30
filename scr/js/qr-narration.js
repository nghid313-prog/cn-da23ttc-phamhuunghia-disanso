(function () {
  'use strict';

  function mount(element, options) {
    if (!element) return;
    const text = String(options.text || '').trim();
    const token = String(options.token || '');
    const textHash = String(options.textHash || '');
    const endpoint = 'api/qr/narration.php?token=' + encodeURIComponent(token);
    const player = new Audio();
    player.preload = 'none';
    let audioUrl = '';
    let audioRequest = null;
    let generation = 0;
    let playing = false;
    let paused = false;
    let denied = false;
    let destroyed = false;
    const requestController = new AbortController();

    element.innerHTML = `<h2 class="narration-title">Nghe nội dung tư liệu</h2>
      <p class="narration-caption">Giọng đọc tổng hợp bằng Viettel AI (TTS), không phải ghi âm thực địa. Nội dung đọc lấy từ trang QR; tệp âm thanh đính kèm, nếu có, nằm trong hồ sơ chi tiết.</p>
      <div class="narration-controls">
        <button type="button" data-narration-play class="narration-primary">Chạm để nghe</button>
        <button type="button" data-narration-pause>Tạm dừng</button>
        <button type="button" data-narration-replay>Đọc lại</button>
        <button type="button" data-narration-stop>Dừng</button>
      </div>
      <p data-narration-status class="narration-status" role="status" aria-live="polite"></p>`;
    const playButton = element.querySelector('[data-narration-play]');
    const pauseButton = element.querySelector('[data-narration-pause]');
    const replayButton = element.querySelector('[data-narration-replay]');
    const stopButton = element.querySelector('[data-narration-stop]');
    const status = element.querySelector('[data-narration-status]');
    const tell = message => { status.textContent = message; };

    function controls() {
      playButton.disabled = !text || denied;
      pauseButton.disabled = !playing || paused;
      replayButton.disabled = !text || denied;
      stopButton.disabled = !playing;
      playButton.textContent = paused ? 'Tiếp tục nghe' : 'Chạm để nghe';
    }

    function stop(showMessage = true) {
      generation++;
      player.pause();
      try { player.currentTime = 0; } catch (_) { /* Audio may not have loaded yet. */ }
      playing = false;
      paused = false;
      controls();
      if (showMessage) tell('Đã dừng phần đọc nội dung.');
    }

    async function loadAudio() {
      if (audioUrl) return {ok: true};
      if (!audioRequest) {
        audioRequest = (async () => {
          try {
            const response = await fetch(endpoint + '&lang=vi', {credentials: 'same-origin', cache: 'no-store', signal: requestController.signal});
            if (!response.ok) {
              const data = await response.json().catch(() => ({}));
              return {
                ok: false,
                status: response.status,
                message: typeof data.error === 'string' ? data.error : 'Không thể tạo giọng đọc Viettel AI. Vui lòng thử lại.',
              };
            }
            if (response.headers.get('x-narration-text-sha256') !== textHash) {
              return {ok: false, status: 409};
            }
            if (!(response.headers.get('content-type') || '').includes('audio/mpeg')) {
              return {ok: false, status: 503, message: 'Máy chủ không trả về âm thanh MP3 hợp lệ.'};
            }
            const blob = await response.blob();
            if (destroyed) return {ok: false};
            audioUrl = URL.createObjectURL(blob);
            return {ok: true};
          } catch (_) {
            return {ok: false, status: 503, message: 'Không thể kết nối máy chủ để lấy giọng đọc. Vui lòng thử lại.'};
          }
        })();
      }
      const result = await audioRequest;
      if (!result.ok) audioRequest = null;
      return result;
    }

    async function play() {
      if (!text || denied) return;
      if (playing && paused) {
        try {
          await player.play();
          paused = false;
          tell('Đang tiếp tục nghe nội dung.');
        } catch (_) {
          tell('Trình duyệt chưa cho phát âm thanh. Chạm “Tiếp tục nghe” để thử lại.');
        }
        controls();
        return;
      }
      if (playing) return;
      const run = ++generation;
      tell('Đang chuẩn bị giọng đọc Viettel AI… Lần nghe đầu có thể cần thêm thời gian.');
      const result = await loadAudio();
      if (run !== generation) return;
      if (!result.ok) {
        if (result.status === 409) {
          tell('Nội dung tư liệu vừa được cập nhật. Vui lòng tải lại trang để nghe bản mới.');
        } else if (result.status === 403 || result.status === 404) {
          denied = true;
          tell('QR hoặc quyền xem tư liệu không còn hợp lệ. Vui lòng tải lại trang.');
        } else {
          tell(result.message || 'Không thể tạo giọng đọc Viettel AI. Vui lòng thử lại.');
        }
        controls();
        return;
      }
      player.src = audioUrl;
      playing = true;
      paused = false;
      controls();
      try {
        await player.play();
        if (run === generation) tell('Đang phát nội dung tư liệu bằng giọng Viettel AI.');
      } catch (_) {
        if (run === generation) {
          paused = true;
          tell('Trình duyệt chặn tự phát. Chạm “Tiếp tục nghe” để bắt đầu.');
        }
      }
      controls();
    }

    player.addEventListener('ended', () => {
      playing = false;
      paused = false;
      controls();
      tell('Đã nghe xong nội dung tư liệu.');
    });
    player.addEventListener('error', () => {
      playing = false;
      paused = false;
      controls();
      tell('Không thể mở âm thanh đã tạo. Vui lòng thử lại.');
    });
    playButton.addEventListener('click', play);
    pauseButton.addEventListener('click', () => {
      if (!playing || paused) return;
      player.pause();
      paused = true;
      tell('Đã tạm dừng. Chạm “Tiếp tục nghe” để phát tiếp.');
      controls();
    });
    replayButton.addEventListener('click', () => {
      stop(false);
      if (audioUrl) {
        URL.revokeObjectURL(audioUrl);
        audioUrl = '';
        audioRequest = null;
      }
      play();
    });
    stopButton.addEventListener('click', () => stop());
    function destroy() {
      destroyed = true;
      requestController.abort();
      stop(false);
      if (audioUrl) URL.revokeObjectURL(audioUrl);
      player.removeAttribute('src');
      player.load();
      window.removeEventListener('pagehide', destroy);
    }
    window.addEventListener('pagehide', destroy, {once: true});
    controls();
    tell(text ? 'Sẵn sàng nghe nội dung tư liệu bằng giọng Viettel AI.' : 'Tư liệu này chưa có nội dung để đọc.');
    return {destroy};
  }

  window.HeritageNarration = {mount};
})();
