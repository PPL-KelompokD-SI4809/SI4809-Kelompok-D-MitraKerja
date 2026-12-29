const panel = document.querySelector('[data-career-match]');

if (panel) {
    const toggle = panel.querySelector('[data-match-toggle]');
    const switchText = panel.querySelector('[data-match-switch-text]');
    const content = panel.querySelector('[data-match-content]');
    const status = panel.querySelector('[data-match-status]');
    const progress = panel.querySelector('[data-match-progress]');
    const note = panel.querySelector('[data-match-note]');
    const resultsPanel = panel.querySelector('[data-match-results-panel]');
    const results = panel.querySelector('[data-match-results]');
    const retry = panel.querySelector('[data-match-retry]');
    const template = panel.querySelector('[data-match-result]');
    let run;

    function showResults(data) {
        progress.value = 100;
        progress.hidden = true;
        note.hidden = !data.cv_unreadable;
        status.textContent = data.results.length
            ? `${data.results.length} rekomendasi dari ${data.reviewed} lowongan tersedia`
            : data.message;
        for (const item of data.results) {
            const row = template.content.cloneNode(true);
            row.querySelector('a').href = item.url;
            row.querySelector('[data-match-position]').textContent = item.position;
            row.querySelector('[data-match-place]').textContent = [item.company, item.location].filter(Boolean).join(' · ');
            row.querySelector('[data-match-score]').textContent = `${item.score}%`;
            row.querySelector('[data-match-reason]').textContent = item.reason;
            row.querySelector('[data-match-gap]').hidden = !item.gap;
            row.querySelector('[data-match-gap-text]').textContent = item.gap ?? '';
            results.append(row);
        }
        resultsPanel.hidden = !data.results.length;
    }

    async function matchCareer() {
        run?.abort();
        const current = new AbortController();
        run = current;
        let waitMessage;
        results.replaceChildren();
        resultsPanel.hidden = note.hidden = retry.hidden = true;
        progress.hidden = false;
        progress.value = 0;
        status.textContent = 'Memulai pencocokan lowongan';

        try {
            const response = await fetch(panel.dataset.careerMatch, {
                method: 'POST',
                headers: {
                    'Accept': 'application/x-ndjson, application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                signal: current.signal,
            });
            if (!response.ok) {
                const data = await response.json().catch(() => null);
                const message = response.status === 429 ? 'Terlalu banyak permintaan. Coba lagi dalam satu menit.' : data?.message;
                throw new Error(message || 'Tidak dapat memulai pencocokan. Silakan coba lagi.');
            }

            const reader = response.body.pipeThrough(new TextDecoderStream()).getReader();
            let buffer = '';
            while (!current.signal.aborted) {
                const { value, done } = await reader.read();
                if (done || current.signal.aborted) break;

                buffer += value;
                const lines = buffer.split('\n');
                buffer = lines.pop();
                for (const line of lines) {
                    clearTimeout(waitMessage);
                    const event = JSON.parse(line);
                    if (event.error) throw new Error(event.error);
                    if (event.results) {
                        showResults(event);
                        return;
                    }
                    progress.value = event.progress;
                    status.textContent = event.message;
                    if (event.progress === 65) {
                        waitMessage = setTimeout(() => {
                            if (!current.signal.aborted) status.textContent = 'Menunggu hasil rekomendasi AI';
                        }, 4000);
                    }
                }
            }
            if (!current.signal.aborted) throw new Error('Koneksi terputus. Silakan coba lagi.');
        } catch (error) {
            if (!current.signal.aborted) {
                status.textContent = error instanceof SyntaxError || error instanceof TypeError
                    ? 'Hasil pencocokan tidak dapat dimuat. Silakan coba lagi.'
                    : error.message;
                progress.hidden = true;
            }
        } finally {
            clearTimeout(waitMessage);
            if (run === current && !current.signal.aborted) retry.hidden = false;
        }
    }

    toggle.addEventListener('change', () => {
        content.hidden = !toggle.checked;
        switchText.textContent = toggle.checked ? 'Aktif' : 'Nonaktif';
        if (toggle.checked) matchCareer();
        else {
            run?.abort();
            progress.hidden = true;
        }
    });
    retry.addEventListener('click', matchCareer);
}
