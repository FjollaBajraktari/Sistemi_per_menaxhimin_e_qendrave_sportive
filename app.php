<?php
header('Content-Type: application/javascript; charset=UTF-8');
?>
const SPORT_MEDIA = {
    'Fusha e Futbollit A': {
        candidates: ['img/Fusha e Futbollit A.jpg', 'img/Fusha e Futbollit A'],
        badge: 'FUTBOLL A',
        gradient: 'linear-gradient(135deg, #14532d 0%, #16a34a 55%, #0f172a 100%)'
    },
    'Fusha e Futbollit B': {
        candidates: ['img/Fusha e Futbollit B.jpg', 'img/Fusha e Futbollit B'],
        badge: 'FUTBOLL B',
        gradient: 'linear-gradient(135deg, #065f46 0%, #10b981 55%, #0f172a 100%)'
    },
    'Fusha e Basketbollit': {
        candidates: ['img/Fusha e Basketbollit.jpg', 'img/Fusha e Basketbollit'],
        badge: 'BASKETBOLL',
        gradient: 'linear-gradient(135deg, #7c2d12 0%, #ea580c 55%, #0f172a 100%)'
    },
    'Fusha e Padel': {
        candidates: ['img/Fusha e Padel.jpg', 'img/Fusha e Padel'],
        badge: 'PADEL',
        gradient: 'linear-gradient(135deg, #1e3a8a 0%, #2563eb 55%, #0f172a 100%)'
    },
    'Fusha e Padelit': {
        candidates: ['img/Fusha e Padel.jpg', 'img/Fusha e Padel'],
        badge: 'PADEL',
        gradient: 'linear-gradient(135deg, #1e3a8a 0%, #2563eb 55%, #0f172a 100%)'
    },
    'Fusha e Tenisit': {
        candidates: ['img/Fusha e Tenisit.jpg', 'img/Fusha e Tenisit'],
        badge: 'TENIS',
        gradient: 'linear-gradient(135deg, #0f766e 0%, #0d9488 55%, #0f172a 100%)'
    },
    'Futsall': {
        candidates: ['img/Futsall.jpg', 'img/Futsall'],
        badge: 'FUTSALL',
        gradient: 'linear-gradient(135deg, #1d4ed8 0%, #0ea5e9 55%, #0f172a 100%)'
    },
    'GYM': {
        candidates: ['img/GYM.jpg', 'img/GYM'],
        badge: 'FITNESS / GYM',
        gradient: 'linear-gradient(135deg, #312e81 0%, #6366f1 55%, #0f172a 100%)'
    },
    'Fusha e Volejbollit': {
        candidates: ['img/Fusha e Volejbollit.jpg', 'img/Fusha e Volejbollit', 'img/volejboll.jpg', 'img/volejboll'],
        badge: 'VOLEJBOLL',
        gradient: 'linear-gradient(135deg, #0369a1 0%, #0ea5e9 55%, #0f172a 100%)'
    },
    'Salla e Arteve Marciale': {
        candidates: ['img/Salla e Arteve Marciale.jpg', 'img/Salla e Arteve Marciale', 'img/arte-marciale.jpg', 'img/arte-marciale'],
        badge: 'ARTE MARCIALE',
        gradient: 'linear-gradient(135deg, #7f1d1d 0%, #dc2626 55%, #0f172a 100%)'
    },
    'Studio e Pilates': {
        candidates: ['img/Studio e Pilates.jpg', 'img/Studio e Pilates', 'img/pilates.jpg', 'img/pilates'],
        badge: 'PILATES',
        gradient: 'linear-gradient(135deg, #115e59 0%, #14b8a6 55%, #0f172a 100%)'
    },
    'Zona e Ping Pongut': {
        candidates: ['img/Zona e Ping Pongut.jpg', 'img/Zona e Ping Pongut', 'img/ping-pong.jpg', 'img/ping-pong'],
        badge: 'PING PONG',
        gradient: 'linear-gradient(135deg, #78350f 0%, #d97706 55%, #0f172a 100%)'
    },
    'Salla e Bilardos': {
        candidates: ['img/Salla e Bilardos.jpg', 'img/Salla e Bilardos', 'img/bilardo.jpg', 'img/bilardo'],
        badge: 'BILARDO',
        gradient: 'linear-gradient(135deg, #064e3b 0%, #059669 55%, #0f172a 100%)'
    }
};

