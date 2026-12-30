(function () {
  'use strict';
  function mount(element, options) {
    const synth = window.speechSynthesis;
    const text = String(options.text || '').trim();
    let voice = null, current = null, generation = 0, playing = false, paused = false, destroyed = false;
    let testedVoice = '';
    element.innerHTML = `<h2 class="narration-title">Listen to this material</h2>
      <p class="narration-caption">English speech uses an English voice available in your browser. A short voice check plays before the first reading. The text remains available if audio is unavailable.</p>
      <div class="narration-controls"><button type="button" data-narration-play class="narration-primary">Tap to listen</button>
      <button type="button" data-narration-pause>Pause</button><button type="button" data-narration-replay>Read again</button>
      <button type="button" data-narration-stop>Stop</button></div>
      <p data-narration-status class="narration-status" role="status" aria-live="polite"></p>`;
    const playButton = element.querySelector('[data-narration-play]');
    const pauseButton = element.querySelector('[data-narration-pause]');
    const replayButton = element.querySelector('[data-narration-replay]');
    const stopButton = element.querySelector('[data-narration-stop]');
    const status = element.querySelector('[data-narration-status]');
    const tell = message => { if (!destroyed) status.textContent = message; };
    function controls() {
      playButton.disabled = !text || !voice;
      replayButton.disabled = !text || !voice;
      pauseButton.disabled = !playing || paused;
      stopButton.disabled = !playing;
      playButton.textContent = paused ? 'Resume' : 'Tap to listen';
    }
    function stop(message = true) {
      generation++; playing = false; paused = false; current = null;
      synth?.cancel(); controls();
      if (message) tell('Reading stopped.');
    }
    function refreshVoices() {
      if (destroyed || playing) return;
      const voices = synth && window.SpeechSynthesisUtterance ? synth.getVoices().filter(v => /^en(?:[-_]|$)/i.test(v.lang)) : [];
      voice = voices.find(v => v.localService) || voices[0] || null;
      controls();
      tell(voice ? 'Ready to listen in English.' : 'English audio is not available on this device. You can still read the text.');
    }
    // Short chunks avoid long-utterance cutoffs on mobile browsers. Preserve all words.
    function chunks(value) {
      const result = []; let part = '';
      for (const word of value.split(/\s+/u)) {
        if (part && part.length + word.length + 1 > 220) { result.push(part); part = ''; }
        part += (part ? ' ' : '') + word;
      }
      if (part) result.push(part);
      return result;
    }
    function read() {
      if (destroyed || !voice || !text) return;
      if (playing && paused) { synth.resume(); paused = false; controls(); tell('Reading in English.'); return; }
      if (playing) return;
      synth.cancel();
      const run = ++generation;
      const selected = voice;
      const voiceId = selected.voiceURI + ':' + selected.lang;
      const test = testedVoice !== voiceId;
      const queue = [...(test ? ['Hello. Welcome to Di Sản Số.'] : []), ...chunks(text)];
      let index = 0;
      playing = true; paused = false; controls();
      function next() {
        if (destroyed || run !== generation) return;
        if (index >= queue.length) { playing = false; paused = false; current = null; controls(); tell('Finished reading this material.'); return; }
        const isTest = test && index === 0;
        current = new SpeechSynthesisUtterance(queue[index++]);
        current.voice = selected; current.lang = selected.lang; current.rate = 1;
        current.onstart = () => { if (run === generation) tell(isTest ? 'Checking the English voice with a short sentence…' : 'Reading in English.'); };
        current.onend = () => {
          if (destroyed || run !== generation) return;
          if (isTest) testedVoice = voiceId;
          next();
        };
        current.onerror = () => {
          if (destroyed || run !== generation) return;
          stop(false); tell('English audio could not be played. You can still read the text. Tap to listen to try again.');
        };
        try { synth.speak(current); }
        catch (_) { stop(false); tell('English audio is not available on this device. You can still read the text.'); }
      }
      tell(test ? 'Checking the English voice with a short sentence…' : 'Reading in English.');
      next();
    }
    playButton.addEventListener('click', read);
    replayButton.addEventListener('click', () => { stop(false); read(); });
    pauseButton.addEventListener('click', () => {
      if (!playing || paused) return;
      synth.pause(); paused = true; controls(); tell('Paused. Tap Resume to continue.');
    });
    stopButton.addEventListener('click', () => stop());
    function destroy() {
      if (destroyed) return;
      stop(false); destroyed = true;
      synth?.removeEventListener('voiceschanged', refreshVoices);
      window.removeEventListener('pagehide', destroy);
    }
    synth?.addEventListener('voiceschanged', refreshVoices);
    window.addEventListener('pagehide', destroy, {once:true});
    refreshVoices();
    return {destroy};
  }
  window.HeritageEnglishNarration = {mount};
})();
