/**
 * Shared Client-side Interactions
 */
document.addEventListener('DOMContentLoaded', () => {
    // 1. Password Confirmation Check
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    const registerForm = document.getElementById('register-form');

    if (password && confirmPassword && registerForm) {
        registerForm.addEventListener('submit', (e) => {
            if (password.value !== confirmPassword.value) {
                e.preventDefault();
                alert('Passwords do not match. Please verify.');
            }
        });
    }

    // 2. Dynamic Mechanic Fields in Registration
    const roleSelect = document.getElementById('role');
    const mechanicFields = document.getElementById('mechanic-fields');
    if (roleSelect && mechanicFields) {
        const toggleMechanicFields = () => {
            if (roleSelect.value === 'mechanic') {
                mechanicFields.style.display = 'block';
                mechanicFields.querySelectorAll('input, select').forEach(el => el.required = true);
            } else {
                mechanicFields.style.display = 'none';
                mechanicFields.querySelectorAll('input, select').forEach(el => el.required = false);
            }
        };
        roleSelect.addEventListener('change', toggleMechanicFields);
        toggleMechanicFields(); // run initially
    }

    // 3. Interactive Coordinates Picker for Simulated Map
    const mockMap = document.getElementById('interactive-map');
    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');

    if (mockMap && latInput && lngInput) {
        mockMap.addEventListener('click', (e) => {
            const rect = mockMap.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;

            // Normalize coordinate representation between 0.0000 and 100.0000
            const lat = ((rect.height - y) / rect.height * 180 - 90).toFixed(6);
            const lng = (x / rect.width * 360 - 180).toFixed(6);

            latInput.value = lat;
            lngInput.value = lng;

            // Render/move marker
            let marker = mockMap.querySelector('.map-marker');
            if (!marker) {
                marker = document.createElement('div');
                marker.className = 'map-marker';
                mockMap.appendChild(marker);
            }
            marker.style.left = `${(x / rect.width * 100).toFixed(2)}%`;
            marker.style.top = `${(y / rect.height * 100).toFixed(2)}%`;

            // Update info box
            let infoBox = mockMap.querySelector('.map-info-box');
            if (!infoBox) {
                infoBox = document.createElement('div');
                infoBox.className = 'map-info-box';
                mockMap.appendChild(infoBox);
            }
            infoBox.innerHTML = `<strong>Selected Coordinates:</strong><br>Lat: ${lat}<br>Lng: ${lng}<br><span style="color:#0ea5e9">✓ Coordinates Locked</span>`;
        });
    }

    // 4. Static / Visual Simulation on dashboards
    const staticMap = document.getElementById('static-tracker-map');
    if (staticMap) {
        const custLat = parseFloat(staticMap.dataset.custLat || '0');
        const custLng = parseFloat(staticMap.dataset.custLng || '0');
        const status = staticMap.dataset.status || 'pending';

        // Project coordinate into local grid percentages
        // Let's make a repeatable projection for display
        const getPct = (coord, isLng) => {
            const min = isLng ? -180 : -90;
            const max = isLng ? 180 : 90;
            const pct = ((coord - min) / (max - min) * 100);
            return Math.min(Math.max(pct, 10), 90); // clamp slightly inside
        };

        const custX = getPct(custLng, true);
        const custY = 100 - getPct(custLat, false); // invert Y

        // Draw customer breakdown pin
        const customerPin = document.createElement('div');
        customerPin.className = 'map-marker';
        customerPin.style.left = `${custX.toFixed(2)}%`;
        customerPin.style.top = `${custY.toFixed(2)}%`;
        customerPin.style.background = '#ef4444'; // Red for breakdown
        staticMap.appendChild(customerPin);

        // Add label overlay
        const custLabel = document.createElement('div');
        custLabel.style.position = 'absolute';
        custLabel.style.left = `${custX.toFixed(2)}%`;
        custLabel.style.top = `${(custY - 8).toFixed(2)}%`;
        custLabel.style.transform = 'translateX(-50%)';
        custLabel.style.background = 'rgba(0,0,0,0.8)';
        custLabel.style.border = '1px solid rgba(239, 68, 68, 0.4)';
        custLabel.style.padding = '2px 6px';
        custLabel.style.borderRadius = '4px';
        custLabel.style.fontSize = '0.7rem';
        custLabel.style.whiteSpace = 'nowrap';
        custLabel.innerText = 'Breakdown Spot';
        staticMap.appendChild(custLabel);

        // Draw mechanic pin if accepted or en_route
        if (status === 'accepted' || status === 'en_route' || status === 'completed') {
            const mechPin = document.createElement('div');
            mechPin.className = 'map-marker';
            mechPin.style.background = '#6366f1'; // Blue for mechanic

            let mechX, mechY;
            if (status === 'en_route') {
                // Animate mechanic driving towards customer
                mechX = custX - 25; 
                mechY = custY + 20;
                mechPin.style.left = `${mechX.toFixed(2)}%`;
                mechPin.style.top = `${mechY.toFixed(2)}%`;
                staticMap.appendChild(mechPin);

                const mechLabel = document.createElement('div');
                mechLabel.style.position = 'absolute';
                mechLabel.style.left = `${mechX.toFixed(2)}%`;
                mechLabel.style.top = `${(mechY - 8).toFixed(2)}%`;
                mechLabel.style.transform = 'translateX(-50%)';
                mechLabel.style.background = 'rgba(0,0,0,0.8)';
                mechLabel.style.border = '1px solid rgba(99, 102, 241, 0.4)';
                mechLabel.style.padding = '2px 6px';
                mechLabel.style.borderRadius = '4px';
                mechLabel.style.fontSize = '0.7rem';
                mechLabel.style.whiteSpace = 'nowrap';
                mechLabel.innerText = 'Mechanic (En Route)';
                staticMap.appendChild(mechLabel);

                // Driving simulation animation loop
                let step = 0;
                const interval = setInterval(() => {
                    step += 0.01;
                    if (step >= 1.0) {
                        clearInterval(interval);
                        mechPin.style.left = `${custX.toFixed(2)}%`;
                        mechPin.style.top = `${custY.toFixed(2)}%`;
                        mechLabel.style.left = `${custX.toFixed(2)}%`;
                        mechLabel.style.top = `${(custY - 8).toFixed(2)}%`;
                        mechLabel.innerText = 'Mechanic Arrived';
                    } else {
                        const curX = mechX + (custX - mechX) * step;
                        const curY = mechY + (custY - mechY) * step;
                        mechPin.style.left = `${curX.toFixed(2)}%`;
                        mechPin.style.top = `${curY.toFixed(2)}%`;
                        mechLabel.style.left = `${curX.toFixed(2)}%`;
                        mechLabel.style.top = `${(curY - 8).toFixed(2)}%`;
                    }
                }, 100);
            } else if (status === 'completed') {
                // Co-located
                mechX = custX;
                mechY = custY;
                mechPin.style.left = `${mechX.toFixed(2)}%`;
                mechPin.style.top = `${mechY.toFixed(2)}%`;
                staticMap.appendChild(mechPin);
            } else {
                // Accepted but stationary
                mechX = custX - 25;
                mechY = custY + 20;
                mechPin.style.left = `${mechX.toFixed(2)}%`;
                mechPin.style.top = `${mechY.toFixed(2)}%`;
                staticMap.appendChild(mechPin);
            }
        }
    }
});
