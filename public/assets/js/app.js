document.addEventListener('DOMContentLoaded', () => {
    const updateCourseProgressUI = (data) => {
        if (data.progress === undefined) {
            return;
        }

        const bar = document.querySelector('[data-course-progress-bar]');
        const label = document.querySelector('[data-course-progress-label]');

        if (bar) {
            bar.style.width = `${data.progress}%`;
        }

        if (label) {
            label.textContent = `${data.progress}% completado`;
        }

        if (data.completed && data.video_id !== undefined) {
            const badge = document.querySelector(`[data-outline-status="${data.video_id}"]`);
            const slot = document.querySelector(`[data-outline-slot="${data.video_id}"]`);

            if (badge) {
                badge.className = 'badge success';
                badge.textContent = 'Completado';
            } else if (slot) {
                slot.innerHTML = `<span class="badge success" data-outline-status="${data.video_id}">Completado</span>`;
            }

            if (data.next_video_id !== undefined && data.next_video_id !== null) {
                const nextSlot = document.querySelector(`[data-outline-slot="${data.next_video_id}"]`);
                const nextLink = document.querySelector('[data-auto-progress-form]')?.dataset.nextVideoUrl || '';

                if (nextSlot && nextLink) {
                    nextSlot.innerHTML = `<a class="btn btn-soft" href="${nextLink}">Abrir</a>`;
                }
            }
        }
    };

    const submitProgressForm = async (form, overrides = {}, options = {}) => {
        const formData = new FormData(form);
        const target = form.getAttribute('action');

        Object.entries(overrides).forEach(([key, value]) => {
            formData.set(key, `${value}`);
        });

        try {
            const response = await fetch(target, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                keepalive: options.keepalive === true,
            });

            const data = await response.json();
            data.__ok = response.ok;
            updateCourseProgressUI(data);
            return data;
        } catch (error) {
            if (!options.quiet) {
                console.error(error);
            }

            return null;
        }
    };

    const navToggle = document.querySelector('[data-mobile-menu-toggle]');
    const navLinks = document.querySelector('[data-mobile-menu]');

    if (navToggle && navLinks) {
        navToggle.addEventListener('click', () => {
            navLinks.classList.toggle('is-open');
        });
    }

    document.querySelectorAll('[data-dismiss-alert]').forEach((button) => {
        button.addEventListener('click', () => {
            const alert = button.closest('.alert');
            if (alert) {
                alert.remove();
            }
        });
    });

    document.querySelectorAll('[data-progress-form]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            await submitProgressForm(form);
        });
    });

    const autoProgressForm = document.querySelector('[data-auto-progress-form]');
    const videoPlayer = document.querySelector('[data-video-player]');

    if (autoProgressForm && videoPlayer instanceof HTMLVideoElement) {
        const lastPositionInput = autoProgressForm.querySelector('[name="last_position_seconds"]');
        const durationInput = autoProgressForm.querySelector('[name="duration_seconds"]');
        const completedInput = autoProgressForm.querySelector('[name="completed"]');
        const continuePanel = document.querySelector('[data-video-continue-panel]');
        const continueCopy = document.querySelector('[data-video-continue-copy]');
        const guardAlert = document.querySelector('[data-video-guard-alert]');
        const guardText = document.querySelector('[data-video-guard-text]');
        const resumeSeconds = Number(videoPlayer.dataset.resumeSeconds || 0);
        const maxWatchedSeconds = Number(videoPlayer.dataset.maxWatchedSeconds || resumeSeconds || 0);
        const autoplayEnabled = videoPlayer.dataset.autoplay === '1';
        const lockedPlayback = videoPlayer.dataset.lockedPlayback === '1';
        const nextVideoUrl = autoProgressForm.dataset.nextVideoUrl || '';
        let syncInFlight = false;
        let completionTriggered = false;
        let lastHeartbeatSecond = maxWatchedSeconds;
        let furthestAllowedSecond = maxWatchedSeconds;
        let suppressSeekGuard = false;
        let guardTimeoutId = null;

        const showGuardMessage = (message) => {
            if (!guardAlert || !guardText) {
                return;
            }

            guardText.textContent = message;
            guardAlert.classList.remove('hidden');

            if (guardTimeoutId) {
                window.clearTimeout(guardTimeoutId);
            }

            guardTimeoutId = window.setTimeout(() => {
                guardAlert.classList.add('hidden');
            }, 2800);
        };

        const revealContinuePanel = () => {
            if (!continuePanel) {
                return;
            }

            continuePanel.classList.remove('hidden');

            if (continueCopy) {
                continueCopy.textContent = nextVideoUrl
                    ? 'Ya puedes continuar con el siguiente contenido.'
                    : 'Ya puedes avanzar al siguiente paso del curso.';
            }
        };

        const syncProgress = async (completed = false, options = {}) => {
            if (syncInFlight) {
                return null;
            }

            const currentSeconds = Math.max(0, Math.floor(videoPlayer.currentTime || 0));

            if (lastPositionInput) {
                lastPositionInput.value = `${currentSeconds}`;
            }

            if (durationInput) {
                durationInput.value = `${Math.max(0, Math.floor(videoPlayer.duration || 0))}`;
            }

            if (completedInput) {
                completedInput.value = completed ? '1' : '0';
            }

            syncInFlight = true;
            const result = await submitProgressForm(
                autoProgressForm,
                {
                    last_position_seconds: currentSeconds,
                    duration_seconds: Math.max(0, Math.floor(videoPlayer.duration || 0)),
                    completed: completed ? 1 : 0,
                },
                options
            );
            syncInFlight = false;

            if (result && result.error) {
                if (completed) {
                    completionTriggered = false;
                }

                showGuardMessage(result.error);
            }

            return result;
        };

        videoPlayer.addEventListener('loadedmetadata', () => {
            furthestAllowedSecond = Math.max(furthestAllowedSecond, resumeSeconds);

            if (resumeSeconds > 0 && videoPlayer.duration && resumeSeconds < Math.max(0, videoPlayer.duration - 3)) {
                videoPlayer.currentTime = resumeSeconds;
            }

            if (durationInput) {
                durationInput.value = `${Math.max(0, Math.floor(videoPlayer.duration || 0))}`;
            }

            if (autoplayEnabled) {
                videoPlayer.play().catch(() => {});
            }
        }, { once: true });

        videoPlayer.addEventListener('timeupdate', () => {
            const currentSeconds = Math.max(0, Math.floor(videoPlayer.currentTime || 0));

            if (currentSeconds > furthestAllowedSecond) {
                furthestAllowedSecond = currentSeconds;
            }

            if (!completionTriggered && currentSeconds - lastHeartbeatSecond >= 5) {
                lastHeartbeatSecond = currentSeconds;
                void syncProgress(false, { quiet: true });
            }
        });

        videoPlayer.addEventListener('seeking', () => {
            if (!lockedPlayback || completionTriggered || suppressSeekGuard) {
                return;
            }

            const requestedSecond = Math.max(0, videoPlayer.currentTime || 0);
            const allowedSecond = Math.max(resumeSeconds, furthestAllowedSecond);

            if (requestedSecond <= allowedSecond + 0.6) {
                return;
            }

            suppressSeekGuard = true;
            videoPlayer.currentTime = allowedSecond;
            window.setTimeout(() => {
                suppressSeekGuard = false;
            }, 0);

            showGuardMessage('No puedes adelantar el video. Debes reproducirlo completo para desbloquear el siguiente contenido.');
        });

        videoPlayer.addEventListener('pause', () => {
            if (!completionTriggered && !videoPlayer.ended && videoPlayer.currentTime > 0) {
                void syncProgress(false, { quiet: true });
            }
        });

        videoPlayer.addEventListener('ended', async () => {
            completionTriggered = true;
            const data = await syncProgress(true);

            if (data && data.progress !== undefined) {
                updateCourseProgressUI(data);
            }

            if (!data || data.error) {
                return;
            }

            revealContinuePanel();
        });

        window.addEventListener('pagehide', () => {
            if (completionTriggered) {
                return;
            }

            const currentSeconds = Math.max(0, Math.floor(videoPlayer.currentTime || 0));
            const formData = new FormData(autoProgressForm);

            formData.set('last_position_seconds', `${currentSeconds}`);
            formData.set('duration_seconds', `${Math.max(0, Math.floor(videoPlayer.duration || 0))}`);
            formData.set('completed', videoPlayer.ended ? '1' : '0');

            if (navigator.sendBeacon) {
                navigator.sendBeacon(autoProgressForm.action, formData);
            }
        });
    }

    document.querySelectorAll('[data-reorder-form]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            });

            const data = await response.json();
            if (data.ok) {
                window.location.reload();
            }
        });
    });

    document.querySelectorAll('[data-meter-fill] > span').forEach((bar) => {
        const targetWidth = bar.style.width || `${bar.getAttribute('data-width') || 0}%`;
        bar.style.width = '0%';

        window.requestAnimationFrame(() => {
            setTimeout(() => {
                bar.style.transition = 'width 800ms ease';
                bar.style.width = targetWidth;
            }, 120);
        });
    });
});
