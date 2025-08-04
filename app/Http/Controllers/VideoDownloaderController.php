<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class VideoDownloaderController extends Controller
{
    private $downloadPath = 'downloads';
    private $supportedPlatforms = [
        'youtube.com',
        'youtu.be',
        'instagram.com',
        'tiktok.com',
        'facebook.com',
        'twitter.com',
        'x.com',
        'vimeo.com',
        'dailymotion.com',
        'twitch.tv'
    ];

    public function index()
    {
        $recentDownloads = $this->getRecentDownloads();
        return view('welcome', compact('recentDownloads'));
    }

    public function download(Request $request)
    {
        $request->validate([
            'url' => 'required|url',
            'format' => 'required|in:best,mp4,mp3,720p,1080p',
            'filename' => 'nullable|string|max:100'
        ]);

        $url = $request->input('url');
        $format = $request->input('format');
        $customFilename = $request->input('filename');

        // Check if platform is supported
        if (!$this->isPlatformSupported($url)) {
            return response()->json([
                'success' => false,
                'message' => 'Platform not supported. Supported platforms: ' . implode(', ', $this->supportedPlatforms)
            ], 400);
        }

        // Generate unique download ID
        $downloadId = Str::random(10);
        
        // Create download directory if it doesn't exist
        $downloadDir = storage_path('app/public/' . $this->downloadPath);
        if (!file_exists($downloadDir)) {
            mkdir($downloadDir, 0755, true);
        }

        // Initialize progress tracking
        Cache::put("download_progress_{$downloadId}", [
            'status' => 'starting',
            'progress' => 0,
            'message' => 'Initializing download...',
            'filename' => null,
            'url' => $url
        ], 3600);

        // Start download process in background
        $this->startDownload($downloadId, $url, $format, $customFilename);

        return response()->json([
            'success' => true,
            'download_id' => $downloadId,
            'message' => 'Download started successfully'
        ]);
    }

    private function startDownload($downloadId, $url, $format, $customFilename = null)
    {
        // Build yt-dlp command
        $command = $this->buildYtDlpCommand($url, $format, $customFilename);
        
        // Execute command asynchronously
        $process = new Process($command);
        $process->setWorkingDirectory(storage_path('app/public/' . $this->downloadPath));
        $process->setTimeout(1800); // 30 minutes timeout

        try {
            $process->start();

            // Update progress to downloading
            Cache::put("download_progress_{$downloadId}", [
                'status' => 'downloading',
                'progress' => 10,
                'message' => 'Downloading video...',
                'filename' => null,
                'url' => $url
            ], 3600);

            $process->wait();

            if ($process->isSuccessful()) {
                // Find the downloaded file
                $downloadedFile = $this->findDownloadedFile($downloadId);
                
                Cache::put("download_progress_{$downloadId}", [
                    'status' => 'completed',
                    'progress' => 100,
                    'message' => 'Download completed successfully!',
                    'filename' => $downloadedFile,
                    'url' => $url
                ], 3600);

                // Save to recent downloads
                $this->saveToRecentDownloads($url, $downloadedFile, $format);
            } else {
                Cache::put("download_progress_{$downloadId}", [
                    'status' => 'error',
                    'progress' => 0,
                    'message' => 'Download failed: ' . $process->getErrorOutput(),
                    'filename' => null,
                    'url' => $url
                ], 3600);
            }
        } catch (\Exception $e) {
            Cache::put("download_progress_{$downloadId}", [
                'status' => 'error',
                'progress' => 0,
                'message' => 'Error: ' . $e->getMessage(),
                'filename' => null,
                'url' => $url
            ], 3600);
        }
    }

    private function buildYtDlpCommand($url, $format, $customFilename = null)
    {
        $command = ['yt-dlp'];

        // Set output filename template
        if ($customFilename) {
            $sanitized = preg_replace('/[^a-zA-Z0-9\-_]/', '_', $customFilename);
            $command[] = '-o';
            $command[] = $sanitized . '.%(ext)s';
        } else {
            $command[] = '-o';
            $command[] = '%(title)s.%(ext)s';
        }

        // Set format based on user selection
        switch ($format) {
            case 'mp3':
                $command[] = '-x';
                $command[] = '--audio-format';
                $command[] = 'mp3';
                break;
            case '720p':
                $command[] = '-f';
                $command[] = 'bestvideo[height<=720]+bestaudio/best[height<=720]';
                break;
            case '1080p':
                $command[] = '-f';
                $command[] = 'bestvideo[height<=1080]+bestaudio/best[height<=1080]';
                break;
            case 'mp4':
                $command[] = '-f';
                $command[] = 'mp4';
                break;
            default: // best
                $command[] = '-f';
                $command[] = 'best';
                break;
        }

        // Additional options
        $command[] = '--no-playlist';
        $command[] = '--embed-metadata';
        $command[] = $url;

        return $command;
    }

    private function findDownloadedFile($downloadId)
    {
        $downloadDir = storage_path('app/public/' . $this->downloadPath);
        $files = glob($downloadDir . '/*');
        
        if (!empty($files)) {
            // Return the most recently created file
            usort($files, function($a, $b) {
                return filemtime($b) - filemtime($a);
            });
            return basename($files[0]);
        }
        
        return null;
    }

    public function progress($id)
    {
        $progress = Cache::get("download_progress_{$id}");
        
        if (!$progress) {
            return response()->json([
                'status' => 'not_found',
                'message' => 'Download not found'
            ], 404);
        }

        return response()->json($progress);
    }

    public function downloadFile($filename)
    {
        $filePath = storage_path('app/public/' . $this->downloadPath . '/' . $filename);
        
        if (!file_exists($filePath)) {
            abort(404, 'File not found');
        }

        return response()->download($filePath);
    }

    public function deleteFile($filename)
    {
        $filePath = storage_path('app/public/' . $this->downloadPath . '/' . $filename);
        
        if (file_exists($filePath)) {
            unlink($filePath);
            return response()->json(['success' => true, 'message' => 'File deleted successfully']);
        }

        return response()->json(['success' => false, 'message' => 'File not found'], 404);
    }

    public function listDownloads()
    {
        $downloadDir = storage_path('app/public/' . $this->downloadPath);
        $files = [];

        if (is_dir($downloadDir)) {
            $fileList = glob($downloadDir . '/*');
            foreach ($fileList as $file) {
                if (is_file($file)) {
                    $files[] = [
                        'name' => basename($file),
                        'size' => $this->formatBytes(filesize($file)),
                        'created' => date('Y-m-d H:i:s', filemtime($file))
                    ];
                }
            }
        }

        // Sort by creation time (newest first)
        usort($files, function($a, $b) {
            return strtotime($b['created']) - strtotime($a['created']);
        });

        return response()->json($files);
    }

    private function isPlatformSupported($url)
    {
        foreach ($this->supportedPlatforms as $platform) {
            if (strpos($url, $platform) !== false) {
                return true;
            }
        }
        return false;
    }

    private function saveToRecentDownloads($url, $filename, $format)
    {
        $recent = Cache::get('recent_downloads', []);
        
        array_unshift($recent, [
            'url' => $url,
            'filename' => $filename,
            'format' => $format,
            'downloaded_at' => now()->toDateTimeString()
        ]);

        // Keep only last 10 downloads
        $recent = array_slice($recent, 0, 10);
        
        Cache::put('recent_downloads', $recent, 86400); // 24 hours
    }

    private function getRecentDownloads()
    {
        return Cache::get('recent_downloads', []);
    }

    private function formatBytes($bytes, $precision = 2)
    {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');

        for ($i = 0; $bytes > 1024; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, $precision) . ' ' . $units[$i];
    }
}