import './bootstrap';

// Global variables
let map;
let markers = {};
let trackingInterval;
let currentTrackingCode = null;
let isTracking = false;

// Initialize map
function initMap() {
    map = L.map('map').setView([0, 0], 2);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);
}

// Show toast notification
function showToast(message, type = 'info') {
    const toast = document.getElementById('toast');
    const toastMessage = document.getElementById('toastMessage');
    
    toastMessage.textContent = message;
    
    // Set background color based on type
    const colors = {
        success: 'bg-gradient-to-r from-green-500 to-emerald-500',
        error: 'bg-gradient-to-r from-red-500 to-rose-500',
        info: 'bg-gradient-to-r from-blue-500 to-cyan-500',
        warning: 'bg-gradient-to-r from-yellow-500 to-orange-500'
    };
    
    toast.className = `fixed bottom-6 right-6 px-6 py-4 rounded-xl shadow-2xl transform transition-transform duration-300 z-50 ${colors[type] || colors.info}`;
    toast.style.transform = 'translateY(0)';
    
    setTimeout(() => {
        toast.style.transform = 'translateY(8rem)';
    }, 3000);
}

// Add or update marker on map
function addMarker(lat, lng, trackingCode, deviceName, isCurrentDevice = false) {
    const key = trackingCode;
    
    // Remove existing marker if present
    if (markers[key]) {
        map.removeLayer(markers[key]);
    }
    
    // Create custom icon
    const iconColor = isCurrentDevice ? 'green' : 'blue';
    const icon = L.divIcon({
        className: 'custom-marker',
        html: `<div style="background-color: ${iconColor}; width: 30px; height: 30px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 8px rgba(0,0,0,0.3);"></div>`,
        iconSize: [30, 30],
        iconAnchor: [15, 15]
    });
    
    // Create marker
    const marker = L.marker([lat, lng], { icon })
        .addTo(map)
        .bindPopup(`
            <div style="text-align: center;">
                <strong>${deviceName || 'Unknown Device'}</strong><br>
                <small>Code: ${trackingCode}</small><br>
                <small>Lat: ${lat.toFixed(6)}</small><br>
                <small>Lng: ${lng.toFixed(6)}</small>
            </div>
        `);
    
    markers[key] = marker;
    
    // Center map on marker if it's the current device
    if (isCurrentDevice) {
        map.setView([lat, lng], 15);
    }
    
    return marker;
}

// Update location info panel
function updateLocationInfo(lat, lng, accuracy, time) {
    document.getElementById('locationInfo').classList.remove('hidden');
    document.getElementById('infoLat').textContent = lat.toFixed(6);
    document.getElementById('infoLng').textContent = lng.toFixed(6);
    document.getElementById('infoAccuracy').textContent = accuracy ? `±${accuracy.toFixed(0)}m` : 'N/A';
    document.getElementById('infoTime').textContent = new Date(time).toLocaleTimeString();
}

// Generate tracking code
async function generateTrackingCode() {
    try {
        const response = await fetch('/api/tracking/generate-code', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        });
        
        const data = await response.json();
        
        if (data.success) {
            document.getElementById('trackingCode').value = data.tracking_code;
            showToast('Tracking code generated!', 'success');
        } else {
            showToast('Failed to generate code', 'error');
        }
    } catch (error) {
        console.error('Error generating code:', error);
        showToast('Error generating code', 'error');
    }
}

// Send location to server
async function sendLocation(lat, lng, accuracy) {
    const trackingCode = document.getElementById('trackingCode').value.trim();
    const deviceName = document.getElementById('deviceName').value.trim() || 'Unknown Device';
    
    if (!trackingCode) {
        showToast('Please enter a tracking code', 'warning');
        return false;
    }
    
    try {
        const response = await fetch('/api/tracking/locations', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                tracking_code: trackingCode,
                device_name: deviceName,
                latitude: lat,
                longitude: lng,
                accuracy: accuracy
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            addMarker(lat, lng, trackingCode, deviceName, true);
            updateLocationInfo(lat, lng, accuracy, new Date());
            return true;
        } else {
            showToast('Failed to save location', 'error');
            return false;
        }
    } catch (error) {
        console.error('Error sending location:', error);
        showToast('Error sending location', 'error');
        return false;
    }
}