function getMediaForFacility(name, sportType, imageUrl) {
    const cleanName = String(name || '').trim();
    const cleanSport = String(sportType || '').trim();
    const lower = (cleanName + ' ' + cleanSport).toLowerCase();

    let matched = SPORT_MEDIA[cleanName] || null;

    if (!matched) {
        if (lower.includes('volejboll') || lower.includes('volleyball')) {
            matched = SPORT_MEDIA['Fusha e Volejbollit'];
        } else if (lower.includes('arte marciale') || lower.includes('martial') || lower.includes('karate') || lower.includes('judo')) {
            matched = SPORT_MEDIA['Salla e Arteve Marciale'];
        } else if (lower.includes('pilates')) {
            matched = SPORT_MEDIA['Studio e Pilates'];
        } else if (lower.includes('ping pong') || lower.includes('pingpong') || lower.includes('table tennis')) {
            matched = SPORT_MEDIA['Zona e Ping Pongut'];
        } else if (lower.includes('bilardo') || lower.includes('billiards')) {
            matched = SPORT_MEDIA['Salla e Bilardos'];
        } else if (lower.includes('basket')) {
            matched = SPORT_MEDIA['Fusha e Basketbollit'];
        } else if (lower.includes('padel')) {
            matched = SPORT_MEDIA['Fusha e Padel'];
        } else if (lower.includes('tenis')) {
            matched = SPORT_MEDIA['Fusha e Tenisit'];
        } else if (lower.includes('futsal')) {
            matched = SPORT_MEDIA['Futsall'];
        } else if (lower.includes('gym') || lower.includes('fitnes') || lower.includes('palest')) {
            matched = SPORT_MEDIA['GYM'];
        } else if (lower.includes('futbol')) {
            matched = SPORT_MEDIA['Fusha e Futbollit A'];
        }
    }

    const candidates = [];
    if (imageUrl) {
        candidates.push(String(imageUrl));
    }
    if (matched && Array.isArray(matched.candidates)) {
        candidates.push(...matched.candidates);
    }
    if (cleanName) {
        candidates.push('img/' + cleanName + '.jpg');
        candidates.push('img/' + cleanName);
        candidates.push('img/' + cleanName + '.png');
        candidates.push('img/' + cleanName + '.webp');
    }

    const uniqueCandidates = [...new Set(candidates.filter(Boolean))];

    return {
        img: uniqueCandidates[0] || ('img/' + cleanName),
        candidates: uniqueCandidates,
        badge: matched ? matched.badge : (cleanSport || cleanName || 'FUSHË SPORTIVE').toUpperCase(),
        gradient: matched ? matched.gradient : 'linear-gradient(135deg, #0f172a 0%, #0284c7 55%, #10b981 100%)'
    };
}

function encodeImagePath(path) {
    return encodeURI(path);
}

function loadImageWithCandidates(imgEl, candidates, onAllFailed) {
    if (!imgEl || !Array.isArray(candidates) || candidates.length === 0) {
        if (typeof onAllFailed === 'function') onAllFailed();
        return;
    }

    let index = 0;

    function tryNext() {
        if (index >= candidates.length) {
            if (typeof onAllFailed === 'function') onAllFailed();
            return;
        }
        const nextPath = candidates[index++];
        imgEl.src = encodeImagePath(nextPath);
    }

    imgEl.addEventListener('error', tryNext);
    tryNext();
}

const urlParams = new URLSearchParams(window.location.search);

let facilitiesData = [];
let selectedFacilityId = urlParams.get('fusha_id') || '';
let selectedDate = urlParams.get('data') || '';
let selectedTime = '';
let bookedSlots = [];
let filterDateValue = '';

const facilityCardsEl = document.getElementById('facilityCards');
const facilitiesCountEl = document.getElementById('facilitiesCount');
const facilitySelectEl = document.getElementById('fusha_id');
const facilityMetaEl = document.getElementById('facilityMeta');
const userNameInputEl = document.getElementById('emri_perdorusit');
const dateInputEl = document.getElementById('data_rezervimit');
const hourSelectEl = document.getElementById('ora_vetem');
const minuteSelectEl = document.getElementById('minut_vetem');
const timeSlotsEl = document.getElementById('timeSlots');
const messageEl = document.getElementById('message');
const bookingFormEl = document.getElementById('bookingForm');
const reservationsBodyEl = document.getElementById('reservationsBody');
const filterDateEl = document.getElementById('filterDate');
const clearFilterBtnEl = document.getElementById('clearFilterBtn');

