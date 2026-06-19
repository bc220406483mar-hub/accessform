/**
 * AccessForm — Voice Input (Web Speech API)
 * WCAG 2.5.1 — Pointer Gesture alternative
 * Attaches voice input buttons to all .voice-btn elements on the page.
 */

(function() {
  'use strict';

  // Check browser support
  const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;

  if (!SpeechRecognition) {
    // Graceful degradation — hide all voice buttons with accessible note
    document.querySelectorAll('.voice-btn').forEach(btn => {
      btn.style.display = 'none';
      const note = document.createElement('p');
      note.className = 'form-hint';
      note.textContent = 'Voice input is not supported in this browser. Please use Chrome for voice input.';
      btn.parentNode.insertBefore(note, btn.nextSibling);
    });
    return;
  }

  let activeRecognition = null;
  let activeBtn         = null;

  function startRecognition(btn, targetEl) {
    // Stop any running recognition first
    if (activeRecognition) {
      activeRecognition.stop();
      if (activeBtn && activeBtn !== btn) {
        stopBtnUI(activeBtn);
      }
    }

    const recognition = new SpeechRecognition();
    recognition.lang            = document.documentElement.lang || 'en-US';
    recognition.interimResults  = true;
    recognition.maxAlternatives = 1;
    recognition.continuous      = false;

    activeRecognition = recognition;
    activeBtn         = btn;

    startBtnUI(btn);

    let finalTranscript = '';

    recognition.onstart = () => {
      if (window.announce) window.announce('Voice input started. Speak now.');
      if (window.showToast) window.showToast('Listening… speak now 🎤', 'info', 5000);
    };

    recognition.onresult = (event) => {
      let interim = '';
      for (let i = event.resultIndex; i < event.results.length; i++) {
        const transcript = event.results[i][0].transcript;
        if (event.results[i].isFinal) {
          finalTranscript += transcript;
        } else {
          interim += transcript;
        }
      }
      // Show interim in the target field
      if (targetEl) {
        targetEl.value = (finalTranscript + interim).trim();
        targetEl.dispatchEvent(new Event('input', { bubbles: true }));
      }
    };

    recognition.onerror = (event) => {
      const msgs = {
        'no-speech':      'No speech detected. Please try again.',
        'audio-capture':  'No microphone found. Please check your audio settings.',
        'not-allowed':    'Microphone access denied. Please allow microphone access in your browser.',
        'network':        'Network error during voice recognition. Please check your connection.',
      };
      const msg = msgs[event.error] || 'Voice input error. Please try again.';
      if (window.showToast) window.showToast(msg, 'error');
      if (window.announce)  window.announce(msg);
      stopBtnUI(btn);
      activeRecognition = null;
      activeBtn         = null;
    };

    recognition.onend = () => {
      stopBtnUI(btn);
      if (finalTranscript && window.announce) {
        window.announce('Voice input complete: ' + finalTranscript);
      }
      activeRecognition = null;
      activeBtn         = null;
      // Trigger updateProgress if available
      if (typeof updateProgress === 'function') updateProgress();
    };

    try {
      recognition.start();
    } catch (e) {
      stopBtnUI(btn);
      if (window.showToast) window.showToast('Could not start voice input. Please try again.', 'error');
    }
  }

  function stopBtnUI(btn) {
    btn.classList.remove('listening');
    btn.setAttribute('aria-pressed', 'false');
    btn.setAttribute('aria-label', 'Start voice input for this question');
    const label = btn.querySelector('.voice-btn-label');
    if (label) label.textContent = 'Speak Answer';
    const icon = btn.querySelector('i');
    if (icon) icon.className = 'fa-solid fa-microphone';
  }

  function startBtnUI(btn) {
    btn.classList.add('listening');
    btn.setAttribute('aria-pressed', 'true');
    btn.setAttribute('aria-label', 'Stop voice input');
    const label = btn.querySelector('.voice-btn-label');
    if (label) label.textContent = 'Listening…';
    const icon = btn.querySelector('i');
    if (icon) icon.className = 'fa-solid fa-stop';
  }

  // Attach to all voice buttons on the page
  function attachVoiceButtons() {
    document.querySelectorAll('.voice-btn').forEach(btn => {
      const targetId = btn.dataset.target;
      const targetEl = targetId ? document.getElementById(targetId) : null;

      btn.addEventListener('click', () => {
        if (btn.classList.contains('listening')) {
          // Stop current recognition
          if (activeRecognition) activeRecognition.stop();
          stopBtnUI(btn);
        } else {
          startRecognition(btn, targetEl);
        }
      });

      // Keyboard support
      btn.addEventListener('keydown', e => {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); btn.click(); }
      });
    });
  }

  // Run on DOM ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', attachVoiceButtons);
  } else {
    attachVoiceButtons();
  }

})();
