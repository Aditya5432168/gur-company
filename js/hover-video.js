const supportsHoverPlayback = window.matchMedia("(hover: hover)").matches;

document.querySelectorAll(".hover-play-video").forEach(video => {
    const playVideo = () => {
        const playback = video.play();

        if (playback) {
            playback.catch(error => {
                console.error("Could not play the video.", error);
            });
        }
    };

    const togglePlayback = () => {
        if (video.paused) {
            playVideo();
        } else {
            video.pause();
        }
    };

    video.addEventListener("play", () => {
        video.setAttribute("aria-label", "Pause recipe video");
        video.setAttribute("aria-pressed", "true");
    });

    video.addEventListener("pause", () => {
        video.setAttribute("aria-label", "Play recipe video");
        video.setAttribute("aria-pressed", "false");
    });

    if (supportsHoverPlayback) {
        video.addEventListener("mouseenter", () => {
            playVideo();
        });

        video.addEventListener("mouseleave", () => {
            video.pause();
            video.currentTime = 0;
        });
    } else {
        video.addEventListener("click", togglePlayback);
    }

    video.addEventListener("keydown", event => {
        if (event.key === " " || event.key === "Enter") {
            event.preventDefault();
            togglePlayback();
        }
    });
});