// Get current location
function getCurrentLocation() {
    if (!navigator.geolocation) {
        showToast('Geolocation is not supported by your browser', 'error');
        return;
    }
    
    navigator.geolocation.getCurrentPosition(
        async (position) => {
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;
            const accuracy = position.coords.accuracy;
            
            await sendLocation(lat, lng, accuracy);
        },
        (error) => {
            console.error('Geolocation error:', error);
            showToast('Unable to get location: ' + error.message, 'error');
        },
        {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 0
        }
    );
}

// Start tracking
function startTracking() {
    const trackingCode = document.getElementById('trackingCode').value.trim();
    
    if (!trackingCode) {
        showToast('Please enter a tracking code', 'warning');
        return;
    }
    
    currentTrackingCode = trackingCode;
    isTracking = true;
    
    // Update UI
    document.getElementById('startTrackingBtn').classList.add('hidden');
    document.getElementById('stopTrackingBtn').classList.remove('hidden');
    document.getElementById('trackingStatus').classList.remove('hidden');
    document.getElementById('trackingCode').disabled = true;
    document.getElementById('generateCodeBtn').disabled = true;
    
    // Get initial location
    getCurrentLocation();
    
    // Update location every 10 seconds
    trackingInterval = setInterval(() => {
        getCurrentLocation();
    }, 10000);
    
    showToast('Tracking started!', 'success');
}

// Stop tracking
function stopTracking() {
    isTracking = false;
    currentTrackingCode = null;
    
    if (trackingInterval) {
        clearInterval(trackingInterval);
        trackingInterval = null;
    }
    
    // Update UI
    document.getElementById('startTrackingBtn').classList.remove('hidden');
    document.getElementById('stopTrackingBtn').classList.add('hidden');
    document.getElementById('trackingStatus').classList.add('hidden');
    document.getElementById('trackingCode').disabled = false;
    document.getElementById('generateCodeBtn').disabled = false;
    
    showToast('Tracking stopped', 'info');
}

// View location by tracking code
async function viewLocation() {
    const trackingCode = document.getElementById('viewTrackingCode').value.trim();
    
    if (!trackingCode) {
        showToast('Please enter a tracking code', 'warning');
        return;
    }
    
    try {
        const response = await fetch(`/api/tracking/locations/${trackingCode}`);
        const data = await response.json();
        
        if (data.success && data.data) {
            const location = data.data;
            addMarker(
                parseFloat(location.latitude),
                parseFloat(location.longitude),
                location.tracking_code,
                location.device_name,
                false
            );
            updateLocationInfo(
                parseFloat(location.latitude),
                parseFloat(location.longitude),
                parseFloat(location.accuracy),
                location.tracked_at
            );
            showToast('Location found!', 'success');
        } else {
            showToast('No location found for this code', 'error');
        }
    } catch (error) {
        console.error('Error fetching location:', error);
        showToast('Error fetching location', 'error');
    }
}

// Load active devices
async function loadActiveDevices() {
    try {
        const response = await fetch('/api/tracking/active');
        const data = await response.json();
        
        if (data.success && data.data.length > 0) {
            const container = document.getElementById('activeDevices');
            container.innerHTML = '';
            
            data.data.forEach(device => {
                const deviceEl = document.createElement('div');
                deviceEl.className = 'p-3 bg-white/20 rounded-lg cursor-pointer hover:bg-white/30 transition';
                deviceEl.innerHTML = `
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-white font-semibold">${device.device_name || 'Unknown'}</p>
                            <p class="text-purple-200 text-sm">${device.tracking_code}</p>
                        </div>
                        <div class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></div>
                    </div>
                `;
                
                deviceEl.addEventListener('click', () => {
                    document.getElementById('viewTrackingCode').value = device.tracking_code;
                    viewLocation();
                });
                
                container.appendChild(deviceEl);
            });
        }
    } catch (error) {
        console.error('Error loading active devices:', error);
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    initMap();
    loadActiveDevices();
    
    // Refresh active devices every 30 seconds
    setInterval(loadActiveDevices, 30000);
    
    // Event listeners
    document.getElementById('generateCodeBtn').addEventListener('click', generateTrackingCode);
    document.getElementById('startTrackingBtn').addEventListener('click', startTracking);
    document.getElementById('stopTrackingBtn').addEventListener('click', stopTracking);
    document.getElementById('viewLocationBtn').addEventListener('click', viewLocation);
    
    // Allow Enter key to view location
    document.getElementById('viewTrackingCode').addEventListener('keypress', (e) => {
        if (e.key === 'Enter') {
            viewLocation();
        }
    });
});
