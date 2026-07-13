(function () {
    const playerEl = document.getElementById('player');
    if (!playerEl || typeof Plyr === 'undefined') return;

    const player = new Plyr('#player', {
        controls: ['play-large', 'play', 'progress', 'current-time', 'mute', 'volume', 'captions', 'settings', 'fullscreen'],
        settings: ['captions', 'quality', 'speed'],
        seekTime: 10
    });

    document.querySelectorAll('.stream-btn').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            const fileUrl = e.currentTarget.dataset.file;
            const filename = e.currentTarget.dataset.filename;
            const storageKey = `playback_${filename}`;
            const lastTime = localStorage.getItem(storageKey) || 0;

            player.source = {
                type: 'video',
                sources: [{ src: fileUrl, type: 'video/mp4' }]
            };
            player.once('loadeddata', () => {
                player.currentTime = parseFloat(lastTime);
                player.play();
            });

            player.on('timeupdate', () => {
                localStorage.setItem(storageKey, player.currentTime);
            });

            player.on('ended', () => {
                localStorage.removeItem(storageKey);
            });
        });
    });

    const subtitleInput = document.getElementById('subtitleInput');
    if (subtitleInput) {
        subtitleInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file && (file.name.endsWith('.vtt') || file.name.endsWith('.srt'))) {
                const url = URL.createObjectURL(file);
                player.source = {
                    ...player.source,
                    tracks: [{ kind: 'captions', label: file.name, src: url, default: true }]
                };
                Swal.fire('Success', 'Subtitles added!', 'success');
            } else {
                Swal.fire('Error', 'Please select a .vtt or .srt file', 'error');
            }
        });
    }
})();
