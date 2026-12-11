(() => {
    'use strict';

    const config = window.WEDDING || {};
    const form = document.getElementById('rsvp-form');
    const status = document.getElementById('form-status');
    const submitButton = form.querySelector('[type="submit"]');
    const guestCountInput = form.elements.guestCount;
    const attendanceInput = form.elements.attendance;
    const additionalGuestsWrap = document.getElementById('additional-guests-wrap');
    const additionalGuests = document.getElementById('additional-guests');
    const guestCountField = document.getElementById('guest-count-field');
    const rsvpSuccess = document.getElementById('rsvp-success');
    const guestNameInput = document.getElementById('guest-name-input');
    const guestNameSuggestions = document.getElementById('guest-name-suggestions');
    const guestSeatDetails = document.getElementById('guest-seat-details');
    const weddingVideo = document.querySelector('.video-frame video');
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const networkConnection = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
    const conserveData = Boolean(networkConnection && (
        networkConnection.saveData
        || networkConnection.effectiveType === 'slow-2g'
        || networkConnection.effectiveType === '2g'
        || (Number.isFinite(networkConnection.downlink) && networkConnection.downlink > 0 && networkConnection.downlink < 1.5)
    ));
    let isSubmitting = false;
    let invitedNames = [];
    let activeSuggestionIndex = -1;
    let submissionId = createSubmissionId();

    if (weddingVideo) {
        weddingVideo.muted = false;
        weddingVideo.volume = 1;
    }

    function preloadVideo(video) {
        if (!video || video.dataset.preloadStarted === 'true') {
            return;
        }
        video.dataset.preloadStarted = 'true';
        video.preload = 'metadata';
        video.load();
    }

    if ('IntersectionObserver' in window) {
        const videoPreloader = new IntersectionObserver((entries, observer) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    preloadVideo(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        }, { rootMargin: conserveData ? '0px' : '350px 0px' });

        document.querySelectorAll('video').forEach((video) => videoPreloader.observe(video));
    }

    function updateGuestSeatDetails() {
        if (!guestSeatDetails) {
            return;
        }
        const exactName = guestNameInput.value.trim().toLocaleLowerCase();
        const guest = invitedNames.find((item) =>
            item.guest_name.toLocaleLowerCase() === exactName
        );
        if (!guest) {
            guestSeatDetails.hidden = true;
            guestSeatDetails.querySelector('.guest-seat-table').textContent = '';
            return;
        }
        guestSeatDetails.querySelector('.guest-seat-table').textContent = guest.table_name;
        guestSeatDetails.hidden = false;
    }

    function closeGuestSuggestions() {
        guestNameSuggestions.hidden = true;
        guestNameInput.setAttribute('aria-expanded', 'false');
        guestNameInput.removeAttribute('aria-activedescendant');
        activeSuggestionIndex = -1;
    }

    function chooseGuestSuggestion(name) {
        guestNameInput.value = name;
        closeGuestSuggestions();
        updateGuestSeatDetails();
        guestNameInput.focus();
    }

    function renderGuestSuggestions() {
        const query = guestNameInput.value.trim().toLocaleLowerCase();
        guestNameSuggestions.replaceChildren();
        activeSuggestionIndex = -1;
        if (query === '') {
            closeGuestSuggestions();
            return;
        }
        const matches = invitedNames
            .filter((guest) => guest.guest_name.toLocaleLowerCase().startsWith(query))
            .slice(0, 8);
        if (matches.length === 0) {
            closeGuestSuggestions();
            return;
        }
        matches.forEach((guest, index) => {
            const option = document.createElement('button');
            option.type = 'button';
            option.className = 'guest-name-suggestion';
            option.id = `guest-name-suggestion-${index}`;
            option.setAttribute('role', 'option');
            option.innerHTML = `<strong>${escapeSuggestionText(guest.guest_name)}</strong>`;
            option.addEventListener('mousedown', (event) => event.preventDefault());
            option.addEventListener('click', () => chooseGuestSuggestion(guest.guest_name));
            guestNameSuggestions.append(option);
        });
        guestNameSuggestions.hidden = false;
        guestNameInput.setAttribute('aria-expanded', 'true');
    }

    function escapeSuggestionText(value) {
        const element = document.createElement('span');
        element.textContent = value;
        return element.innerHTML;
    }

    guestNameInput.addEventListener('input', () => {
        renderGuestSuggestions();
        updateGuestSeatDetails();
    });
    guestNameInput.addEventListener('keydown', (event) => {
        const options = Array.from(guestNameSuggestions.querySelectorAll('[role="option"]'));
        if (event.key === 'ArrowDown' && options.length > 0) {
            event.preventDefault();
            activeSuggestionIndex = (activeSuggestionIndex + 1) % options.length;
        } else if (event.key === 'ArrowUp' && options.length > 0) {
            event.preventDefault();
            activeSuggestionIndex = (activeSuggestionIndex - 1 + options.length) % options.length;
        } else if (event.key === 'Enter' && activeSuggestionIndex >= 0) {
            event.preventDefault();
            options[activeSuggestionIndex].click();
            return;
        } else if (event.key === 'Escape') {
            closeGuestSuggestions();
            return;
        } else {
            return;
        }
        options.forEach((option, index) => option.classList.toggle('is-active', index === activeSuggestionIndex));
        if (activeSuggestionIndex >= 0) {
            const activeOption = options[activeSuggestionIndex];
            guestNameInput.setAttribute('aria-activedescendant', activeOption.id);
            activeOption.scrollIntoView({ block: 'nearest' });
        }
    });
    document.addEventListener('click', (event) => {
        if (!guestNameInput.contains(event.target) && !guestNameSuggestions.contains(event.target)) {
            closeGuestSuggestions();
        }
    });
    fetch('api/invited-guests.php', { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then((response) => response.ok ? response.json() : Promise.reject(new Error('Guest suggestions unavailable')))
        .then((data) => {
            invitedNames = Array.isArray(data.guests) ? data.guests : [];
        })
        .catch(() => {
            invitedNames = [];
        });

    function createSubmissionId() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (character) => {
            const random = Math.random() * 16 | 0;
            return (character === 'x' ? random : (random & 0x3 | 0x8)).toString(16);
        });
    }

    function showScreen(screenId, updateUrl = true) {
        const target = document.getElementById(screenId);
        if (!target || !target.classList.contains('screen')) {
            return;
        }
        if (updateUrl && window.location.hash !== `#${screenId}`) {
            window.history.pushState(null, '', `#${screenId}`);
        }
        if (target.id === 'opening-screen') {
            target.classList.remove('is-opening');
            const dateBook = document.getElementById('date-book');
            if (dateBook) {
                dateBook.classList.remove('is-open');
                dateBook.dataset.currentPage = '-1';
                dateBook.setAttribute('aria-expanded', 'false');
                dateBook.setAttribute('aria-label', 'Open the wedding storybook. Press Enter or Space to open.');
                dateBook.querySelectorAll('[data-book-page]').forEach((page) => {
                    page.hidden = true;
                    page.classList.remove('is-turned');
                });
                dateBook.querySelectorAll('video').forEach((video) => video.pause());
            }
        }
        document.querySelectorAll('#experience > .screen').forEach((screen) => {
            const isTarget = screen === target;
            screen.hidden = !isTarget;
            screen.classList.toggle('is-active', isTarget);
        });
        target.scrollTop = 0;
        window.scrollTo({ top: 0, behavior: prefersReducedMotion ? 'auto' : 'smooth' });
    }

    function openInvitation() {
        const openingScreen = document.getElementById('opening-screen');
        const experience = document.getElementById('experience');
        if (!openingScreen || !experience || openingScreen.classList.contains('is-opening')) {
            return;
        }
        openingScreen.classList.add('is-opening');
        window.playWeddingMusic?.();
        if (prefersReducedMotion) {
            showScreen('invitation-screen');
            return;
        }

        showScreen('invitation-screen');
        experience.classList.add('is-revealing');
        window.setTimeout(() => experience.classList.remove('is-revealing'), 920);
    }

    document.getElementById('open-invitation')?.addEventListener('click', openInvitation);
    function resolveLocationTarget(targetId) {
        return document.getElementById(targetId === 'rsvp-screen' ? 'details-rsvp' : targetId);
    }

    function showLocationTarget() {
        const targetId = window.location.hash.slice(1);
        const target = resolveLocationTarget(targetId);
        const screen = target?.classList.contains('screen') ? target : target?.closest('.screen');
        if (!screen) {
            return;
        }
        showScreen(screen.id, false);
        if (target !== screen) {
            target.scrollIntoView({ behavior: prefersReducedMotion ? 'auto' : 'smooth' });
        }
    }

    document.querySelectorAll('a[href^="#"]').forEach((link) => {
        link.addEventListener('click', (event) => {
            const targetId = link.hash.slice(1);
            const target = resolveLocationTarget(targetId);
            const requestedScreenId = link.dataset.screen === 'rsvp-screen' ? 'details-screen' : link.dataset.screen;
            const screenId = requestedScreenId || (target?.classList.contains('screen')
                ? target.id
                : target?.closest('.screen')?.id);
            if (!screenId || !document.getElementById(screenId)?.classList.contains('screen')) {
                return;
            }
            event.preventDefault();
            showScreen(screenId, false);
            if (window.location.hash !== `#${targetId}`) {
                window.history.pushState(null, '', `#${targetId}`);
            }
            if (target && target.id !== screenId) {
                target.scrollIntoView({ behavior: prefersReducedMotion ? 'auto' : 'smooth' });
            }
        });
    });
    window.addEventListener('hashchange', showLocationTarget);
    window.addEventListener('popstate', showLocationTarget);
    showLocationTarget();

    const dateBook = document.getElementById('date-book');
    if (dateBook) {
        const pages = Array.from(dateBook.querySelectorAll('[data-book-page]'));
        const cover = dateBook.querySelector('.date-book-cover');
        if (pages.length === 0 || !cover) {
            throw new Error('The wedding storybook is missing its pages or cover.');
        }

        const updateDateBookState = (pageIndex) => {
            if (!Number.isInteger(pageIndex) || pageIndex < -1 || pageIndex >= pages.length) {
                throw new Error('The wedding storybook page index is invalid.');
            }
            const isOpen = pageIndex >= 0;
            dateBook.dataset.currentPage = String(pageIndex);
            dateBook.classList.toggle('is-open', isOpen);
            dateBook.setAttribute('aria-expanded', String(isOpen));
            dateBook.setAttribute(
                'aria-label',
                isOpen
                    ? `Wedding storybook page ${pageIndex + 1} of ${pages.length}. Press Enter or Space to ${pageIndex === pages.length - 1 ? 'close the book' : `turn to page ${pageIndex + 2}`}.`
                    : 'Open the wedding storybook. Press Enter or Space to open.'
            );
        };

        cover.addEventListener('transitionend', (event) => {
            if (event.target !== cover || event.propertyName !== 'transform' || dateBook.dataset.currentPage !== '-1') {
                return;
            }
            pages.forEach((page) => {
                page.hidden = true;
                page.classList.remove('is-turned');
            });
        });

        dateBook.querySelectorAll('video').forEach((video) => {
            video.addEventListener('click', (event) => event.stopPropagation());
        });

        dateBook.addEventListener('keydown', (event) => {
            if (event.target !== dateBook || (event.key !== 'Enter' && event.key !== ' ')) {
                return;
            }
            event.preventDefault();
            dateBook.click();
        });

        dateBook.addEventListener('click', () => {
            const currentPage = Number(dateBook.dataset.currentPage);
            if (!Number.isInteger(currentPage) || currentPage < -1 || currentPage >= pages.length) {
                throw new Error('The wedding storybook page index is invalid.');
            }

            if (currentPage === -1) {
                pages.forEach((page) => {
                    page.hidden = true;
                    page.classList.remove('is-turned');
                });
                pages[0].hidden = false;
                updateDateBookState(0);
                return;
            }

            pages[currentPage].classList.add('is-turned');
            if (currentPage === pages.length - 1) {
                dateBook.querySelectorAll('video').forEach((video) => video.pause());
                updateDateBookState(-1);
                return;
            }

            const nextPage = currentPage + 1;
            pages[nextPage].hidden = false;
            updateDateBookState(nextPage);
        });
    }

    function updateCountdown() {
        const values = {
            days: document.querySelector('[data-countdown="days"]'),
            hours: document.querySelector('[data-countdown="hours"]'),
            minutes: document.querySelector('[data-countdown="minutes"]'),
            seconds: document.querySelector('[data-countdown="seconds"]'),
        };
        if (Object.values(values).some((element) => !element)) {
            return;
        }
        const target = new Date(`${config.date || ''} ${config.time || '12:00 am'}`);
        if (Number.isNaN(target.getTime())) {
            Object.values(values).forEach((element) => { element.textContent = '—'; });
            return;
        }
        const remaining = Math.max(0, target.getTime() - Date.now());
        const totalSeconds = Math.floor(remaining / 1000);
        values.days.textContent = String(Math.floor(totalSeconds / 86400));
        values.hours.textContent = String(Math.floor((totalSeconds % 86400) / 3600)).padStart(2, '0');
        values.minutes.textContent = String(Math.floor((totalSeconds % 3600) / 60)).padStart(2, '0');
        values.seconds.textContent = String(totalSeconds % 60).padStart(2, '0');
    }

    updateCountdown();
    window.setInterval(updateCountdown, 1000);

    const revealSections = document.querySelectorAll('.reveal-on-scroll');
    if (prefersReducedMotion || !('IntersectionObserver' in window)) {
        revealSections.forEach((section) => section.classList.add('is-revealed'));
    } else {
        const revealObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-revealed');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });
        revealSections.forEach((section) => revealObserver.observe(section));
    }

    function renderAdditionalGuestInputs() {
        const count = Number.parseInt(guestCountInput.value, 10);
        const isDeclining = attendanceInput.value === 'declines';
        const extraCount = isDeclining ? 0 : Math.max(0, Math.min(Number.isFinite(count) ? count : 1, Number(config.max_guests) || 1) - 1);
        const existingNames = Array.from(additionalGuests.querySelectorAll('input'), (input) => input.value);
        additionalGuests.replaceChildren();
        guestCountField.hidden = isDeclining;
        guestCountInput.disabled = isDeclining;
        additionalGuestsWrap.hidden = isDeclining || extraCount === 0;
        if (isDeclining) {
            guestCountInput.value = '1';
        } else if (Number.parseInt(guestCountInput.value, 10) < 1) {
            guestCountInput.value = '1';
        } else if (Number.parseInt(guestCountInput.value, 10) > 2) {
            guestCountInput.value = '2';
        }
        for (let index = 0; index < extraCount; index += 1) {
            const label = document.createElement('label');
            label.className = 'form-field extra-guest-field guest-name-autocomplete';
            const inputId = `companion-name-input-${index}`;
            const suggestionsId = `companion-name-suggestions-${index}`;
            const fieldLabel = document.createElement('span');
            fieldLabel.className = 'field-label';
            fieldLabel.textContent = 'Companion name';
            label.append(fieldLabel);
            const input = document.createElement('input');
            input.id = inputId;
            input.name = 'additionalGuestNames[]';
            input.type = 'text';
            input.maxLength = 120;
            input.required = true;
            input.value = existingNames[index] || '';
            input.autocomplete = 'off';
            input.setAttribute('aria-label', 'Companion name');
            input.setAttribute('role', 'combobox');
            input.setAttribute('aria-expanded', 'false');
            input.setAttribute('aria-controls', suggestionsId);
            input.setAttribute('aria-autocomplete', 'list');
            label.append(input);
            const suggestions = document.createElement('div');
            suggestions.id = suggestionsId;
            suggestions.className = 'guest-name-suggestions';
            suggestions.setAttribute('role', 'listbox');
            suggestions.hidden = true;
            label.append(suggestions);
            additionalGuests.append(label);
            attachCompanionAutocomplete(input, suggestions);
        }
    }

    function attachCompanionAutocomplete(input, suggestions) {
        let activeIndex = -1;

        function closeSuggestions() {
            suggestions.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            activeIndex = -1;
        }

        function renderSuggestions() {
            const query = input.value.trim().toLocaleLowerCase();
            suggestions.replaceChildren();
            activeIndex = -1;
            if (query === '') {
                closeSuggestions();
                return;
            }
            const matches = invitedNames
                .filter((guest) => guest.guest_name.toLocaleLowerCase().startsWith(query))
                .slice(0, 8);
            if (matches.length === 0) {
                closeSuggestions();
                return;
            }
            matches.forEach((guest, index) => {
                const option = document.createElement('button');
                option.type = 'button';
                option.className = 'guest-name-suggestion';
                option.id = `${suggestions.id}-option-${index}`;
                option.setAttribute('role', 'option');
                option.innerHTML = `<strong>${escapeSuggestionText(guest.guest_name)}</strong>`;
                option.addEventListener('mousedown', (event) => event.preventDefault());
                option.addEventListener('click', () => {
                    input.value = guest.guest_name;
                    closeSuggestions();
                    input.focus();
                });
                suggestions.append(option);
            });
            suggestions.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        }

        input.addEventListener('input', renderSuggestions);
        input.addEventListener('blur', () => window.setTimeout(closeSuggestions, 100));
        input.addEventListener('keydown', (event) => {
            const options = Array.from(suggestions.querySelectorAll('[role="option"]'));
            if (event.key === 'ArrowDown' && options.length > 0) {
                event.preventDefault();
                activeIndex = (activeIndex + 1) % options.length;
            } else if (event.key === 'ArrowUp' && options.length > 0) {
                event.preventDefault();
                activeIndex = (activeIndex - 1 + options.length) % options.length;
            } else if (event.key === 'Enter' && activeIndex >= 0) {
                event.preventDefault();
                options[activeIndex].click();
                return;
            } else if (event.key === 'Escape') {
                closeSuggestions();
                return;
            } else {
                return;
            }
            options.forEach((option, index) => option.classList.toggle('is-active', index === activeIndex));
            if (activeIndex >= 0) {
                input.setAttribute('aria-activedescendant', options[activeIndex].id);
                options[activeIndex].scrollIntoView({ block: 'nearest' });
            }
        });
    }

    guestCountInput.addEventListener('input', renderAdditionalGuestInputs);
    attendanceInput.addEventListener('change', renderAdditionalGuestInputs);
    renderAdditionalGuestInputs();
    document.getElementById('rsvp-success-close')?.addEventListener('click', () => {
        rsvpSuccess.hidden = true;
        form.reset();
        if (guestSeatDetails) {
            guestSeatDetails.hidden = true;
            guestSeatDetails.querySelector('.guest-seat-table').textContent = '';
        }
        submissionId = createSubmissionId();
        renderAdditionalGuestInputs();
    });

    function clearErrors() {
        form.querySelectorAll('.field-error').forEach((element) => {
            element.textContent = '';
            element.closest('.form-field, fieldset')?.classList.remove('has-error');
        });
        status.textContent = '';
        status.className = 'form-status';
    }

    function displayFieldErrors(errors) {
        clearErrors();
        Object.entries(errors).forEach(([field, message]) => {
            const error = form.querySelector(`[data-error-for="${field}"]`);
            if (error) {
                error.textContent = message;
                error.closest('.form-field, fieldset')?.classList.add('has-error');
            }
        });
    }

    function validateForm(data) {
        const errors = {};
        if (!data.guestName.trim()) {
            errors.guestName = 'Please enter your invited full name.';
        }
        if (!['accepts', 'declines'].includes(data.attendance)) {
            errors.attendance = 'Please confirm whether you can attend.';
        }
        if (data.attendance === 'accepts'
            && (!Number.isInteger(data.guestCount) || data.guestCount < 1 || data.guestCount > 2)) {
            errors.guestCount = 'Please choose 1 or 2 guests (yourself and one companion).';
        }
        if (data.attendance === 'accepts' && data.additionalGuestNames.some((name) => !name.trim())) {
            errors.additionalGuestNames = 'Please enter your companion’s name.';
        }
        return errors;
    }

    function formData() {
        return {
            guestName: form.elements.guestName.value,
            attendance: attendanceInput.value,
            guestCount: attendanceInput.value === 'declines' ? 1 : Number.parseInt(guestCountInput.value, 10),
            additionalGuestNames: attendanceInput.value === 'declines'
                ? []
                : Array.from(additionalGuests.querySelectorAll('input')).map((input) => input.value),
            contact: form.elements.contact.value,
            message: form.elements.message.value,
            website: form.elements.website.value,
            submissionId,
        };
    }

    function setSubmitting(submitting) {
        isSubmitting = submitting;
        submitButton.disabled = submitting;
        submitButton.classList.toggle('is-loading', submitting);
        submitButton.querySelector('.submit-label').textContent = submitting ? 'SENDING…' : 'SEND RSVP';
        form.setAttribute('aria-busy', submitting ? 'true' : 'false');
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (isSubmitting) {
            return;
        }
        clearErrors();
        const data = formData();
        const clientErrors = validateForm(data);
        if (Object.keys(clientErrors).length > 0) {
            displayFieldErrors(clientErrors);
            form.querySelector('.has-error input, .has-error select, .has-error [type="radio"]')?.focus();
            return;
        }

        setSubmitting(true);
        try {
            const response = await fetch('api/rsvp.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(data),
                credentials: 'same-origin',
            });
            let result;
            try {
                result = await response.json();
            } catch {
                throw new Error('The server returned an unreadable response. Please try again.');
            }
            if (!response.ok || result.success !== true) {
                if (response.status === 422 && result.fields) {
                    displayFieldErrors(result.fields);
                    status.textContent = result.error || 'Please review the highlighted fields.';
                    status.classList.add('form-status--error');
                    form.querySelector('.has-error input, .has-error select, .has-error [type="radio"]')?.focus();
                    return;
                }
                throw new Error(result.error || 'We could not save your response. Please try again.');
            }
            rsvpSuccess.querySelector('.rsvp-success-message').textContent = data.attendance === 'accepts'
                ? 'Your response has been received.'
                : 'Thank you for letting the couple know.';
            rsvpSuccess.querySelector('.rsvp-success-welcome').textContent = data.attendance === 'accepts'
                ? `Welcome, ${result.guest_name || data.guestName}!`
                : '';
            rsvpSuccess.hidden = false;
            rsvpSuccess.scrollIntoView({ behavior: prefersReducedMotion ? 'auto' : 'smooth', block: 'center' });
        } catch (error) {
            status.textContent = error instanceof Error ? error.message : 'We could not save your response. Please try again.';
            status.classList.add('form-status--error');
        } finally {
            setSubmitting(false);
        }
    });
})();
