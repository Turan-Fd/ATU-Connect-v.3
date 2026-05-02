const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

const savedTheme = localStorage.getItem('atu-theme') || 'light';
document.documentElement.dataset.theme = savedTheme;

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    }[char]));
}

function toast(message) {
    const node = document.createElement('div');
    node.className = 'toast';
    node.textContent = message;
    document.body.appendChild(node);
    setTimeout(() => node.remove(), 3200);
}

function absoluteUrl(path) {
    return new URL(path, window.location.href).toString();
}

async function postJson(url, payload) {
    const response = await fetch(url, {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
    });
    return response.json();
}

function initNotifications() {
    const notifyEnabled = localStorage.getItem('atu-notifications') !== 'off';
    if (notifyEnabled && 'Notification' in window && Notification.permission === 'default') {
        Notification.requestPermission();
    }

    const toggle = $('#notificationToggle');
    const panel = $('#notificationPanel');
    const count = $('#notificationCount');
    if (!toggle || !panel) return;

    async function loadNotifications(showBrowser = false) {
        panel.innerHTML = `
            <div class="notification-item notification-row">
                <span class="notification-icon skeleton-chip"></span>
                <span>
                    <div class="skeleton-line" style="width: 42%; margin-bottom: 8px;"></div>
                    <div class="skeleton-line" style="width: 88%;"></div>
                </span>
            </div>`;
        const response = await fetch('api/notifications.php');
        const data = await response.json();
        if (!data.ok) return;

        panel.innerHTML = data.items.length
            ? data.items.map((item) => `<a class="notification-item" href="${escapeHtml(item.url || 'notifications.php')}"><strong>${escapeHtml(item.type.replaceAll('_', ' '))}</strong><p>${escapeHtml(item.message)}</p></a>`).join('')
            : '<div class="notification-item">Hele bildiris yoxdur.</div>';
        panel.insertAdjacentHTML('beforeend', '<a class="notification-item all" href="notifications.php">Butun bildirisler</a>');
        count.textContent = '0';

        if (notifyEnabled && showBrowser && 'Notification' in window && Notification.permission === 'granted' && data.items[0]) {
            new Notification('ATU Connect', {body: data.items[0].message});
        }
    }

    toggle.addEventListener('click', async () => {
        panel.hidden = !panel.hidden;
        if (!panel.hidden) {
            await loadNotifications(false);
        }
    });

    setInterval(() => {
        if (document.hidden) {
            loadNotifications(true);
        }
    }, 20000);
}

function initModals() {
    $$('[data-modal-open]').forEach((button) => {
        button.addEventListener('click', () => {
            const modal = document.getElementById(button.dataset.modalOpen);
            if (!modal) return;
            modal.hidden = false;
            document.body.classList.add('modal-open');
        });
    });

    $$('[data-modal-close]').forEach((button) => {
        button.addEventListener('click', () => {
            const modal = button.closest('.modal-shell');
            if (!modal) return;
            modal.hidden = true;
            document.body.classList.remove('modal-open');
        });
    });
}