const sumUserEl = document.getElementById('sumUser');
const sumFacilityEl = document.getElementById('sumFacility');
const sumMetaEl = document.getElementById('sumMeta');
const sumDateEl = document.getElementById('sumDate');
const sumTimeEl = document.getElementById('sumTime');
const sumStatusEl = document.getElementById('sumStatus');

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function showMessage(text, type) {
    if (!messageEl) return;
    messageEl.textContent = text;
    messageEl.className = 'show ' + (type || 'info');
}

function clearMessage() {
    if (!messageEl) return;
    messageEl.textContent = '';
    messageEl.className = '';
}

function getSelectedFacilityObj() {
    return facilitiesData.find(function (f) {
        return String(f.id) === String(selectedFacilityId);
    }) || null;
}

function updateSummary() {
    const nameVal = (userNameInputEl?.value || '').trim();
    const fac = getSelectedFacilityObj();

    if (sumUserEl) sumUserEl.textContent = nameVal || '—';

    if (fac) {
        if (sumFacilityEl) sumFacilityEl.textContent = fac.emri_fushes;
        if (sumMetaEl) {
            sumMetaEl.textContent = fac.lloji_sportit + ' • Kap: ' + fac.kapaciteti + ' • ' + fac.lokacioni;
        }
    } else {
        if (sumFacilityEl) sumFacilityEl.textContent = '—';
        if (sumMetaEl) sumMetaEl.textContent = '—';
    }

    if (sumDateEl) sumDateEl.textContent = selectedDate || '—';
    if (sumTimeEl) sumTimeEl.textContent = selectedTime || '—';

    if (sumStatusEl) {
        sumStatusEl.textContent = 'Në pritje';
        sumStatusEl.className = 'status-pending';
    }
}

function ensureGalleryStyles() {
    if (document.getElementById('facilityGalleryReserveStyle')) return;

    const style = document.createElement('style');
    style.id = 'facilityGalleryReserveStyle';
    style.textContent = `
        .facility-photo-box {
            width: 100%;
            height: 160px;
            border-radius: 10px;
            overflow: hidden;
            position: relative;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .facility-photo-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .facility-photo-fallback {
            color: #ffffff;
            font-weight: 700;
            font-size: 0.9rem;
            padding: 8px;
            text-align: center;
        }
        .facility-card-body {
            display: flex;
            flex-direction: column;
            gap: 4px;
            margin-bottom: 12px;
        }
        .btn-reserve-facility {
            width: 100%;
            padding: 9px 14px;
            border: none;
            border-radius: 8px;
            background: #16a34a;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.92rem;
            cursor: pointer;
            transition: background 0.15s ease, transform 0.12s ease;
        }
        .btn-reserve-facility:hover {
            background: #15803d;
            transform: translateY(-1px);
        }
    `;
    document.head.appendChild(style);
}

function goToReservePage(facilityId) {
    const params = new URLSearchParams();
    if (facilityId) {
        params.set('fusha_id', String(facilityId));
    }
    if (selectedDate) {
        params.set('data', selectedDate);
    }
    window.location.href = 'rezervo.php?' + params.toString();
}

function renderFacilities() {
    ensureGalleryStyles();

    if (facilitiesCountEl) {
        facilitiesCountEl.textContent = facilitiesData.length + ' fusha';
    }

    if (facilitySelectEl) {
        facilitySelectEl.innerHTML = '<option value="">-- Zgjidhni një fushë --</option>';
        facilitiesData.forEach(function (fac) {
            const opt = document.createElement('option');
            opt.value = fac.id;
            opt.textContent = fac.emri_fushes + ' (' + fac.lloji_sportit + ')';
            if (String(fac.id) === String(selectedFacilityId)) {
                opt.selected = true;
            }
            facilitySelectEl.appendChild(opt);
        });
    }

    if (!facilityCardsEl) return;

    if (!facilitiesData.length) {
        facilityCardsEl.innerHTML = '<div class="skeleton-card">Nuk ka fusha të regjistruara.</div>';
        return;
    }

    facilityCardsEl.innerHTML = '';
    facilitiesData.forEach(function (fac) {
        const isActive = String(fac.id) === String(selectedFacilityId);
        const media = getMediaForFacility(fac.emri_fushes, fac.lloji_sportit, fac.image_url);
        const safeName = escapeHtml(fac.emri_fushes);
        const safeSport = escapeHtml(fac.lloji_sportit);
        const safeCap = escapeHtml(fac.kapaciteti);
        const safeLoc = escapeHtml(fac.lokacioni);

        const card = document.createElement('div');
        card.className = 'facility-card' + (isActive ? ' active' : '');
        card.dataset.id = fac.id;
        card.innerHTML =
            '<div class="facility-photo-box" style="background: ' + media.gradient + ';">' +
                '<img alt="' + safeName + '">' +
            '</div>' +
            '<div class="facility-card-body">' +
                '<div class="facility-card-title">' + safeName + '</div>' +
                '<div class="facility-card-sub">' + safeSport + ' • Kap: ' + safeCap + ' • ' + safeLoc + '</div>' +
            '</div>' +
            '<button type="button" class="btn-reserve-facility">Rezervo</button>';

        const imgEl = card.querySelector('.facility-photo-box img');
        const boxEl = card.querySelector('.facility-photo-box');
        if (imgEl && boxEl) {
            loadImageWithCandidates(imgEl, media.candidates, function () {
                imgEl.remove();
                const fallback = document.createElement('div');
                fallback.className = 'facility-photo-fallback';
                fallback.textContent = media.badge;
                boxEl.appendChild(fallback);
            });
        }

        card.addEventListener('click', function () {
            selectFacility(fac.id);
        });

        const reserveBtn = card.querySelector('.btn-reserve-facility');
        if (reserveBtn) {
            reserveBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                goToReservePage(fac.id);
            });
        }

        facilityCardsEl.appendChild(card);
    });
}

