// графік поливу: смуга показує, яку частину інтервалу вже минуло від останнього поливу
const chartCanvas = document.getElementById('wateringChart');
const chartToggle = document.getElementById('chartToggle');
const ctx = chartCanvas.getContext('2d');

const CHART_WIDTH = chartCanvas.width;
const CHART_HEIGHT = chartCanvas.height;
const MAX_BARS = 8;
const PADDING_TOP = 16;
const ROW_HEIGHT = 36;
const LABEL_WIDTH = 170;
const VALUE_WIDTH = 190;
const BAR_HEIGHT = 12;
const GROW_DURATION = 700;
const FONT = '"Space Grotesk", sans-serif';

const colors = {
    text: '#111111',
    muted: '#8a8a85',
    track: '#ecebe5',
    hover: '#f6f5f1',
    leaf: '#4e7a3c',
    clay: '#b0532c',
};

let bars = [];
let chartError = '';
let animationStart = 0;
let frameId = null;
let paused = false;
let hoverIndex = -1;

// розмір буфера під реальний розмір на екрані, щоб текст не був розмитим
function resizeCanvas() {
    const scale = (window.devicePixelRatio || 1) * ((chartCanvas.clientWidth || CHART_WIDTH) / CHART_WIDTH);
    chartCanvas.width = Math.round(CHART_WIDTH * scale);
    chartCanvas.height = Math.round(CHART_HEIGHT * scale);
    ctx.setTransform(scale, 0, 0, scale, 0, 0);
}

resizeCanvas();

function toUtcDays(dateString) {
    const [year, month, day] = dateString.split('-').map(Number);
    return Date.UTC(year, month - 1, day) / 86400000;
}

function todayUtcDays() {
    const now = new Date();
    return Date.UTC(now.getFullYear(), now.getMonth(), now.getDate()) / 86400000;
}

function formatShortDate(dateString) {
    const [, month, day] = dateString.split('-');
    return `${day}.${month}`;
}

// перетворює рослини з api на смуги графіка, найтерміновіші зверху
function toBars(plants) {
    const today = todayUtcDays();
    const previous = new Map(bars.map((bar) => [bar.id, bar.value]));

    return plants
        .map((plant) => {
            const passed = today - toUtcDays(plant.last_watered_at);
            const progress = passed / plant.watering_interval_days;
            return {
                id: plant.id,
                name: plant.name,
                interval: plant.watering_interval_days,
                lastWatered: plant.last_watered_at,
                daysLeft: plant.watering_interval_days - passed,
                overdue: progress >= 1,
                progress,
            };
        })
        .sort((a, b) => b.progress - a.progress)
        .slice(0, MAX_BARS)
        .map((bar) => {
            const from = previous.get(bar.id) ?? 0;
            return { ...bar, from, to: Math.min(bar.progress, 1), value: from };
        });
}

function easeOutCubic(t) {
    return 1 - Math.pow(1 - t, 3);
}

// оновлює стан кадру, повертає true, поки смуги ще ростуть
function update(time) {
    const t = Math.min(1, (time - animationStart) / GROW_DURATION);
    const eased = easeOutCubic(t);
    bars.forEach((bar) => {
        bar.value = bar.from + (bar.to - bar.from) * eased;
    });
    return t < 1;
}

function fitText(text, maxWidth) {
    if (ctx.measureText(text).width <= maxWidth) {
        return text;
    }
    let short = text;
    while (short.length > 1 && ctx.measureText(short + '…').width > maxWidth) {
        short = short.slice(0, -1);
    }
    return short + '…';
}

function roundedRect(x, y, width, height, radius) {
    ctx.beginPath();
    if (ctx.roundRect) {
        ctx.roundRect(x, y, width, height, radius);
    } else {
        ctx.rect(x, y, width, height);
    }
    ctx.fill();
}

function valueText(bar, hovered) {
    if (hovered) {
        return `полив ${formatShortDate(bar.lastWatered)} · кожні ${bar.interval} дн.`;
    }
    if (bar.daysLeft < 0) {
        return `прострочено на ${-bar.daysLeft} дн.`;
    }
    if (bar.daysLeft === 0) {
        return 'пора поливати';
    }
    return `через ${bar.daysLeft} дн.`;
}

function drawMessage(text, color) {
    ctx.fillStyle = color;
    ctx.font = `15px ${FONT}`;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText(text, CHART_WIDTH / 2, CHART_HEIGHT / 2);
}

