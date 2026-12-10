Auth.guard(['branch_operator']);

document.addEventListener('DOMContentLoaded', async () => {
    renderSidebar();
    let routeData = null;
    const map = BomsRiderRouteMap.create('routeMap', {
        onStopAction: async (action, deliveryId) => {
            const label = action === 'start' ? 'start this delivery' : 'mark this delivery as delivered';
            if (!window.confirm(`Are you sure you want to ${label}?${action === 'deliver' ? ' This creates the linked sale and deducts stock.' : ''}`)) return;
            try {
                await Api.put(`deliveries/index.php?id=${deliveryId}&action=status`, {
                    delivery_status: action === 'start' ? 'On the way' : 'Delivered',
                });
                const refreshed = await Api.get('routes/index.php?mine=1');
                routeData = refreshed.route;
                if (!routeData) return;
                map.render(routeData);
                document.getElementById('routeSummary').textContent = BomsRiderRouteMap.summary(routeData);
                document.getElementById('routeSequence').innerHTML = BomsRiderRouteMap.sequence(routeData);
                bindSequenceButtons();
            } catch (error) {
                window.alert(error.message || 'The delivery status could not be updated.');
            }
        },
    });
    window.addEventListener('resize', map.resize);

    const bindSequenceButtons = () => {
        document.querySelectorAll('[data-route-stop]').forEach(button => {
            button.addEventListener('click', () => map.focusStop(button.dataset.routeStop));
        });
    };

    try {
        const data = await Api.get('routes/index.php?mine=1');
        routeData = data.route;
        if (!routeData) {
            document.getElementById('routeSummary').textContent = 'No planned route is assigned to you.';
            return;
        }

        map.render(routeData);
        document.getElementById('routeSummary').textContent = BomsRiderRouteMap.summary(routeData);
        document.getElementById('routeSequence').innerHTML = BomsRiderRouteMap.sequence(routeData);
        bindSequenceButtons();
    } catch (error) {
        document.getElementById('routeSummary').textContent = error.message || 'Route could not be loaded.';
    }
});
