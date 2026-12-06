<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>شاشة الانتظار الحية — {{ $initialState['clinic_name'] }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-primary: #0b1120;
            --bg-card: rgba(17, 24, 39, 0.9);
            --bg-card-elevated: #1e293b;
            --border-subtle: rgba(148, 163, 184, 0.16);
            --accent-teal: #14b8a6;
            --accent-emerald: #10b981;
            --accent-amber: #f59e0b;
            --accent-rose: #f43f5e;
            --text-main: #f8fafc;
            --text-muted: #cbd5e1;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html,
        body {
            width: 100%;
            overflow-x: hidden;
        }

        body {
            font-family: 'Cairo', system-ui, -apple-system, sans-serif;
            background: radial-gradient(circle at top right, #0f2942 0%, var(--bg-primary) 58%);
            color: var(--text-main);
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
        }

        /* Mobile-First Top Bar */
        .top-bar {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            padding: 0.95rem 1rem;
            background: rgba(15, 23, 42, 0.9);
            border-bottom: 1px solid var(--border-subtle);
            backdrop-filter: blur(10px);
        }

        .top-bar-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .brand {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.65rem 0.9rem;
            min-width: 0;
        }

        .brand-title {
            font-size: clamp(1.15rem, 2.8vw, 1.85rem);
            font-weight: 800;
            color: var(--accent-teal);
            line-height: 1.25;
        }

        .brand-subtitle {
            color: var(--text-muted);
            font-size: clamp(0.78rem, 1.5vw, 0.95rem);
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.35rem 0.9rem;
            border-radius: 9999px;
            font-weight: 700;
            font-size: clamp(0.78rem, 1.4vw, 0.98rem);
            white-space: nowrap;
        }

        .status-open {
            background: rgba(16, 185, 129, 0.16);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.4);
        }

        .status-break {
            background: rgba(245, 158, 11, 0.18);
            color: #fbbf24;
            border: 1px solid rgba(245, 158, 11, 0.45);
        }

        .clock-area {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 0.75rem;
            border-top: 1px solid rgba(148, 163, 184, 0.12);
            padding-top: 0.55rem;
        }

        .clock-time {
            font-size: clamp(1.15rem, 2.5vw, 1.9rem);
            font-weight: 800;
            letter-spacing: 0.5px;
            font-variant-numeric: tabular-nums;
        }

        .clock-meta {
            font-size: clamp(0.75rem, 1.3vw, 0.9rem);
            color: var(--text-muted);
            font-variant-numeric: tabular-nums;
        }

        /* Mobile-First Main Grid */
        .main-grid {
            flex: 1;
            display: grid;
            grid-template-columns: 1fr;
            gap: 1rem;
            padding: 1rem;
            align-items: stretch;
            width: 100%;
            max-width: 1920px;
            margin: 0 auto;
        }

        .panel {
            background: var(--bg-card);
            border: 1px solid var(--border-subtle);
            border-radius: 1.25rem;
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 20px 44px rgba(0, 0, 0, 0.35);
            min-width: 0;
        }

        .now-serving-panel {
            border-color: rgba(20, 184, 166, 0.45);
            background: linear-gradient(180deg, rgba(20, 184, 166, 0.08) 0%, rgba(17, 24, 39, 0.92) 55%);
            text-align: center;
            justify-content: center;
            align-items: center;
            gap: 0.85rem;
            padding: 1.75rem 1.25rem;
        }

        .section-heading {
            font-size: clamp(0.98rem, 2vw, 1.45rem);
            font-weight: 700;
            color: var(--text-muted);
        }

        .queue-hero {
            font-size: clamp(4.25rem, 16vw, 10.5rem);
            font-weight: 900;
            line-height: 1;
            color: var(--accent-teal);
            text-shadow: 0 0 36px rgba(20, 184, 166, 0.35);
            font-variant-numeric: tabular-nums;
            transition: transform 0.3s ease;
            max-width: 100%;
        }

        .queue-hero.pulse {
            transform: scale(1.06);
        }

        .patient-name-hero {
            font-size: clamp(1.35rem, 3.8vw, 2.45rem);
            font-weight: 800;
            color: var(--text-main);
            line-height: 1.3;
            word-break: break-word;
            max-width: 100%;
        }

        .emergency-badge {
            display: inline-flex;
            align-items: center;
            background: rgba(244, 63, 94, 0.2);
            color: #fb7185;
            border: 1px solid rgba(244, 63, 94, 0.55);
            border-radius: 9999px;
            padding: 0.25rem 0.85rem;
            font-size: clamp(0.75rem, 1.3vw, 0.95rem);
            font-weight: 700;
            white-space: nowrap;
        }

        .queue-list {
            display: flex;
            flex-direction: column;
            gap: 0.7rem;
            margin-top: 1rem;
        }

        .queue-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.65rem;
            background: var(--bg-card-elevated);
            border-radius: 0.95rem;
            padding: 0.85rem 1rem;
            border-right: 4px solid var(--accent-teal);
            min-width: 0;
        }

        .queue-item.is-next {
            border-right-color: var(--accent-amber);
            background: rgba(245, 158, 11, 0.12);
        }

        .queue-item.is-emergency {
            border-right-color: var(--accent-rose);
            background: rgba(244, 63, 94, 0.14);
        }

        .queue-item-num {
            font-size: clamp(1.25rem, 2.8vw, 2rem);
            font-weight: 900;
            color: var(--accent-teal);
            min-width: 2.75rem;
            font-variant-numeric: tabular-nums;
            flex-shrink: 0;
        }

        .queue-item.is-next .queue-item-num {
            color: #fbbf24;
        }

        .queue-item.is-emergency .queue-item-num {
            color: #fb7185;
        }

        .queue-item-name {
            font-size: clamp(1rem, 2.2vw, 1.45rem);
            font-weight: 700;
            flex: 1;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .queue-item-status {
            flex-shrink: 0;
            font-size: clamp(0.75rem, 1.4vw, 0.95rem);
        }

        .waiting-summary {
            margin-top: 1.25rem;
            padding-top: 0.95rem;
            border-top: 1px solid rgba(148, 163, 184, 0.15);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 0.75rem;
            color: var(--text-muted);
            font-size: clamp(0.9rem, 1.5vw, 1.1rem);
        }

        .waiting-summary-count {
            color: var(--accent-teal);
            font-size: clamp(1.1rem, 2vw, 1.4rem);
            font-weight: 900;
            font-variant-numeric: tabular-nums;
        }

        /* Mobile-First Footer Controls */
        .footer-ticker {
            background: rgba(15, 23, 42, 0.96);
            border-top: 1px solid rgba(20, 184, 166, 0.3);
            padding: 0.9rem 1rem calc(0.9rem + env(safe-area-inset-bottom, 0px));
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            font-size: clamp(0.82rem, 1.4vw, 1.05rem);
            color: #cbd5e1;
        }

        .sound-controls {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.6rem;
            width: 100%;
        }

        .sound-btn {
            min-height: 48px;
            background: rgba(20, 184, 166, 0.15);
            border: 1px solid rgba(20, 184, 166, 0.45);
            color: #5eead4;
            padding: 0.55rem 0.9rem;
            border-radius: 0.75rem;
            font-family: inherit;
            font-size: 0.88rem;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s ease, transform 0.15s ease;
        }

        .sound-btn:hover {
            background: rgba(20, 184, 166, 0.28);
        }

        .sound-btn:active {
            transform: scale(0.98);
        }

        /* Tablet (>= 640px) */
        @media (min-width: 640px) {
            .top-bar {
                flex-direction: row;
                justify-content: space-between;
                align-items: center;
                padding: 1.1rem 1.75rem;
            }

            .clock-area {
                flex-direction: column;
                align-items: flex-end;
                text-align: left;
                border-top: 0;
                padding-top: 0;
                gap: 0.15rem;
            }

            .main-grid {
                padding: 1.5rem 1.75rem;
                gap: 1.5rem;
            }

            .panel {
                border-radius: 1.5rem;
                padding: 1.75rem;
            }

            .queue-item {
                padding: 1rem 1.25rem;
                border-right-width: 5px;
            }

            .queue-item-num {
                min-width: 4rem;
            }

            .footer-ticker {
                flex-direction: row;
                justify-content: space-between;
                align-items: center;
                padding: 0.95rem 1.75rem;
            }

            .sound-controls {
                display: flex;
                align-items: center;
                width: auto;
            }

            .sound-btn {
                min-height: 44px;
                white-space: nowrap;
            }
        }

        /* Desktop & Waiting Room TV (>= 1024px) */
        @media (min-width: 1024px) {
            .top-bar {
                padding: 1.25rem 2.5rem;
            }

            .main-grid {
                grid-template-columns: 1.15fr 0.85fr;
                gap: 2rem;
                padding: 2rem 2.5rem;
            }

            .panel {
                padding: 2rem;
            }

            .now-serving-panel {
                gap: 1.35rem;
            }

            .queue-list {
                gap: 0.9rem;
                margin-top: 1.25rem;
            }

            .queue-item {
                padding: 1.05rem 1.35rem;
            }

            .footer-ticker {
                padding: 0.95rem 2.5rem;
            }
        }
    </style>
</head>

<body>
    <header class="top-bar">
        <div class="brand">
            <div>
                <div class="brand-title" id="clinic-name">{{ $initialState['clinic_name'] }}</div>
                <div class="brand-subtitle">شاشة نداء الأدوار والانتظار الحية</div>
            </div>
            <span id="clinic-status-pill" class="status-pill {{ $initialState['clinic_status'] === 'break' ? 'status-break' : 'status-open' }}">
                ● <span id="clinic-status-label">{{ $initialState['clinic_status_label'] }}</span>
            </span>
        </div>

        <div class="clock-area">
            <div class="clock-time" id="live-clock">--:--:--</div>
            <div class="clock-meta">آخر تحديث: <span id="last-updated">{{ $initialState['updated_at'] }}</span></div>
        </div>
    </header>

    <main class="main-grid" role="main">
        <section class="panel now-serving-panel" role="region" aria-label="الدور الحالي داخل غرفة الكشف" aria-live="polite" aria-atomic="true">
            <div class="section-heading">جاري الكشف الآن — غرفة الطبيب</div>
            <div class="queue-hero" id="current-queue-number">
                {{ $initialState['current_patient'] ? '#' . $initialState['current_patient']['queue_number'] : '—' }}
            </div>
            <div class="patient-name-hero" id="current-patient-name">
                {{ $initialState['current_patient'] ? $initialState['current_patient']['display_name'] : 'بانتظار استدعاء الحالة التالية' }}
            </div>
            <div id="current-emergency-wrap">
                @if ($initialState['current_patient'] && $initialState['current_patient']['is_emergency'])
                    <span class="emergency-badge">حالة طوارئ — أولوية قصوى</span>
                @endif
            </div>
        </section>

        <section class="panel" role="region" aria-label="قائمة القادمين في الدور" aria-live="polite">
            <div>
                <div class="section-heading">القادمون في الدور (صالة الانتظار)</div>
                <div class="queue-list" id="next-patients-list">
                    @forelse ($initialState['next_patients'] as $idx => $item)
                        <div class="queue-item {{ $item['is_emergency'] ? 'is-emergency' : ($idx === 0 ? 'is-next' : '') }}">
                            <span class="queue-item-num">#{{ $item['queue_number'] }}</span>
                            <span class="queue-item-name">{{ $item['display_name'] }}</span>
                            <span class="queue-item-status">
                                @if ($item['is_emergency'])
                                    <span class="emergency-badge">طوارئ</span>
                                @elseif ($idx === 0)
                                    <span style="color: #fbbf24; font-weight: 700;">التالي مباشرة</span>
                                @else
                                    <span style="color: var(--text-muted);">في الانتظار</span>
                                @endif
                            </span>
                        </div>
                    @empty
                        <div style="text-align: center; padding: 2.5rem 1rem; color: var(--text-muted); font-size: 1.05rem;">
                            لا يوجد مرضى في قائمة الانتظار حالياً
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="waiting-summary">
                <span>إجمالي المنتظرين في الصالة</span>
                <strong class="waiting-summary-count">
                    <span id="waiting-count">{{ $initialState['waiting_count'] }}</span> مريض
                </strong>
            </div>
        </section>
    </main>

    <footer class="footer-ticker">
        <span>يرجى متابعة رقم دورك والتوجه لغرفة الكشف فور سماع النداء الصوتي — نتمنى لكم دوام الصحة والعافية.</span>
        <div class="sound-controls">
            <button type="button" id="replay-call" class="sound-btn" aria-label="إعادة النداء الصوتي للمريض الحالي">📢 إعادة النداء</button>
            <button type="button" id="toggle-sound" class="sound-btn" aria-label="تفعيل أو كتم النداء الصوتي" aria-pressed="true">🔊 الصوت مفعّل</button>
        </div>
    </footer>

    <script>
        const stateEndpoint = @json(route('waiting-room.state', array_filter(['token' => $token ?: null, 'doctor_id' => $doctorId])));
        let lastQueueNumber = @json($initialState['current_patient']['queue_number'] ?? null);
        let currentAnnouncementText = @json($initialState['current_patient']['announcement_text'] ?? null);
        let soundEnabled = true;
        let preferredArabicVoice = null;

        function loadArabicVoice() {
            if (!('speechSynthesis' in window)) return;
            const voices = window.speechSynthesis.getVoices();
            if (!voices || voices.length === 0) return;

            preferredArabicVoice =
                voices.find((v) => v.lang && v.lang.toLowerCase() === 'ar-eg') ||
                voices.find((v) => v.lang && v.lang.toLowerCase() === 'ar-sa') ||
                voices.find((v) => v.lang && v.lang.toLowerCase().startsWith('ar')) ||
                null;
        }

        if ('speechSynthesis' in window) {
            loadArabicVoice();
            window.speechSynthesis.onvoiceschanged = loadArabicVoice;
        }

        function playChime() {
            if (!soundEnabled) return;
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                const ctx = new AudioCtx();
                const notes = [523.25, 659.25, 783.99];
                notes.forEach((freq, idx) => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(freq, ctx.currentTime + idx * 0.16);
                    gain.gain.setValueAtTime(0.001, ctx.currentTime + idx * 0.16);
                    gain.gain.exponentialRampToValueAtTime(0.2, ctx.currentTime + idx * 0.16 + 0.03);
                    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + idx * 0.16 + 0.35);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(ctx.currentTime + idx * 0.16);
                    osc.stop(ctx.currentTime + idx * 0.16 + 0.38);
                });
            } catch (e) {
                // Ignore browser autoplay restrictions until first interaction
            }
        }

        function speakArabicAnnouncement(text) {
            if (!soundEnabled || !text || !('speechSynthesis' in window)) return;
            try {
                loadArabicVoice();
                window.speechSynthesis.cancel();
                const utterance = new SpeechSynthesisUtterance(text);
                utterance.lang = preferredArabicVoice ? preferredArabicVoice.lang : 'ar-EG';
                if (preferredArabicVoice) {
                    utterance.voice = preferredArabicVoice;
                }
                utterance.rate = 0.92;
                utterance.pitch = 1.0;
                utterance.volume = 1.0;
                window.speechSynthesis.speak(utterance);
            } catch (e) {
                // Ignore speech synthesis errors on unsupported devices
            }
        }

        function announcePatient(text) {
            if (!soundEnabled) return;
            playChime();
            if (text) {
                setTimeout(() => speakArabicAnnouncement(text), 550);
            }
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function renderState(data) {
            const currentNumEl = document.getElementById('current-queue-number');
            const currentNameEl = document.getElementById('current-patient-name');
            const emergencyWrap = document.getElementById('current-emergency-wrap');
            const statusPill = document.getElementById('clinic-status-pill');
            const statusLabel = document.getElementById('clinic-status-label');
            const listEl = document.getElementById('next-patients-list');
            const countEl = document.getElementById('waiting-count');
            const updatedEl = document.getElementById('last-updated');

            statusLabel.textContent = data.clinic_status_label;
            statusPill.className = 'status-pill ' + (data.clinic_status === 'break' ? 'status-break' : 'status-open');

            const newQueueNumber = data.current_patient ? data.current_patient.queue_number : null;
            currentAnnouncementText = data.current_patient ? data.current_patient.announcement_text : null;

            if (data.current_patient) {
                currentNumEl.textContent = '#' + data.current_patient.queue_number;
                currentNameEl.textContent = data.current_patient.display_name;
                emergencyWrap.innerHTML = data.current_patient.is_emergency
                    ? '<span class="emergency-badge">حالة طوارئ — أولوية قصوى</span>'
                    : '';
            } else {
                currentNumEl.textContent = '—';
                currentNameEl.textContent = 'بانتظار استدعاء الحالة التالية';
                emergencyWrap.innerHTML = '';
            }

            if (newQueueNumber !== null && newQueueNumber !== lastQueueNumber) {
                currentNumEl.classList.add('pulse');
                setTimeout(() => currentNumEl.classList.remove('pulse'), 600);
                announcePatient(currentAnnouncementText);
            }
            lastQueueNumber = newQueueNumber;

            if (data.next_patients && data.next_patients.length > 0) {
                listEl.innerHTML = data.next_patients.map((item, idx) => {
                    const cls = item.is_emergency ? 'is-emergency' : (idx === 0 ? 'is-next' : '');
                    const statusBadge = item.is_emergency
                        ? '<span class="emergency-badge">طوارئ</span>'
                        : (idx === 0
                            ? '<span style="color: #fbbf24; font-weight: 700;">التالي مباشرة</span>'
                            : '<span style="color: var(--text-muted);">في الانتظار</span>');

                    return `<div class="queue-item ${cls}">
                        <span class="queue-item-num">#${item.queue_number}</span>
                        <span class="queue-item-name">${escapeHtml(item.display_name)}</span>
                        <span class="queue-item-status">${statusBadge}</span>
                    </div>`;
                }).join('');
            } else {
                listEl.innerHTML = '<div style="text-align: center; padding: 2.5rem 1rem; color: var(--text-muted); font-size: 1.05rem;">لا يوجد مرضى في قائمة الانتظار حالياً</div>';
            }

            countEl.textContent = data.waiting_count;
            updatedEl.textContent = data.updated_at;
        }

        async function pollState() {
            try {
                const res = await fetch(stateEndpoint, { headers: { 'Accept': 'application/json' } });
                if (res.ok) {
                    const data = await res.json();
                    renderState(data);
                }
            } catch (e) {
                // Silently retry on next interval
            }
        }

        function updateClock() {
            const now = new Date();
            document.getElementById('live-clock').textContent = now.toLocaleTimeString('ar-EG');
        }

        document.getElementById('toggle-sound').addEventListener('click', function () {
            soundEnabled = !soundEnabled;
            this.setAttribute('aria-pressed', soundEnabled ? 'true' : 'false');
            this.textContent = soundEnabled ? '🔊 الصوت مفعّل' : '🔇 الصوت مكتوم';
            if (soundEnabled) {
                announcePatient(currentAnnouncementText || 'تم تفعيل النداء الصوتي لشاشة الانتظار');
            } else if ('speechSynthesis' in window) {
                window.speechSynthesis.cancel();
            }
        });

        document.getElementById('replay-call').addEventListener('click', function () {
            announcePatient(currentAnnouncementText || 'لا توجد حالة داخل غرفة الكشف حالياً');
        });

        updateClock();
        setInterval(updateClock, 1000);
        setInterval(pollState, 5000);
    </script>
</body>

</html>