function initFeed() {
    const feed = $('#feed');
    if (!feed) return;

    let loading = false;
    let hasMore = true;
    let snapLock = false;
    let reelIndex = 0;
    const loader = $('#feedLoader');

    const mode = feed.dataset.mode || 'main';
    const sort = feed.dataset.sort || 'latest';
    const isTeamDeck = feed.classList.contains('teammate-stage');
    let touchStartY = 0;
    let touchStartX = 0;

    function cards() {
        return $$('.feed-card', feed);
    }

    function activeIndex() {
        const list = cards();
        if (!list.length) return -1;
        const center = window.innerHeight / 2;
        let best = 0;
        let bestDistance = Infinity;
        list.forEach((card, index) => {
            const rect = card.getBoundingClientRect();
            const distance = Math.abs((rect.top + rect.height / 2) - center);
            if (distance < bestDistance) {
                best = index;
                bestDistance = distance;
            }
        });
        return best;
    }

    function markActive() {
        const index = activeIndex();
        cards().forEach((card, cardIndex) => {
            const isActive = isTeamDeck ? cardIndex === 0 : cardIndex === index;
            card.classList.toggle('is-active-reel', isActive);
            card.classList.toggle('is-before-reel', !isTeamDeck && cardIndex < index);
            card.classList.toggle('is-after-reel', !isTeamDeck && cardIndex > index);
        });
    }

    function scrollToCard(index, direction = 1) {
        const list = cards();
        const nextIndex = Math.max(0, Math.min(list.length - 1, index));
        const target = list[nextIndex];
        if (!target) return;
        if (document.body.classList.contains('reel-mode-mobile')) {
            reelIndex = nextIndex;
            feed.style.transform = `translateY(${-100 * reelIndex}svh)`;
            target.classList.remove('enter-up', 'enter-down');
            target.classList.add(direction > 0 ? 'enter-up' : 'enter-down');
            window.setTimeout(() => {
                target.classList.remove('enter-up', 'enter-down');
                cards().forEach((card, cardIndex) => {
                    card.classList.toggle('is-active-reel', cardIndex === reelIndex);
                });
            }, 420);
            return;
        }
        target.classList.remove('enter-up', 'enter-down');
        target.classList.add(direction > 0 ? 'enter-up' : 'enter-down');
        target.scrollIntoView({behavior: 'smooth', block: 'center'});
        window.setTimeout(() => {
            target.classList.remove('enter-up', 'enter-down');
            markActive();
        }, 560);
    }

    function stepFeed(direction) {
        if (snapLock) return;
        snapLock = true;
        scrollToCard(activeIndex() + direction, direction);
        window.setTimeout(() => { snapLock = false; }, 620);
    }

    $('#reelNav')?.addEventListener('click', (event) => {
        const button = event.target.closest('[data-feed-nav]');
        if (!button) return;
        stepFeed(button.dataset.feedNav === 'up' ? -1 : 1);
    });

    if (feed.classList.contains('tiktok-feed')) {
        if (window.matchMedia('(max-width: 820px)').matches) {
            document.body.classList.add('reel-mode-mobile');
            feed.style.transform = 'translateY(0)';
        }
        markActive();
        window.addEventListener('scroll', () => window.requestAnimationFrame(markActive), {passive: true});
        window.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown' || event.key === 'PageDown') {
                event.preventDefault();
                stepFeed(1);
            }
            if (event.key === 'ArrowUp' || event.key === 'PageUp') {
                event.preventDefault();
                stepFeed(-1);
            }
        });
        if (window.matchMedia('(min-width: 821px)').matches) {
            feed.addEventListener('wheel', (event) => {
                if (Math.abs(event.deltaY) < 28) return;
                event.preventDefault();
                stepFeed(event.deltaY > 0 ? 1 : -1);
            }, {passive: false});
        } else {
            feed.addEventListener('touchstart', (event) => {
                touchStartY = event.touches[0]?.clientY || 0;
                touchStartX = event.touches[0]?.clientX || 0;
            }, {passive: true});
            feed.addEventListener('touchmove', (event) => {
                event.preventDefault();
            }, {passive: false});
            feed.addEventListener('touchend', (event) => {
                const touch = event.changedTouches[0];
                if (!touch) return;
                const deltaY = touchStartY - touch.clientY;
                const deltaX = touchStartX - touch.clientX;
                if (Math.abs(deltaY) < 38 || Math.abs(deltaY) < Math.abs(deltaX)) return;
                stepFeed(deltaY > 0 ? 1 : -1);
            }, {passive: true});
        }
    }
    if (isTeamDeck) {
        markActive();
    }

    feed.addEventListener('click', async (event) => {
        const join = event.target.closest('.js-join');
        const pass = event.target.closest('.js-pass');
        const complete = event.target.closest('.js-complete');
        const like = event.target.closest('.js-like');
        const favorite = event.target.closest('.js-favorite');
        const share = event.target.closest('.js-share');
        const slideButton = event.target.closest('[data-slide]');

        if (slideButton) {
            const slider = slideButton.closest('[data-slider]');
            const track = $('.media-track', slider);
            const slides = $$('.media-slide', slider);
            const current = Number(slider.dataset.index || '0');
            const next = Math.max(0, Math.min(slides.length - 1, current + Number(slideButton.dataset.slide)));
            slider.dataset.index = String(next);
            track.style.transform = `translateX(${-100 * next}%)`;
        }

        if (like) {
            const data = await postJson('api/post_interaction.php', {action: 'like', post_id: like.dataset.id});
            if (data.ok) {
                like.classList.toggle('is-liked', Boolean(data.liked));
                $('span', like).textContent = data.likes;
            }
        }

        if (favorite) {
            const data = await postJson('api/post_interaction.php', {action: 'favorite', post_id: favorite.dataset.id});
            if (data.ok) {
                favorite.classList.toggle('is-favorited', Boolean(data.favorited));
                toast(data.message || 'Yenilendi.');
            }
        }

        if (share) {
            const url = absoluteUrl(share.dataset.url);
            if (navigator.share) {
                await navigator.share({url}).catch(() => {});
            } else {
                await navigator.clipboard?.writeText(url);
                toast('Link kopyalandi.');
            }
        }

        if (join) {
            join.disabled = true;
            const data = await postJson('api/join_project.php', {post_id: join.dataset.id});
            toast(data.message || 'Istek gonderildi.');
            if (isTeamDeck) {
                const card = join.closest('.feed-card');
                card?.classList.add('swiped-right');
                setTimeout(() => {
                    card?.remove();
                    markActive();
                }, 320);
            } else {
                join.textContent = data.ok ? 'Gonderildi' : 'Qosul';
                join.disabled = data.ok;
            }
        }

        if (pass) {
            const card = pass.closest('.feed-card');
            card?.classList.add('swiped-left');
            setTimeout(() => {
                card?.remove();
                markActive();
            }, 320);
        }

        if (complete) {
            complete.disabled = true;
            const data = await postJson('api/mark_completed.php', {post_id: complete.dataset.id});
            toast(data.message || 'Yenilendi.');
            if (data.ok) {
                complete.textContent = 'Completed';
            } else {
                complete.disabled = false;
            }
        }
    });

    feed.addEventListener('scroll', async () => {
        if (loading || !hasMore || feed.scrollTop + feed.clientHeight < feed.scrollHeight - 220) return;
        loading = true;
        loader.hidden = false;
        const nextPage = Number(feed.dataset.page || '1') + 1;
            const response = await fetch(`api/feed_posts.php?page=${nextPage}&mode=${encodeURIComponent(mode)}&sort=${encodeURIComponent(sort)}`);
        const data = await response.json();
        data.html.forEach((html) => feed.insertAdjacentHTML('beforeend', html));
        feed.dataset.page = String(nextPage);
        hasMore = data.hasMore;
        loader.hidden = true;
        loading = false;
        markActive();
    });

    feed.addEventListener('submit', async (event) => {
        const form = event.target.closest('.js-comment-form');
        if (!form) return;
        event.preventDefault();
        const card = form.closest('.feed-card');
        const input = $('input[name="body"]', form);
        const body = input.value.trim();
        if (!body) return;
        input.value = '';
        const postId = card ? card.dataset.postId : form.dataset.postId;
        const data = await postJson('api/post_interaction.php', {action: 'comment', post_id: postId, body});
        toast(data.message || 'Serh elave olundu.');
        const commentCounter = card?.querySelector('.round-action[href*="post.php"] span');
        if (commentCounter && data.comments !== undefined) commentCounter.textContent = data.comments;
        $('#commentList')?.insertAdjacentHTML('afterbegin', data.html || '');
    });
}

