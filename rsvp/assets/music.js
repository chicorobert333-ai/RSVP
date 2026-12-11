(() => {
    'use strict';

    const musicDisc = document.getElementById('music-disc');
    const musicAudio = document.getElementById('wedding-music');
    const musicStatus = document.getElementById('music-playback-status');
    const storageKey = 'weddingMusicPlayback';
    if (!musicDisc || !musicAudio) {
        return;
    }

    const weddingVideos = Array.from(document.querySelectorAll('video'));
    let shouldPlay = false;
    let lastSavedAt = 0;
    let resumeMusicAfterVideo = false;

    function setMusicStatus(message) {
        if (!musicStatus) {
            return;
        }
        musicStatus.textContent = message;
        musicStatus.hidden = message === '';
    }

    function syncMusicDisc() {
        const isPlaying = !musicAudio.paused && !musicAudio.ended;
        musicDisc.classList.toggle('is-playing', isPlaying);
        musicDisc.setAttribute('aria-pressed', isPlaying ? 'true' : 'false');
        musicDisc.setAttribute('aria-label', isPlaying ? 'Pause the wedding song' : 'Play the wedding song');
    }

    function savePlaybackState() {
        try {
            sessionStorage.setItem(storageKey, JSON.stringify({
                source: new URL(musicAudio.src, window.location.href).pathname,
                currentTime: musicAudio.currentTime,
                shouldPlay,
            }));
        } catch (error) {
            console.error('Wedding music playback state could not be saved.', error);
        }
    }

    function handleMusicPlaybackError(error) {
        const wasBlocked = error instanceof DOMException && error.name === 'NotAllowedError';
        setMusicStatus(wasBlocked
            ? 'Playback was blocked. Tap the record to continue the wedding song.'
            : 'The wedding song could not be loaded. Tap the record to try again.');
        if (!wasBlocked) {
            console.error('Wedding music could not be played.', error);
        }
        syncMusicDisc();
    }

    function playWeddingMusic() {
        if (musicAudio.paused) {
            shouldPlay = true;
            savePlaybackState();
            try {
                const playPromise = musicAudio.play();
                if (playPromise && typeof playPromise.catch === 'function') {
                    playPromise.then(() => setMusicStatus('')).catch(handleMusicPlaybackError);
                }
            } catch (error) {
                handleMusicPlaybackError(error);
            }
        }
    }

    function resumeMusicWhenVideoStops() {
        const videoIsPlaying = weddingVideos.some((video) => !video.paused && !video.ended);
        if (resumeMusicAfterVideo && !videoIsPlaying) {
            resumeMusicAfterVideo = false;
            playWeddingMusic();
        }
    }

    function toggleWeddingMusic() {
        if (musicAudio.paused || musicAudio.ended) {
            playWeddingMusic();
        } else {
            shouldPlay = false;
            musicAudio.pause();
            setMusicStatus('');
            savePlaybackState();
        }
        syncMusicDisc();
    }

    function restorePlaybackState() {
        let savedState;
        try {
            const storedState = sessionStorage.getItem(storageKey);
            savedState = storedState ? JSON.parse(storedState) : null;
        } catch (error) {
            console.error('Wedding music playback state could not be restored.', error);
            return;
        }
        if (!savedState || savedState.source !== new URL(musicAudio.src, window.location.href).pathname) {
            return;
        }

        shouldPlay = savedState.shouldPlay === true;
        const restoreTime = () => {
            if (Number.isFinite(savedState.currentTime) && savedState.currentTime > 0) {
                const latestTime = Number.isFinite(musicAudio.duration)
                    ? Math.min(savedState.currentTime, Math.max(0, musicAudio.duration - 0.1))
                    : savedState.currentTime;
                musicAudio.currentTime = latestTime;
            }
            if (shouldPlay) {
                playWeddingMusic();
            }
        };

        if (musicAudio.readyState >= 1) {
            restoreTime();
        } else {
            musicAudio.addEventListener('loadedmetadata', restoreTime, { once: true });
            musicAudio.preload = 'metadata';
            musicAudio.load();
        }
    }

    musicDisc.addEventListener('click', toggleWeddingMusic);
    musicAudio.addEventListener('play', () => {
        shouldPlay = true;
        setMusicStatus('');
        syncMusicDisc();
        savePlaybackState();
    });
    musicAudio.addEventListener('pause', syncMusicDisc);
    weddingVideos.forEach((video) => {
        video.addEventListener('play', () => {
            if (!musicAudio.paused && !musicAudio.ended) {
                resumeMusicAfterVideo = true;
                musicAudio.pause();
            }
        });
        video.addEventListener('pause', resumeMusicWhenVideoStops);
        video.addEventListener('ended', resumeMusicWhenVideoStops);
    });
    musicAudio.addEventListener('timeupdate', () => {
        const now = Date.now();
        if (now - lastSavedAt >= 1000) {
            lastSavedAt = now;
            savePlaybackState();
        }
    });
    window.addEventListener('pagehide', savePlaybackState);
    window.addEventListener('pageshow', (event) => {
        if (event.persisted && shouldPlay) {
            playWeddingMusic();
        }
    });
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') {
            savePlaybackState();
        }
    });

    window.playWeddingMusic = playWeddingMusic;
    musicAudio.preload = 'none';
    syncMusicDisc();
    restorePlaybackState();
})();
