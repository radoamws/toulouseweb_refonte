import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

/**
 * Carte de localisation sur les fiches annuaire (audit attractivité,
 * 02/12/2026) : `listings.lat/lng` existait déjà en base mais n'était
 * jamais affiché visuellement — seulement dans le JSON-LD `geo`. OpenStreetMap
 * (tuiles officielles, gratuites, sans clé API) plutôt que Google Maps.
 */
document.querySelectorAll('[data-listing-map]').forEach((el) => {
    const lat = parseFloat(el.dataset.lat);
    const lng = parseFloat(el.dataset.lng);
    if (Number.isNaN(lat) || Number.isNaN(lng)) {
        return;
    }

    const map = L.map(el, { scrollWheelZoom: false }).setView([lat, lng], 15);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        maxZoom: 19,
    }).addTo(map);

    L.marker([lat, lng]).addTo(map);
});
