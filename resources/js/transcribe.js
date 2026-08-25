import * as ABCJS from "abcjs";
import "abcjs/abcjs-audio.css";

const STAGE_LABELS = {
    starting: "در حال شروع…",
    converting: "در حال تبدیل صوت به فرمت استاندارد…",
    transcribing: "در حال استخراج نت‌ها (basic-pitch)…",
    to_musicxml: "در حال ساخت صفحه نت (MusicXML)…",
    to_pdf: "در حال رندر خروجی چاپی (PDF)…",
    done: "تمام شد",
    error: "خطا",
};

function initTranscribe(id) {
    const processingEl = document.getElementById("processing");
    const resultEl = document.getElementById("result");
    const errorEl = document.getElementById("status-error");
    const progressEl = document.getElementById("progress");
    const stageEl = document.getElementById("stage");

    if (!processingEl || !resultEl) return;

    const statusUrl = `/transcribe/${id}/status`;
    const musicxmlUrl = `/transcribe/${id}/musicxml`;

    function setProgress(p, msg) {
        progressEl.style.width = Math.max(0, Math.min(100, p)) + "%";
        if (msg) stageEl.textContent = msg;
    }

    function showError(msg) {
        processingEl.classList.add("hidden");
        resultEl.classList.add("hidden");
        errorEl.classList.remove("hidden");
        errorEl.textContent = "خطا در پردازش: " + msg;
    }

    function poll() {
        fetch(statusUrl, { headers: { Accept: "application/json" } })
            .then((r) => r.json())
            .then((d) => {
                if (d.status === "error") return showError(d.error || "خطای ناشناخته");
                if (d.status === "done") return renderSheet();
                setProgress(d.progress || 0, STAGE_LABELS[d.stage] || "در حال پردازش…");
                setTimeout(poll, 1500);
            })
            .catch(() => setTimeout(poll, 2500));
    }

    async function renderSheet() {
        processingEl.classList.add("hidden");
        resultEl.classList.remove("hidden");

        const resp = await fetch(musicxmlUrl);
        const xml = await resp.text();

        const visualObjs = ABCJS.renderAbc("sheet", xml, {
            responsive: "resize",
            add_classes: true,
            staffwidth: 900,
            paddingtop: 10,
            paddingbottom: 10,
        });
        const visualObj = visualObjs[0];

        setupPlayer(visualObj);
    }

    function setupPlayer(visualObj) {
        const controls = document.getElementById("audio-controls");
        const synthControl = new ABCJS.synth.SynthController();

        synthControl.load(controls, null, {
            displayLoop: true,
            displayRestart: true,
            displayPlay: true,
            displayProgress: true,
            displayWarp: false,
        });

        const cursorControl = {
            onStart: () => {},
            onEvent: (ev) => {
                if (!ev || !ev.elements) return;
                ev.elements.forEach((group) => {
                    group.forEach((el) => {
                        el.classList.add("abcjs-cursor");
                        setTimeout(() => el.classList.remove("abcjs-cursor"), 350);
                    });
                });
            },
            onBeat: () => {},
            onFinished: () => {},
        };

        synthControl.setTune(visualObj, false, { cursorControl }).catch(() => {});

        const tempo = document.getElementById("tempo");
        const tempoVal = document.getElementById("tempo-val");
        tempo.addEventListener("input", () => {
            tempoVal.textContent = tempo.value + "%";
            if (synthControl && typeof synthControl.setTempo === "function") {
                try {
                    synthControl.setTempo(Number(tempo.value));
                } catch (e) {
                    /* tempo control not supported by this abcjs build */
                }
            }
        });
    }

    poll();
}

export function bootTranscribe() {
    const app = document.getElementById("transcribe-app");
    if (app && app.dataset.id) {
        initTranscribe(app.dataset.id);
    }
}
