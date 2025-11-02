<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Phone Location Tracker</title>
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    @vite(['resources/css/app.css', 'resources/js/tracker.js'])
</head>
<body class="bg-gradient-to-br from-slate-900 via-purple-900 to-slate-900 min-h-screen">
    <div class="container mx-auto px-4 py-6 max-w-7xl">
        <!-- Header -->
        <header class="mb-8">
            <div class="bg-white/10 backdrop-blur-lg rounded-2xl shadow-2xl p-6 border border-white/20">
                <h1 class="text-4xl font-bold text-white mb-2 text-center">
                    📍 Phone Location Tracker
                </h1>
                <p class="text-purple-200 text-center text-lg">
                    Track and share real-time location with unique codes
                </p>
            </div>
        </header>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Control Panel -->
            <div class="lg:col-span-1 space-y-6">
                <!-- Start Tracking Card -->
                <div class="bg-white/10 backdrop-blur-lg rounded-2xl shadow-2xl p-6 border border-white/20">
                    <h2 class="text-2xl font-bold text-white mb-4">Start Tracking</h2>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-purple-200 mb-2 font-medium">Device Name</label>
                            <input 
                                type="text" 
                                id="deviceName" 
                                placeholder="My Phone"
                                class="w-full px-4 py-3 rounded-xl bg-white/20 border border-white/30 text-white placeholder-purple-300 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition"
                            />
                        </div>

                        <div>
                            <label class="block text-purple-200 mb-2 font-medium">Tracking Code</label>
                            <div class="flex gap-2">
                                <input 
                                    type="text" 
                                    id="trackingCode" 
                                    placeholder="Enter or generate code"
                                    class="flex-1 px-4 py-3 rounded-xl bg-white/20 border border-white/30 text-white placeholder-purple-300 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition"
                                />
                                <button 
                                    id="generateCodeBtn"
                                    class="px-4 py-3 bg-gradient-to-r from-purple-500 to-pink-500 text-white rounded-xl font-semibold hover:from-purple-600 hover:to-pink-600 transition shadow-lg hover:shadow-xl"
                                    title="Generate Code"
                                >
                                    🎲
                                </button>
                            </div>
                        </div>

                        <button 
                            id="startTrackingBtn"
                            class="w-full px-6 py-4 bg-gradient-to-r from-green-500 to-emerald-500 text-white rounded-xl font-bold text-lg hover:from-green-600 hover:to-emerald-600 transition shadow-lg hover:shadow-xl transform hover:scale-105"
                        >
                            🚀 Start Tracking
                        </button>

                        <button 
                            id="stopTrackingBtn"
                            class="w-full px-6 py-4 bg-gradient-to-r from-red-500 to-rose-500 text-white rounded-xl font-bold text-lg hover:from-red-600 hover:to-rose-600 transition shadow-lg hover:shadow-xl transform hover:scale-105 hidden"
                        >
                            ⏹️ Stop Tracking
                        </button>

                        <div id="trackingStatus" class="text-center text-purple-200 font-medium hidden">
                            <div class="flex items-center justify-center gap-2">
                                <div class="w-3 h-3 bg-green-500 rounded-full animate-pulse"></div>
                                <span>Tracking Active</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- View Location Card -->
                <div class="bg-white/10 backdrop-blur-lg rounded-2xl shadow-2xl p-6 border border-white/20">
                    <h2 class="text-2xl font-bold text-white mb-4">View Location</h2>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-purple-200 mb-2 font-medium">Enter Tracking Code</label>
                            <input 
                                type="text" 
                                id="viewTrackingCode" 
                                placeholder="Enter code to view"
                                class="w-full px-4 py-3 rounded-xl bg-white/20 border border-white/30 text-white placeholder-purple-300 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition"
                            />
                        </div>

                        <button 
                            id="viewLocationBtn"
                            class="w-full px-6 py-4 bg-gradient-to-r from-blue-500 to-cyan-500 text-white rounded-xl font-bold text-lg hover:from-blue-600 hover:to-cyan-600 transition shadow-lg hover:shadow-xl transform hover:scale-105"
                        >
                            👁️ View Location
                        </button>
                    </div>
                </div>

                <!-- Active Devices -->
                <div class="bg-white/10 backdrop-blur-lg rounded-2xl shadow-2xl p-6 border border-white/20">
                    <h2 class="text-2xl font-bold text-white mb-4">Active Devices</h2>
                    <div id="activeDevices" class="space-y-2 max-h-64 overflow-y-auto">
                        <p class="text-purple-200 text-center py-4">No active devices</p>
                    </div>
                </div>
            </div>

            <!-- Map Container -->
            <div class="lg:col-span-2">
                <div class="bg-white/10 backdrop-blur-lg rounded-2xl shadow-2xl p-6 border border-white/20">
                    <h2 class="text-2xl font-bold text-white mb-4">Live Map</h2>
                    <div id="map" class="w-full h-[600px] rounded-xl overflow-hidden shadow-lg"></div>
                    
                    <!-- Location Info -->
                    <div id="locationInfo" class="mt-4 p-4 bg-white/20 rounded-xl hidden">
                        <div class="grid grid-cols-2 gap-4 text-white">
                            <div>
                                <p class="text-purple-200 text-sm">Latitude</p>
                                <p class="font-mono font-bold" id="infoLat">-</p>
                            </div>
                            <div>
                                <p class="text-purple-200 text-sm">Longitude</p>
                                <p class="font-mono font-bold" id="infoLng">-</p>
                            </div>
                            <div>
                                <p class="text-purple-200 text-sm">Accuracy</p>
                                <p class="font-mono font-bold" id="infoAccuracy">-</p>
                            </div>
                            <div>
                                <p class="text-purple-200 text-sm">Last Updated</p>
                                <p class="font-mono font-bold" id="infoTime">-</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast Notification -->
    <div id="toast" class="fixed bottom-6 right-6 px-6 py-4 rounded-xl shadow-2xl transform translate-y-32 transition-transform duration-300 z-50">
        <p id="toastMessage" class="text-white font-semibold"></p>
    </div>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
</body>
</html>