function initSettings() {
    const toggle = $('#themeToggle');
    const notifyToggle = $('#notifyToggle');
    if (toggle) {
        toggle.checked = document.documentElement.dataset.theme === 'dark';
        toggle.addEventListener('change', () => {
            const theme = toggle.checked ? 'dark' : 'light';
            document.documentElement.dataset.theme = theme;
            localStorage.setItem('atu-theme', theme);
        });
    }
    $('#notifyPermission')?.addEventListener('click', async () => {
        if (!('Notification' in window)) {
            toast('Bu brauzer bildirisleri desteklemir.');
            return;
        }
        const permission = await Notification.requestPermission();
        toast(permission === 'granted' ? 'Bildiris icazesi aktivdir.' : 'Bildiris icazesi verilmeyib.');
    });
    if (notifyToggle) {
        notifyToggle.checked = localStorage.getItem('atu-notifications') !== 'off';
        notifyToggle.addEventListener('change', async () => {
            localStorage.setItem('atu-notifications', notifyToggle.checked ? 'on' : 'off');
            if (notifyToggle.checked && 'Notification' in window && Notification.permission === 'default') {
                await Notification.requestPermission();
            }
        });
    }
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('sw.js').catch(() => {});
    }
}

function initProfileTabs() {
    const tabs = $$('.profile-tabs a');
    if (!tabs.length) return;
    tabs.forEach((tabLink) => {
        tabLink.addEventListener('click', (event) => {
            const id = tabLink.getAttribute('href');
            if (!id || !id.startsWith('#')) return;
            event.preventDefault();
            tabs.forEach((item) => item.classList.remove('is-active'));
            $$('.tab-panel').forEach((panel) => panel.classList.remove('is-active'));
            tabLink.classList.add('is-active');
            $(id)?.classList.add('is-active');
        });
    });
}