// малює один кадр
function draw(time) {
    ctx.clearRect(0, 0, CHART_WIDTH, CHART_HEIGHT);

    if (chartError !== '') {
        drawMessage(chartError, colors.clay);
        return;
    }

    if (bars.length === 0) {
        drawMessage('Рослин поки немає', colors.muted);
        return;
    }

    const trackX = LABEL_WIDTH;
    const trackWidth = CHART_WIDTH - LABEL_WIDTH - VALUE_WIDTH;
    const pulse = paused ? 0.6 : (Math.sin(time / 250) + 1) / 2;

    bars.forEach((bar, index) => {
        const rowY = PADDING_TOP + index * ROW_HEIGHT;
        const centerY = rowY + ROW_HEIGHT / 2;
        const hovered = index === hoverIndex;
        const color = bar.overdue ? colors.clay : colors.leaf;

        if (hovered) {
            ctx.fillStyle = colors.hover;
            roundedRect(0, rowY + 2, CHART_WIDTH, ROW_HEIGHT - 4, 12);
        }

        ctx.textBaseline = 'middle';
        ctx.textAlign = 'left';
        ctx.fillStyle = colors.text;
        ctx.font = `15px ${FONT}`;
        ctx.fillText(fitText(bar.name, LABEL_WIDTH - 28), 12, centerY);

        ctx.fillStyle = colors.track;
        roundedRect(trackX, centerY - BAR_HEIGHT / 2, trackWidth, BAR_HEIGHT, BAR_HEIGHT / 2);

        ctx.save();
        if (bar.overdue) {
            ctx.shadowColor = `rgba(176, 83, 44, ${0.25 + pulse * 0.5})`;
            ctx.shadowBlur = 4 + pulse * 10;
        }
        ctx.fillStyle = color;
        roundedRect(trackX, centerY - BAR_HEIGHT / 2, Math.max(BAR_HEIGHT, trackWidth * bar.value), BAR_HEIGHT, BAR_HEIGHT / 2);
        ctx.restore();

        ctx.textAlign = 'right';
        ctx.fillStyle = bar.overdue && !hovered ? colors.clay : colors.muted;
        ctx.font = `14px ${FONT}`;
        ctx.fillText(valueText(bar, hovered), CHART_WIDTH - 12, centerY);
    });
}

// цикл анімації: ріст смуг після зміни даних і пульсація прострочених рослин
function loop(time) {
    const growing = update(time);
    draw(time);

    const hasOverdue = bars.some((bar) => bar.overdue);
    if (growing || (hasOverdue && !paused)) {
        frameId = requestAnimationFrame(loop);
    } else {
        frameId = null;
    }
}

function startAnimation() {
    if (frameId === null && !document.hidden) {
        frameId = requestAnimationFrame(loop);
    }
}

function stopAnimation() {
    if (frameId !== null) {
        cancelAnimationFrame(frameId);
        frameId = null;
    }
}

function redrawIfIdle() {
    if (frameId === null) {
        draw(performance.now());
    }
}

// бере свіжі дані з сервера і запускає анімацію від старих значень до нових
function refreshChart() {
    fetch('api_list.php')
        .then((response) => {
            if (!response.ok) {
                throw new Error(`Помилка сервера (${response.status})`);
            }
            return response.json();
        })
        .then((plants) => {
            chartError = '';
            bars = toBars(plants);
            animationStart = performance.now();
            startAnimation();
        })
        .catch((error) => {
            chartError = error instanceof TypeError ? 'Немає з\'єднання з сервером' : error.message;
            stopAnimation();
            draw(performance.now());
        });
}

chartToggle.addEventListener('click', () => {
    paused = !paused;
    chartToggle.textContent = paused ? 'Старт' : 'Пауза';
    if (paused) {
        if (bars.every((bar) => bar.value === bar.to)) {
            stopAnimation();
        }
        redrawIfIdle();
    } else {
        startAnimation();
    }
});

// наведення мишею показує дату поливу та інтервал рослини
chartCanvas.addEventListener('mousemove', (event) => {
    const rect = chartCanvas.getBoundingClientRect();
    const y = (event.clientY - rect.top) * (CHART_HEIGHT / rect.height);
    const index = Math.floor((y - PADDING_TOP) / ROW_HEIGHT);
    const nextHover = index >= 0 && index < bars.length ? index : -1;

    if (nextHover !== hoverIndex) {
        hoverIndex = nextHover;
        redrawIfIdle();
    }
});

chartCanvas.addEventListener('mouseleave', () => {
    hoverIndex = -1;
    redrawIfIdle();
});

// у фоновій вкладці анімація не потрібна
document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
        stopAnimation();
    } else {
        startAnimation();
    }
});

window.addEventListener('resize', () => {
    resizeCanvas();
    draw(performance.now());
});

document.fonts.ready.then(redrawIfIdle);

window.plantChart = { refresh: refreshChart };
refreshChart();
