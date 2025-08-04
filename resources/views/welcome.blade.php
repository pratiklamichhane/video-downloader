<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Video Downloader - Download from Any Platform</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        
        body {
            font-family: 'Inter', sans-serif;
        }
        
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .glass-effect {
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.1);
        }
        
        .progress-bar {
            background: linear-gradient(90deg, #667eea, #764ba2);
        }
        
        .card-hover {
            transition: all 0.3s ease;
        }
        
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }
        
        .pulse-animation {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        
        .slide-in {
            animation: slideIn 0.5s ease-out;
        }
        
        @keyframes slideIn {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <div x-data="videoDownloader()" class="min-h-screen">
        <!-- Header -->
        <header class="gradient-bg shadow-lg">
            <div class="container mx-auto px-6 py-8">
                <div class="text-center">
                    <h1 class="text-4xl font-bold text-white mb-2">
                        <i class="fas fa-download mr-3"></i>Video Downloader
                    </h1>
                    <p class="text-blue-100 text-lg">Download videos from YouTube, Instagram, TikTok, and more!</p>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="container mx-auto px-6 py-8">
            <!-- Download Form -->
            <div class="max-w-4xl mx-auto">
                <div class="bg-white rounded-2xl shadow-xl p-8 mb-8 card-hover">
                    <form @submit.prevent="startDownload()" class="space-y-6">
                        <!-- URL Input -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-link mr-2"></i>Video URL
                            </label>
                            <input 
                                type="url" 
                                x-model="formData.url"
                                placeholder="Paste your video URL here (YouTube, Instagram, TikTok, etc.)"
                                class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200"
                                required
                                :disabled="isDownloading"
                            >
                        </div>

                        <!-- Format Selection -->
                        <div class="grid md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    <i class="fas fa-cog mr-2"></i>Download Format
                                </label>
                                <select 
                                    x-model="formData.format"
                                    class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                    :disabled="isDownloading"
                                >
                                    <option value="best">Best Quality (Auto)</option>
                                    <option value="1080p">1080p (HD)</option>
                                    <option value="720p">720p (HD)</option>
                                    <option value="mp4">MP4 (Standard)</option>
                                    <option value="mp3">Audio Only (MP3)</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    <i class="fas fa-file-signature mr-2"></i>Custom Filename (Optional)
                                </label>
                                <input 
                                    type="text" 
                                    x-model="formData.filename"
                                    placeholder="Enter custom filename"
                                    class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                    :disabled="isDownloading"
                                >
                            </div>
                        </div>

                        <!-- Download Button -->
                        <div class="text-center">
                            <button 
                                type="submit"
                                class="bg-gradient-to-r from-blue-500 to-purple-600 text-white px-8 py-4 rounded-lg font-semibold text-lg shadow-lg hover:shadow-xl transform hover:scale-105 transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none"
                                :disabled="isDownloading || !formData.url"
                            >
                                <span x-show="!isDownloading">
                                    <i class="fas fa-download mr-2"></i>Start Download
                                </span>
                                <span x-show="isDownloading" class="pulse-animation">
                                    <i class="fas fa-spinner fa-spin mr-2"></i>Processing...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Progress Section -->
                <div x-show="currentDownload" class="bg-white rounded-2xl shadow-xl p-8 mb-8 slide-in">
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">
                        <i class="fas fa-clock mr-2"></i>Download Progress
                    </h3>
                    
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-medium text-gray-700" x-text="currentDownload?.message || 'Preparing...'"></span>
                            <span class="text-sm font-semibold text-blue-600" x-text="(currentDownload?.progress || 0) + '%'"></span>
                        </div>
                        
                        <div class="w-full bg-gray-200 rounded-full h-3">
                            <div 
                                class="progress-bar h-3 rounded-full transition-all duration-300 ease-out"
                                :style="`width: ${currentDownload?.progress || 0}%`"
                            ></div>
                        </div>
                        
                        <div x-show="currentDownload?.status === 'completed'" class="flex items-center justify-between bg-green-50 p-4 rounded-lg">
                            <div class="flex items-center text-green-800">
                                <i class="fas fa-check-circle mr-2"></i>
                                <span>Download completed successfully!</span>
                            </div>
                            <div class="space-x-2">
                                <button 
                                    @click="downloadFile(currentDownload.filename)"
                                    class="bg-green-500 text-white px-4 py-2 rounded-lg hover:bg-green-600 transition-colors"
                                >
                                    <i class="fas fa-download mr-1"></i>Download
                                </button>
                                <button 
                                    @click="deleteFile(currentDownload.filename)"
                                    class="bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600 transition-colors"
                                >
                                    <i class="fas fa-trash mr-1"></i>Delete
                                </button>
                            </div>
                        </div>
                        
                        <div x-show="currentDownload?.status === 'error'" class="bg-red-50 p-4 rounded-lg">
                            <div class="flex items-center text-red-800">
                                <i class="fas fa-exclamation-circle mr-2"></i>
                                <span x-text="currentDownload?.message || 'An error occurred'"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Downloads -->
                <div x-show="recentDownloads.length > 0" class="bg-white rounded-2xl shadow-xl p-8 mb-8">
                    <h3 class="text-xl font-semibold text-gray-800 mb-6">
                        <i class="fas fa-history mr-2"></i>Recent Downloads
                    </h3>
                    
                    <div class="space-y-4">
                        <template x-for="download in recentDownloads" :key="download.filename">
                            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                                <div class="flex-1">
                                    <p class="font-medium text-gray-800" x-text="download.filename"></p>
                                    <p class="text-sm text-gray-600">Format: <span x-text="download.format"></span></p>
                                    <p class="text-xs text-gray-500" x-text="'Downloaded: ' + new Date(download.downloaded_at).toLocaleString()"></p>
                                </div>
                                <div class="flex space-x-2">
                                    <button 
                                        @click="downloadFile(download.filename)"
                                        class="bg-blue-500 text-white px-3 py-1 rounded hover:bg-blue-600 transition-colors text-sm"
                                    >
                                        <i class="fas fa-download"></i>
                                    </button>
                                    <button 
                                        @click="deleteFile(download.filename)"
                                        class="bg-red-500 text-white px-3 py-1 rounded hover:bg-red-600 transition-colors text-sm"
                                    >
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- All Downloads -->
                <div class="bg-white rounded-2xl shadow-xl p-8">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-xl font-semibold text-gray-800">
                            <i class="fas fa-folder mr-2"></i>All Downloads
                        </h3>
                        <button 
                            @click="loadAllDownloads()"
                            class="bg-blue-500 text-white px-4 py-2 rounded-lg hover:bg-blue-600 transition-colors"
                        >
                            <i class="fas fa-refresh mr-1"></i>Refresh
                        </button>
                    </div>
                    
                    <div x-show="allDownloads.length === 0" class="text-center py-8 text-gray-500">
                        <i class="fas fa-inbox fa-3x mb-4"></i>
                        <p>No downloads found</p>
                    </div>
                    
                    <div x-show="allDownloads.length > 0" class="space-y-4">
                        <template x-for="file in allDownloads" :key="file.name">
                            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                                <div class="flex-1">
                                    <p class="font-medium text-gray-800" x-text="file.name"></p>
                                    <p class="text-sm text-gray-600">Size: <span x-text="file.size"></span></p>
                                    <p class="text-xs text-gray-500" x-text="'Created: ' + file.created"></p>
                                </div>
                                <div class="flex space-x-2">
                                    <button 
                                        @click="downloadFile(file.name)"
                                        class="bg-blue-500 text-white px-3 py-1 rounded hover:bg-blue-600 transition-colors text-sm"
                                    >
                                        <i class="fas fa-download"></i>
                                    </button>
                                    <button 
                                        @click="deleteFile(file.name)"
                                        class="bg-red-500 text-white px-3 py-1 rounded hover:bg-red-600 transition-colors text-sm"
                                    >
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer class="bg-gray-800 text-white py-8 mt-16">
            <div class="container mx-auto px-6 text-center">
                <p class="mb-4">Supported Platforms:</p>
                <div class="flex flex-wrap justify-center gap-4 text-sm">
                    <span class="bg-red-500 px-3 py-1 rounded-full">YouTube</span>
                    <span class="bg-pink-500 px-3 py-1 rounded-full">Instagram</span>
                    <span class="bg-black px-3 py-1 rounded-full">TikTok</span>
                    <span class="bg-blue-600 px-3 py-1 rounded-full">Facebook</span>
                    <span class="bg-blue-400 px-3 py-1 rounded-full">Twitter/X</span>
                    <span class="bg-blue-500 px-3 py-1 rounded-full">Vimeo</span>
                    <span class="bg-orange-500 px-3 py-1 rounded-full">Dailymotion</span>
                    <span class="bg-purple-600 px-3 py-1 rounded-full">Twitch</span>
                </div>
                <p class="mt-6 text-gray-400">Built with Laravel & yt-dlp</p>
            </div>
        </footer>
    </div>

    <script>
        function videoDownloader() {
            return {
                formData: {
                    url: '',
                    format: 'best',
                    filename: ''
                },
                isDownloading: false,
                currentDownload: null,
                recentDownloads: @json($recentDownloads),
                allDownloads: [],
                progressInterval: null,

                init() {
                    this.loadAllDownloads();
                },

                async startDownload() {
                    if (!this.formData.url) return;

                    this.isDownloading = true;
                    this.currentDownload = null;

                    try {
                        const response = await fetch('/download', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                            },
                            body: JSON.stringify(this.formData)
                        });

                        const data = await response.json();

                        if (data.success) {
                            this.trackProgress(data.download_id);
                        } else {
                            alert('Error: ' + data.message);
                            this.isDownloading = false;
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        alert('An error occurred while starting the download');
                        this.isDownloading = false;
                    }
                },

                trackProgress(downloadId) {
                    this.progressInterval = setInterval(async () => {
                        try {
                            const response = await fetch(`/download-progress/${downloadId}`);
                            const progress = await response.json();

                            this.currentDownload = progress;

                            if (progress.status === 'completed' || progress.status === 'error') {
                                clearInterval(this.progressInterval);
                                this.isDownloading = false;
                                
                                if (progress.status === 'completed') {
                                    this.loadAllDownloads();
                                    // Reset form
                                    this.formData.url = '';
                                    this.formData.filename = '';
                                }
                            }
                        } catch (error) {
                            console.error('Error tracking progress:', error);
                            clearInterval(this.progressInterval);
                            this.isDownloading = false;
                        }
                    }, 2000);
                },

                async loadAllDownloads() {
                    try {
                        const response = await fetch('/downloads');
                        this.allDownloads = await response.json();
                    } catch (error) {
                        console.error('Error loading downloads:', error);
                    }
                },

                downloadFile(filename) {
                    window.location.href = `/download-file/${encodeURIComponent(filename)}`;
                },

                async deleteFile(filename) {
                    if (!confirm('Are you sure you want to delete this file?')) return;

                    try {
                        const response = await fetch(`/delete-file/${encodeURIComponent(filename)}`, {
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                            }
                        });

                        const data = await response.json();

                        if (data.success) {
                            this.loadAllDownloads();
                            // Remove from recent downloads if present
                            this.recentDownloads = this.recentDownloads.filter(item => item.filename !== filename);
                        } else {
                            alert('Error deleting file: ' + data.message);
                        }
                    } catch (error) {
                        console.error('Error deleting file:', error);
                        alert('An error occurred while deleting the file');
                    }
                }
            }
        }
    </script>
</body>
</html>