function selectFacility(id) {
    selectedFacilityId = id ? String(id) : '';
    if (facilitySelectEl) {
        facilitySelectEl.value = selectedFacilityId;
    }

    const fac = getSelectedFacilityObj();
    if (facilityMetaEl) {
        facilityMetaEl.textContent = fac
            ? (fac.lloji_sportit + ' • Kapaciteti: ' + fac.kapaciteti + ' persona • Lokacioni: ' + fac.lokacioni)
            : '';
    }

    document.querySelectorAll('.facility-card').forEach(function (card) {
        card.classList.toggle('active', String(card.dataset.id) === String(selectedFacilityId));
    });

    updateSummary();
    loadAvailability();
}

function syncTimeInputsFromSelected() {
    if (!selectedTime || !selectedTime.includes(':')) {
        if (hourSelectEl) hourSelectEl.value = '';
        if (minuteSelectEl) minuteSelectEl.value = '';
        return;
    }
    const parts = selectedTime.split(':');
    if (hourSelectEl) hourSelectEl.value = parts[0] || '';
    if (minuteSelectEl) minuteSelectEl.value = parts[1] || '';
}

function syncSelectedTimeFromInputs() {
    const hh = hourSelectEl?.value || '';
    const mm = minuteSelectEl?.value || '';
    selectedTime = (hh && mm) ? (hh + ':' + mm) : '';
    updateSummary();
    renderTimeSlots();
}

function renderTimeSlots() {
    if (!timeSlotsEl) return;

    if (!selectedFacilityId || !selectedDate) {
        timeSlotsEl.innerHTML = '<span class="slot-hint">Zgjidhni fushën dhe datën për të parë oraret e lira dhe të zëna.</span>';
        return;
    }

    const hours = ['08','09','10','11','12','13','14','15','16','17','18','19','20','21','22','23'];
    const html = hours.map(function (h) {
        const slotTime = h + ':00';
        const isBooked = bookedSlots.some(function (b) {
            return String(b).startsWith(slotTime);
        });
        const isSelected = selectedTime === slotTime;

        if (isBooked) {
            return '<button type="button" class="slot-btn booked" disabled title="E zënë">' + slotTime + ' (Zënë)</button>';
        }
        return '<button type="button" class="slot-btn' + (isSelected ? ' selected' : '') + '" data-slot="' + slotTime + '">' + slotTime + '</button>';
    }).join('');

    timeSlotsEl.innerHTML = '<div class="slots-row">' + html + '</div>';

    timeSlotsEl.querySelectorAll('.slot-btn:not(.booked)').forEach(function (btn) {
        btn.addEventListener('click', function () {
            selectedTime = btn.dataset.slot;
            syncTimeInputsFromSelected();
            updateSummary();
            renderTimeSlots();
        });
    });
}

async function loadFacilities() {
    try {
        const res = await fetch('facilities.php?action=list');
        const data = await res.json();
        if (!res.ok || data.error) {
            throw new Error(data.error || 'Gabim gjatë ngarkimit të fushave.');
        }
        facilitiesData = Array.isArray(data.facilities) ? data.facilities : [];
        if (!selectedFacilityId && facilitiesData.length > 0) {
            selectedFacilityId = String(facilitiesData[0].id);
        }
        renderFacilities();
        selectFacility(selectedFacilityId);
    } catch (err) {
        if (facilityCardsEl) {
            facilityCardsEl.innerHTML = '<div class="skeleton-card">' + escapeHtml(err.message) + '</div>';
        }
    }
}