function initPostCreate() {
    const postType = $('#postType');
    const galleryFields = $('#galleryFields');
    const skillFields = $('#skillFields');
    const completed = document.querySelector('input[name="is_completed"]');
    if (!postType || !galleryFields) return;

    function sync() {
        const needsGalleryData = postType.value === 'gallery' || Boolean(completed?.checked);
        galleryFields.style.display = needsGalleryData ? 'block' : 'none';
        if (skillFields) {
            skillFields.style.display = postType.value === 'idea' || postType.value === 'recruitment' ? 'grid' : 'none';
        }
    }

    postType.addEventListener('change', sync);
    completed?.addEventListener('change', sync);
    sync();

    $('#postCreateForm')?.addEventListener('submit', async (event) => {
        const form = event.currentTarget;
        if (form.dataset.validated === '1') return;
        event.preventDefault();
        const videos = [...document.querySelectorAll('input[type="file"]')].flatMap((input) => [...(input.files || [])]).filter((file) => file.type.startsWith('video/'));
        for (const file of videos) {
            const duration = await new Promise((resolve) => {
                const video = document.createElement('video');
                video.preload = 'metadata';
                video.onloadedmetadata = () => {
                    URL.revokeObjectURL(video.src);
                    resolve(video.duration);
                };
                video.onerror = () => resolve(0);
                video.src = URL.createObjectURL(file);
            });
            if (duration > 180) {
                toast('Video maksimum 3 deqiqe ola biler.');
                return;
            }
        }
        form.dataset.validated = '1';
        form.requestSubmit();
    });
}

function initGallery() {
    // Gallery items are full pages now.
}

function initApplications() {
    $$('.js-application').forEach((button) => {
        button.addEventListener('click', async () => {
            const data = await postJson('api/respond_application.php', {
                application_id: button.dataset.id,
                action: button.dataset.action
            });
            toast(data.message || 'Yenilendi.');
            if (data.ok) button.closest('.request-row')?.remove();
        });
    });
}

function initChat() {
    const shell = $('.chat-shell');
    const messages = $('#messages');
    const form = $('#messageForm');
    const input = $('#messageInput');
    if (!shell || !messages || !form || !input || !shell.dataset.matchId) return;

    const matchId = shell.dataset.matchId;

    async function loadMessages() {
        const response = await fetch(`api/messages.php?match_id=${matchId}`);
        const data = await response.json();
        if (!data.ok) return;

        messages.innerHTML = data.messages.map((message) => `
            <div class="message ${Number(message.sender_id) === data.me ? 'mine' : ''}">
                <small>${escapeHtml(message.full_name)}</small>
                ${escapeHtml(message.body)}
            </div>
        `).join('');
        messages.scrollTop = messages.scrollHeight;
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const body = input.value.trim();
        if (!body) return;
        input.value = '';
        await postJson('api/send_message.php', {match_id: matchId, body});
        await loadMessages();
    });

    loadMessages();
    setInterval(loadMessages, 3500);
}

document.addEventListener('DOMContentLoaded', () => {
    $$('.page-skeleton').forEach((node) => node.classList.remove('page-skeleton'));
    if ($$('.modal-shell:not([hidden])').length) {
        document.body.classList.add('modal-open');
    }
    initNotifications();
    initFeed();
    initPostCreate();
    initGallery();
    initApplications();
    initChat();
    initSettings();
    initProfileTabs();
    initModals();
});
