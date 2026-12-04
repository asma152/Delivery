<audio id="scan-ok-sound" preload="auto" src="{{ asset('sounds/scan-ok.mp3') }}"></audio>
<audio id="scan-error-sound" preload="auto" src="{{ asset('sounds/scan-error.mp3') }}"></audio>

<script>
(function () {
    const shouldPlayOk = @json(session()->has('success'));
    const shouldPlayError = @json(session()->has('error') || $errors->any());

    function playAudio(id) {
        const audio = document.getElementById(id);
        if (!audio) return;

        audio.pause();
        audio.currentTime = 0;
        audio.volume = 1;
        audio.play().catch(() => {});
    }

    function playPendingSound() {
        if (shouldPlayError) {
            playAudio('scan-error-sound');
        } else if (shouldPlayOk) {
            playAudio('scan-ok-sound');
        }

        document.removeEventListener('click', playPendingSound, true);
        document.removeEventListener('keydown', playPendingSound, true);
        document.removeEventListener('touchstart', playPendingSound, true);
    }

    document.addEventListener('DOMContentLoaded', function () {
        setTimeout(playPendingSound, 150);

        document.addEventListener('click', playPendingSound, true);
        document.addEventListener('keydown', playPendingSound, true);
        document.addEventListener('touchstart', playPendingSound, true);
    });

    window.playIzoScanOk = function () {
        playAudio('scan-ok-sound');
    };

    window.playIzoScanError = function () {
        playAudio('scan-error-sound');
    };
})();
</script>