async function loadAvailability() {
    bookedSlots = [];
    if (!selectedFacilityId || !selectedDate) {
        renderTimeSlots();
        return;
    }

    try {
        const params = new URLSearchParams({
            action: 'availability',
            fusha_id: selectedFacilityId,
            data_rezervimit: selectedDate
        });
        const res = await fetch('facilities.php?' + params.toString());
        const data = await res.json();
        if (res.ok && Array.isArray(data.booked_slots)) {
            bookedSlots = data.booked_slots;
        }
    } catch (_) {
        bookedSlots = [];
    }
    renderTimeSlots();
}

async function loadReservations() {
    if (!reservationsBodyEl) return;

    try {
        const params = new URLSearchParams({ action: 'reservations' });
        if (filterDateValue) {
            params.set('data', filterDateValue);
        }
        const res = await fetch('facilities.php?' + params.toString());
        const data = await res.json();
        if (!res.ok || data.error) {
            throw new Error(data.error || 'Gabim gjatë ngarkimit të rezervimeve.');
        }

        const list = Array.isArray(data.reservations) ? data.reservations : [];
        if (!list.length) {
            reservationsBodyEl.innerHTML = '<tr><td colspan="6" class="empty-cell">Nuk ka rezervime për t’u shfaqur.</td></tr>';
            return;
        }

        reservationsBodyEl.innerHTML = '';
        list.forEach(function (item) {
            const tr = document.createElement('tr');
            const statusLower = String(item.statusi || '').toLowerCase();
            const isCancelled = statusLower.includes('anul') || statusLower.includes('cancel');
            const badgeClass = isCancelled ? 'badge-cancelled' : 'badge-confirmed';

            tr.innerHTML =
                '<td><strong>' + escapeHtml(item.emri_perdorusit || '') + '</strong></td>' +
                '<td>' + escapeHtml(item.emri_fushes || '') + '</td>' +
                '<td>' + escapeHtml(item.data_rezervimit || '') + '</td>' +
                '<td>' + escapeHtml(String(item.ora_rezervimit || '').slice(0, 5)) + '</td>' +
                '<td><span class="badge-status ' + badgeClass + '">' + escapeHtml(item.statusi || '') + '</span></td>' +
                '<td class="no-print">' +
                    (!isCancelled
                        ? '<button type="button" class="btn-cancel" data-id="' + escapeHtml(item.id ?? '') + '">Anulo</button>'
                        : '—') +
                '</td>';

            reservationsBodyEl.appendChild(tr);
        });
    } catch (err) {
        reservationsBodyEl.innerHTML = '<tr><td colspan="6" class="empty-cell">' + escapeHtml(err.message) + '</td></tr>';
    }
}

if (userNameInputEl) {
    userNameInputEl.addEventListener('input', updateSummary);
}

if (facilitySelectEl) {
    facilitySelectEl.addEventListener('change', function (e) {
        selectFacility(e.target.value);
    });
}

if (dateInputEl) {
    dateInputEl.addEventListener('change', function (e) {
        selectedDate = e.target.value || '';
        updateSummary();
        loadAvailability();
    });
}

if (hourSelectEl) {
    hourSelectEl.addEventListener('change', syncSelectedTimeFromInputs);
}

if (minuteSelectEl) {
    minuteSelectEl.addEventListener('change', syncSelectedTimeFromInputs);
}

if (filterDateEl) {
    filterDateEl.addEventListener('change', function (e) {
        filterDateValue = e.target.value || '';
        loadReservations();
    });
}

if (clearFilterBtnEl) {
    clearFilterBtnEl.addEventListener('click', function () {
        filterDateValue = '';
        if (filterDateEl) filterDateEl.value = '';
        loadReservations();
    });
}

document.addEventListener('DOMContentLoaded', function () {
    const today = new Date().toISOString().split('T')[0];
    if (dateInputEl) {
        if (!dateInputEl.value) {
            dateInputEl.value = selectedDate || today;
        }
        selectedDate = dateInputEl.value;
    } else if (!selectedDate) {
        selectedDate = today;
    }

    updateSummary();
    loadFacilities().then(function () {
        loadReservations();
    });
});