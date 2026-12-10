(() => {
    const branches = [
        {
            name: 'Branch A · Malilipot',
            address: 'E.V.A. Gas Trading Malilipot Branch, Loyola Street, Malilipot, Albay',
            coordinates: [13.3199218, 123.7398304],
        },
        {
            name: 'Branch B · San Jose',
            address: 'E.V.A. Gas Trading San Jose Branch, San Jose, Albay',
            coordinates: [13.2955535, 123.7565205],
        },
    ];

    function branchPin(index) {
        return L.divIcon({
            className: 'boms-branch-pin',
            html: `<span><b>${index + 1}</b></span>`,
            iconSize: [36, 36],
            iconAnchor: [18, 34],
            popupAnchor: [0, -34],
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        const mapNode = document.getElementById('branchMap');
        if (!mapNode || typeof L === 'undefined') return;
        const map = L.map(mapNode, { scrollWheelZoom: false });
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
        }).addTo(map);
        const markers = branches.map((branch, index) => L.marker(branch.coordinates, { icon: branchPin(index) })
            .addTo(map)
            .bindPopup(`<strong>${branch.name}</strong><br><span>${branch.address}</span>`));
        map.fitBounds(L.featureGroup(markers).getBounds(), { padding: [52, 52], maxZoom: 13 });
        window.addEventListener('resize', () => map.invalidateSize(), { passive: true });
    });
})();
